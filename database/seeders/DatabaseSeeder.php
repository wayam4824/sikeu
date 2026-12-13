<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (!app()->environment(['local','testing'])) {
            $this->command?->warn('Data demo hanya tersedia untuk lingkungan lokal atau pengujian.');
            return;
        }
        foreach (['users','prodi','periode','mahasiswa','pegawai','tagihan','pembayaran','rekening','jenis','penggajian','audit'] as $table) {
            if (DB::table($table)->exists()) {
                $this->command?->warn("Data sudah ada di tabel $table. Demo dilewati agar tidak bercampur.");
                return;
            }
        }
        $this->call(DemoSeeder::class);
    }
}
