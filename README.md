# Fintraya · Master Data dan Penggajian

## Pengguna dan unit

Masuk dengan akun Yayasan lama untuk membuka dashboard Admin Yayasan. Periksa pemegang akun lama sebelum penerapan karena akun dengan kode yayasan kini dapat mengelola unit dan pengguna. Akun admin lama tetap menjadi Master Data. Akun orang tua yang sudah terhubung tetap berlaku. Tidak ada perubahan skema dari versi Penerimaan. Tabel units menyimpan kode, kampus menyimpan nama dan profil unit.

| Peran | Akses |
| --- | --- |
| Pimpinan Yayasan | Baca dan ekspor laporan semua unit |
| Admin Yayasan | Laporan gabungan, tambah unit, kelola ketujuh jenis pengguna |
| Pimpinan Unit | Baca dan ekspor laporan unit sendiri serta kuitansi |
| Master Data | Data siswa, biaya, rekening, tagihan, pencatatan, verifikasi transfer, penggajian, tutup periode, audit dan laporan. Mengelola kasir, siswa serta orang tua di unit sendiri |
| Kasir Unit | Kas tunai, pencatatan pembayaran, unggah bukti, cetak kuitansi dan laporan unit. Verifikasi transfer tetap oleh Master Data |
| Siswa/Mahasiswa | Tagihan, pengiriman bukti transfer, riwayat dan kuitansi pribadi |
| Ortu Siswa | Akses pembayaran anak yang sudah dihubungkan di satu unit |

1. Admin Yayasan membuka Unit → Tambah unit. Gunakan kode unik 1–10 karakter dan nama lengkap. Kode YAYASAN dicadangkan. Unit baru langsung muncul di filter laporan dan pilihan pengguna.
2. Klik Buat akun Master Data pada kartu unit, isi nama, email unik dan sandi sementara minimal 12 karakter. Berikan sandi secara pribadi dan minta pengguna menggantinya dari Akun.
3. Untuk membuat akun lain, buka Pengguna → Tambah pengguna. Pilih peran dan unit. Peran pusat tidak memakai unit. Pimpinan tidak bisa mengubah data.
4. Daftarkan siswa dahulu dari Pencatatan lewat Master Data. Tautkan akun siswa dengan profil NIS/NIM yang benar. Satu profil hanya mempunyai satu akun siswa. Akun orang tua bisa terhubung ke beberapa anak satu unit melalui Pengguna → Kelola. Akun lintas unit membutuhkan email terpisah.
5. Gunakan Kelola untuk menonaktifkan atau mengaktifkan kembali akun lain dan mengatur ulang sandi. Pastikan unit serta peran benar sebelum menyimpan. Pemindahan unit dan perubahan peran akun lama tidak dilakukan otomatis.
6. Fitur impor khusus SD tetap menggunakan unit SD bawaan. Unit baru bisa memakai pencatatan manual dan laporan umum. 

## Pembaruan

Cadangkan aplikasi, database dan storage. Salin isi folder fintraya ke akar repo sikeu yang bersih. Pertahankan .git, .env, APP_KEY, koneksi MySQL dan volume bukti transfer. Periksa git diff dan pastikan data asli tidak ikut diunggah. Pembaruan dari Fintraya DJAGO tidak menambahkan migrasi. Jangan menjalankan migrate:fresh, demo.php atau mengimpor SQL demo pada database aktif.

    composer install --no-dev --optimize-autoloader
    php artisan optimize:clear
    php artisan migrate --force

Admin Unit lama memakai nama Master Data dengan kode internal admin dan sandi yang sama. Admin Yayasan tetap mengatur unit dinamis dan pengguna. Untuk instalasi baru buat akun Admin Yayasan dengan php artisan kampus:admin email@example.org --unit=yayasan.

## Modul dan jadwal

