<?php

use App\Ledger;
use App\Unit;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Artisan::command('kampus:admin {email} {--unit=kampus}', function () {
    $kode = strtolower($this->option('unit'));
    $id = array_search($kode, array_map('strtolower', DB::table('units')->pluck('kode', 'id')->all()), true);
    if (! $id && $kode !== 'yayasan') {
        $this->error('Gunakan kode unit terdaftar atau yayasan.');

        return 1;
    }
    $d = validator(['email' => $this->argument('email'), 'password' => $this->secret('Kata sandi minimal 12 karakter')], ['email' => 'required|email|unique:users', 'password' => 'required|min:12|max:72'])->validate();
    DB::table('users')->insert(['name' => $id ? 'Admin '.Unit::names()[$id] : 'Admin Yayasan', 'email' => $d['email'], 'role' => $id ? 'admin' : 'yayasan', 'unit_id' => $id ?: null, 'password' => bcrypt($d['password']), 'aktif' => 'Ya', 'created_at' => now(), 'updated_at' => now()]);
    $this->info("Akun $kode dibuat.");
});
Artisan::command('kampus:proses', function () {
    $errors = 0;
    foreach (Unit::names() as $id => $name) {
        try {
            Unit::run($id, function () use ($name, &$errors) {
                foreach (Unit::table('jadwal')->where('status', 'Terjadwal')->where('terbit', '<=', today()->toDateString())->get() as $j) {
                    try {
                        $this->info($name.' #'.$j->id.' • '.Ledger::publish($j->id).' tagihan');
                    } catch (Throwable $e) {
                        report($e);
                        $this->error($name.' '.$e->getMessage());
                        $errors++;
                    }
                }
                Ledger::fines();
            });
        } catch (Throwable $e) {
            report($e);
            $errors++;
            $this->error($name.' '.$e->getMessage());
        }
    }

    return $errors ? 1 : 0;
});

Schedule::command('kampus:proses')->dailyAt('00:10')->withoutOverlapping();
