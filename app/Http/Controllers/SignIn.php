<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;

class SignIn extends Controller
{
    public function submit(Request $r)
    {
        $d = $r->validate(['email' => 'required|email', 'password' => 'required|string|max:256']);
        $key = 'login:'.sha1(strtolower($d['email']).'|'.$r->ip());
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return back()->withErrors(['Tunggu satu menit sebelum mencoba kembali.']);
        }
        $user = User::where('email', $d['email'])->where('aktif', 'Ya')->first();
        if (! \App\Unit::allowed($user) || ! Hash::check($d['password'], $user->password)) {
            RateLimiter::hit($key, 60);

            return back()->withErrors(['Email atau kata sandi tidak sesuai.']);
        }
        if (config('auth.staff_otp')) {
            RateLimiter::hit($key, 60);
            $code = (string) random_int(100000, 999999);
            $r->session()->regenerate();
            $r->session()->put('challenge', ['id' => $user->id, 'hash' => Hash::make($code), 'expires' => time() + 300, 'attempts' => 0, 'version' => sha1($user->password)]);
            Mail::raw("Kode masuk Fintraya Anda $code. Berlaku 5 menit. Jangan bagikan kode ini.", fn ($m) => $m->to($user->email)->subject('Kode masuk Fintraya'));

            return redirect('/otp');
        }
        RateLimiter::clear($key);
        Auth::login($user);
        $r->session()->regenerate();

        return redirect('/');
    }

    public function verify(Request $r)
    {
        $r->validate(['kode' => 'required|digits:6']);
        $c = $r->session()->pull('challenge');
        $user = $c ? User::find($c['id']) : null;
        if (! \App\Unit::allowed($user) || $user->aktif !== 'Ya' || time() > $c['expires'] || $c['version'] !== sha1($user->password)) {
            return redirect('/login')->withErrors(['Silakan masuk kembali.']);
        }
        if (! Hash::check($r->kode, $c['hash'])) {
            if (++$c['attempts'] >= 5) {
                return redirect('/login')->withErrors(['Batas percobaan tercapai.']);
            }
            $r->session()->put('challenge', $c);

            return back()->withErrors(['Kode tidak sesuai.']);
        }
        Auth::login($user);
        $r->session()->regenerate();

        return redirect('/');
    }
}
