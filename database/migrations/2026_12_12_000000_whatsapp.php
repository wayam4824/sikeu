<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wa_setting', function (Blueprint $b) {
            $b->id();
            $b->boolean('aktif')->default(false);
            $b->string('jam', 5);
            $b->json('hari');
            $b->timestamps();
        });
        DB::table('wa_setting')->insert(['id' => 1, 'jam' => '08:00', 'hari' => '[-7,-3,-1,0,3]', 'created_at' => now(), 'updated_at' => now()]);
        Schema::create('kontak_wa', function (Blueprint $b) {
            $b->id();
            $b->foreignId('mahasiswa_id')->constrained('mahasiswa');
            $b->string('penerima');
            $b->string('nomor', 16);
            $b->string('izin_pengingat', 8);
            $b->timestamps();
            $b->unique(['mahasiswa_id', 'nomor']);
        });
        Schema::create('wa_log', function (Blueprint $b) {
            $b->id();
            $b->foreignId('cicilan_id')->constrained('cicilan');
            $b->date('tanggal');
            $b->string('tujuan', 64);
            $b->string('akhir', 4);
            $b->integer('hari');
            $b->string('status');
            $b->string('pesan_id')->nullable();
            $b->string('keterangan')->nullable();
            $b->timestamps();
            $b->unique(['tanggal', 'cicilan_id', 'tujuan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wa_log');
        Schema::dropIfExists('kontak_wa');
        Schema::dropIfExists('wa_setting');
    }
};
