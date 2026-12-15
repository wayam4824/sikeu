<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Fintraya - Financial Information System Triatma Surya Jaya</title><link rel="stylesheet" href="/ui/portal.css"><link rel="stylesheet" href="/ui/glass.css"><script defer src="/ui/password.js"></script></head>
<body class="gate"><main class="portal"><section class="intro"><x-brand/>
<h1>Financial Information System<br><span>Triatma Surya Jaya</span></h1>
<p class="mobile-title">Financial Information System<br>Triatma Surya Jaya</p>
<div class="tags"><span>Yayasan</span><span>Unit</span><span>Siswa / Mahasiswa</span><span>Orang tua</span></div>
<section class="djago"><strong>“DJAGO dalam bekerja, terpercaya dalam mengelola.”</strong><div aria-label="Budaya kerja DJAGO"><span class="culture">Budaya kerja</span>@foreach(['Disiplin','Jujur','Akuntabel','Giat','Objektif'] as $word)<span><b>{{ $word[0] }}</b>{{ substr($word,1) }}</span>@endforeach</div></section>
@include('auth.art')
</section>
<section class="panel"><div class="stamp"><x-i n="landmark"/></div>
@isset($p)
<h1>{{ $p->status==='Sah'?'Kuitansi sah':'Kuitansi tidak berlaku' }}</h1><p>{{ $p->nomor }} · {{ $p->tanggal }}</p><h2>Rp {{ number_format($p->nominal,0,',','.') }}</h2>
@elseif(isset($otp))
<h1>Verifikasi email</h1><p>Masukkan enam digit kode dari email Anda dalam lima menit.</p>
@if($errors->any())<p class="error">{{ $errors->first() }}</p>@endif
<form method="post">@csrf<label for="kode">Kode verifikasi</label><input id="kode" type="text" inputmode="numeric" name="kode" required maxlength="6" autocomplete="one-time-code"><button class="submit">Verifikasi</button></form>
@else
<h1>Selamat datang</h1><p>Masuk untuk melihat atau mencatat pembayaran siswa.</p>
@if($errors->any())<p role="alert" class="error">{{ $errors->first() }}</p>@endif
<form method="post" action="/login">@csrf
<label for="email">Alamat email</label><div class="field"><svg class="ico" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><rect x="2" y="4" width="20" height="16" rx="4"/><path d="M3 6l9 7 9-7"/></svg><input id="email" type="email" name="email" autocomplete="username" value="{{ old('email') }}" required placeholder="nama@yayasan.sch.id"></div>
<label for="password">Kata sandi</label><div class="field"><x-i n="lock-keyhole"/><input id="password" type="password" name="password" required autocomplete="current-password" placeholder="Masukkan kata sandi"></div>
<button class="submit" type="submit">Masuk ke portal <x-i n="arrow-up-right"/></button></form>
<div class="hint"><x-i n="shield-check"/>Fintraya · Penerimaan siswa</div>
@endisset
</section></main></body></html>
