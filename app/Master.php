<?php

namespace App;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class Master extends Ledger
{
    public static function editable($t, $o)
    {
        return match ($t) {
            'jadwal' => $o->status === 'Terjadwal',
            'mutasi' => ! $o->pembayaran_id,
            'keringanan','koreksi' => false,
            default => true
        };
    }

    public static function save($t, $input, $id = null)
    {
        abort_unless(isset(Catalog::TABLES[$t]) && Catalog::can($t, true), 403);
        $old = $id ? self::lock($t, $id) : null;
        if ($old) {
            self::check(self::editable($t, $old), 'Data sudah diproses.');
        }
        $rules = [];
        foreach (Catalog::fields($t) as $k => $v) {
            if (str_contains($v, '!')) {
                continue;
            }
            $type = trim($v, '?');
            $rule = match (true) {
                $k==='role'=>[Rule::in(['admin'])],
                str_starts_with($type, '@') => ['integer', Rule::exists(substr($type, 1), 'id')->where('unit_id', Unit::id())],
                str_contains($type, ',') => [Rule::in(explode(',', $type))],
                default => match ($type) {
                    'email' => ['email', 'max:150', Rule::unique('users')->ignore($id)],
                    'date' => ['date_format:Y-m-d'],'month' => ['date_format:Y-m'],
                    'int' => ['integer', 'between:0,10000'],'year' => ['integer', 'between:1900,2200'],
                    'count' => ['integer', 'between:1,24'],'percent' => ['integer', 'between:0,100'],
                    'money','positive' => ['integer', 'min:'.($type === 'positive' ? 1 : 0), 'max:999999999999'],
                    'password' => ['string', 'min:12', 'max:72'],default => ['string', 'max:200']
                }
            };
            if (in_array($k, ['nip', 'nim']) || ($t === 'jenis' && $k === 'nama')) {
                $rule[] = Rule::unique($t, $k)->where('unit_id', Unit::id())->ignore($id);
            }
            $rules[$k] = array_merge([str_contains($v, '?') || ($old && $k === 'password') ? 'nullable' : 'required'], $rule);
        }
        $d = validator($input, $rules)->validate();
        if ($t === 'users') {
            if ($old && $old->role !== 'admin') { abort(403);
                
            }
            if ($id == auth()->id()) {
                self::check($d['aktif'] === 'Ya' && $d['role'] === 'admin', 'Akun sendiri harus tetap aktif sebagai admin.');
            }
            if (! empty($d['password'])) {
                $d['password'] = bcrypt($d['password']);
            } else {
                unset($d['password']);
            }
            if ($old) {
                DB::table('sessions')->where('user_id', $id)->delete();
            }
        }
        if ($t === 'kampus') {
            self::check($old !== null, 'Profil unit sudah tersedia.');
        }
        if (! empty($d['akun_id'])) {
            self::check(Unit::table('users')->where('role', $t)->where('id', $d['akun_id'])->exists(), 'Peran akun tidak sesuai.');
        }
        if ($t === 'periode') {
            self::check($d['mulai'] <= $d['selesai'], 'Periksa tanggal periode.');
        }
        if ($t === 'pegawai' && ! empty($d['keluar'])) {
            self::check($d['masuk'] <= $d['keluar'], 'Tanggal keluar tidak valid.');
        }
        if ($t === 'jadwal') {
            self::check($d['terbit'] <= $d['tempo'], 'Jatuh tempo mendahului penerbitan.');
            self::check(! (($d['denda_harian'] || ! empty($d['denda_persen']) || ! empty($d['denda_tetap'])) && ! $d['batas_denda']), 'Masukkan batas maksimal denda.');
            if (Unit::table('jenis')->find($d['jenis_id'])->frekuensi === 'Bulanan') {
                self::check(! empty($d['bulan']), 'Isi bulan tagihan.');
            }
            $d['status'] = 'Terjadwal';
        }
        if ($t === 'jenis' && $old && $old->frekuensi !== $d['frekuensi']) {
            self::check(! Unit::table('jadwal')->where('jenis_id', $id)->exists(), 'Jenis biaya telah digunakan. Buat jenis baru.');
        }
        if ($t === 'mutasi') {
            self::check($d['tanggal'] <= today()->toDateString(), 'Tanggal mutasi belum tiba.');
        }
        if (in_array($t, ['koreksi', 'keringanan'])) {
            $d += ['status' => 'Menunggu', 'pembuat_id' => auth()->id()];
            if ($t === 'keringanan') {
                $b = Catalog::scope('tagihan')->find($d['tagihan_id']);
                self::check($b && $d['nominal'] <= $b->sisa, 'Tagihan atau nominal tidak valid.');
            } else {
                self::check(Unit::table('pembayaran')->find($d['pembayaran_id'])->status === 'Sah', 'Pilih pembayaran sah.');
            }
        }
        if ($old) {
            self::update($t, $id, $d);
        } else {
            $id = self::insert($t, $d);
        }
        Catalog::log($old ? 'Ubah' : 'Tambah', "$t#$id", ['lama' => Arr::except((array) $old, ['password', 'remember_token']), 'baru' => Arr::except($d, ['password'])]);
    }
}
