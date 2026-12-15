<?php

namespace App\Http\Controllers;

use App\Ledger as L;
use App\Reports;
use App\SchoolBook as Book;
use App\SchoolImport;
use App\Unit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class School extends Controller
{
    private function guard()
    {
        L::requireAdmin();
        abort_unless(Unit::id() === 3, 403);
    }

    public function upload(Request $r)
    {
        $this->guard();
        $r->validate(['berkas' => 'required|file|extensions:xlsm,xlsx|max:12288', 'tahun' => 'required|integer|min:2000|max:2099', 'hari' => 'required|integer|min:1|max:28', 'arsip' => 'required|in:0,1', 'mode' => 'required|in:cek,simpan']);
        $year = $r->integer('tahun');
        $day = $r->integer('hari');
        $history = $r->boolean('arsip');
        $path = $r->file('berkas')->path();
        $hash = hash_file('sha256', $path);
        $book = new Book($path);
        $commit = $r->mode === 'simpan';

        return DB::transaction(function () use ($book, $r, $year, $day, $history, $hash, $commit) {
            if ($commit) {
                $r->validate(['setuju' => 'accepted']);
                Unit::table('kampus')->lockForUpdate()->first();
            }
            $p = $book->plan($year, $history);
            $key = hash('sha256', serialize([auth()->id(), $hash, $year, $day, $history, $p]));
            if (! $commit) {
                session(['sd.preview' => $key]);

                return Receipts::screen('penerimaan', 'Periksa impor SD', $p + compact('year', 'day', 'history'));
            }
            L::check($p['ready'] && hash_equals((string) session('sd.preview'), $key), 'Berkas, opsi atau data telah berubah. Ulangi pratinjau.');
            $result = SchoolImport::save($p['ready'], $year, $day, $hash);
            session()->forget('sd.preview');

            return redirect('/penerimaan-sd?tahun='.$year)->with('ok', $result);
        });
    }

    public function index(Request $r)
    {
        $this->guard();
        $r->validate(['tahun' => 'sometimes|integer|min:2000|max:2099', 'kelas' => 'nullable|integer', 'cari' => 'nullable|string|max:100', 'mode' => 'sometimes|in:siswa,kelas,biaya,jurnal,tunggakan', 'biaya' => 'nullable|integer|between:0,4']);
        $year = $r->integer('tahun', now()->month < 7 ? now()->year - 1 : now()->year);
        $start = "$year-07-01";
        $end = ($year + 1).'-06-30';
        $mode = $r->input('mode', 'siswa');
        $classes = Unit::table('prodi')->orderBy('nama')->pluck('nama', 'id');
        $students = Unit::table('mahasiswa')->when($r->filled('kelas'), fn ($q) => $q->where('prodi_id', $r->integer('kelas')))->when($r->filled('cari'), fn ($q) => $q->where(fn ($a) => $a->where('nama', 'like', '%'.$r->cari.'%')->orWhere('nim', 'like', '%'.$r->cari.'%')))->orderBy('nama')->get()->keyBy('id');
        $types = [];
        foreach (Unit::table('jenis')->get() as $j) {
            $label = match (Book::clean($j->nama)) {
                'U.GEDUNG','U. GEDUNG','GEDUNG' => 'UANG GEDUNG','EKSKUL' => 'EKSTRAKURIKULER',default => Book::clean($j->nama)
            };
            $i = array_search($label, array_map('strtoupper', Book::FEES), true);
            if ($i !== false && (! $r->filled('biaya') || $i === $r->integer('biaya'))) {
                $types[$j->id] = Book::FEES[$i];
            }
        }
        $bills = Unit::table('tagihan as b')->join('jadwal as j', 'j.id', '=', 'b.jadwal_id')->whereIn('b.jenis_id', array_keys($types))->where('j.terbit', '<=', $end)->get(['b.*', 'j.terbit'])->filter(fn ($b) => isset($students[$b->mahasiswa_id]))->keyBy('id');
        $payments = Unit::table('alokasi as a')->join('pembayaran as p', 'a.pembayaran_id', '=', 'p.id')->where('p.status', 'Sah')->where('p.tanggal', '<=', $end)->orderBy('p.tanggal')->orderBy('p.id')->get(['a.tagihan_id', 'a.nominal', 'p.nomor', 'p.tanggal', 'p.catatan', 'p.metode'])->groupBy('tagihan_id');
        $late = Unit::table('cicilan')->where('tempo', '<', min(today()->toDateString(), date('Y-m-d', strtotime($end.' +1 day'))))->selectRaw('tagihan_id, sum(nominal) due')->groupBy('tagihan_id')->pluck('due', 'tagihan_id');
        $months = [];
        foreach ([7, 8, 9, 10, 11, 12, 1, 2, 3, 4, 5, 6] as $m) {
            $months[$m] = ucfirst(strtolower(substr(Book::MONTHS[$m], 0, 3)));
        }
        $empty = ['Saldo awal' => 0, 'Anggaran' => 0, 'Total' => 0] + array_fill_keys($months, 0) + ['Realisasi' => 0, 'Sisa' => 0, 'Lewat tempo' => 0];
        $summary = $empty;
        $rows = [];
        $journal = [];
        $ids = [];
        foreach ($bills as $b) {
            $s = $students[$b->mahasiswa_id];
            $fee = $types[$b->jenis_id];
            $class = $classes[$s->prodi_id];
            $student = ['NIS' => $s->nim, 'Nama' => $s->nama, 'Kelas' => $class];
            $v = $empty;
            $net = $b->nominal - $b->potongan + $b->denda;
            $old = $b->terbit < $start || $b->siklus === "Saldo awal $year";
            $before = 0;
            foreach ($payments[$b->id] ?? [] as $p) {
                if ($p->tanggal < $start) {
                    $before += $p->nominal;

                    continue;
                }
                $v[$months[(int) substr($p->tanggal, 5, 2)]] += $p->nominal;
                $v['Realisasi'] += $p->nominal;
                $journal[$p->nomor] ??= ['Tanggal' => $p->tanggal, 'Kuitansi' => $p->nomor] + $student + array_fill_keys(Book::FEES, 0) + ['Total' => 0, 'Metode' => $p->metode, 'Keterangan' => $p->catatan ?? ''];
                $journal[$p->nomor][$fee] += $p->nominal;
                $journal[$p->nomor]['Total'] += $p->nominal;
            }
            $v[$old ? 'Saldo awal' : 'Anggaran'] = $v['Total'] = $net - $before;
            $v['Sisa'] = $v['Total'] - $v['Realisasi'];
            $v['Lewat tempo'] = max(0, ($late[$b->id] ?? 0) - $before - $v['Realisasi']);
            if (! $v['Total'] || ($mode === 'tunggakan' && ! $v['Lewat tempo'])) {
                continue;
            }
            [$k,$labels] = match ($mode) {
                'kelas' => [$s->prodi_id, ['Kelas' => $class]],
                'biaya' => [$fee, ['Komponen' => $fee]],
                'tunggakan' => [$s->id, $student + array_fill_keys(Book::FEES, 0)],
                default => [$s->id.'-'.$fee, $student + ['Komponen' => $fee]]
            };
            $rows[$k] ??= $labels + $empty;
            $ids[$k] = $s->id;
            foreach ($v as $name => $amount) {
                $rows[$k][$name] += $amount;
                $summary[$name] += $amount;
            }
            if ($mode === 'tunggakan') {
                $rows[$k][$fee] += $v['Lewat tempo'];
            }
        }
        if ($mode === 'jurnal') {
            $rows = $journal;
            uasort($rows, fn ($a, $b) => strcmp($a['Tanggal'], $b['Tanggal']));
        } else {
            ksort($rows, SORT_NATURAL);
        }
        if ($r->input('export') === 'xlsx') {
            return Reports::xlsx("SD-$mode-$year",collect($rows));
        }

        return Receipts::screen('penerimaan','Penerimaan SD',compact('year','mode','classes','rows','summary','ids'));
    }
}