- Dashboard unit memuat tagihan, realisasi pembayaran dan transaksi. Dashboard yayasan menampilkan seluruh unit terdaftar. Pimpinan Unit hanya melihat ringkasan unitnya.
- Master Data berisi pengguna, siswa atau mahasiswa, kelas atau prodi, periode, jenis biaya, tarif, rekening dan profil unit.
- Penagihan mendukung jadwal, beasiswa, cicilan, keringanan dan denda. Transaksi mencakup loket, transfer, mutasi bank, alokasi, koreksi, pengembalian dan tutup periode. Gunakan Jejak aktivitas di Sistem untuk audit.
- Penerbitan tagihan dan denda terjadwal kembali aktif pada pukul 00.10 waktu aplikasi jika scheduler Laravel berjalan. Periksa jadwal lama, tarif, tagihan hasil impor dan denda sebelum menyalakan kembali scheduler. Jangan terbitkan biaya yang sudah diimpor. Gunakan satu scheduler saja. Di Railway gunakan service terpisah dari kode yang sama dengan php artisan schedule:work, variabel database dan APP_KEY yang sama. Periksa php artisan schedule:list.
- Pengingat WhatsApp tetap mati.

## Penggajian

Tidak ada menu SDM tersendiri. Buka Penggajian untuk seluruh proses gaji. Data penerima gaji dan kehadiran tetap tersedia sebagai dasar perhitungan. Riwayat pegawai tidak dihapus.

1. Admin Yayasan membuat tiga pengguna berbeda dengan peran Master Data di unit yang sama. Batasi peran ini pada petugas berwenang karena mereka dapat membuka rincian gaji.
2. Isi Penerima gaji, gaji pokok atau skala, komponen pendapatan dan potongan. Untuk komponen berbasis kehadiran, isi rekap kehadiran pada bulan yang sesuai.
3. Petugas pertama membuka Periode gaji, memilih Hitung gaji, memeriksa rincian, lalu Ajukan. Petugas kedua memilih Validasi. Petugas ketiga memilih Setujui.
4. Setelah transfer dilakukan di luar aplikasi, catat tanggal dan referensi melalui Bayar. Unduh slip PDF dari Slip gaji. Laporan gaji dan honor tersedia di Laporan. Pimpinan mendapat rekap tanpa akses ke slip individual.
5. Untuk demo lokal gunakan admin.sd@demo.test, admin2.sd@demo.test dan admin3.sd@demo.test dengan sandi Kampus!Demo26. Pilih periode baru yang belum diproses.

## Alur kerja

1. Cari siswa dari nama atau nomor induk. Hasil cepat memuat 30 nama pertama. Jika belum ada, pilih + Siswa, kemudian cari namanya. Master Data SD juga dapat menggunakan Rekap & impor Excel SD. Baca PANDUAN-REVISI.md sebelum impor.
2. Pilih siswa. Periksa sisa biaya. Jika diperlukan, gunakan + Biaya siswa untuk menambah satu komponen beserta siklus dan jatuh tempo. Hindari membuat tagihan yang sudah ada dalam impor. Tagihan manual diterbitkan pada tanggal pencatatan.
3. Tunai memerlukan Buka kas tunai. Isi nominal pembayaran dan uang yang diterima. Sesudah selesai bertugas gunakan Tutup kas dan masukkan kas aktual.
4. Transfer memerlukan rekening tujuan terdaftar, nomor referensi dan bukti. Gunakan Catat mutasi bank berdasarkan laporan bank. Buka transfer yang menunggu, periksa bukti lalu verifikasi atau tolak. Hanya transaksi sah masuk laporan. Kuitansi tersedia di Penerimaan terbaru dan Laporan transaksi admin.
5. Laporan dimulai dari awal bulan sampai hari ini. Ubah tanggal, cari siswa, pilih rincian transaksi atau rekap. Untuk PDF gunakan Cetak / PDF lalu Simpan sebagai PDF. Yayasan dapat menyaring unit. Laporan umum mencakup semua komponen. Rekap khusus SD mengikuti lima biaya di Excel dan periode Juli–Juni.

## Uji lokal terpisah

Ekstrak ke folder kosong dan gunakan php demo.php lalu php artisan serve. Login demo admin.sd@demo.test atau yayasan@demo.test dengan sandi Kampus!Demo26. Jangan pasang data demo pada layanan publik. Jalankan php tests/units.php untuk uji database memori. Lihat folder preview untuk tangkapan layar contoh.
