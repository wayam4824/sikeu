<?php

namespace App;

use Carbon\Carbon;

class Payroll extends Ledger
{
    public static function generate($month)
    {
        self::requireAdmin();
        self::open($month);
        self::lock('kampus', Unit::table('kampus')->value('id'));
        self::check(! Unit::table('penggajian')->where('bulan', $month)->where('status', '!=', 'Dibatalkan')->exists(), 'Periode sudah dibuat.');
        $start = Carbon::parse($month.'-01');
        $end = $start->copy()->endOfMonth()->startOfDay();
        $bruto = $potongan = 0;
        $id = self::insert('penggajian', ['bulan' => $month, 'status' => 'Draft', 'bruto' => 0, 'potongan' => 0, 'neto' => 0, 'pembuat_id' => auth()->id()]);
        foreach (Unit::table('pegawai')->where('masuk', '<=', $end->toDateString())->where(fn ($q) => $q->whereNull('keluar')->orWhere('keluar', '>=', $start->toDateString()))->get() as $e) {
            $days = 1 + $start->copy()->max($e->masuk)->diffInDays($end->copy()->min($e->keluar ?? $end), false);
            $base = $e->gaji_pokok ?: Unit::table('skala')->where(['jabatan' => $e->jabatan, 'golongan' => $e->golongan, 'kategori' => $e->kategori])->value('gaji_pokok');
            self::check($base > 0, "Isi gaji pokok atau skala untuk $e->nama.");
            $gross = (int) round($base * $days / $start->daysInMonth);
            $cut = 0;
            $lines = [["Gaji pokok ($days hari)", 'Pokok', $gross]];
            $attendance = Unit::table('absensi')->where(['pegawai_id' => $e->id, 'bulan' => $month])->first();
            foreach (Unit::table('komponen')->where('pegawai_id', $e->id)->where(fn ($q) => $q->whereNull('bulan')->orWhere('bulan', $month))->get() as $c) {
                $qty = match ($c->basis) {
                    'Tetap' => 1,'Volume' => $c->volume,default => $attendance->{strtolower($c->basis)} ?? null
                };
                self::check($qty !== null, "Absensi $e->nama belum diisi.");
                $value = $c->tarif * $qty;
                $negative = in_array($c->jenis, ['Potongan', 'Pajak', 'BPJS', 'Pinjaman']);
                if ($negative) {
                    $cut += $value;
                } else {
                    $gross += $value;
                }
                $lines[] = ["$c->nama × $qty", $c->jenis, $negative ? -$value : $value];
            }
            self::check($gross >= $cut, "Potongan $e->nama melebihi pendapatan.");
            self::insert('slip', ['penggajian_id' => $id, 'pegawai_id' => $e->id, 'bulan' => $month, 'nama' => $e->nama, 'unit' => $e->unit, 'jabatan' => $e->jabatan, 'kategori' => $e->kategori, 'bruto' => $gross, 'potongan' => $cut, 'neto' => $gross - $cut, 'rincian' => json_encode($lines), 'status' => 'Draft']);
            $bruto += $gross;
            $potongan += $cut;
        }
        self::check($bruto > 0, 'Tidak ada pendapatan pada periode ini.');
        self::update('penggajian', $id, ['bruto' => $bruto, 'potongan' => $potongan, 'neto' => $bruto - $potongan]);
        Catalog::log('Hitung gaji', "penggajian#$id");
    }

    public static function step($id, $action, $note, $date)
    {
        $p = self::lock('penggajian', $id);
        self::open($p->bulan);
        [$from,$to,$key] = match ($action) {
            'Ajukan'=>['Draft','Diajukan',null],
            'Validasi'=>['Diajukan','Menunggu','pemeriksa_id'],
            'Setujui'=>['Menunggu','Disetujui','penyetuju_id'],
            'Bayar'=>['Disetujui','Dibayar',null],
            'Batalkan'=>[$p->status,'Dibatalkan',null],
            default=>abort(422)
        };
        self::requireAdmin();
        self::check($p->status === $from && ! in_array($from, ['Dibayar', 'Dibatalkan']), 'Tahap tidak sesuai.');
        $d = ['status' => $to];
        if ($key) {
            self::check(! in_array(auth()->id(), [$p->pembuat_id, $p->pemeriksa_id]), 'Gunakan pemeriksa yang berbeda.');
            $d[$key] = auth()->id();
        }
        if ($action === 'Bayar') {
            self::check($note && $date, 'Isi referensi dan tanggal transfer.');
            self::open(substr($date, 0, 7));
            $d += ['tanggal' => $date, 'referensi' => $note];
        }
        if ($action === 'Batalkan') {
            self::check((bool) $note, 'Isi alasan pembatalan.');
            $d['catatan'] = $note;
        }
        self::update('penggajian', $id, $d);
        Unit::table('slip')->where('penggajian_id', $id)->update(['status' => $to]);
        Catalog::log($action, "penggajian#$id", $d);
    }
}
