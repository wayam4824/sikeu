# Fintraya - Financial Information System Triatma Surya Jaya

## Portal orang tua dan penerimaan SD

Baca [PANDUAN-REVISI.md](PANDUAN-REVISI.md) untuk pembuatan akun, migrasi awal Excel dan pemeriksaan saldo.

## Pembaruan nama untuk instalasi yang sudah berjalan

Gunakan APP_NAME=Fintraya pada .env atau Variables web dan scheduler Railway. Pertahankan APP_KEY, DB_DATABASE, koneksi database, domain, volume, nama service dan repo yang sudah digunakan. Nama folder dan service dalam contoh hanya untuk instalasi baru. Tidak perlu impor SQL, seeding atau migrasi untuk mengganti nama. Setelah mengganti kode, jalankan php artisan optimize:clear di Laragon atau deploy ulang di Railway. Login kembali bila sesi berubah.

## Pembaruan dari versi lima peran

Cadangkan aplikasi dan data. Ganti kode dengan versi ini, pertahankan .env, APP_KEY, database dan berkas storage/app. Jalankan php artisan optimize:clear. Tidak ada perubahan skema dari versi lima peran. Jangan menjalankan demo.php atau migrate:fresh untuk pembaruan. Bila tampilan lama tersimpan di browser, tekan Ctrl+F5.

## Navigasi yayasan

- Ringkasan menampilkan grafik animasi. Tekan kartu untuk melihat rincian. Klik kontribusi suatu unit untuk membuka ringkasannya.
- Unit pendidikan menampilkan peserta didik dan pegawai aktif, transfer yang belum dikonfirmasi, proses gaji terbuka.
- Penerimaan menampilkan transaksi sah menurut tanggal pembayaran, unit dan metode.
- Tunggakan membagi saldo berdasarkan usia cicilan hari ini, termasuk saldo yang belum lewat tempo. Total menunggak hanya menjumlahkan cicilan yang sudah lewat tempo.
- Penggajian menampilkan rekap gaji kotor, potongan dan gaji bersih menurut tanggal pembayaran.
- Laporan menyediakan rekap, cetak, PDF dan Excel sesuai filter.
- Akun menyediakan daftar pengguna dan tombol Tambah Akun untuk lima peran.

Di ponsel, geser menu di bawah nama aplikasi untuk melihat semua halaman. Pilihan unit tetap saat berpindah halaman. Filter bulan dan tahun berlaku pada penerimaan dan pembayaran gaji. Tekan ikon mata untuk memeriksa sandi sebelum masuk. Gambar pratinjau desktop dan ponsel tersedia di folder preview.


Satu aplikasi Laravel 12 dan satu database untuk empat unit. Setiap akun operasional terikat ke satu unit dengan email unik di seluruh sistem. Admin unit mengelola orang tua dan sesama admin di unit sendiri. Yayasan memiliki tombol Tambah Akun untuk kelima peran. Gunakan email berbeda jika satu orang bertugas di dua unit. NIS/NIM dan NIP boleh sama antarunit. Sekolah menggunakan kelas dan NIS. Kolom internal prodi dan nim tetap digunakan untuk kompatibilitas impor.

Untuk transaksi keuangan, yayasan hanya membaca, mencetak dan mengunduh rekap Excel/PDF. Gunakan filter unit, tahun dan bulan. Penerimaan berdasarkan tanggal pembayaran sah, gaji bersih berdasarkan tanggal gaji dibayar. Sisa tagihan dan tunggakan adalah posisi terkini seluruh periode, termasuk saat membuka laporan tahun lalu. Tunggakan sudah termasuk dalam sisa tagihan. Laporan ini tidak mencakup seluruh pengeluaran atau neraca.

## Memperbarui instalasi lama

Cadangkan kode, database dan storage. Uji pada salinan terlebih dahulu. Gunakan seluruh kode baru, pertahankan .env beserta APP_KEY, storage/app dan database lama (termasuk file SQLite bila digunakan). Hentikan scheduler selama migrasi. Jangan gunakan demo.php, seeder demo atau migrate:fresh pada data lama.

    php artisan optimize:clear
    php artisan migrate

