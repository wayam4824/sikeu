# Fintraya Glass di Railway dari Windows dan Laragon

Paket ini memakai PHP 8.3 atau 8.4. Panduan ini berlaku untuk paket Railway dan menggantikan instruksi demo di README. Gunakan satu web, satu MySQL dan satu scheduler untuk keempat unit. Jangan mengunggah arsip ZIP langsung ke repo.

## 1. Persiapan

Ekstrak ke C:\laragon\www\fintraya sehingga artisan dan composer.json sejajar. Jangan menimpa folder aktif. Untuk salinan dengan perubahan lokal, gabungkan penyesuaian composer.json, composer.lock, .gitignore dan app/Providers/AppServiceProvider.php terlebih dahulu. Pastikan Laragon memakai PHP 8.3 atau 8.4, buka terminal CMD baru.

    cd /d C:\laragon\www\fintraya
    php -v
    php artisan key:generate --show

Simpan hasil lengkap dari base64: hingga karakter terakhir di pengelola sandi. Untuk pemindahan aplikasi yang sudah aktif, pertahankan APP_KEY lama. Jangan membuat kunci tiap deploy. Jangan menaruh rahasia di GitHub. Isi Railway-Variables.txt merupakan contoh, lakukan penggantian langsung di dashboard Railway.

## 2. Pilih jalur data

- Instalasi kosong memerlukan migrasi dan pembuatan akun. Jangan pasang demo.php atau seeder demo di layanan publik.
- Pindahan dari MySQL lama memerlukan cadangan teruji. Hentikan perubahan data dan scheduler lama selama peralihan. Ekspor struktur dan data termasuk tabel migrations tanpa CREATE DATABASE atau USE. Impor ke MySQL Railway kosong SEBELUM migrasi pertama. Gunakan klien MySQL melalui koneksi eksternal dari tab Connect atau TCP Proxy sementara. Di CMD gunakan mysql -h HOST_PROXY -P PORT_PROXY -u USER -p NAMA_DATABASE < "D:\backup\fintraya.sql". Isikan nilai koneksi Railway, lalu masukkan sandi saat diminta. Nonaktifkan akses publik DB setelah selesai. Jika muncul tabel sudah ada, hentikan dan periksa target. Jangan gunakan migrate:fresh.
- Salin pula isi storage/app/private lama ke volume web melalui proses transfer privat yang Anda kelola. Bukti transfer tidak tersimpan di dump SQL. Bila hanya ada database SQLite demo, gunakan instalasi kosong. Data riil SQLite memerlukan konversi terpisah sebelum pindah ke MySQL.

## 3. GitHub

Buat repositori privat kosong bernama fintraya-yayasan di https://github.com/new tanpa README. Untuk folder baru jalankan perintah berikut dengan nama pengguna Anda.

    git init
    git branch -M main
    git add .
    git status --short

Pastikan .env, database lokal, SQL, vendor, kredensial, dokumen privat dan bukti tidak masuk daftar. .env.example boleh disertakan. Jika bersih lanjutkan.

    git commit -m "Deploy Fintraya Yayasan"
    git remote add origin https://github.com/USERNAME/fintraya-yayasan.git
    git push -u origin main

Jika folder sudah terhubung ke repo yang benar, cek git remote -v dan cukup lakukan add, commit, push. Jangan melakukan force push.

## 4. Railway

