@php
$rp=fn($n)=>'Rp '.number_format($n,0,',','.');
$role=auth()->user()->role;
$admin=$role==='admin';$operator=in_array($role,['admin','kasir_unit']);$isCentral=in_array($role,App\Unit::CENTRAL);
$sd=$admin&&App\Unit::id()===3;
@endphp
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>{{ $title }} · Fintraya</title>
@foreach(['/campus.css','/ui/style.css','/ui/glass.css','/ui/family.css','/ui/receipts.css'] as $css)<link rel="stylesheet" href="{{ $css }}">@endforeach
<script defer src="/ui/password.js"></script></head><body class="desk">
<div class="topline noprint"><div class="shell row"><x-brand/>
<div class="tabs">@if($role!=='kasir_unit')<a href="/">Dashboard</a>@endif @if($operator)<a class="{{ $t==='entry'?'selected':'' }}" href="/pencatatan">Pencatatan</a>@endif<a class="{{ in_array($t,['report','penerimaan'])?'selected':'' }}" href="/laporan">Laporan</a>@if($role==="yayasan")<a class="{{ $t==='units'?'selected':'' }}" href="/unit">Unit</a>@endif @if($admin||$role==="yayasan")<a class="{{ $t==='accounts'?'selected':'' }}" href="/pengguna">Pengguna</a>@endif</div>
<span class="grow"></span><button class="ghost" data-open="profile">{{ $isCentral?'Yayasan':App\Unit::name() }} · Akun</button><form method="post" action="/logout">@csrf<button>Keluar</button></form></div></div>
<dialog id="profile"><h2>{{ auth()->user()->name }}</h2><form method="post" action="/aksi/sandi">@csrf<label>Sandi lama<input type="password" name="current_password" required></label><label>Sandi baru<input type="password" name="password" minlength="12" required></label><label>Ulangi sandi<input type="password" name="password_confirmation" required></label><button>Ganti sandi</button></form></dialog>
<div class="shell content">
<div class="row"><div><small>FINTRAYA &nbsp; / &nbsp; {{ strtoupper(App\Unit::ROLES[$role]).($isCentral?'':' · '.App\Unit::name()) }}</small><h1>{{ $title }}</h1></div><span class="grow"></span>
@if($role==='yayasan'&&$t==='report')<a class="btn noprint" href="/unit?baru=1">+ Tambah unit</a>@endif
@if($sd&&in_array($t,['entry','report']))<a class="btn ghost noprint" href="/penerimaan-sd">Rekap & impor Excel SD</a>@endif
@if($t==='penerimaan')<a class="btn ghost noprint" href="/laporan">Laporan transaksi</a>@endif</div>
@if(session('ok'))<p class="notice">{{ session('ok') }}</p>@endif
@if($errors->any())<p class="error">{{ $errors->first() }}</p>@endif
@include($t==='penerimaan'?'admin.penerimaan':'receipts.'.$t)
</div>
<script src="/campus.js"></script>
<script>
document.querySelectorAll('dialog').forEach(d=>{if(!d.querySelector('[data-close]')){const b=document.createElement('button');b.textContent='Tutup';b.className='ghost dismiss';b.type='button';b.setAttribute('data-close','');d.prepend(b)}});
document.addEventListener('click',e=>{const el=e.target.closest('[data-open]');if(el)document.getElementById(el.dataset.open).showModal();e.target.closest('[data-close]')?.closest('dialog').close()});
</script></body></html>
