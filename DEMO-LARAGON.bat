@echo off
cd /d "%~dp0"
where php >nul 2>nul
if errorlevel 1 (
 echo Jalankan DEMO-LARAGON.bat dari Terminal Laragon dengan PHP 8.3 atau 8.4.
 pause
 exit /b 1
)
if exist .env (
 echo Konfigurasi sudah ada. Gunakan php artisan serve di terminal.
 pause
 exit /b 1
)
php demo.php
if errorlevel 1 goto done
if not exist .env goto done
php artisan serve
:done
pause
