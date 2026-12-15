<?php

namespace App\Http\Controllers;

use App\Catalog;
use App\Ledger as L;
use App\Master;
use App\Reports;
use App\Unit;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class Receipts extends Controller
{
    public static function screen($t, $title, $data)
    {
        return view('layouts.receipts', compact('t', 'title') + $data);
    }

    public function index(Request $r)
    {
        abort_unless(Unit::allowed($r->user()), 403);
        if (in_array($r->user()->role, ['yayasan', 'pimpinan_yayasan', 'pimpinan_unit'])) {
            return $this->report($r);
        }
        if (in_array($r->user()->role, Unit::PERSONAL, true)) {
            return app(Family::class)->portal($r);
        }
        Unit::operator();
        $r->validate(['cari' => 'nullable|string|max:120', 'pilih' => 'nullable|integer']);
        $people = Unit::table('mahasiswa')->orderBy('nama')->get()->keyBy('id');
        $list = $people->filter(fn ($s) => str_contains(mb_strtolower("$s->nama $s->nim"), mb_strtolower((string) $r->cari)))->take(30);
        $child = $people->get($r->integer('pilih'));
        abort_if($r->filled('pilih') && ! $child, 404);
        $bills = Unit::table('tagihan')->where('mahasiswa_id', $child?->id ?? -1)->orderBy('tempo')->get();
        $fees = Unit::table('jenis')->pluck('nama', 'id');
        $banks = Unit::table('rekening')->get()->keyBy('id');
        $cash = Unit::table('kas')->where(['kasir_id' => auth()->id(), 'status' => 'Buka'])->first();
        $pending = Unit::table('pembayaran')->where('status', 'Menunggu')->latest('id')->get();
        $latest = Unit::table('pembayaran')->where('status', 'Sah')->when($child, fn ($q) => $q->where('mahasiswa_id', $child->id))->latest('id')->limit(10)->get();

        return self::screen('entry', 'Pencatatan penerimaan', compact('people', 'list', 'child', 'bills', 'fees', 'banks', 'cash', 'pending', 'latest'));
    }

    public function setup(Request $r)
    {
        L::requireAdmin();
        $mode = $r->validate(['mode' => 'required|in:rekening,mutasi,siswa,biaya'])['mode'];
        try {
            DB::transaction(function () use ($r, $mode) {
                if (in_array($mode, ['rekening', 'mutasi'])) {
                    Master::save($mode, $r->only(['bank', 'nomor', 'pemilik', 'rekening_id', 'tanggal', 'referensi', 'nominal']));

                    return;
                }
                L::open();
                if ($mode === 'siswa') {
                    $d = $r->validate(['nim' => 'required|string|max:60', 'nama' => 'required|string|max:150', 'kelas' => 'required|string|max:100', 'angkatan' => 'required|integer|between:1900,2100']);
                    $class = Unit::table('prodi')->where('nama', $d['kelas'])->value('id') ?? L::insert('prodi', ['nama' => $d['kelas'], 'fakultas' => Unit::name()]);
                    unset($d['kelas']);
                    L::insert('mahasiswa', $d + ['prodi_id' => $class, 'semester' => 1, 'status' => 'Aktif', 'jalur' => 'Reguler']);
                } else {
                    $d = $r->validate(['anak' => 'required|integer', 'biaya' => 'required|string|max:90', 'tempo' => 'required|date_format:Y-m-d', 'nominal' => 'required|integer|min:1|max:999999999999', 'siklus' => 'required|string|max:70']);
                    $kid = L::lock('mahasiswa', $d['anak']);
                    $fee = Unit::table('jenis')->where('nama', $d['biaya'])->value('id') ?? L::insert('jenis', ['nama' => $d['biaya'], 'frekuensi' => 'Sekali']);
                    $year = now()->month < 7 ? now()->year - 1 : now()->year;
                    $start = "$year-07-01";
                    $end = ($year + 1).'-06-30';
                    $period = Unit::table('periode')->where('mulai', '<=', today()->toDateString())->where('selesai', '>=', today()->toDateString())->value('id') ?? L::insert('periode', ['nama' => "TA $year/".($year + 1), 'tahun' => $year, 'semester' => now()->month < 7 ? 'Genap' : 'Ganjil', 'mulai' => $start, 'selesai' => $end]);
                    $j = L::insert('jadwal', ['periode_id' => $period, 'jenis_id' => $fee, 'terbit' => today()->toDateString(), 'tempo' => $d['tempo'], 'cicilan' => 1, 'denda_harian' => 0, 'batas_denda' => 0, 'toleransi' => 0, 'status' => 'Terbit']);
                    $bill = L::insert('tagihan', ['mahasiswa_id' => $kid->id, 'jenis_id' => $fee, 'periode_id' => $period, 'jadwal_id' => $j, 'siklus' => $d['siklus'], 'nominal' => $d['nominal'], 'sisa' => $d['nominal'], 'dibayar' => 0, 'denda' => 0, 'potongan' => 0, 'status' => 'Terbit', 'tempo' => $d['tempo']]);
                    L::insert('cicilan', ['tagihan_id' => $bill, 'urutan' => 1, 'nominal' => $d['nominal'], 'dibayar' => 0, 'tempo' => $d['tempo']]);
                }
                Catalog::log('Persiapan penerimaan', $mode.'#'.($bill ?? $d['nim']));
            });
        } catch (UniqueConstraintViolationException $e) {
            return back()->withErrors(['Data sudah ada. Periksa NIS, rekening, referensi atau siklus biaya.']);
        }

        return back()->with('ok', 'Data tersimpan.');
    }

    public function report(Request $r)
    {
        abort_unless(Unit::allowed($r->user()) && in_array($r->user()->role, ['admin', 'pimpinan_unit', 'pimpinan_yayasan', 'yayasan', 'kasir_unit']), 403);
        $r->validate(['unit' => 'nullable|integer|exists:units,id', 'dari' => 'nullable|date_format:Y-m-d', 'sampai' => 'nullable|date_format:Y-m-d', 'cari' => 'nullable|string|max:100', 'grup' => 'nullable|in:Transaksi,Harian,Bulanan,Unit,Kelas,Komponen,Siswa']);
        $central = in_array($r->user()->role, Unit::CENTRAL, true);
        $names = Unit::names();
        if (! $central && $r->filled('unit')) {
            abort_unless($r->integer('unit') === Unit::id(), 403);
        }
        $units = $central ? ($r->filled('unit') ? [$r->integer('unit')] : array_keys($names)) : [Unit::id()];
        $from = $r->dari ?: today()->startOfMonth()->toDateString();
        $to = $r->sampai ?: today()->toDateString();
        L::check($from <= $to, 'Tanggal akhir harus setelah atau sama dengan tanggal awal.');
        $group = $r->grup ?: 'Transaksi';
        $q = DB::table('pembayaran as p')->join('mahasiswa as s', 's.id', '=', 'p.mahasiswa_id')->join('prodi as k', 'k.id', '=', 's.prodi_id')->whereColumn('p.unit_id', 's.unit_id')->whereColumn('k.unit_id', 's.unit_id')->whereIn('p.unit_id', $units)->where('p.status', 'Sah')->whereBetween('p.tanggal', [$from, $to])->when($r->filled('cari'), fn ($q) => $q->where(fn ($x) => $x->where('s.nama', 'like', '%'.$r->cari.'%')->orWhere('s.nim', 'like', '%'.$r->cari.'%')));
        $total = (int) (clone $q)->sum('p.nominal');
        $count = (clone $q)->count();
        $rows = collect();
        $ids = [];
        if ($group === 'Komponen') {
            $q->join('alokasi as a', 'a.pembayaran_id', '=', 'p.id')->join('tagihan as b', 'b.id', '=', 'a.tagihan_id')->join('jenis as j', 'j.id', '=', 'b.jenis_id')->select('j.nama as jenis', 'a.nominal as nilai');
        } else {
            $q->select('p.nominal as nilai');
        }
        foreach ($q->addSelect('p.id', 'p.nomor', 'p.tanggal', 'p.unit_id', 's.nama', 's.nim', 'k.nama as kelas', 'p.metode')->orderByDesc('p.tanggal')->orderByDesc('p.id')->cursor() as $v) {
            $unit = $names[$v->unit_id];
            if ($group === 'Transaksi') {
                $ids[] = $v->id;
                $rows->push(['Tanggal' => $v->tanggal, 'Unit' => $unit, 'Kuitansi' => $v->nomor, 'NIS/NIM' => $v->nim, 'Nama' => $v->nama, 'Kelas/Prodi' => $v->kelas, 'Metode' => $v->metode, 'Jumlah' => (int) $v->nilai]);
            } else {
                $name = match ($group) {
                    'Unit' => $unit,'Harian' => $v->tanggal,'Bulanan' => substr($v->tanggal, 0, 7),'Komponen' => $v->jenis,'Kelas' => $v->kelas,'Siswa' => "$v->nim · $v->nama"
                };
                $key = serialize([$unit, $name]);
                $row = $rows[$key] ?? (['Unit' => $unit, $group => $name, 'Jumlah' => 0]);
                $row['Jumlah'] += (int) $v->nilai;
                $rows[$key] = $row;
            }
        }
        if ($r->export === 'xlsx') {
            return Reports::xlsx("Penerimaan-$group-$from-$to", collect([["Penerimaan $from – $to", $group], array_keys($rows->first() ?? ['Jumlah' => 0])])->concat($rows->values())->push(['Total', $total]), false);
        }

        return self::screen('report', 'Laporan penerimaan', compact('rows', 'ids', 'group', 'from', 'to', 'total', 'count', 'central'));
    }
}
