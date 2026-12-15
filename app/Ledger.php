<?php

namespace App;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class Ledger
{
    public static function check($ok, $message)
    {
        if (! $ok) {
            throw ValidationException::withMessages(['transaksi' => $message]);
        }
    }

    public static function requireAdmin()
    {
        abort_unless(auth()->user()->role === 'admin' && Unit::id() > 0, 403);
    }

    public static function lock($table, $id)
    {
        $v = Unit::table($table)->lockForUpdate()->find($id);
        abort_unless($v, 404);

        return $v;
    }

    public static function insert($t, $data)
    {
        return Unit::table($t)->insertGetId(['unit_id' => Unit::id()] + $data + ['created_at' => now(), 'updated_at' => now()]);
    }

    public static function update($t, $id, $data)
    {
        Unit::table($t)->where('id', $id)->update(['unit_id' => Unit::id()] + $data + ['updated_at' => now()]);
    }

    public static function open($month = null)
    {
        self::check(! Unit::table('tutup')->where('bulan', '>=', $month ?? now()->format('Y-m'))->lockForUpdate()->exists(), 'Periode sudah ditutup.');
    }

    public static function publish($id)
    {
        return DB::transaction(function () use ($id) {
            $j = self::lock('jadwal', $id);
            self::check($j->status === 'Terjadwal' && $j->terbit <= today()->toDateString(), 'Jadwal belum tiba atau sudah diproses.');
            self::open();
            $freq = Unit::table('jenis')->find($j->jenis_id)->frekuensi;
            $cycle = match ($freq) {
                'Sekali' => 'Sekali','Bulanan' => $j->bulan,default => 'Semester-'.$j->periode_id
            };
            self::check((bool) $cycle, 'Bulan wajib untuk tagihan bulanan.');
            $rates = Unit::table('tarif')->where('jenis_id', $j->jenis_id)->get();
            $n = 0;
            $students = Unit::table('mahasiswa')->where('status', 'Aktif');
            foreach (['prodi_id', 'angkatan'] as $k) {
                if ($j->$k) {
                    $students->where($k, $j->$k);
                }
            }
            foreach ($students->lazyById() as $m) {
                $key = ['mahasiswa_id' => $m->id, 'jenis_id' => $j->jenis_id, 'siklus' => $cycle];
                if (Unit::table('tagihan')->where($key)->exists()) {
                    continue;
                }
                $matches = [];
                foreach ($rates as $r) {
                    $rank = 0;
                    foreach (['prodi_id' => 4, 'angkatan' => 2, 'jalur' => 1] as $k => $weight) {
                        if ($r->$k === null) {
                            continue;
                        }
                        if (strtolower($r->$k) != strtolower($m->$k)) {
                            continue 2;
                        }
                        $rank += $weight;
                    }
                    $matches[$rank][] = $r->nominal;
                }
                krsort($matches);
                $best = reset($matches);
                self::check($best && count($best) === 1, "Tarif tidak ditemukan atau ganda untuk NIM $m->nim.");
                $base = $best[0];
                $cut = 0;
                foreach (Unit::table('beasiswa')->where(['periode_id' => $j->periode_id, 'mahasiswa_id' => $m->id, 'jenis_id' => $j->jenis_id])->get() as $b) {
                    $cut += $b->nominal + intdiv($base * $b->persen, 100);
                }
                $cut = min($base, $cut);
                $due = $base - $cut;
                $bill = self::insert('tagihan', $key + ['jadwal_id' => $id, 'periode_id' => $j->periode_id, 'nominal' => $base, 'potongan' => $cut, 'denda' => 0, 'dibayar' => 0, 'sisa' => $due, 'tempo' => $j->tempo, 'status' => $due ? 'Terbit' : 'Lunas']);
                for ($i = 0; $i < $j->cicilan; $i++) {
                    self::insert('cicilan', ['tagihan_id' => $bill, 'urutan' => $i + 1, 'tempo' => Carbon::parse($j->tempo)->addMonthsNoOverflow($i)->toDateString(), 'nominal' => intdiv($due, $j->cicilan) + (int) ($i < $due % $j->cicilan), 'dibayar' => 0]);
                }$n++;
            }
            self::update('jadwal', $id, ['status' => 'Terbit']);
            Catalog::log('Terbit', 'jadwal#'.$id, ['jumlah' => $n]);

            return $n;
        });
    }

