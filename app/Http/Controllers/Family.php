<?php

namespace App\Http\Controllers;

use App\Catalog;
use App\Ledger as L;
use App\Unit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class Family extends Controller
{
    public static function panel($t, $title, $data)
    {
        return view('layouts.campus', $data + compact('t', 'title') + ['u' => auth()->user(), 'role' => 'admin', 'home' => false, 'report' => false]);
    }

    public function index()
    {
        L::requireAdmin();
        $parents = Unit::table('users')->where('role', 'orang_tua')->orderBy('name')->get(['id', 'name', 'email', 'aktif']);
        $links = Unit::table('wali')->get()->groupBy('akun_id');
        $students = Unit::table('mahasiswa')->orderBy('nama')->get()->keyBy('id');

        return self::panel('keluarga', 'Akses orang tua', compact('parents', 'links', 'students'));
    }

    public function save(Request $r)
    {
        L::requireAdmin();
        $r->validate(['mode' => 'required|in:baru,tambah,akses,lepas,sandi']);
        DB::transaction(function () use ($r) {
            $mode = $r->mode;
            if ($mode === 'baru') {
                $d = $r->validate(['email' => 'required|email|max:150|unique:users', 'name' => 'required|string|max:150', 'password' => 'required|string|min:12|max:72']);
                $d['password'] = bcrypt($d['password']);
                $id = L::insert('users', $d + ['role' => 'orang_tua', 'aktif' => 'Ya']);
            } else {
                $id = $r->integer('akun_id');
                $p = Unit::table('users')->where('role', 'orang_tua')->lockForUpdate()->find($id);
                abort_unless($p, 403);
            }
            if ($mode === 'akses' || $mode === 'sandi') {
                if ($mode === 'sandi') {
                    $r->validate(['password' => 'required|string|min:12|max:72']);
                }
                L::update('users', $id, $mode === 'akses' ? ['aktif' => $p->aktif === 'Ya' ? 'Tidak' : 'Ya'] : ['password' => bcrypt($r->password)]);
                DB::table('sessions')->where('user_id', $id)->delete();
            } else {
                $child = $r->integer('anak');
                abort_unless(Unit::table('mahasiswa')->find($child), 403);
                $k = ['mahasiswa_id' => $child, 'akun_id' => $id];
                if ($mode === 'lepas') {
                    Unit::table('wali')->where($k)->delete();
                } else {
                    $r->validate(['hubungan' => 'required|in:Ayah,Ibu,Wali']);
                    L::check(! Unit::table('wali')->where($k)->exists(), 'Anak sudah terhubung.');
                    L::insert('wali', $k + ['hubungan' => $r->hubungan]);
                }
            }
            Catalog::log('Orang tua '.$mode, 'users#'.$id, ['anak' => $child ?? null]);
        });

        return back()->with('ok', 'Akses orang tua diperbarui.');
    }

    public function portal(Request $r)
    {
        $children = Unit::table('mahasiswa')->whereIn('id', Unit::children())->orderBy('nama')->get()->keyBy('id');
        $child = $r->has('anak') ? $children->get($r->integer('anak')) : $children->first();
        abort_if($r->has('anak') && ! $child, 403);
        $bills = Unit::table('tagihan')->where('mahasiswa_id', $child?->id ?? -1)->orderBy('tempo')->get();
        $payments = Unit::table('pembayaran')->where('mahasiswa_id', $child?->id ?? -1)->latest('id')->get();
        $banks = Unit::table('rekening')->get();
        $pending = Unit::table('alokasi')->whereIn('pembayaran_id', $payments->where('status', 'Menunggu')->pluck('id'))->pluck('tagihan_id');
        $fees = Unit::table('jenis')->pluck('nama', 'id');

        return view('orang_tua.dashboard',compact('children','child','bills','payments','banks','pending','fees'));
    }
}
