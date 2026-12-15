<?php

namespace App\Http\Controllers;

use App\Reports;
use App\Unit;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class Foundation extends Controller
{
    public static function navigation($u): array
    {
        $navigation = [
            'ringkasan' => ['Ringkasan', 'layout-dashboard'],
            'unit' => ['Unit pendidikan', 'building-2'],
            'penerimaan' => ['Penerimaan', 'wallet'],
            'piutang' => ['Tunggakan', 'calendar-clock'],
            'gaji' => ['Penggajian', 'banknote'],
            'laporan' => ['Laporan', 'chart-column'],
            'akun' => ['Akun', 'users-round'],
        ];
        if ($u->role !== 'yayasan') {
            unset($navigation['akun']);
        }
        return $navigation;
    }

    public function index(Request $r)
    {
        $u = $r->user();
        abort_unless(Unit::allowed($u) && in_array($u->role, ['yayasan', 'pimpinan_yayasan', 'pimpinan_unit'], true), 403);
        $r->validate(['unit' => 'nullable|integer|exists:units,id', 'tahun' => 'nullable|integer|between:1900,2200', 'bulan' => 'nullable|integer|between:1,12', 'export' => 'nullable|in:xlsx,pdf']);
        $year = $r->integer('tahun') ?: today()->year;
        $month = $r->integer('bulan');
        $selected = $r->integer('unit');
        $directory = Unit::names();
        if ($u->role === 'pimpinan_unit') {
            abort_if($selected && $selected !== Unit::id(), 403);
            $selected = Unit::id();
            $directory = [$selected => $directory[$selected]];
        }
        abort_if($selected && ! isset($directory[$selected]), 404);
        $units = collect($directory)->filter(fn ($v, $k) => ! $selected || $k === $selected);
        $start = Carbon::create($year, $month ?: 1, 1)->startOfDay();
        $end = $month ? $start->copy()->endOfMonth() : $start->copy()->endOfYear();
        $range = [$start->toDateString(), $end->toDateString()];
        $period = $month ? $start->locale('id')->translatedFormat('F Y') : (string) $year;
        $rows = collect();
        $types = collect();
        $axis = [];
        $in = [];
        $out = [];
        for ($i = 1; $i <= ($month ? $start->daysInMonth : 12); $i++) {
            $axis[] = $month ? (string) $i : $start->copy()->month($i)->locale('id')->translatedFormat('M');
            $in[] = $out[] = 0;
        }
        foreach ($units as $id => $label) {
            $pay = DB::table('pembayaran')->where('unit_id', $id)->where('status', 'Sah')->whereBetween('tanggal', $range);
            $salary = DB::table('penggajian')->where('unit_id', $id)->where('status', 'Dibayar')->whereBetween('tanggal', $range);
            $bills = DB::table('tagihan')->where('unit_id', $id);
            $late = DB::table('cicilan')->where('unit_id', $id)->where('tempo', '<', today()->toDateString())->sum(DB::raw('nominal - dibayar'));
            $rows->push(['Unit' => $label, 'Transaksi' => $pay->count(), 'Penerimaan' => (int) $pay->sum('nominal'), 'Gaji bersih' => (int) $salary->sum('neto'), 'Sisa tagihan' => (int) $bills->sum('sisa'), 'Menunggak' => (int) $late]);
            foreach ([[$pay, 'nominal'], [$salary, 'neto']] as [$q,$col]) {
                foreach ((clone $q)->selectRaw("tanggal,sum($col) as jumlah")->groupBy('tanggal')->get() as $v) {
                    $idx = (int) substr($v->tanggal, $month ? 8 : 5, 2) - 1;
                    if ($col === 'nominal') {
                        $in[$idx] += (int) $v->jumlah;
                    } else {
                        $out[$idx] += (int) $v->jumlah;
                    }
                }
            }
            $groups = DB::table('pembayaran as p')->join('alokasi as a', 'a.pembayaran_id', '=', 'p.id')->join('tagihan as b', 'b.id', '=', 'a.tagihan_id')->join('jenis as j', 'j.id', '=', 'b.jenis_id')->where('p.unit_id', $id)->where('p.status', 'Sah')->whereBetween('p.tanggal', $range)->selectRaw('j.nama, sum(a.nominal) as jumlah')->groupBy('j.nama')->orderBy('j.nama')->get();
            foreach ($groups as $group) {
                $types->push(['Unit' => $label, 'Jenis biaya' => $group->nama, 'Penerimaan' => (int) $group->jumlah]);
            }
        }
        $total = ['Unit' => 'Total'];
        foreach (array_slice(array_keys($rows->first()), 1) as $k) {
            $total[$k] = $rows->sum($k);
        }
        $scope = $selected ? $directory[$selected] : 'Semua unit';
        $today = now()->format('d/m/Y');
        $desc = 'Transaksi sah dan gaji dibayar pada '.$period.'. Sisa dan tunggakan mencakup semua periode per '.$today.'. Tunggakan termasuk dalam sisa tagihan.';
        $filename = "Yayasan-$year-".($month ?: 'tahun').'-'.($selected ? 'unit-'.$selected : 'semua');
        if ($r->export === 'xlsx') {
            $lines = collect([['Fintraya · Laporan yayasan', $scope, $period], [$desc], array_keys($total)]);
            foreach ($rows as $row) {
                $lines->push(array_values($row));
            }
            $lines->push(array_values($total))->push([''])->push(['Unit', 'Jenis biaya', 'Penerimaan']);
            foreach ($types as $row) {
                $lines->push(array_values($row));
            }
            $lines->push([''])->push([$month ? 'Hari' : 'Bulan', 'Penerimaan', 'Gaji bersih']);
            foreach ($axis as $i => $tick) {
                $lines->push([$tick, $in[$i], $out[$i]]);
            }

            return Reports::xlsx($filename, $lines, false);
        }
        $rp = fn ($amount) => 'Rp '.number_format($amount, 0, ',', '.');
        $data = compact('directory', 'u', 'rows', 'types', 'units', 'year', 'month', 'period', 'scope', 'selected', 'today', 'desc', 'rp', 'axis', 'in', 'out', 'total');
        if ($r->export === 'pdf') {
            return Reports::pdf($filename, view('yayasan.print', $data)->render(), true);
        }

        $tab = $r->input('halaman', 'ringkasan');
        $navigation = self::navigation($u);
        abort_unless(is_string($tab) && isset($navigation[$tab]), 404);
        $ids = $units->keys()->all();
        $detail = collect();
        $labels = [];
        $pager = null;
        $info = $scope.' · '.$period;
        if ($tab === 'unit') {
            $info = 'Kondisi operasional per '.$today;
            $labels = ['Unit', 'Peserta aktif', 'Transfer menunggu', 'Gaji belum selesai'];
            foreach ($units as $id => $unit) {
                $q = fn ($table) => DB::table($table)->where('unit_id', $id);
                $detail[] = [$unit, $q('mahasiswa')->where('status', 'Aktif')->count(), $q('pembayaran')->where('metode', 'Transfer')->where('status', 'Menunggu')->count(), $q('penggajian')->whereNotIn('status', ['Dibayar', 'Dibatalkan'])->count()];
            }
        }
        if ($tab === 'piutang') {
            $labels = ['Unit', 'Belum lewat tempo', '1–30 hari', '31–60 hari', '61–90 hari', '> 90 hari', 'Total menunggak'];
            $info = 'Saldo seluruh periode per '.$today.' · Umur dihitung dari jatuh tempo cicilan.';
            foreach ($units as $id => $unit) {
                $buckets = [0, 0, 0, 0, 0];
                foreach (DB::table('cicilan')->where('unit_id', $id)->whereColumn('nominal', '>', 'dibayar')->selectRaw('tempo, sum(nominal - dibayar) as sisa')->groupBy('tempo')->get() as $v) {
                    $age = Carbon::parse($v->tempo)->diffInDays(today(), false);
                    $k = match (true) {
                        $age <= 0 => 0,$age <= 30 => 1,$age <= 60 => 2,$age <= 90 => 3,default => 4
                    };
                    $buckets[$k] += (int) $v->sisa;
                }
                $detail[] = [$unit, ...array_map($rp, $buckets), $rp(array_sum($buckets) - $buckets[0])];
            }
        }
        if ($tab === 'penerimaan') {
            $labels = ['Unit', 'Tanggal', 'Kuitansi', 'Metode', 'Nominal'];
            $info .= ' · Pembayaran sah';
            $pager = DB::table('pembayaran')->whereIn('unit_id', $ids)->where('status', 'Sah')->whereBetween('tanggal', $range)->orderByDesc('tanggal')->orderByDesc('id')->paginate(15, ['unit_id', 'tanggal', 'nomor', 'metode', 'nominal'])->withQueryString();
            foreach ($pager as $v) {
                $detail[] = [$units[$v->unit_id], Carbon::parse($v->tanggal)->format('d/m/Y'), $v->nomor, $v->metode, $rp($v->nominal)];
            }
        }
        if ($tab === 'gaji') {
            $labels = ['Unit', 'Periode gaji', 'Dibayar', 'Gaji kotor', 'Potongan', 'Gaji bersih'];
            $info .= ' · Berdasarkan tanggal pembayaran';
            $pager = DB::table('penggajian')->whereIn('unit_id', $ids)->where('status', 'Dibayar')->whereBetween('tanggal', $range)->orderByDesc('tanggal')->orderByDesc('id')->paginate(15, ['unit_id', 'bulan', 'tanggal', 'bruto', 'potongan', 'neto'])->withQueryString();
            foreach ($pager as $v) {
                $detail[] = [$units[$v->unit_id], $v->bulan, Carbon::parse($v->tanggal)->format('d/m/Y'), $rp($v->bruto), $rp($v->potongan), $rp($v->neto)];
            }
        }
        if ($tab === 'akun') {
            $labels = ['Unit', 'Peran', 'Nama', 'Email', 'Status'];
            $info = 'Akun pengguna Fintraya';
            $pager = DB::table('users')->whereIn('role', array_keys(Unit::ROLES))->where(function ($q) use ($ids, $selected) {
                $q->whereIn('unit_id', $ids);
                if (! $selected) {
                    $q->orWhereNull('unit_id');
                }
            })->orderByDesc('id')->paginate(15, ['name', 'email', 'unit_id', 'aktif', 'role'])->withQueryString();
            foreach ($pager as $v) {
                $detail[] = [$directory[$v->unit_id] ?? 'Yayasan', Unit::ROLES[$v->role], $v->name, $v->email, $v->aktif === 'Ya' ? 'Aktif' : 'Nonaktif'];
            }
        }
        $data += compact('navigation', 'tab', 'info', 'labels', 'detail', 'pager');

        return view('yayasan.dashboard',$data);
    }
}