    // Distribusikan pembayaran dari cicilan paling awal.
    public static function adjust($bill, $payment = 0, $discount = 0, $fine = 0)
    {
        $left = $bill->sisa - $payment - $discount + $fine;
        $paid = $bill->dibayar + $payment;
        self::check($left >= 0 && $paid >= 0, 'Nilai melebihi saldo tagihan.');
        $parts = Unit::table('cicilan')->where('tagihan_id', $bill->id)->orderBy('urutan')->get();
        $remaining = $discount;
        foreach ($parts->reverse() as $part) {
            $take = min($part->nominal - $part->dibayar, $remaining);
            $part->nominal -= $take;
            $remaining -= $take;
        }
        $unallocated = $paid;
        $next = null;
        foreach ($parts as $part) {
            if ($fine && $part->nominal > $part->dibayar) {
                $part->nominal += $fine;
                $fine = 0;
            }
            $used = min($unallocated, $part->nominal);
            $unallocated -= $used;
            if ($used < $part->nominal) {
                $next ??= $part->tempo;
            }
            self::update('cicilan', $part->id, ['nominal' => $part->nominal, 'dibayar' => $used]);
        }
        self::update('tagihan', $bill->id, ['dibayar' => $paid, 'sisa' => $left, 'potongan' => $bill->potongan + $discount, 'denda' => $parts->sum('nominal') - $bill->nominal + $bill->potongan + $discount, 'tempo' => $next ?? $bill->tempo, 'status' => $left ? ($paid ? 'Sebagian' : 'Terbit') : 'Lunas']);
    }

    public static function fines()
    {
        foreach (Unit::table('tagihan')->where('sisa', '>', 0)->where('tempo', '<', today()->toDateString())->lazyById() as $row) {
            DB::transaction(function () use ($row) {
                $b = self::lock('tagihan', $row->id);
                $j = Unit::table('jadwal')->find($b->jadwal_id);
                if (! $b->sisa || ! $j->batas_denda) {
                    return;
                }
                $start = Carbon::parse($b->tempo)->addDays($j->toleransi);
                $last = Unit::table('audit')->where(['aksi' => 'Denda', 'objek' => 'tagihan#'.$b->id])->latest('id')->value('created_at');
                if ($last) {
                    $start = $start->max(Carbon::parse($last)->startOfDay());
                }
                $days = (int) $start->diffInDays(today(), false);
                if ($days <= 0) {
                    return;
                }
                $once = $last ? 0 : ((int) $j->denda_tetap + intdiv(($b->nominal - $b->potongan) * (int) $j->denda_persen, 100));
                $fee = min($j->batas_denda - $b->denda, $once + $j->denda_harian * $days);
                if ($fee > 0) {
                    self::open();
                    self::adjust($b, 0, 0, $fee);
                    Catalog::log('Denda', 'tagihan#'.$b->id, ['nilai' => $fee]);
                }
            });
        }
    }

    public static function pay($data, $file = null)
    {
        $cash = $file === null;
        $parent = in_array(auth()->user()->role, Unit::PERSONAL, true);
        if (! $parent || $cash) {
            Unit::operator();
        }
        self::open();
        if (! $cash) {
            self::check(Unit::table('rekening')->where('id', $data['rekening_id'])->exists(), 'Rekening di luar unit.');
        }
        $alloc = array_filter($data['nilai']);
        ksort($alloc);
        self::check(count($alloc) > 0, 'Isi nominal pembayaran.');
        $sum = array_sum($alloc);
        $student = null;
        foreach ($alloc as $id => $value) {
            self::check(is_numeric($id) && (string) (int) $id === (string) $id, 'ID tagihan tidak valid.');
            $b = ($parent ? Unit::table('tagihan')->whereIn('mahasiswa_id', Unit::children()) : Unit::table('tagihan'))->lockForUpdate()->find($id);
            if ($parent) {
                abort_unless($b, 403);
                self::check(! Unit::table('alokasi')->where('tagihan_id', $id)->whereIn('pembayaran_id', Unit::table('pembayaran')->where('status', 'Menunggu')->select('id'))->lockForUpdate()->exists(), 'Bukti sebelumnya masih diperiksa.');
            }
            self::check($b && $value > 0 && $value <= $b->sisa && (! $student || $student == $b->mahasiswa_id), 'Periksa saldo dan pilih satu mahasiswa.');
            $student = $b->mahasiswa_id;
        }
        if ($cash) {
            $session = Unit::table('kas')->where(['kasir_id' => auth()->id(), 'status' => 'Buka'])->lockForUpdate()->first();
            self::check($session && $data['diterima'] >= $sum, 'Buka sesi kas dan periksa uang diterima.');
        }
        $id = self::insert('pembayaran', ['nomor' => 'KW-'.now()->format('ymd').'-'.strtoupper(Str::random(10)), 'mahasiswa_id' => $student, 'metode' => $cash ? 'Tunai' : 'Transfer', 'referensi' => $cash ? 'Loket' : $data['referensi'], 'rekening_id' => $cash ? null : $data['rekening_id'], 'nominal' => $sum, 'diterima' => $cash ? $data['diterima'] : $sum, 'kembali' => $cash ? $data['diterima'] - $sum : 0, 'status' => 'Menunggu', 'petugas_id' => auth()->id(), 'kas_id' => $session->id ?? null, 'bukti' => $file, 'token' => Str::random(48), 'request_key' => $data['request_key']]);
        foreach ($alloc as $bill => $v) {
            self::insert('alokasi', ['pembayaran_id' => $id, 'tagihan_id' => $bill, 'nominal' => $v]);
        }
        if ($cash) {
            self::confirm($id, true);
        }
        Catalog::log('Input', 'pembayaran#'.$id, ['nominal' => $sum]);

        return $id;
    }

