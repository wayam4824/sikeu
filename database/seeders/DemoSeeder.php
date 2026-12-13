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

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $this->call(CampusDemoSeeder::class);
            $password = bcrypt('Kampus!Demo26');
            DB::table('users')->insert(['name' => 'Pengawas Yayasan', 'email' => 'yayasan@demo.test', 'role' => 'yayasan', 'aktif' => 'Ya', 'password' => $password, 'created_at' => now(), 'updated_at' => now()]);
            foreach ([2 => ['Kelompok B', 'TK', 250000, 'Gita', 'Adit'], 3 => ['Kelas 5A', 'SD', 400000, 'Raka', 'Anita'], 4 => ['XI RPL', 'Rekayasa Perangkat Lunak', 650000, 'Nanda', 'Putra']] as $id => $sample) {
                Unit::run($id, function () use ($id, $sample, $password) {
                    [$class,$level,$rate,$first,$second] = $sample;
                    $unit = Unit::name();
                    foreach(['admin','admin2','admin3'] as $key){
 $uid[$key]=L::insert('users',['name'=>ucfirst($key).' '.Unit::name(),'email'=>$key.'.'.strtolower($unit).'@demo.test','role'=>'admin','aktif'=>'Ya','password'=>bcrypt('Kampus!Demo26')]);
 }
 Auth::loginUsingId($uid['admin2']);
                    $grade = L::insert('prodi', ['nama' => $class, 'fakultas' => $level]);
                    $term = L::insert('periode', ['nama' => 'Tahun '.now()->year, 'tahun' => now()->year, 'semester' => 'Ganjil', 'mulai' => today()->startOfYear()->toDateString(), 'selesai' => today()->endOfYear()->toDateString()]);
                    L::insert('rekening', ['bank' => 'Bank Demo', 'nomor' => '00010'.$id, 'pemilik' => 'Unit '.$unit]);
                    foreach ([$first, $second] as $i => $nama) {
                        $student = L::insert('mahasiswa', ['nim' => '260000'.($i + 1), 'nama' => $nama.' '.$unit, 'prodi_id' => $grade, 'angkatan' => now()->year, 'semester' => 1, 'jalur' => 'Reguler', 'status' => 'Aktif']);
                        
                    }
                    $fee = L::insert('jenis', ['nama' => 'SPP', 'frekuensi' => 'Bulanan']);
                    L::insert('tarif', ['jenis_id' => $fee, 'nominal' => $rate]);
                    $session = L::insert('kas', ['kasir_id' => $uid['admin'], 'status' => 'Buka', 'modal' => 0, 'penerimaan' => 0]);
                    for ($i = 2; $i >= 0; $i--) {
                        $month = today()->subMonthsNoOverflow($i);
                        $j = L::insert('jadwal', ['periode_id' => $term, 'jenis_id' => $fee, 'bulan' => $month->format('Y-m'), 'terbit' => $month->copy()->startOfMonth()->toDateString(), 'tempo' => $month->copy()->endOfMonth()->toDateString(), 'cicilan' => 1, 'status' => 'Terjadwal', 'denda_harian' => 0, 'batas_denda' => 0, 'toleransi' => 0]);
                        Auth::loginUsingId($uid['admin2']);
                        L::publish($j);
                        Auth::loginUsingId($uid['admin']);
                        foreach (Unit::table('tagihan')->where('jadwal_id', $j)->orderBy('id')->get() as $n => $bill) {
                            if ($n && $i < 2) {
                                continue;
                            }
                            $amount = $i ? $rate : intdiv($rate, 2);
                            $payment = L::pay(['nilai' => [$bill->id => $amount], 'diterima' => $amount, 'request_key' => (string) Str::uuid()]);
                            L::update('pembayaran', $payment, ['tanggal' => $month->toDateString()]);
                        }
                    }
                    L::update('kas', $session, ['status' => 'Tutup', 'aktual' => Unit::table('kas')->find($session)->penerimaan, 'selisih' => 0]);
                    L::insert('pegawai', ['nip' => 'P001', 'nama' => 'Guru '.$unit, 'unit' => 'Pengajaran', 'jabatan' => 'Guru', 'golongan' => 'III', 'kategori' => 'Tetap', 'rekening' => 'Demo '.$unit, 'masuk' => today()->subYear()->toDateString(), 'gaji_pokok' => 2500000 + $rate]);
                    Auth::loginUsingId($uid['admin']);
                    Payroll::generate(now()->format('Y-m'));
                    $pay = Unit::table('penggajian')->value('id');
                    foreach ([['admin', 'Ajukan'], ['admin2', 'Validasi'], ['admin3', 'Setujui'], ['admin2', 'Bayar']] as [$role,$action]) {
                        Auth::loginUsingId($uid[$role]);
                        Payroll::step($pay, $action, 'DEMO-'.$unit, today()->toDateString());
                    }
                    Auth::logout();
                });
            }
        });
    }
}
