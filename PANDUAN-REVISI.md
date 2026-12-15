# Panduan Excel SD

Baca README.md untuk pembaruan dan akses. Buka Pencatatan → Rekap & impor Excel SD. Gunakan ekstensi PHP Zip dan SimpleXML serta batas unggah 12 MB dan post_max_size 16 MB.

## Memahami formulir penerimaan SD

Anggaran adalah nominal tagihan untuk satu tahun ajaran. Realisasi adalah jumlah pembayaran sah. Sisa = saldo awal + anggaran setelah potongan dan denda − realisasi. Lewat tempo hanya menghitung bagian yang sudah melewati jatuh tempo. Nama lama di lembar rekap tidak dipakai untuk menentukan tahun. Pilih 2026 untuk Juli 2026 hingga Juni 2027.

| Lembar | Data yang digunakan |
| --- | --- |
| database SISWA | A NIS, B nama, D kelas, F–J anggaran uang gedung, SPP, sarpras, seragam dan ekstrakurikuler. Baris judul berulang diabaikan. |
| TUNGGAKAN TH LALU | B nama, D–H saldo per biaya. Tambahkan NIS di J untuk verifikasi. |
| JANUARI sampai DESEMBER | Mulai baris 5. B tanggal Excel, C NIS, D nama, F–J pembayaran per biaya, K keterangan. Tanggal transaksi menentukan bulan laporan. |
| REKAP, RESUME, TUNGGAKAN dan rincian | Dihitung kembali dari data operasional. Tidak diimpor sebagai transaksi tambahan. |

## Impor awal

1. Mulai dari contoh-impor/Penerimaan-SD.xlsx di lingkungan uji. Buka Penerimaan SD → Impor Excel. Pilih 2026 dan sertakan pembayaran. Contoh dua siswa menghasilkan anggaran Rp4.540.000, saldo awal Rp100.000, pembayaran Rp350.000 dan sisa Rp4.290.000.
2. Kerjakan salinan Excel asli. Pastikan NIS berupa teks, nominal rupiah bulat, tanggal bertipe tanggal Excel, dan rumus tersimpan dengan nilai terkini. Aplikasi membaca nilai tersimpan tanpa menjalankan makro. Jangan mengubah urutan lima komponen. Jika ingin memasukkan tahun angkatan siswa baru, beri L1 judul ANGKATAN dan isi tahun tiap siswa di L. Bila L sudah terpakai, gunakan templat contoh atau perbarui angkatan di sumber data sebelum impor. Nilai awal mengikuti tahun yang dipilih, semester 1. Verifikasi pula kode sementara seperti MB sebelum penerbitan.
3. Untuk tunggakan lama, tambahkan NIS yang sudah diverifikasi di J pada baris terkait. Nama yang sama hanya menjadi petunjuk. Periksa juga siswa yang sudah pindah kelas dan penulisan nama yang berbeda. Tunggakan tanpa pasangan tidak dimasukkan. Bila nama siswa cocok tetapi NIS tunggakan lama belum jelas, seluruh impor siswa itu ditahan.
4. Pilih tahun mulai dan tanggal jatuh tempo 1–28. SPP tahunan dibagi 12 cicilan. Biaya lainnya jatuh tempo sekali pada bulan Juli. Saldo awal jatuh tempo pada 30 Juni sebelum tahun ajaran. Pembayaran menutup saldo lama per komponen lebih dulu. Pastikan aturan ini sesuai kebijakan sekolah.
5. Pilih Periksa berkas. NIS ganda, identitas berbeda, kelas kosong, tanggal di luar periode atau setelah hari ini, kelebihan pembayaran dan potensi tagihan ganda perlu diperiksa. Bandingkan nilai per siswa dan totalnya. Bila ada selisih, batalkan, koreksi salinan Excel dan ulangi pratinjau. Riwayat memakai seluruh 12 lembar bulan. Transaksi nol diabaikan. Cocokkan juga kemungkinan baris pembayaran berulang secara manual karena tidak ada ID transaksi bank di buku kerja.
6. Hanya setelah pemeriksaan, pilih ulang berkas yang sama, centang persetujuan dan simpan. Hanya siswa siap yang diproses. Transaksi bulanan yang disetujui menjadi pembayaran Sah dengan metode Arsip Excel dan langsung masuk laporan yayasan. Gunakan opsi tanpa riwayat hanya bila memang ingin menerbitkan tagihan penuh. Hindari mengulang impor untuk menambah pembayaran. Gunakan menu Pencatatan setelah migrasi. Jangan membuat jadwal tagihan lain untuk biaya yang sama pada tahun tersebut.
7. Periksa laporan per siswa, kelas, biaya, tunggakan dan jurnal. Klik nama untuk mencatat pembayaran. Ekspor Excel atau gunakan Cetak / PDF dengan orientasi lanskap. Rekap SD mengikuti Juli–Juni dan lima komponen. Rekap yayasan mengikuti tahun kalender, seluruh jenis biaya dan filter unit. Bandingkan rentang tanggal dan komponen yang sama. Saldo historis menggunakan nilai tagihan dan status pembayaran terkini, termasuk koreksi.
8. Pada impor awal jangan melakukan transaksi bersamaan. Aplikasi menolak penerbitan pada periode yang sudah ditutup. Siswa yang sudah punya tagihan pada tahun itu akan dilewati. Untuk mengoreksi data keuangan yang telanjur masuk, ikuti prosedur koreksi bersama penanggung jawab. Jangan menghapus transaksi langsung.

