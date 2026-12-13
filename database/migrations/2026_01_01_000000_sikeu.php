<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $b) {
            $b->string('role')->default('mahasiswa');
            $b->string('aktif')->default('Ya');
        });
        Schema::create('kampus', function (Blueprint $b) {
            $b->id();
            $b->string('nama');
            $b->string('alamat');
            $b->string('telepon');
            $b->timestamps();
        });
        Schema::create('prodi', function (Blueprint $b) {
            $b->id();
            $b->string('nama');
            $b->string('fakultas');
            $b->timestamps();
        });
        Schema::create('periode', function (Blueprint $b) {
            $b->id();
            $b->string('nama');
            $b->string('tahun');
            $b->string('semester');
            $b->date('mulai');
            $b->date('selesai');
            $b->timestamps();
        });
        Schema::create('mahasiswa', function (Blueprint $b) {
            $b->id();
            $b->string('nim');
            $b->string('nama');
            $b->foreignId('prodi_id')->constrained('prodi')->restrictOnDelete();
            $b->unsignedBigInteger('angkatan');
            $b->unsignedBigInteger('semester');
            $b->string('jalur');
            $b->string('status')->index();
            $b->string('telepon')->nullable();
            $b->foreignId('akun_id')->nullable()->constrained('users')->restrictOnDelete();
            $b->unique(['nim']);
            $b->unique(['akun_id']);
            $b->timestamps();
        });
        Schema::create('wali', function (Blueprint $b) {
            $b->id();
            $b->foreignId('mahasiswa_id')->constrained('mahasiswa')->restrictOnDelete();
            $b->foreignId('akun_id')->constrained('users')->restrictOnDelete();
            $b->string('hubungan');
            $b->unique(['mahasiswa_id', 'akun_id']);
            $b->timestamps();
        });
        Schema::create('rekening', function (Blueprint $b) {
            $b->id();
            $b->string('bank');
            $b->string('nomor');
            $b->string('pemilik');
            $b->timestamps();
        });
        Schema::create('jenis', function (Blueprint $b) {
            $b->id();
            $b->string('nama');
            $b->string('frekuensi');
            $b->unique(['nama']);
            $b->timestamps();
        });
        Schema::create('tarif', function (Blueprint $b) {
            $b->id();
            $b->foreignId('jenis_id')->constrained('jenis')->restrictOnDelete();
            $b->foreignId('prodi_id')->nullable()->constrained('prodi')->restrictOnDelete();
            $b->unsignedBigInteger('angkatan')->nullable();
            $b->string('jalur')->nullable();
            $b->unsignedBigInteger('nominal');
            $b->timestamps();
        });
        Schema::create('beasiswa', function (Blueprint $b) {
            $b->id();
            $b->string('nama');
            $b->foreignId('mahasiswa_id')->constrained('mahasiswa')->restrictOnDelete();
            $b->foreignId('jenis_id')->constrained('jenis')->restrictOnDelete();
            $b->foreignId('periode_id')->constrained('periode')->restrictOnDelete();
            $b->unsignedBigInteger('persen');
            $b->unsignedBigInteger('nominal');
            $b->timestamps();
        });
        Schema::create('jadwal', function (Blueprint $b) {
            $b->id();
            $b->foreignId('periode_id')->constrained('periode')->restrictOnDelete();
            $b->foreignId('jenis_id')->constrained('jenis')->restrictOnDelete();
            $b->string('bulan')->nullable()->index();
            $b->foreignId('prodi_id')->nullable()->constrained('prodi')->restrictOnDelete();
            $b->unsignedBigInteger('angkatan')->nullable();
            $b->date('terbit');
            $b->date('tempo')->index();
            $b->unsignedBigInteger('cicilan');
            $b->unsignedBigInteger('denda_harian');
            $b->unsignedBigInteger('batas_denda');
            $b->unsignedBigInteger('toleransi');
            $b->string('status')->index();
            $b->timestamps();
        });
        Schema::create('tagihan', function (Blueprint $b) {
            $b->id();
            $b->foreignId('mahasiswa_id')->constrained('mahasiswa')->restrictOnDelete();
            $b->foreignId('jadwal_id')->constrained('jadwal')->restrictOnDelete();
            $b->foreignId('jenis_id')->constrained('jenis')->restrictOnDelete();
            $b->foreignId('periode_id')->constrained('periode')->restrictOnDelete();
            $b->string('siklus');
            $b->unsignedBigInteger('nominal');
            $b->unsignedBigInteger('potongan');
            $b->unsignedBigInteger('denda');
            $b->unsignedBigInteger('dibayar');
            $b->unsignedBigInteger('sisa');
            $b->date('tempo')->index();
            $b->string('status')->index();
            $b->unique(['mahasiswa_id', 'jenis_id', 'siklus']);
            $b->timestamps();
        });
        Schema::create('cicilan', function (Blueprint $b) {
            $b->id();
            $b->foreignId('tagihan_id')->constrained('tagihan')->restrictOnDelete();
            $b->unsignedBigInteger('urutan');
            $b->date('tempo')->index();
            $b->unsignedBigInteger('nominal');
            $b->unsignedBigInteger('dibayar');
            $b->timestamps();
        });
        Schema::create('keringanan', function (Blueprint $b) {
            $b->id();
            $b->foreignId('tagihan_id')->constrained('tagihan')->restrictOnDelete();
            $b->unsignedBigInteger('nominal');
            $b->string('alasan');
            $b->string('status')->index();
            $b->foreignId('pembuat_id')->constrained('users')->restrictOnDelete();
            $b->foreignId('pemeriksa_id')->nullable()->constrained('users')->restrictOnDelete();
            $b->string('catatan')->nullable();
            $b->timestamps();
        });
        Schema::create('kas', function (Blueprint $b) {
            $b->id();
            $b->foreignId('kasir_id')->constrained('users')->restrictOnDelete();
            $b->unsignedBigInteger('modal');
            $b->unsignedBigInteger('penerimaan');
            $b->unsignedBigInteger('aktual')->nullable();
            $b->bigInteger('selisih')->nullable();
            $b->string('status')->index();
            $b->timestamps();
        });
        Schema::create('pembayaran', function (Blueprint $b) {
            $b->id();
            $b->string('nomor');
            $b->foreignId('mahasiswa_id')->constrained('mahasiswa')->restrictOnDelete();
            $b->string('metode');
            $b->string('referensi');
            $b->foreignId('rekening_id')->nullable()->constrained('rekening')->restrictOnDelete();
            $b->unsignedBigInteger('nominal');
            $b->unsignedBigInteger('diterima');
            $b->unsignedBigInteger('kembali');
            $b->string('status')->index();
            $b->foreignId('petugas_id')->constrained('users')->restrictOnDelete();
            $b->foreignId('pemeriksa_id')->nullable()->constrained('users')->restrictOnDelete();
            $b->foreignId('kas_id')->nullable()->constrained('kas')->restrictOnDelete();
            $b->date('tanggal')->nullable()->index();
            $b->string('catatan')->nullable();
            $b->string('bukti')->nullable();
            $b->string('token');
            $b->string('request_key');
            $b->unique(['nomor']);
            $b->unique(['request_key']);
            $b->unique(['token']);
            $b->timestamps();
        });
        Schema::create('alokasi', function (Blueprint $b) {
            $b->id();
            $b->foreignId('pembayaran_id')->constrained('pembayaran')->restrictOnDelete();
            $b->foreignId('tagihan_id')->constrained('tagihan')->restrictOnDelete();
            $b->unsignedBigInteger('nominal');
            $b->timestamps();
        });
        Schema::create('koreksi', function (Blueprint $b) {
            $b->id();
            $b->foreignId('pembayaran_id')->constrained('pembayaran')->restrictOnDelete();
            $b->string('jenis');
            $b->string('alasan');
            $b->string('referensi');
            $b->string('status')->index();
            $b->foreignId('pembuat_id')->constrained('users')->restrictOnDelete();
            $b->foreignId('pemeriksa_id')->nullable()->constrained('users')->restrictOnDelete();
            $b->timestamps();
        });
        Schema::create('mutasi', function (Blueprint $b) {
            $b->id();
            $b->foreignId('rekening_id')->constrained('rekening')->restrictOnDelete();
            $b->date('tanggal')->index();
            $b->string('referensi');
            $b->unsignedBigInteger('nominal');
            $b->foreignId('pembayaran_id')->nullable()->constrained('pembayaran')->restrictOnDelete();
            $b->unique(['rekening_id', 'referensi']);
            $b->unique(['pembayaran_id']);
            $b->timestamps();
        });
        Schema::create('pegawai', function (Blueprint $b) {
            $b->id();
            $b->string('nip');
            $b->string('nama');
            $b->string('unit');
            $b->string('jabatan');
            $b->string('golongan');
            $b->string('kategori');
            $b->string('rekening');
            $b->date('masuk');
            $b->date('keluar')->nullable();
            $b->unsignedBigInteger('gaji_pokok');
            $b->foreignId('akun_id')->nullable()->constrained('users')->restrictOnDelete();
            $b->unique(['nip']);
            $b->unique(['akun_id']);
            $b->timestamps();
        });
        Schema::create('komponen', function (Blueprint $b) {
            $b->id();
            $b->foreignId('pegawai_id')->constrained('pegawai')->restrictOnDelete();
            $b->string('nama');
            $b->string('jenis');
            $b->string('basis');
            $b->unsignedBigInteger('tarif');
            $b->unsignedBigInteger('volume');
            $b->string('bulan')->nullable()->index();
            $b->timestamps();
        });
        Schema::create('absensi', function (Blueprint $b) {
            $b->id();
            $b->foreignId('pegawai_id')->constrained('pegawai')->restrictOnDelete();
            $b->string('bulan')->index();
            $b->unsignedBigInteger('hadir');
            $b->unsignedBigInteger('absen');
            $b->unsignedBigInteger('terlambat');
            $b->unique(['pegawai_id', 'bulan']);
            $b->timestamps();
        });
        Schema::create('penggajian', function (Blueprint $b) {
            $b->id();
            $b->string('bulan')->index();
            $b->unsignedBigInteger('bruto');
            $b->unsignedBigInteger('potongan');
            $b->unsignedBigInteger('neto');
            $b->string('status')->index();
            $b->foreignId('pembuat_id')->constrained('users')->restrictOnDelete();
            $b->foreignId('pemeriksa_id')->nullable()->constrained('users')->restrictOnDelete();
            $b->foreignId('penyetuju_id')->nullable()->constrained('users')->restrictOnDelete();
            $b->date('tanggal')->nullable()->index();
            $b->string('referensi')->nullable();
            $b->string('catatan')->nullable();
            $b->timestamps();
        });
        Schema::create('slip', function (Blueprint $b) {
            $b->id();
            $b->foreignId('penggajian_id')->constrained('penggajian')->restrictOnDelete();
            $b->foreignId('pegawai_id')->constrained('pegawai')->restrictOnDelete();
            $b->string('bulan')->index();
            $b->string('nama');
            $b->string('unit');
            $b->string('jabatan');
            $b->string('kategori');
            $b->unsignedBigInteger('bruto');
            $b->unsignedBigInteger('potongan');
            $b->unsignedBigInteger('neto');
            $b->json('rincian');
            $b->string('status')->index();
            $b->unique(['pegawai_id', 'penggajian_id']);
            $b->timestamps();
        });
        Schema::create('tutup', function (Blueprint $b) {
            $b->id();
            $b->string('bulan')->index();
            $b->foreignId('petugas_id')->constrained('users')->restrictOnDelete();
            $b->unique(['bulan']);
            $b->timestamps();
        });
        Schema::create('audit', function (Blueprint $b) {
            $b->id();
            $b->string('aktor')->nullable();
            $b->string('aksi');
            $b->string('objek');
            $b->json('detail');
            $b->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit');
        Schema::dropIfExists('tutup');
        Schema::dropIfExists('slip');
        Schema::dropIfExists('penggajian');
        Schema::dropIfExists('absensi');
        Schema::dropIfExists('komponen');
        Schema::dropIfExists('pegawai');
        Schema::dropIfExists('mutasi');
        Schema::dropIfExists('koreksi');
        Schema::dropIfExists('alokasi');
        Schema::dropIfExists('pembayaran');
        Schema::dropIfExists('kas');
        Schema::dropIfExists('keringanan');
        Schema::dropIfExists('cicilan');
        Schema::dropIfExists('tagihan');
        Schema::dropIfExists('jadwal');
        Schema::dropIfExists('beasiswa');
        Schema::dropIfExists('tarif');
        Schema::dropIfExists('jenis');
        Schema::dropIfExists('rekening');
        Schema::dropIfExists('wali');
        Schema::dropIfExists('mahasiswa');
        Schema::dropIfExists('periode');
        Schema::dropIfExists('prodi');
        Schema::dropIfExists('kampus');
        Schema::table('users', fn (Blueprint $b) => $b->dropColumn(['role', 'aktif']));
    }
};
