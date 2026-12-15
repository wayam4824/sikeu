# Fintraya · Penerimaan siswa

## Pengguna dan unit

Masuk dengan akun Yayasan lama untuk membuka dashboard Admin Yayasan. Periksa pemegang akun lama sebelum penerapan karena akun dengan kode yayasan kini dapat mengelola unit dan pengguna. Akun admin lama tetap menjadi Admin Unit. Akun orang tua yang sudah terhubung tetap berlaku. Tidak ada perubahan skema dari versi Penerimaan. Tabel units menyimpan kode, kampus menyimpan nama dan profil unit.

| Peran | Akses |
| --- | --- |
| Pimpinan Yayasan | Baca dan ekspor laporan semua unit |
| Admin Yayasan | Laporan gabungan, tambah unit, kelola ketujuh jenis pengguna |
| Pimpinan Unit | Baca dan ekspor laporan unit sendiri serta kuitansi |
| Admin Unit | Data siswa, biaya, rekening, pencatatan, verifikasi transfer dan laporan. Mengelola kasir, siswa serta orang tua di unit sendiri |
| Kasir Unit | Kas tunai, pencatatan pembayaran, unggah bukti, cetak kuitansi dan laporan unit. Verifikasi transfer tetap oleh Admin Unit |
| Siswa/Mahasiswa | Tagihan, pengiriman bukti transfer, riwayat dan kuitansi pribadi |
| Ortu Siswa | Akses pembayaran anak yang sudah dihubungkan di satu unit |

1. Admin Yayasan membuka Unit → Tambah unit. Gunakan kode unik 1–10 karakter dan nama lengkap. Kode YAYASAN dicadangkan. Unit baru langsung muncul di filter laporan dan pilihan pengguna.
2. Klik Buat admin pada kartu unit, isi nama, email unik dan sandi sementara minimal 12 karakter. Berikan sandi secara pribadi dan minta pengguna menggantinya dari Akun.
3. Untuk membuat akun lain, buka Pengguna → Tambah pengguna. Pilih peran dan unit. Peran pusat tidak memakai unit. Pimpinan tidak bisa mengubah data.
4. Daftarkan siswa dahulu dari Pencatatan lewat Admin Unit. Tautkan akun siswa dengan profil NIS/NIM yang benar. Satu profil hanya mempunyai satu akun siswa. Akun orang tua bisa terhubung ke beberapa anak satu unit melalui Pengguna → Kelola. Akun lintas unit membutuhkan email terpisah.
5. Gunakan Kelola untuk menonaktifkan atau mengaktifkan kembali akun lain dan mengatur ulang sandi. Pastikan unit serta peran benar sebelum menyimpan. Pemindahan unit dan perubahan peran akun lama tidak dilakukan otomatis.
6. Fitur impor khusus SD tetap menggunakan unit SD bawaan. Unit baru bisa memakai pencatatan manual dan laporan umum. Modul lain tetap dinonaktifkan.

## Pembaruan

Cadangkan aplikasi, database dan storage. Salin isi folder fintraya ke akar repo sikeu yang bersih. Pertahankan .git, .env, APP_KEY, koneksi MySQL dan volume bukti transfer. Periksa git diff dan pastikan data asli tidak ikut diunggah. Pembaruan dari Fintraya DJAGO tidak menambahkan migrasi. Jangan menjalankan migrate:fresh, demo.php atau mengimpor SQL demo pada database aktif.

    composer install --no-dev --optimize-autoloader
    php artisan optimize:clear
    php artisan migrate --force

Deploy versi yang sama pada service web dan scheduler atau jeda scheduler lama. Penerbitan otomatis dan denda terjadwal tidak dijalankan versi ini. Jangan menjalankan kampus:proses lewat cron eksternal bila tidak ingin memproses jadwal lama. Akun admin lama masih berlaku. Untuk database baru buat Admin Yayasan melalui php artisan kampus:admin email@example.org --unit=yayasan.

## Alur kerja

1. Cari siswa dari nama atau nomor induk. Hasil cepat memuat 30 nama pertama. Jika belum ada, pilih + Siswa, kemudian cari namanya. Admin SD juga dapat menggunakan Rekap & impor Excel SD. Baca PANDUAN-REVISI.md sebelum impor.
2. Pilih siswa. Periksa sisa biaya. Jika diperlukan, gunakan + Biaya siswa untuk menambah satu komponen beserta siklus dan jatuh tempo. Hindari membuat tagihan yang sudah ada dalam impor. Tagihan manual diterbitkan pada tanggal pencatatan.
3. Tunai memerlukan Buka kas tunai. Isi nominal pembayaran dan uang yang diterima. Sesudah selesai bertugas gunakan Tutup kas dan masukkan kas aktual.
4. Transfer memerlukan rekening tujuan terdaftar, nomor referensi dan bukti. Gunakan Catat mutasi bank berdasarkan laporan bank. Buka transfer yang menunggu, periksa bukti lalu verifikasi atau tolak. Hanya transaksi sah masuk laporan. Kuitansi tersedia di Penerimaan terbaru dan Laporan transaksi admin.
5. Laporan dimulai dari awal bulan sampai hari ini. Ubah tanggal, cari siswa, pilih rincian transaksi atau rekap. Untuk PDF gunakan Cetak / PDF lalu Simpan sebagai PDF. Yayasan dapat menyaring unit. Laporan umum mencakup semua komponen. Rekap khusus SD mengikuti lima biaya di Excel dan periode Juli–Juni.

## Uji lokal terpisah

Ekstrak ke folder kosong dan gunakan php demo.php lalu php artisan serve. Login demo admin.sd@demo.test atau yayasan@demo.test dengan sandi Kampus!Demo26. Jangan pasang data demo pada layanan publik. Jalankan php tests/units.php untuk uji database memori. Lihat folder preview untuk tangkapan layar contoh.
