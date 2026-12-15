<?php

use App\Http\Controllers\Campus;
use App\Http\Controllers\Directory;
use App\Http\Controllers\Receipts;
use App\Http\Controllers\School;
use App\Http\Controllers\SignIn;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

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
    Route::get('/m/{t}', [Campus::class, 'page'])->where('t', '[a-z-]+');
    Route::get('/pencatatan', [Receipts::class, 'index']);
    Route::get('/laporan', [Receipts::class, 'report']);
    Route::post('/pencatatan', [Receipts::class, 'setup']);
    Route::post('/aksi/{t}', [Campus::class, 'act'])->whereIn('t', ['bayar', 'kas', 'sandi', 'putusan', 'simpan', 'impor', 'terbit', 'denda', 'gaji', 'tahap', 'tutup']);
    Route::get('/dokumen/{kind}/{id}', [Campus::class, 'document'])->whereIn('kind', ['kuitansi', 'bukti', 'slip'])->whereNumber('id');
    Route::get('/penerimaan-sd', [School::class, 'index']);
    Route::post('/penerimaan-sd', [School::class, 'upload'])->middleware('throttle:15,1');
});

Route::middleware('auth')->controller(Directory::class)->group(function () {
    Route::get('/unit', 'units');
    Route::post('/unit', 'createUnit');
    Route::get('/pengguna', 'accounts');
    Route::post('/pengguna', 'save');
});
