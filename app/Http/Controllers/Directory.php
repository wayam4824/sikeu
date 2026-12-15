<?php

namespace App\Http\Controllers;

use App\Ledger as L;
use App\Unit;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class Directory extends Controller
{
    private function authorizeAdmin($onlyFoundation = false)
    {
        $u = auth()->user();
        abort_unless(Unit::allowed($u) && ($u->role === 'yayasan' || (! $onlyFoundation && $u->role === 'admin')), 403);

        return $u->role === 'yayasan';
    }

    public function units()
    {
        $this->authorizeAdmin(true);
        $units = DB::table('units as u')->join('kampus as k', 'k.unit_id', '=', 'u.id')->orderByDesc('u.id')->get(['u.id', 'u.kode', 'k.nama', 'k.alamat', 'k.telepon']);
        $admins = DB::table('users')->where(['role' => 'admin', 'aktif' => 'Ya'])->selectRaw('unit_id,count(*) n')->groupBy('unit_id')->pluck('n', 'unit_id');

        return Receipts::screen('units', 'Unit pendidikan', compact('units', 'admins'));
    }

    public function createUnit(Request $r)
    {
        $this->authorizeAdmin(true);
        $d = $r->validate(['kode' => ['required', 'string', 'regex:/^[a-zA-Z0-9][a-zA-Z0-9_-]{0,9}$/D'], 'nama' => 'required|string|max:120', 'alamat' => 'nullable|string|max:200', 'telepon' => 'nullable|string|max:30']);
        $code = strtoupper($d['kode']);
        L::check($code !== 'YAYASAN', 'Kode YAYASAN khusus untuk pusat.');
        try {
            DB::transaction(function () use ($d, $code) {
                L::check(! DB::table('units')->whereRaw('UPPER(kode)=?', [$code])->exists(), 'Kode unit sudah dipakai.');
                L::check(! DB::table('kampus')->whereRaw('LOWER(nama)=?', [mb_strtolower($d['nama'])])->exists(), 'Nama unit sudah dipakai.');
                $id = DB::table('units')->insertGetId(['kode' => $code]);
                DB::table('kampus')->insert(['unit_id' => $id, 'nama' => $d['nama'], 'alamat' => $d['alamat'] ?? '-', 'telepon' => $d['telepon'] ?? '-', 'created_at' => now(), 'updated_at' => now()]);
            });
        } catch (UniqueConstraintViolationException $e) {
            return back()->withErrors(['Kode unit sudah dipakai.']);
        }

        return redirect('/unit')->with('ok', 'Unit '.$d['nama'].' ditambahkan. Pilih Buat akun Master Data untuk memberi akses.');
    }

    private function roles($central)
    {
        return $central ? Unit::ROLES : array_intersect_key(Unit::ROLES, array_flip(['kasir_unit', 'siswa', 'orang_tua']));
    }

    public function accounts(Request $r)
    {
        $central = $this->authorizeAdmin();
        $roles = $this->roles($central);
        $units = $central ? Unit::names() : [Unit::id() => Unit::name()];
        $r->validate(['unit' => 'nullable|integer', 'q' => 'nullable|string|max:120']);
        if ($r->filled('unit')) {
            abort_unless(isset($units[$r->integer('unit')]), 403);
        }
        $selected = $central ? $r->integer('unit') : Unit::id();
        $users = DB::table('users')->whereIn('role', array_keys($roles))->when($selected, fn ($q) => $q->where('unit_id', $selected))->when($r->filled('q'), fn ($q) => $q->where(fn ($s) => $s->where('name', 'like', '%'.$r->q.'%')->orWhere('email', 'like', '%'.$r->q.'%')))->latest('id')->paginate(25, ['id', 'name', 'email', 'role', 'unit_id', 'aktif'])->withQueryString();
        $kids = DB::table('mahasiswa')->whereIn('unit_id', array_keys($units))->orderBy('nama')->get(['id', 'unit_id', 'nama', 'nim', 'akun_id'])->keyBy('id');
        $links = DB::table('wali')->whereIn('unit_id', array_keys($units))->whereIn('akun_id', $users->pluck('id'))->get()->groupBy('akun_id');

        return Receipts::screen('accounts', 'Pengguna', compact('units', 'roles', 'central', 'selected', 'users', 'kids', 'links'));
    }

    public function save(Request $r)
    {
        $central = $this->authorizeAdmin();
        $roles = $this->roles($central);
        $mode = $r->validate(['mode' => 'required|in:baru,akses,sandi,taut,lepas'])['mode'];
        try {
            DB::transaction(function () use ($central, $roles, $mode, $r) {
                if ($mode === 'baru') {
                    $d = $r->validate(['role' => ['required', Rule::in(array_keys($roles))], 'name' => 'required|string|max:150', 'email' => 'required|email|max:150|unique:users', 'password' => 'required|string|min:12|max:72', 'unit_id' => 'nullable|integer']);
                    $role = $d['role'];
                    $unit = in_array($role, Unit::CENTRAL, true) ? null : ($central ? $r->integer('unit_id') : Unit::id());
                    if (! $central && $r->filled('unit_id')) {
                        abort_unless($r->integer('unit_id') === $unit, 403);
                    }
                    L::check($unit === null || isset(Unit::names()[$unit]), 'Pilih unit terdaftar.');
                    $d['unit_id'] = $unit;
                    $d['password'] = bcrypt($d['password']);
                    $id = DB::table('users')->insertGetId($d + ['aktif' => 'Ya', 'created_at' => now(), 'updated_at' => now()]);
                    if (! in_array($role, Unit::PERSONAL, true)) {
                        return;
                    }
                } else {
                    $id = $r->integer('id');
                    $account = DB::table('users')->whereIn('role', array_keys($roles))->when(! $central, fn ($q) => $q->where('unit_id', Unit::id()))->lockForUpdate()->find($id);
                    abort_unless($account && $id !== auth()->id(), 403);
                    $role = $account->role;
                    $unit = $account->unit_id;
                    if (in_array($mode, ['akses', 'sandi'])) {
                        if ($mode === 'sandi') {
                            $r->validate(['password' => 'required|string|min:12|max:72']);
                        }
                        $change = $mode === 'sandi' ? ['password' => bcrypt($r->password)] : ['aktif' => $account->aktif === 'Ya' ? 'Tidak' : 'Ya'];
                        DB::table('users')->where('id', $id)->update($change + ['updated_at' => now()]);
                        DB::table('sessions')->where('user_id', $id)->delete();

                        return;
                    }
                    abort_unless($role === 'orang_tua', 403);
                }
                $kid = DB::table('mahasiswa')->where('unit_id', $unit)->lockForUpdate()->find($r->integer('anak'));
                L::check($kid, 'Pilih siswa yang terdaftar pada unit yang sama.');
                if ($role === 'siswa') {
                    L::check(! $kid->akun_id, 'Siswa sudah memiliki akun.');
                    DB::table('mahasiswa')->where('id', $kid->id)->update(['akun_id' => $id, 'updated_at' => now()]);

                    return;
                }
                $key = ['akun_id' => $id, 'unit_id' => $unit, 'mahasiswa_id' => $kid->id];
                if ($mode === 'lepas') {
                    DB::table('wali')->where($key)->delete();

                    return;
                }
                $r->validate(['hubungan' => 'required|in:Ayah,Ibu,Wali']);
                DB::table('wali')->insert($key + ['hubungan' => $r->hubungan, 'created_at' => now(), 'updated_at' => now()]);
            });
        } catch (UniqueConstraintViolationException $e) {
            return back()->withErrors(['Email atau hubungan sudah terdaftar.']);
        }

        return back()->with('ok', 'Akses pengguna diperbarui.');
    }
}
