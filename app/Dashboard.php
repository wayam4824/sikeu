<?php

namespace App;

use Illuminate\Support\Facades\DB;

final class Dashboard
{
    public static function data(bool $student): array
    {
        $rp = fn ($v) => 'Rp '.number_format($v, 0, ',', '.');
        $recent = collect();
        $billing = Catalog::can('tagihan');
        $salary = ! $billing && Catalog::can('slip');
        $axis = [];
        $trend = [];
        $breakdown = [];
        $money = true;
        if ($billing || $salary) {
            $series = Catalog::scope($billing ? 'pembayaran' : 'slip')->where('status', $billing ? 'Sah' : 'Dibayar');
            for ($i = 11; $i >= 0; $i--) {
                $day = today()->subMonthsNoOverflow($i);
                $axis[] = $day->locale('id')->translatedFormat('M Y');
                $trend[] = (int) ($billing ? (clone $series)->whereBetween('tanggal', [$day->copy()->startOfMonth()->toDateString(), $day->copy()->endOfMonth()->toDateTimeString()])->sum('nominal') : (clone $series)->where('bulan', $day->format('Y-m'))->sum('neto'));
            }
        }
        if ($billing) {
            $bill = Catalog::scope('tagihan');
            $left = (int) (clone $bill)->sum('sisa');
            $paid = (int) (clone $bill)->sum('dibayar');
            $net = $left + $paid;
            $overdue = (int) Catalog::scope('cicilan')->where('tempo', '<', today()->toDateString())->sum(DB::raw('nominal - dibayar'));
            $recent = Catalog::scope('pembayaran')->orderByDesc(DB::raw('COALESCE(tanggal, created_at)'))->orderByDesc('id')->limit(6)->get();
            $stats = [
                ['Total tagihan', $rp($net), 'wallet-minimal', $bill->count().' tagihan · semua periode', 'tagihan'],
                ['Pembayaran masuk', $rp($paid), 'arrow-down-left', $series->count().' transaksi sah', 'pembayaran'],
                ['Sisa tagihan', $rp($left), 'clock-3', (clone $bill)->where('sisa', '>', 0)->count().' tagihan belum lunas', 'cicilan']];
            $caption = $student ? 'Riwayat pembayaran' : 'Tren penerimaan';
            $breakdown = ['Terbayar' => $paid, 'Belum jatuh tempo' => max(0, $left - $overdue), 'Menunggak' => $overdue];
            $donut = 'Realisasi pembayaran';
            $middle = 'Terbayar';
        } elseif ($salary) {
            $gross = (int) (clone $series)->sum('bruto');
            $deduct = (int) (clone $series)->sum('potongan');
            $take = (int) (clone $series)->sum('neto');
            $stats = [['Total gaji bersih', $rp($take), 'wallet', 'Semua periode', 'slip'], ['Gaji bruto', $rp($gross), 'banknote', $series->count().' slip dibayar', 'slip'], ['Potongan', $rp($deduct), 'receipt-text', 'Semua periode', 'slip']];
            $caption = 'Gaji bersih';
            $donut = 'Komposisi gaji';
            $middle = 'Bersih';
            $breakdown = ['Gaji bersih' => $take, 'Potongan' => $deduct];
        } else {
            $money = false;
            $stats = [['Mahasiswa', Unit::table('mahasiswa')->count(), 'graduation-cap', 'Semua angkatan', 'mahasiswa'], ['Program studi', Unit::table('prodi')->count(), 'book-open', 'Seluruh fakultas', 'prodi'], ['Periode', Unit::table('periode')->count(), 'calendar-days', 'Periode akademik', 'periode']];
            $counts = Unit::table('mahasiswa')->selectRaw('angkatan, count(*) as jumlah')->groupBy('angkatan')->orderBy('angkatan')->pluck('jumlah', 'angkatan');
            $axis = $counts->keys()->all();
            $trend = $counts->values()->all();
            $caption = 'Mahasiswa per angkatan';
            $donut = 'Status mahasiswa';
            $middle = 'Aktif';
            foreach (['Aktif', 'Cuti', 'Lulus', 'Keluar'] as $status) {
                $breakdown[$status] = Unit::table('mahasiswa')->where('status', $status)->count();
            }
        }
        $total = array_sum($breakdown);
        $percent = $total ? round(reset($breakdown) * 100 / $total) : 0;

        $caption = Unit::text($caption);
        $donut = Unit::text($donut);
        foreach ($stats as &$card) {
            $card[0] = Unit::text($card[0]);
        }
        unset($card);

        return compact('recent', 'stats', 'caption', 'donut', 'middle', 'axis', 'trend', 'breakdown', 'percent', 'money');
    }
}