    public static function confirm($id, $cash = false)
    {
        self::open();
        $p = self::lock('pembayaran', $id);
        self::check($p->status === 'Menunggu' && $cash === ($p->metode === 'Tunai'), 'Transaksi telah diproses.');
        if (! $cash) {
            self::requireAdmin();
            $m = Unit::table('mutasi')->where(['referensi' => $p->referensi, 'rekening_id' => $p->rekening_id, 'nominal' => $p->nominal])->whereNull('pembayaran_id')->lockForUpdate()->first();
            self::check($m, 'Mutasi belum cocok. Catat rekening, referensi dan nominal dari bank terlebih dahulu.');
            self::update('mutasi', $m->id, ['pembayaran_id' => $id]);
        } else {
            Unit::table('kas')->where('id', $p->kas_id)->increment('penerimaan', $p->nominal);
        }
        foreach (Unit::table('alokasi')->where('pembayaran_id', $id)->orderBy('tagihan_id')->get() as $a) {
            self::adjust(self::lock('tagihan', $a->tagihan_id), $a->nominal);
        }
        self::update('pembayaran', $id, ['status' => 'Sah', 'tanggal' => today()->toDateString(), 'pemeriksa_id' => auth()->id()]);
        Catalog::log('Validasi', 'pembayaran#'.$id);
    }

    public static function decide($table, $id, $yes, $note)
    {
        self::open();
        $v = self::lock($table, $id);
        self::check($v->status === 'Menunggu', 'Sudah diproses.');
        if ($table === 'pembayaran') {
            self::requireAdmin();
            if ($yes) {
                return self::confirm($id);
            }
            self::update($table, $id, ['status' => 'Ditolak', 'catatan' => $note, 'pemeriksa_id' => auth()->id()]);
        } else {
            self::requireAdmin();
            self::check($v->pembuat_id !== auth()->id(), 'Pemeriksa harus berbeda.');
            if ($yes && $table === 'keringanan') {
                self::adjust(self::lock('tagihan', $v->tagihan_id), 0, $v->nominal);
            }
            if ($yes && $table === 'koreksi') {
                $p = self::lock('pembayaran', $v->pembayaran_id);
                self::check($p->status === 'Sah', 'Pembayaran sudah dikoreksi.');
                self::open(substr($p->tanggal, 0, 7));
                foreach (Unit::table('alokasi')->where('pembayaran_id', $p->id)->orderBy('tagihan_id')->get() as $a) {
                    self::adjust(self::lock('tagihan', $a->tagihan_id), -$a->nominal);
                }
                if ($p->kas_id) {
                    $kas = self::lock('kas', $p->kas_id);
                    if ($kas->status === 'Buka') {
                        Unit::table('kas')->where('id', $kas->id)->decrement('penerimaan', $p->nominal);
                    }
                }
                self::update('pembayaran', $p->id, ['status' => $v->jenis]);
            }
            self::update($table, $id, ['status' => $yes ? 'Disetujui' : 'Ditolak', 'pemeriksa_id' => auth()->id()] + ($table === 'keringanan' ? ['catatan' => $note] : []));
        }
        Catalog::log($yes ? 'Setujui' : 'Tolak', "$table#$id", ['catatan' => $note]);
    }
}
