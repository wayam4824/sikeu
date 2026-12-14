# Database Fintraya PHP 8.3

Pilih salah satu cara. Cadangkan data sebelum memperbarui. Gunakan database terpisah untuk demo. Jangan jalankan migrate:fresh di database yang berisi data.

## Tabel sudah dibuat, tetapi belum ada data di Laragon

Gunakan kode baru dan pertahankan .env, APP_KEY, database serta dokumen lama. Periksa APP_ENV=local serta DB_DATABASE yang dituju. Dari terminal di folder artisan, jalankan

    php artisan config:clear
    php artisan migrate:status
    php artisan migrate --seed
    php artisan serve

Jika tabel sudah lengkap, pesan Nothing to migrate normal. Seeder tetap berjalan. Jika seeder mendeteksi akun atau data operasional, pengisian dilewati. Untuk melihat demo tanpa menyentuh data lama gunakan database baru fintraya_demo. Jangan mengubah lingkungan produksi menjadi local.

## Alternatif impor langsung lewat phpMyAdmin atau HeidiSQL

1. Buat dan pilih database baru yang kosong bernama fintraya_demo dengan utf8mb4_unicode_ci.
2. Pilih Import dan buka database/sql/fintraya-demo.sql. File berisi seluruh tabel, riwayat migrasi, akun dan transaksi sintetis. Jangan ditumpuk ke database yang sudah memiliki tabel.
3. Jika belum ada .env, salin .env.example menjadi .env. Sesuaikan DB_CONNECTION=mysql, DB_HOST=127.0.0.1, DB_PORT=3306, DB_DATABASE=fintraya_demo, DB_USERNAME dan DB_PASSWORD. Jika APP_KEY masih kosong pada instalasi baru jalankan php artisan key:generate.
4. Jalankan php artisan config:clear, kemudian php artisan serve. Tidak perlu menjalankan seeder lagi.
5. Buka http://127.0.0.1:8000/login dengan yayasan@demo.test, admin.tk@demo.test, admin.sd@demo.test, admin.smk@demo.test atau admin@demo.test. Sandi demo Kampus!Demo26. Data SQL contoh memakai periode 2026. Pilih tahun 2026 pada laporan.

## Railway atau produksi

Gunakan APP_ENV=production. Untuk instalasi baru jalankan php artisan migrate --force atau impor database/sql/fintraya-kosong.sql ke database kosong sebelum deploy. Keduanya menyiapkan unit dan profil dasar tanpa akun demo. Gunakan MULAI-RAILWAY.md untuk langkah deployment dan pembuatan akun yayasan. Berkas SQL diabaikan oleh Git. Jangan letakkan SQL di folder public.

    php artisan kampus:admin yayasan@example.org --unit=yayasan

Ganti email dengan alamat asli. Buat akun admin setiap unit dari menu Akun. Untuk pindah data asli, gunakan cadangan sendiri. Kedua SQL di paket ini tidak berisi data asli pengguna.
