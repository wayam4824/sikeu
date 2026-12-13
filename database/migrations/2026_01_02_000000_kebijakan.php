<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('skala', function (Blueprint $b) {
            $b->id();
            $b->string('jabatan', 200);
            $b->string('golongan', 200);
            $b->string('kategori', 200);
            $b->unsignedBigInteger('gaji_pokok');
            $b->unique(['jabatan', 'golongan', 'kategori']);
            $b->timestamps();
        });
        Schema::table('jadwal', function (Blueprint $b) {
            $b->unsignedBigInteger('denda_tetap')->nullable();
            $b->unsignedTinyInteger('denda_persen')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('jadwal', fn (Blueprint $b) => $b->dropColumn(['denda_tetap', 'denda_persen']));
        Schema::dropIfExists('skala');
    }
};
