<?php

if (PHP_SAPI !== 'cli') {
    exit;
}
chdir(__DIR__);
if (is_file('.env') || is_file('database/database.sqlite')) {
    exit("Konfigurasi atau database sudah ada. Gunakan php artisan serve untuk instalasi aktif, atau ekstrak ZIP di folder baru.\n");
}
if (getenv('DB_CONNECTION') || getenv('DB_URL') || getenv('APP_ENV')) {
    exit("Bersihkan variabel lingkungan DB_CONNECTION, DB_URL dan APP_ENV di terminal demo dahulu.\n");
}
if (PHP_VERSION_ID < 80300) {
    exit("Gunakan PHP 8.3 atau 8.4.\n");
}
foreach (['pdo_sqlite', 'mbstring', 'fileinfo', 'xmlreader', 'simplexml', 'xmlwriter', 'dom', 'zip', 'openssl', 'gd'] as $ext) {
    if (! extension_loaded($ext)) {
        exit("Aktifkan ekstensi PHP $ext lalu ulangi.\n");
    }
}
if (! is_file('vendor/autoload.php')) {
    exit("Jalankan composer install dahulu.\n");
}
$env = str_replace('DB_CONNECTION=mysql', 'DB_CONNECTION=sqlite', file_get_contents('.env.example'));
$env = preg_replace('/^DB_(HOST|PORT|DATABASE|USERNAME|PASSWORD)=.*$/m', '', $env);
if (! touch('database/database.sqlite') || ! file_put_contents('.env', $env)) {
    exit("Folder harus dapat ditulis.\n");
}
foreach (['key:generate', 'migrate --seed'] as $cmd) {
    passthru(escapeshellarg(PHP_BINARY).' artisan '.$cmd, $code);
    if ($code !== 0) {
        exit($code);
    }
}
echo "\nDemo siap. Jalankan php artisan serve lalu buka http://127.0.0.1:8000\nAkun yayasan@demo.test, admin.tk@demo.test, admin.sd@demo.test, admin.smk@demo.test, admin@demo.test / Kampus!Demo26\n";
