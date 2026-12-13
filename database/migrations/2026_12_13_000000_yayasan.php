<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TABLES = ['users', 'kampus', 'prodi', 'periode', 'mahasiswa', 'wali', 'rekening', 'jenis', 'tarif', 'beasiswa', 'jadwal', 'tagihan', 'cicilan', 'keringanan', 'kas', 'pembayaran', 'alokasi', 'koreksi', 'mutasi', 'pegawai', 'komponen', 'absensi', 'penggajian', 'slip', 'tutup', 'audit', 'skala', 'kontak_wa', 'wa_setting', 'wa_log'];

    private const LOCAL = ['mahasiswa' => ['nim'], 'pegawai' => ['nip'], 'jenis' => ['nama'], 'tutup' => ['bulan'], 'skala' => ['jabatan', 'golongan', 'kategori']];

    public function up(): void
    {
        Schema::create('units', function (Blueprint $b) {
            $b->id();
            $b->string('kode', 10)->unique();
        });
        foreach ([1 => 'Kampus', 2 => 'TK', 3 => 'SD', 4 => 'SMK'] as $id => $kode) {
            DB::table('units')->insert(compact('id', 'kode'));
        }
        foreach (self::TABLES as $t) {
            Schema::table($t, function (Blueprint $b) use ($t) {
                $col = $b->unsignedBigInteger('unit_id');
                if ($t === 'users') {
                    $col->nullable();
                } else {
                    $col->default(1);
                }
                $col->index();
            });
        }
        DB::table('users')->update(['unit_id' => 1]);
        foreach (self::LOCAL as $t => $keys) {
            Schema::table($t, fn (Blueprint $b) => $b->unique(['unit_id', ...$keys]));
            Schema::table($t, fn (Blueprint $b) => $b->dropUnique($keys));
        }
        foreach (['kampus', 'wa_setting'] as $t) {
            Schema::table($t, fn (Blueprint $b) => $b->unique('unit_id'));
        }
        foreach (DB::table('units')->get() as $u) {
            if (! DB::table('kampus')->where('unit_id', $u->id)->exists()) {
                DB::table('kampus')->insert(['unit_id' => $u->id, 'nama' => $u->kode, 'alamat' => '-', 'telepon' => '-', 'created_at' => now(), 'updated_at' => now()]);
            }
            if (! DB::table('wa_setting')->where('unit_id', $u->id)->exists()) {
                DB::table('wa_setting')->insert(['unit_id' => $u->id, 'aktif' => false, 'jam' => '08:00', 'hari' => '[-7,-3,-1,0,3]', 'created_at' => now(), 'updated_at' => now()]);
            }
        }
    }

    public function down(): void
    {
        foreach (array_diff(self::TABLES, ['kampus', 'wa_setting']) as $t) {
            if (DB::table($t)->where('unit_id', '<>', 1)->orWhereNull('unit_id')->exists()) {
                throw new RuntimeException('Data multiunit aktif. Pulihkan cadangan sebelum migrasi untuk kembali ke versi lama.');
            }
        }
        foreach (['kampus', 'wa_setting'] as $t) {
            DB::table($t)->where('unit_id', '<>', 1)->delete();
            Schema::table($t, fn (Blueprint $b) => $b->dropUnique(['unit_id']));
        }
        foreach (self::LOCAL as $t => $keys) {
            Schema::table($t, fn (Blueprint $b) => $b->dropUnique(['unit_id', ...$keys]));
            Schema::table($t, fn (Blueprint $b) => $b->unique($keys));
        }
        foreach (self::TABLES as $t) {
            Schema::table($t, fn (Blueprint $b) => $b->dropIndex(['unit_id']));
            Schema::table($t, fn (Blueprint $b) => $b->dropColumn('unit_id'));
        }
        Schema::dropIfExists('units');
    }
};
