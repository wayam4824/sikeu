<?php

namespace App;

class Catalog
{
    const ROLES = 'admin';

    // Judul, penulis, pembaca tambahan, definisi kolom. Tanda '?' untuk nilai opsional.
    const TABLES = [
        'users' => ['Akun', 'admin', 'admin', 'name email:email role:admin aktif:Ya,Tidak password:password'],
        'kampus' => ['Profil kampus', 'admin', 'admin', 'nama alamat telepon'],
        'prodi' => ['Program studi', 'admin', 'admin', 'nama fakultas'],
        'periode' => ['Periode akademik', 'admin', 'admin', 'nama tahun semester:Ganjil,Genap,Pendek mulai:date selesai:date'],
        'mahasiswa' => ['Mahasiswa', 'admin', 'admin', 'nim nama prodi_id:@prodi angkatan:year semester:int jalur status:Aktif,Cuti,Lulus,Keluar telepon:?text'],
        'rekening' => ['Rekening kampus', 'admin', 'admin', 'bank nomor pemilik'],
        'jenis' => ['Jenis biaya', 'admin', 'admin', 'nama frekuensi:Sekali,Bulanan,Semester'],
        'tarif' => ['Tarif pendidikan', 'admin', 'admin', 'jenis_id:@jenis prodi_id:?@prodi angkatan:?year jalur:?text nominal:positive'],
        'beasiswa' => ['Beasiswa & diskon', 'admin', 'admin', 'nama mahasiswa_id:@mahasiswa jenis_id:@jenis periode_id:@periode persen:percent nominal:money'],
        'jadwal' => ['Penerbitan tagihan', 'admin', 'admin', 'periode_id:@periode jenis_id:@jenis bulan:?month prodi_id:?@prodi angkatan:?year terbit:date tempo:date cicilan:count denda_tetap:?money denda_persen:?percent denda_harian:money batas_denda:money toleransi:int status:!text'],
        'tagihan' => ['Tagihan', '', 'admin', 'mahasiswa_id:@mahasiswa jadwal_id:@jadwal jenis_id:@jenis periode_id:@periode siklus nominal:money potongan:money denda:money dibayar:money sisa:money tempo:date status'],
        'cicilan' => ['Jadwal cicilan', '', 'admin', 'tagihan_id:@tagihan urutan:int tempo:date nominal:money dibayar:money'],
        'keringanan' => ['Keringanan', 'admin', 'admin', 'tagihan_id:@tagihan nominal:positive alasan status:!text pembuat_id:!@users pemeriksa_id:!?@users catatan:!?text'],
        'kas' => ['Sesi kasir', '', 'admin', 'kasir_id:@users modal:money penerimaan:money aktual:?money selisih:?signed status'],
        'pembayaran' => ['Pembayaran', '', 'admin', 'nomor mahasiswa_id:@mahasiswa metode referensi rekening_id:?@rekening nominal:money diterima:money kembali:money status petugas_id:@users pemeriksa_id:?@users kas_id:?@kas tanggal:?date catatan:?text bukti:?text token request_key'],
        'alokasi' => ['Alokasi pembayaran', '', 'admin', 'pembayaran_id:@pembayaran tagihan_id:@tagihan nominal:money'],
        'koreksi' => ['Pembatalan & refund', 'admin', 'admin', 'pembayaran_id:@pembayaran jenis:Pembatalan,Refund alasan referensi status:!text pembuat_id:!@users pemeriksa_id:!?@users'],
        'mutasi' => ['Mutasi bank', 'admin', 'admin', 'rekening_id:@rekening tanggal:date referensi nominal:positive pembayaran_id:!?@pembayaran'],
        'skala' => ['Skala gaji', 'admin', 'admin', 'jabatan golongan kategori gaji_pokok:positive'],
        'pegawai' => ['Penerima gaji', 'admin', 'admin', 'nip nama unit jabatan golongan kategori rekening masuk:date keluar:?date gaji_pokok:money'],
        'komponen' => ['Komponen gaji', 'admin', 'admin', 'pegawai_id:@pegawai nama jenis:Tunjangan,Honor,Lembur,Insentif,Potongan,Pajak,BPJS,Pinjaman basis:Tetap,Hadir,Absen,Terlambat,Volume tarif:money volume:int bulan:?month'],
        'absensi' => ['Kehadiran untuk gaji', 'admin', 'admin', 'pegawai_id:@pegawai bulan:month hadir:int absen:int terlambat:int'],
        'penggajian' => ['Periode gaji', '', 'admin', 'bulan bruto:money potongan:money neto:money status pembuat_id:@users pemeriksa_id:?@users penyetuju_id:?@users tanggal:?date referensi:?text catatan:?text'],
        'slip' => ['Slip gaji', '', 'admin', 'penggajian_id:@penggajian pegawai_id:@pegawai bulan nama unit jabatan kategori bruto:money potongan:money neto:money rincian:json status'],
        'tutup' => ['Tutup periode', '', 'admin', 'bulan petugas_id:@users'],
        'audit' => ['Jejak aktivitas', '', 'admin', 'aktor:?text aksi objek detail:json'],
    ];

    public static function fields($t)
    {
        $a = [];
        foreach (explode(' ', self::TABLES[$t][3]) as $s) {
            [$k,$type] = array_pad(explode(':', $s), 2, 'text');
            $a[$k] = $type;
        }

        return $a;
    }

    public static function can($t, $write = false, $role = null)
    {
        $r = $role ?? auth()->user()->role;
        if ($r !== 'admin' || $t === 'wali' || ! isset(self::TABLES[$t])) {
            return false;
        }

        return ! $write || self::TABLES[$t][1] !== '';
    }

    public static function scope($t)
    {
        abort_unless(self::can($t), 403);
        $q = Unit::table($t);
        if ($t === 'users') {
            $q->where('role', 'admin');
        }

        return $q;
    }

    public static function label($t, $o)
    {
        return match ($t) {
            'mahasiswa' => "$o->nim · $o->nama",'pegawai' => "$o->nip · $o->nama",'rekening' => "$o->bank $o->nomor",
            'tagihan' => '#'.$o->id.' · '.self::ref('mahasiswa', $o->mahasiswa_id).' · '.self::ref('jenis', $o->jenis_id).' · '.$o->siklus,
            'jadwal' => '#'.$o->id.' · '.$o->tempo,
            'users' => $o->name,
            default => $o->nama ?? $o->nomor ?? $o->bulan ?? '#'.$o->id
        };
    }

    public static function ref($t, $id)
    {
        if (! $id) {
            return '—';
        }

        return once(fn () => self::label($t, Unit::table($t)->find($id)));
    }

    public static function log($action, $object, $detail = [])
    {
        Unit::table('audit')->insert(['unit_id' => Unit::id(), 'aktor' => auth()->user()?->email ?? 'scheduler', 'aksi' => $action, 'objek' => $object, 'detail' => json_encode($detail, JSON_UNESCAPED_UNICODE), 'created_at' => now(), 'updated_at' => now()]);
    }
}
