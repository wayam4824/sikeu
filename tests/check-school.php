<?php

use App\Http\Controllers\Family;
use App\Http\Controllers\Foundation;
use App\Http\Controllers\School;
use App\Ledger;
use App\SchoolBook;
use App\SchoolImport;
use App\Unit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;

if (! defined('FINTRAYA_ISOLATED_TEST')) {
    throw new LogicException('Jalankan php tests/units.php untuk pengujian terisolasi.');
}
function verifySchool($ok, $message)
{
    if (! $ok) {
        throw new RuntimeException("Gagal: $message");
    }
    echo "OK  $message\n";
}
function demoLogin($name)
{
    Auth::loginUsingId(DB::table('users')->where('email', $name.'@demo.test')->value('id'));
}
function annualSummary()
{
    demoLogin('yayasan');
    $r = Request::create('/', 'GET', ['unit' => 3, 'tahun' => 2026]);
    $r->setUserResolver(fn () => Auth::user());
    $total = (new Foundation)->index($r)->getData()['rows']->first();
    demoLogin('admin.sd');

    return $total;
}
$base = annualSummary();
$path = base_path('contoh-impor/Penerimaan-SD.xlsx');
$prepare = fn () => (new SchoolBook($path))->plan(2026, true);
$data = $prepare();
verifySchool(count($data['ready']) === 2 && ! $data['issues'], 'Dua siswa contoh tanpa masalah');
DB::transaction(fn () => SchoolImport::save($data['ready'], 2026, 10, hash_file('sha256', $path)));
verifySchool(! $prepare()['ready'], 'Impor ganda ditolak');
$after = annualSummary();
verifySchool($after['Penerimaan'] - $base['Penerimaan'] === 350000, 'Rekap yayasan bertambah Rp350.000');
verifySchool($after['Sisa tagihan'] - $base['Sisa tagihan'] === 4290000, 'Saldo yayasan cocok');
$report = (new School)->index(Request::create('/penerimaan-sd', 'GET', ['tahun' => 2026, 'cari' => 'SD-UJI-']))->getData()['summary'];
verifySchool($report['Anggaran'] === 4540000 && $report['Saldo awal'] === 100000 && $report['Realisasi'] === 350000 && $report['Sisa'] === 4290000, 'Rekonsiliasi laporan SD dan yayasan');
$kids = Unit::table('mahasiswa')->where('nim', 'like', 'SD-UJI-%')->orderBy('nim')->pluck('id');
$api = new Family;
$api->save(Request::create('/keluarga', 'POST', ['mode' => 'baru', 'name' => 'Ibu Demo', 'email' => 'parent-test@demo.test', 'password' => 'Tes#'.bin2hex(random_bytes(9)), 'hubungan' => 'Ibu', 'anak' => $kids[0]]));
demoLogin('parent-test');
verifySchool(Unit::children()->pluck('mahasiswa_id')->all() === [$kids[0]], 'Akses terbatas ke anak terhubung');
$parentId = auth()->id();
$bill = Unit::table('tagihan')->where('mahasiswa_id', $kids[1])->first();
try {
    DB::transaction(fn () => Ledger::pay(['nilai' => [$bill->id => 100], 'rekening_id' => Unit::table('rekening')->value('id'), 'request_key' => (string) Str::uuid(), 'referensi' => 'TEST'], 'test.png'));
    throw new RuntimeException('Akses tidak ditolak');
} catch (HttpException $e) {
    verifySchool($e->getStatusCode() === 403, 'Bukti untuk anak lain ditolak');
}
demoLogin('admin.sd');
$api->save(Request::create('/keluarga', 'POST', ['mode' => 'tambah', 'akun_id' => $parentId, 'hubungan' => 'Ibu', 'anak' => $kids[1]]));
demoLogin('parent-test');
verifySchool(Unit::children()->count() === 2, 'Satu akun untuk dua anak');
demoLogin('admin.sd');
$api->save(Request::create('/keluarga', 'POST', ['mode' => 'lepas', 'akun_id' => $parentId, 'anak' => $kids[0]]));
demoLogin('parent-test');
verifySchool(Unit::children()->pluck('mahasiswa_id')->all() === [$kids[1]],'Akses anak pertama dicabut');