1. Buka https://railway.com/dashboard dan masuk. Buat New Project, Empty Project. Tambahkan Database, MySQL. Biarkan nama MySQL. Tunggu aktif. Jika memindahkan data, ikuti langkah 2 dahulu.
2. Dalam proyek yang sama, pilih New lalu GitHub Repo. Hubungkan repo tadi dan beri nama service web menjadi fintraya-web. Beri Railway akses ke repo privat jika diminta. Deploy awal bisa gagal sebelum variabel terisi.
3. Settings web, gunakan Railpack. Root Directory kosong bila artisan ada di akar repo. Gunakan /fintraya bila file ada di subfolder fintraya. Kosongkan Build Command dan Start Command web. Tidak perlu npm build.
4. Settings, Networking, Public Networking, Generate Domain. Gunakan port yang terdeteksi. Jika perlu menentukan manual, atur PORT=8080 dan target 8080 pada web. Jika domain belum dapat dibuat, gunakan APP_URL=https://example.org sementara lalu sesuaikan setelah domain tersedia.
5. Tambahkan Volume pada service fintraya-web dengan Mount Path /app/storage/app/private. Jangan menaruh bukti di folder public. Volume database terpisah.
6. Di Variables web pilih Raw Editor, salin semua baris Railway-Variables.txt dan ganti APP_KEY di Railway. Jika MySQL berganti nama, ubah awalan referensinya. Pastikan APP_URL menghasilkan https:// diikuti domain web. Bisa juga isi URL HTTPS secara langsung. Hindari DB_URL, SESSION_DOMAIN, ASSET_URL dan konfigurasi localhost lama.
7. Di Settings web, Deploy, Pre-deploy Command isi php artisan migrate --force. Tetapkan Healthcheck Path /up. RAILPACK_SKIP_MIGRATIONS=true menonaktifkan migrasi otomatis saat web mulai karena sudah dijalankan lewat pre-deploy. Terapkan perubahan dan cek Build Logs serta Deploy Logs.
8. Buka /up kemudian /login pada domain web. Jangan gunakan php artisan serve pada layanan publik.

## 5. Akun awal

Jika akun yayasan sudah dipindahkan, gunakan akun tersebut. Untuk database baru jalankan di CMD dengan Node.js, npm dan OpenSSH Client tersedia.

    npm install -g @railway/cli
    railway login
    railway link
    railway ssh --service fintraya-web

Pilih proyek dan environment production yang benar saat link. Daftarkan public key bila diminta. Di shell Railway jalankan

    cd /app
    php artisan migrate:status
    php artisan kampus:admin yayasan@example.org --unit=yayasan
    php artisan schedule:list
    exit

Ganti email dengan alamat asli, masukkan sandi unik minimal 12 karakter. Masuk lalu buka Akun, Tambah Akun untuk Admin TK, SD, SMK dan Kampus. Admin tambahan di unit yang sama diperlukan untuk pemisahan persetujuan gaji.

## 6. Scheduler tagihan dan denda

Tambahkan service dari repo dan branch yang sama bernama fintraya-scheduler. Gunakan root yang sama. Salin variabel web termasuk APP_KEY dan referensi MySQL. Khusus APP_URL isikan URL lengkap web karena scheduler tidak memiliki domain. Kosongkan pre-deploy, domain publik, healthcheck dan Cron Schedule. Isi Custom Start Command dengan php artisan schedule:work. Gunakan satu replika aktif tanpa mode tidur. Scheduler memproses jadwal dan denda pukul 00.10 WITA. Jangan menjalankan scheduler kedua untuk database yang sama.


## 7. Verifikasi dan pembaruan

Uji login, filter per unit, PDF, Excel, satu bukti transfer uji dan unduh kembali setelah redeploy. Pastikan backup terpisah untuk MySQL dan volume privat. Untuk pembaruan, periksa git status, gunakan git add, git commit dan git push ke branch terhubung. Periksa log kedua service dan hasil migrasi.

- Error 500 atau tabel sessions tidak ada. Periksa Deploy Logs, APP_KEY, referensi MySQL dan php artisan migrate:status.
- Error 419. Pastikan satu domain HTTPS, APP_KEY tetap, session database, tanpa SESSION_DOMAIN lama. Hapus cookie domain setelah konfigurasi diperbaiki.
- Error 502. Cek web memakai start bawaan Railpack dan port domain sesuai proses web. Pastikan schedule:work hanya di scheduler.
- CSS hilang. Periksa bahwa public/ui dan public/campus.css masuk repo dan APP_URL memakai domain HTTPS web.
- Bukti hilang atau gagal disimpan. Periksa volume web, lokasi mount dan izin tulis pada storage/app/private. Jangan gunakan chmod 777.

Dokumentasi resmi

- https://railway.com/guides/laravel
- https://railpack.com/languages/php
- https://docs.railway.com/databases/mysql
- https://docs.railway.com/deployments/pre-deploy-command
- https://docs.railway.com/volumes
- https://docs.railway.com/cli/ssh
