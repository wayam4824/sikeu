<?php

// Pengujian terisolasi. Seluruh perubahan terjadi di SQLite memori.
use App\Http\Controllers\Foundation;
use App\Ledger as L;
use App\Master;
use App\Unit;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
config(['app.env' => 'testing', 'database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'database.connections.sqlite.url' => null, 'session.driver' => 'array', 'cache.default' => 'array', 'hashing.bcrypt.rounds' => 4]);
$app->instance('env', 'testing');
DB::purge('sqlite');
if (DB::connection()->getDatabaseName() !== ':memory:') {
    throw new RuntimeException('Perlu SQLite memori.');
}
function ok($cond, $name)
{
    if (! $cond) {
        throw new RuntimeException("Gagal $name");
    }
    echo "OK  $name\n";
}
function loginRole($r)
{
    Auth::loginUsingId(DB::table('users')->where('role', $r)->value('id'));
}
function invalid($fn, $label)
{
    try {
        DB::transaction($fn);
    } catch (ValidationException $e) {
        ok(true, $label);

        return;
    }
    throw new RuntimeException("Seharusnya ditolak $label");
}
ok(Artisan::call('migrate', ['--force' => true]) === 0, 'Migrasi');
Artisan::call('db:seed', ['--class' => 'DemoSeeder', '--force' => true]);
function masuk($email)
{
    ok(Auth::loginUsingId(DB::table('users')->where('email', $email.'@demo.test')->value('id')) !== false, $email);
}
function blocked($fn, $code, $title)
{
    try {
        $fn();
    } catch (HttpException $e) {
        ok($e->getStatusCode() === $code, $title);

        return;
    }
    throw new RuntimeException($title);
}
masuk('admin.sd');
ok(Unit::id() === 3, 'Unit SD');
foreach (['users', 'mahasiswa', 'tagihan', 'penggajian', 'wa_setting', 'pembayaran'] as $t) {
    $q = Unit::table($t);
    ok($q->count() > 0 && $q->get()->every(fn ($r) => $r->unit_id == 3), $t);
}
$id = DB::table('pembayaran')->where('unit_id', 2)->value('id');
blocked(fn () => L::lock('pembayaran', $id), 404, 'Transaksi TK tersembunyi');
L::update('pembayaran', $id, ['nominal' => -1]);
ok(DB::table('pembayaran')->find($id)->nominal > 0, 'Tidak dapat mengubah transaksi TK');
invalid(fn () => Master::save('tarif', ['jenis_id' => DB::table('jenis')->where('unit_id', 2)->value('id'), 'nominal' => 500]), 'Relasi lintas unit ditolak');
$n = L::insert('tarif', ['jenis_id' => Unit::table('jenis')->value('id'), 'nominal' => 700, 'unit_id' => 2]);
ok(DB::table('tarif')->find($n)->unit_id == 3, 'Unit palsu diabaikan');
function reportData($unit = null)
{
    $r = Request::create('/', 'GET', ['unit' => $unit]);
    $r->setUserResolver(fn () => Auth::user());

    return (new Foundation)->index($r)->getData();
}
blocked(fn () => reportData(), 403, 'Petugas SD tidak bisa membuka laporan yayasan');
masuk('yayasan');
blocked(fn () => Unit::table('users'), 403, 'Yayasan tidak punya akses operasional');
$all = reportData();
ok(count($all['rows']) === 4, 'Empat unit');
foreach ([null, 1, 2, 3, 4] as $id) {
    $data = reportData($id);
    $sum = DB::table('pembayaran')->where('status', 'Sah')->whereYear('tanggal', today()->year)->when($id, fn ($q) => $q->where('unit_id', $id))->sum('nominal');
    ok($data['total']['Penerimaan'] == $sum && array_sum($data['in']) == $sum, 'Total dan grafik '.($id ?? 'gabungan'));
}
masuk('admin.tk');
ok(array_keys(Unit::ROLES)===['pimpinan_yayasan','yayasan','pimpinan_unit','admin','kasir_unit','siswa','orang_tua'],'Tujuh peran');
$input=['name'=>'Uji','email'=>'uji@demo.test','password'=>'Kampus!Demo26','aktif'=>'Ya','unit_id'=>4];
foreach(['yayasan','keuangan','sdm','akademik','auditor','kasir','pimpinan','pegawai','mahasiswa','wali'] as $role){
 invalid(fn()=>Master::save('users',$input+['role'=>$role]),"Tidak dapat membuat $role dari unit");
}
Master::save('users',$input+['role'=>'admin']);
ok(Unit::table('users')->where('email',$input['email'])->value('unit_id')==2,'Akun otomatis mengikuti unit TK');
$bill=Unit::table('tagihan')->where('sisa','>',0)->first();
$account=Unit::table('rekening')->value('id');
$payment=L::pay(['nilai'=>[$bill->id=>100],'request_key'=>(string)\Illuminate\Support\Str::uuid(),'rekening_id'=>$account,'referensi'=>'TEST123'],'dummy.png');
invalid(fn()=>L::confirm($payment),'Transfer menunggu mutasi');
L::insert('mutasi',['tanggal'=>today()->toDateString(),'rekening_id'=>$account,'referensi'=>'TEST123','nominal'=>100]);
L::confirm($payment);
ok(Unit::table('tagihan')->find($bill->id)->sisa==$bill->sisa-100,'Admin dapat memproses transfer');

masuk('yayasan');
function openTab($tab,$unit=null,$format=null){
 $r=Request::create('/','GET',['unit'=>$unit,'halaman'=>$tab,'export'=>$format]);
 $r->setUserResolver(fn()=>Auth::user());
 return (new Foundation)->index($r);
}
foreach(['ringkasan','unit','penerimaan','piutang','gaji','laporan','akun'] as $tab){
 $result=openTab($tab,3)->getData();
 ok($result['tab']===$tab && $result['scope']==='SD' && count($result['navigation'])===7,"Halaman $tab menggunakan filter unit SD");
 if($result['labels'])ok($result['detail']->every(fn($row)=>in_array($row[0],['SD','Admin SD'])),"Rincian $tab khusus SD");
}
$late=openTab('piutang')->getData();
foreach($late['detail'] as $i=>$row){
 ok($row[6]===($late['rp'])($late['rows'][$i]['Menunggak']),'Umur piutang cocok dengan ringkasan '.$row[0]);
}
blocked(fn()=>openTab('salah'),404,'Halaman tidak dikenal');
ok(!array_key_exists('kampus:wa', Artisan::all()), 'Tidak ada perintah pengiriman WA');
ok(!isset(\App\Catalog::TABLES['kontak_wa']), 'Tidak ada menu kontak WA');
ok(!collect(app('router')->getRoutes())->contains(fn($route)=>$route->uri()==='pengingat-wa'), 'Rute pengingat dihapus');
ok(str_contains(Artisan::output() ?? '', 'kampus:proses') || array_key_exists('kampus:proses',Artisan::all()), 'Proses tagihan tetap tersedia');

define('FINTRAYA_ISOLATED_TEST',true);
require __DIR__.'/check-school.php';

$directory = new \App\Http\Controllers\Directory;
$req7 = function(array $data=[]){
 $r=Request::create('/','POST',$data);
 $r->setUserResolver(fn()=>Auth::user());
 return $r;
};
masuk('yayasan');
$unitForm=$req7(['kode'=>'SMP-TEST','nama'=>'Unit Uji']);
$directory->createUnit($unitForm);
$uid=DB::table('units')->where('kode','SMP-TEST')->value('id');
ok(Unit::names()[$uid]==='Unit Uji','Unit baru tercantum dalam daftar dinamis');
invalid(fn()=>$directory->createUnit($unitForm),'Kode ganda ditolak');
$student=DB::table('mahasiswa')->where('unit_id',3)->whereNull('akun_id')->value('id');
foreach(Unit::ROLES as $slug=>$label){
 if($slug==='yayasan')continue;
 masuk('yayasan');
 $unit=in_array($slug,Unit::CENTRAL)?null:(in_array($slug,Unit::PERSONAL)?3:$uid);
 $directory->save($req7(['mode'=>'baru','role'=>$slug,'unit_id'=>$unit,'anak'=>$student,'hubungan'=>'Wali','name'=>$label,'email'=>$slug.'.7@demo.test','password'=>bin2hex(random_bytes(12))]));
 masuk($slug.'.7');
 ok(Unit::allowed(Auth::user()),'Login '.$label);
 blocked(fn()=>$directory->createUnit($unitForm),403,'Tambah unit ditolak untuk '.$label);
 if(in_array($slug,Unit::PERSONAL)){
 ok(Unit::children()->pluck('mahasiswa_id')->all()===[$student],'Profil terikat '.$label);
 blocked(fn()=>(new \App\Http\Controllers\Receipts)->report($req7()),403,'Laporan umum ditolak '.$label);
 }
 if($unit===$uid){
 ok(Unit::name()==='Unit Uji'&&!Unit::table('mahasiswa')->exists(),'Isolasi '.$label);
 blocked(fn()=>(new \App\Http\Controllers\Receipts)->report($req7(['unit'=>3])),403,'Laporan lintas unit ditolak '.$label);
 }
 if($slug==='admin'){
 blocked(fn()=>$directory->save($req7(['mode'=>'baru','role'=>'kasir_unit','unit_id'=>3,'name'=>'Salah','email'=>'unit.mismatch@demo.test','password'=>bin2hex(random_bytes(12))])),403,'Admin tidak bisa menambahkan kasir lintas unit');
 }
}

$campus=new \App\Http\Controllers\Campus;
$payMonth=today()->subMonthsNoOverflow(2)->format('Y-m');
masuk('admin.sd');
$salaryId=DB::transaction(function() use($payMonth){
 \App\Payroll::generate($payMonth);
 $pid=Unit::table('penggajian')->where('bulan',$payMonth)->value('id');
 \App\Payroll::step($pid,'Ajukan',null,null);
 return $pid;
});
invalid(fn()=>\App\Payroll::step($salaryId,'Validasi',null,null),'Pembuat tidak bisa memvalidasi gajinya sendiri');
masuk('admin2.sd');
DB::transaction(fn()=>\App\Payroll::step($salaryId,'Validasi',null,null));
masuk('admin3.sd');
DB::transaction(fn()=>\App\Payroll::step($salaryId,'Setujui',null,null));
DB::transaction(fn()=>\App\Payroll::step($salaryId,'Bayar','TEST',today()->toDateString()));
$paidSlip=Unit::table('slip')->where('penggajian_id',$salaryId)->first();
ok($paidSlip->status==='Dibayar'&&$paidSlip->neto>0,'Gaji dibayar dan slip aktif');
masuk('admin.tk');
blocked(fn()=>$campus->document('slip',$paidSlip->id),404,'Slip unit lain ditolak');
foreach(['kasir_unit.7','siswa.7','orang_tua.7','pimpinan_unit.7'] as $email){
 masuk($email);
 blocked(fn()=>$campus->act($req7(['bulan'=>$payMonth]),'gaji'),403,'Akses hitung gaji ditolak '.$email);
 blocked(fn()=>$campus->document('slip',$paidSlip->id),403,'Slip pribadi pegawai dilindungi '.$email);
}
masuk('pimpinan_unit.7');
blocked(fn()=>reportData(3),403,'Pimpinan unit tidak bisa melihat ringkasan unit lain');
ok(reportData()['rows']->count()===1,'Dashboard pimpinan terbatas pada satu unit');
masuk('pimpinan_yayasan.7');
ok(reportData()['rows']->count()===5,'Unit baru otomatis masuk dashboard pimpinan yayasan');
blocked(fn()=>openTab('akun'),404,'Pengaturan pengguna khusus admin yayasan');
