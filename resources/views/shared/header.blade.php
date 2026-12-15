<header>
<button class="bare" data-menu aria-controls="sidebar" aria-label="Tampilkan atau sembunyikan menu"><x-i n="panel-left"/></button>
<span class="unit-flag">{{ \App\Unit::name() }}</span><button class="lookup" data-open="finder"><x-i n="search"/>Cari menu… <kbd>Ctrl K</kbd></button><span class="grow"></span>
<button class="bare bell" data-open="alerts" aria-label="Notifikasi"><x-i n="bell"/>@if(count($alerts))<i></i>@endif</button>
<button class="bare identity" data-open="profile" aria-label="Pengaturan akun"><span class="avatar">{{ $initials }}</span><span>{{ $u->name }}<small>{{ \App\Unit::ROLES[$role].' · '.\App\Unit::name() }}</small></span><x-i n="chevron-down"/></button>
</header>
<dialog id="finder"><div class="row"><h2>Cari menu</h2><span class="grow"></span><button class="bare" data-close aria-label="Tutup"><x-i n="x"/></button></div><input id="query" placeholder="Ketik nama menu" type="search" autofocus><div id="results"></div></dialog>
<dialog id="alerts"><div class="row"><h2>Notifikasi</h2><span class="grow"></span><button class="bare" data-close aria-label="Tutup"><x-i n="x"/></button></div>
@forelse($alerts as $link=>$text)<a class="alert notice" href="{{ $link }}">{{ $text }} →</a>@empty<p>Belum ada notifikasi.</p>@endforelse</dialog>
<dialog id="profile" @if($errors->any()&&old('profile')) data-show @endif>
<div class="row"><h2>{{ $u->name }}</h2><span class="grow"></span><button class="bare" data-close aria-label="Tutup"><x-i n="x"/></button></div><p>{{ $u->email }}</p>
<form method="post" action="/aksi/sandi">@csrf<input name="profile" type="hidden" value="1">
@if($errors->any()&&old('profile'))<p class="error">{{ $errors->first() }}</p>@endif
<label>Sandi lama<input type="password" name="current_password" required></label><label>Sandi baru<input type="password" name="password" minlength="12" required></label><label>Ulangi sandi<input type="password" name="password_confirmation" required></label><button>Ganti sandi</button></form>
<form action="/logout" method="post">@csrf<button class="bare"><x-i n="log-out"/>Keluar</button></form></dialog>
