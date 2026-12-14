<?php

use App\Http\Controllers\Campus;
use App\Http\Controllers\Family;
use App\Http\Controllers\School;
use App\Http\Controllers\SignIn;
use App\Unit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rule;

Route::get('/login', fn () => view('auth.login'))->name('login');
Route::post('/login', [SignIn::class, 'submit'])->middleware(['guest', 'throttle:90,1']);
Route::get('/otp', fn () => session()->has('challenge') ? view('auth.login', ['otp' => true]) : redirect('/login'));
Route::post('/otp', [SignIn::class, 'verify'])->middleware(['guest', 'throttle:10,1']);
Route::get('/cek/{token}', function ($token) {
    $p = DB::table('pembayaran')->where('token', $token)->first(['nomor', 'tanggal', 'status', 'nominal']);
    abort_unless($p, 404);

    return view('auth.login', compact('p'));
})->middleware('throttle:60,1');
Route::middleware('auth')->group(function () {
    Route::post('/logout', function (Request $r) {
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return redirect('/login');
    });
    Route::get('/', [Campus::class, 'page']);
    Route::get('/m/{t}', [Campus::class, 'page']);
    Route::post('/aksi/{t}', [Campus::class, 'act']);
    Route::get('/dokumen/{kind}/{id}', [Campus::class, 'document'])->whereNumber('id');
});

Route::post('/yayasan/akun', function (Request $r) {
    abort_unless(Unit::allowed($r->user()) && $r->user()->role === 'yayasan', 403);
    $data = $r->validateWithBag('account', [
        'name' => 'required|string|max:150', 'email' => 'required|email|max:150|unique:users',
        'role' => ['required', Rule::in(array_keys(Unit::ACCESS))],
        'password' => 'required|string|min:12|max:72', 'aktif' => 'required|in:Ya,Tidak',
    ]);
    $unit = $data['role'] === 'yayasan' ? null : array_search($data['role'], array_map('strtolower', Unit::NAMES), true);
    abort_if($unit === false, 422);
    $data['unit_id'] = $unit;
    $data['role'] = $unit ? 'admin' : 'yayasan';
    $data['password'] = bcrypt($data['password']);
    DB::table('users')->insert($data + ['created_at' => now(), 'updated_at' => now()]);

    return redirect('/?halaman=akun')->with('ok', 'Akun '.Unit::ACCESS[$r->input('role')].' berhasil dibuat.');
})->middleware('auth');

Route::middleware('auth')->group(function () {
    Route::get('/keluarga', [Family::class, 'index']);
    Route::post('/keluarga', [Family::class, 'save']);
    Route::get('/penerimaan-sd', [School::class, 'index']);
    Route::post('/penerimaan-sd', [School::class, 'upload'])->middleware('throttle:15,1');
});
