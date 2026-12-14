<?php

namespace App;

use App\Ledger as L;
use Illuminate\Support\Str;

final class SchoolImport
{
    public static function save($plan, $year, $day, $hash)
    {
        L::requireAdmin();
        abort_unless(Unit::id() === 3, 403);
        $start = "$year-07-01";
        $end = ($year + 1).'-06-30';
        L::open("$year-07");
        L::open();
        $periodName = "SD $year/".($year + 1);
        $period = Unit::table('periode')->where(['nama' => $periodName, 'mulai' => $start, 'selesai' => $end])->value('id') ?? L::insert('periode', ['nama' => $periodName, 'tahun' => "$year/".($year + 1), 'semester' => 'Ganjil', 'mulai' => $start, 'selesai' => $end]);
        $types = [];
        $schedules = [];
        $classes = [];
        foreach (SchoolBook::FEES as $i => $fee) {
            $types[$i] = Unit::table('jenis')->whereRaw('UPPER(nama) = ?', [strtoupper($fee)])->value('id') ?? L::insert('jenis', ['nama' => $fee, 'frekuensi' => 'Semester']);
        }
        $count = 0;
        $paymentCount = 0;
        $parts = [];
        $alloc = [];
        $stamp = ['unit_id' => 3, 'created_at' => now(), 'updated_at' => now()];
        foreach ($plan as $s) {
            $id = $s['existing'];
            if (! $id) {
                $label = $s['class'];
                $classes[$label] ??= Unit::table('prodi')->whereIn('nama', [$label, 'Kelas '.$label])->value('id') ?? L::insert('prodi', ['nama' => 'Kelas '.$label, 'fakultas' => 'SD']);
                $id = L::insert('mahasiswa', ['nim' => $s['id'], 'nama' => $s['name'], 'prodi_id' => $classes[$label], 'angkatan' => $s['entry'], 'semester' => 1, 'jalur' => 'Impor SD', 'status' => 'Aktif']);
            }
            $bills = [];
            foreach (['old', 'budget'] as $key) {
                foreach ($s[$key] as $i => $value) {
                    if (! $value) {
                        continue;
                    }
                    $old = $key === 'old';
                    $num = $i === 1 && ! $old ? 12 : 1;
                    $due = $old ? "$year-06-30" : sprintf('%04d-07-%02d', $year, $day);
                    $cycle = $old ? "Saldo awal $year" : "TA $year/".($year + 1);
                    $schedule = $schedules[$key][$i] ??= L::insert('jadwal', ['periode_id' => $period, 'jenis_id' => $types[$i], 'terbit' => $start, 'tempo' => $due, 'cicilan' => $num, 'denda_harian' => 0, 'batas_denda' => 0, 'toleransi' => 0, 'status' => 'Terbit']);
                    $paid = min($value, max(0, $s['paid'][$i] - ($old ? 0 : $s['old'][$i])));
                    $dates = [];
                    $rest = $paid;
                    for ($j = 0; $j < $num; $j++) {
                        $amount = intdiv($value, $num) + (int) ($j < $value % $num);
                        $applied = min($amount, $rest);
                        $rest -= $applied;
                        $dates[] = ['urutan' => $j + 1, 'tempo' => date('Y-m-d', strtotime("$due +$j month")), 'nominal' => $amount, 'dibayar' => $applied];
                    }
                    $bill = L::insert('tagihan', ['mahasiswa_id' => $id, 'jadwal_id' => $schedule, 'jenis_id' => $types[$i], 'periode_id' => $period, 'siklus' => $cycle, 'nominal' => $value, 'potongan' => 0, 'denda' => 0, 'dibayar' => $paid, 'sisa' => $value - $paid, 'tempo' => collect($dates)->first(fn ($x) => $x['nominal'] > $x['dibayar'])['tempo'] ?? $due, 'status' => $paid === $value ? 'Lunas' : ($paid ? 'Sebagian' : 'Terbit')]);
                    foreach ($dates as $date) {
                        $parts[] = $stamp + ['tagihan_id' => $bill] + $date;
                    }
                    $bills[$i][$bill] = $value;
                    $count++;
                }
            }
            usort($s['history'], fn ($a, $b) => strcmp($a[0], $b[0]));
            foreach ($s['history'] as [$date,$values,$row,$note]) {
                $total = array_sum($values);
                $pid = L::insert('pembayaran', ['nomor' => 'XL-'.strtoupper(Str::random(14)), 'mahasiswa_id' => $id, 'metode' => 'Arsip Excel', 'referensi' => $row, 'tanggal' => $date, 'nominal' => $total, 'diterima' => $total, 'kembali' => 0, 'status' => 'Sah', 'petugas_id' => auth()->id(), 'pemeriksa_id' => auth()->id(), 'token' => Str::random(48), 'request_key' => hash('sha256', $hash.'|'.$row), 'catatan' => $note]);
                $paymentCount++;
                foreach ($values as $i => $amount) {
                    if (! $amount) {
                        continue;
                    }
                    foreach ($bills[$i] as $bill => $left) {
                        $take = min($left, $amount);
                        if ($take) {
                            $alloc[] = $stamp + ['pembayaran_id' => $pid, 'tagihan_id' => $bill, 'nominal' => $take];
                        }
                        $amount -= $take;
                        $bills[$i][$bill] -= $take;
                    }
                    L::check(! $amount, 'Alokasi tidak seimbang.');
                }
            }
        }
        foreach (['cicilan' => $parts, 'alokasi' => $alloc] as $table => $list) {
            foreach (array_chunk($list, 100) as $batch) {
                Unit::table($table)->insert($batch);
            }
        }
        Catalog::log('Impor SD', $periodName, ['sha256' => $hash, 'siswa' => count($plan), 'tagihan' => $count, 'arsip' => $paymentCount]);

        return count($plan)." siswa diproses, $count tagihan dan $paymentCount pembayaran arsip dicatat.";
    }
}
