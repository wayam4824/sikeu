<?php

namespace Database\Seeders;

use App\Catalog;
use App\Ledger as L;
use App\Payroll;
use App\Unit;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CampusDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing']) || DB::table('users')->exists()) {
            throw new \RuntimeException('Gunakan instalasi lokal kosong untuk demo.');
        }
        Unit::run(1, fn () => DB::transaction(function () {
            foreach(['admin','admin2','admin3'] as $key){
 $users[$key]=L::insert('users',['name'=>ucfirst($key).' '.Unit::name(),'email'=>$key.''.'@demo.test','role'=>'admin','aktif'=>'Ya','password'=>bcrypt('Kampus!Demo26')]);
 }
 Auth::loginUsingId($users['admin2']);
            $period = L::insert('periode', ['nama' => 'Ganjil '.now()->year, 'tahun' => now()->year.'/'.(now()->year + 1), 'semester' => 'Ganjil', 'mulai' => today()->startOfYear()->toDateString(), 'selesai' => today()->endOfYear()->toDateString()]);
            $bank = L::insert('rekening', ['bank' => 'Bank Demo', 'nomor' => '00010001', 'pemilik' => 'Kampus Contoh']);
            foreach (['Informatika', 'Manajemen', 'Akuntansi', 'Sistem Informasi'] as $i => $name) {
                $prodi[] = L::insert('prodi', ['nama' => $name, 'fakultas' => in_array($i, [0, 3]) ? 'Teknologi' : 'Ekonomi']);
            }
            foreach (['Ayu Lestari', 'Bima Putra', 'Citra Kirana', 'Dian Utami', 'Eka Jaya', 'Farah Nisa', 'Gita Sari', 'Hendra Wijaya', 'Indra Kusuma', 'Juna Pradana', 'Kirana Putri', 'Laras Dewi'] as $i => $name) {
                $ids[] = L::insert('mahasiswa', ['nim' => '26'.str_pad($i + 1, 5, '0', STR_PAD_LEFT), 'nama' => $name, 'prodi_id' => $prodi[$i % 4], 'angkatan' => now()->year, 'semester' => 1, 'jalur' => 'Reguler', 'status' => 'Aktif', 'telepon' => '-']);
            }
                        foreach (['UKT' => 4500000, 'Praktikum' => 350000, 'Uang gedung' => 2000000] as $name => $amount) {
                $type = L::insert('jenis', ['nama' => $name, 'frekuensi' => $name === 'Uang gedung' ? 'Sekali' : 'Semester']);
                L::insert('tarif', ['jenis_id' => $type, 'nominal' => $amount]);
                if ($name === 'UKT') {
                    L::insert('beasiswa', ['nama' => 'Prestasi', 'mahasiswa_id' => $ids[0], 'jenis_id' => $type, 'periode_id' => $period, 'persen' => 20, 'nominal' => 0]);
                }
                $id = L::insert('jadwal', ['jenis_id' => $type, 'periode_id' => $period, 'terbit' => today()->subMonths(6)->toDateString(), 'tempo' => $name === 'UKT' ? today()->subDays(5)->toDateString() : today()->addDays(12)->toDateString(), 'cicilan' => $name === 'UKT' ? 3 : 1, 'denda_harian' => 0, 'batas_denda' => 0, 'toleransi' => 0, 'status' => 'Terjadwal']);
                L::publish($id);
            }
            Auth::loginUsingId($users['admin']);
            $session = L::insert('kas', ['kasir_id' => auth()->id(), 'status' => 'Buka', 'modal' => 0, 'penerimaan' => 0]);
            foreach ($ids as $i => $mid) {
                $b = DB::table('tagihan')->where('mahasiswa_id', $mid)->first();
                $value = [1200000, 4500000, 3000000, 1500000, 4500000, 1500000, 3000000, 4500000, 3000000, 1500000, 0, 0][$i];
                if (! $value) {
                    continue;
                }
                $id = L::pay(['nilai' => [$b->id => $value], 'diterima' => $value, 'request_key' => (string) Str::uuid()], null);
                L::update('pembayaran', $id, ['tanggal' => today()->subMonthsNoOverflow([5, 4, 3, 2, 1, 0, 3, 1, 0, 0][$i])->toDateString()]);
            }
            L::update('kas', $session, ['status' => 'Tutup', 'aktual' => DB::table('kas')->find($session)->penerimaan, 'selisih' => 0]);
            $e = L::insert('pegawai', ['nip' => 'P001', 'nama' => 'Agus Dharma', 'unit' => 'Komputasi', 'jabatan' => 'Lektor', 'golongan' => 'III', 'kategori' => 'Dosen tetap', 'rekening' => 'Bank Demo 009', 'masuk' => today()->subYears(3)->toDateString(), 'gaji_pokok' => 5000000]);
            $month = now()->format('Y-m');
            L::insert('absensi', ['pegawai_id' => $e, 'bulan' => $month, 'hadir' => 20, 'absen' => 1, 'terlambat' => 1]);
            foreach ([['Transportasi', 'Tunjangan', 'Hadir', 25000, 1], ['Mengajar', 'Honor', 'Volume', 150000, 10], ['Pajak demo', 'Pajak', 'Tetap', 200000, 1]] as [$nama,$jenis,$basis,$tarif,$volume]) {
                L::insert('komponen', compact('nama', 'jenis', 'basis', 'tarif', 'volume') + ['pegawai_id' => $e]);
            }
            Auth::loginUsingId($users['admin']);
            Payroll::generate($month);
            Payroll::step(DB::table('penggajian')->max('id'), 'Ajukan', null, null);
            Auth::loginUsingId($users['admin2']);
            Payroll::step(DB::table('penggajian')->max('id'), 'Validasi', null, null);
            Auth::loginUsingId($users['admin3']);
            Payroll::step(DB::table('penggajian')->max('id'), 'Setujui', null, null);
            Auth::loginUsingId($users['admin2']);
            Payroll::step(DB::table('penggajian')->max('id'), 'Bayar', 'DEMO-001', today()->toDateString());
            Auth::logout();
        }));
    }
}
