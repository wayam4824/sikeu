@php
$groups = [
    'Akademik' => ['mahasiswa', 'prodi', 'periode'],
    'Penagihan' => ['tagihan', 'cicilan', 'keringanan', 'jadwal', 'jenis', 'tarif', 'beasiswa'],
    'Transaksi' => ['pembayaran', 'mutasi', 'rekening', 'kas', 'alokasi', 'koreksi', 'tutup'],
    'SDM & gaji' => ['penggajian', 'slip', 'pegawai', 'skala', 'absensi', 'komponen'],
    'Laporan' => ['harian', 'mingguan', 'bulanan', 'tahunan', 'penerimaan-biaya', 'piutang', 'gaji', 'honor'],
    'Sistem' => ['kampus', 'users', 'audit'],
];
@endphp

@include('shared.sidebar')
