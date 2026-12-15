@php
$groups = [
    'Master Data' => ['mahasiswa','prodi','periode','jenis','tarif','rekening','kampus'],
    'Penagihan' => ['tagihan', 'cicilan', 'keringanan', 'jadwal','beasiswa'],
    'Transaksi' => ['pembayaran', 'mutasi','kas', 'alokasi', 'koreksi', 'tutup'],
    'Penggajian' => ['penggajian', 'slip', 'pegawai', 'skala', 'absensi', 'komponen'],
    'Laporan' => ['harian', 'mingguan', 'bulanan', 'tahunan', 'penerimaan-biaya', 'piutang', 'gaji', 'honor'],
    'Sistem' => ['audit'],
];
@endphp

@include('shared.sidebar')