Dari versi sebelum multiunit, data lama masuk Kampus. Dari versi multiunit, lokasi setiap akun tetap. Admin dan yayasan aktif tetap bisa login. Peran lama lainnya tidak bisa masuk dan riwayatnya dipertahankan. Selesaikan sesi kas terbuka sebelum pembaruan. Pastikan ada admin aktif tiap unit. Bila data lama sudah bercampur antarunit, lakukan pemetaan tersendiri sebelum dipakai. Jangan mengganti unit_id satu tabel secara terpisah. Untuk kembali ke versi lama, pulihkan cadangan lengkap.

## Akun awal di luar demo

Sesudah migrasi, jalankan hanya untuk akun yang belum ada. Ganti email contoh dan masukkan sandi unik minimal 12 karakter ketika diminta.

    php artisan kampus:admin pengawas@example.org --unit=yayasan
    php artisan kampus:admin tk@example.org --unit=tk
    php artisan kampus:admin sd@example.org --unit=sd
    php artisan kampus:admin smk@example.org --unit=smk
    php artisan kampus:admin kampus@example.org --unit=kampus

Login sebagai admin masing-masing unit, lengkapi profil dan buat akun admin tambahan sesuai kebutuhan. Lengkapi rekening, kelas atau prodi, periode, tarif dan kontak sebelum menerbitkan tagihan. Aktifkan kembali scheduler setelah memeriksa jadwal.

## Demo lokal

Pakai folder baru. Akun yayasan@demo.test membuka laporan gabungan. Admin unit memakai admin.tk@demo.test, admin.sd@demo.test, admin.smk@demo.test dan admin@demo.test. Sandi demo Kampus!Demo26 untuk semua akun. Untuk penggajian terdapat admin2 dan admin3 dengan peran yang sama dalam setiap unit, misalnya admin2.tk@demo.test dan admin3.tk@demo.test. Lihat resources/views/README.md untuk peta tampilan.

## 1. Jalur cepat di Laragon

Gunakan PHP 8.3 atau 8.4 dengan mbstring, fileinfo, openssl, PDO, pdo_sqlite, pdo_mysql, dom, xml, xmlreader, xmlwriter, zip, gd dan tokenizer. Cek dengan php -v, php --ini dan php -m dari Terminal Laragon. Setelah mengganti PHP, buka terminal baru.

Ekstrak sehingga artisan ada di C:\laragon\www\fintraya. Dari Terminal Laragon dalam mode CMD jalankan

    cd /d C:\laragon\www\fintraya
    DEMO-LARAGON.bat

Atau jalankan dua perintah ini satu per satu pada hasil ekstraksi baru

    php demo.php
    php artisan serve

Buka http://127.0.0.1:8000 dan masuk sebagai yayasan@demo.test dengan sandi Kampus!Demo26. Tekan Ctrl+C untuk menghentikan server. Pada penggunaan berikutnya cukup jalankan php artisan serve. Tombol inisial di kanan atas membuka penggantian kata sandi.

Demo memakai SQLite lokal dengan data sintetis dan tidak memerlukan koneksi bank. Skrip berhenti bila sudah ada .env atau database/database.sqlite. Jika ingin beralih ke MySQL, pakai hasil ekstraksi baru agar demo tidak bercampur dengan data kampus.

## 2. Instalasi MySQL Laragon

Buat database kosong lewat HeidiSQL, phpMyAdmin atau klien MySQL.

    CREATE DATABASE fintraya CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

Di folder hasil ekstraksi baru jalankan dari CMD

    copy .env.example .env

Buka .env lalu sesuaikan nilai berikut dengan koneksi lokal.

    DB_CONNECTION=mysql
    DB_HOST=127.0.0.1
    DB_PORT=3306
    DB_DATABASE=fintraya
    DB_USERNAME=root
    DB_PASSWORD=
    APP_URL=http://127.0.0.1:8000

Isi DB_PASSWORD bila akun MySQL memiliki kata sandi. Gunakan akun database khusus pada server. Untuk PowerShell gunakan Copy-Item .env.example .env. Selanjutnya jalankan

    php artisan key:generate
    php artisan migrate --seed

Perintah migrate --seed di atas mengisi data contoh hanya untuk database lokal tanpa data operasional. Untuk instalasi bersih tanpa akun demo, gunakan php artisan migrate saja dan ikuti bagian Akun awal di luar demo. Jika memilih impor SQL, ikuti BACA-DATABASE.md dan jangan lakukan seeding ulang.

Lalu jalankan php artisan serve. Jika vendor perlu dibangun ulang, gunakan composer install --no-dev --optimize-autoloader dan composer check-platform-reqs. Jangan mengubah APP_KEY saat memperbarui instalasi aktif. Gunakan php artisan migrate untuk pembaruan setelah membuat cadangan.

## 3. Alur kerja pengelola dan orang tua

Yayasan membuka laporan dan membuat akun. Admin TK, Admin SD, Admin SMK serta Admin Kampus mengelola seluruh kegiatan dalam unit masing-masing. Orang tua masuk dengan akun yang disiapkan admin unit di menu Orang tua. Akun siswa dan pegawai tidak digunakan untuk login. Data siswa dan pegawai dikelola tanpa akun pribadi.

1. Lengkapi profil unit, rekening, kelas/prodi, periode, siswa, jenis biaya dan tarif. Buat jadwal lalu pilih Terbitkan.
2. Di Pembayaran buka loket, cari peserta didik dan pilih metode. Untuk tunai buka sesi kas terlebih dahulu. Untuk transfer pilih rekening terdaftar dan unggah bukti. Catat mutasi sesuai referensi dan nominal sebelum memverifikasi. Bagikan kuitansi kepada pembayar.
3. Untuk keringanan dan koreksi gunakan akun admin berbeda di unit yang sama untuk memeriksa pengajuan.
4. Untuk gaji, siapkan pegawai, absensi dan komponen. Admin pertama menghitung dan mengajukan. Admin kedua memvalidasi. Admin ketiga menyetujui. Catat tanggal dan referensi setelah transfer. Ketiganya memakai peran Admin unit yang sama dengan akun pribadi berbeda.

## 5. Operasional dan pemeriksaan

    php tests/units.php
    php artisan view:cache
    php artisan route:list
    php artisan schedule:list

Pengujian units.php memakai SQLite di memori dan membutuhkan pdo_sqlite. Untuk pemrosesan otomatis jalankan php artisan schedule:work di terminal kedua saat pengembangan. Di server, jalankan php artisan schedule:run setiap menit melalui cron dari direktori proyek. Pemrosesan jadwal dan denda dijalankan pukul 00.10 WITA. Perintah php artisan kampus:proses langsung memproses jadwal yang telah tiba dan denda pada database aktif.

Kode email staf opsional. Konfigurasikan MAIL_MAILER=smtp beserta host, port, kredensial dan alamat pengirim yang valid terlebih dahulu. Uji pengiriman, lalu aktifkan STAFF_OTP=true dan jalankan php artisan config:clear. Kode berlaku lima menit. Jangan gunakan mailer log untuk OTP di server publik.

## 6. Batas penggunaan

Versi ini untuk uji pengguna empat unit. Pembayaran dan gaji dicatat setelah uang diterima atau ditransfer oleh petugas. Integrasi langsung bank, VA, QRIS, SIAKAD, mesin absensi, jurnal umum dan pelaporan pajak otomatis belum tersedia. Penerbitan memakai satu jadwal per siklus. Hak akses didefinisikan di kode. Perhitungan ulang karena perubahan jabatan tengah bulan memerlukan penyesuaian manual. Pengembalian dana hanya untuk seluruh transaksi.

Sebelum dipakai untuk dana riil, verifikasi aturan denda, selisih kas, pajak dan prorata dengan petugas kampus. Uji beban, persetujuan, kontrol akses dan pemulihan cadangan pada lingkungan terpisah. Gunakan HTTPS, document root public, APP_ENV=production, APP_DEBUG=false, SESSION_SECURE_COOKIE=true dan akun asli. Lindungi .env, database, cadangan dan storage/app/private. Terapkan backup database dan berkas bukti di luar server serta uji pemulihannya. Jangan memakai php artisan serve sebagai server publik.

## 7. Peta kode

- database/migrations untuk skema dan indeks. DatabaseSeeder memanggil DemoSeeder hanya untuk instalasi lokal atau pengujian kosong.
- app/Catalog.php untuk definisi modul, relasi dan pembatasan data.
- app/Master.php untuk validasi formulir dan impor.
- app/Ledger.php untuk penagihan, denda, pembayaran, verifikasi dan koreksi.
- app/Payroll.php untuk kalkulasi dan tahapan persetujuan gaji.
- app/Reports.php untuk laporan, PDF dan Excel.
- app/Http/Controllers untuk login, halaman, aksi dan dokumen.
- resources/views serta public/campus.css dan public/campus.js untuk antarmuka.
- routes/console.php untuk jadwal dan pembuatan admin.

