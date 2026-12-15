<section class="fbanner"><div class="row"><div><strong>{{ count($units) }} unit</strong><p>Setiap unit memiliki data siswa dan penerimaan sendiri.</p></div><span class="grow"></span><button class="ghost" data-open="newUnit">+ Tambah unit</button></div></section>
<div class="unitgrid">
@foreach($units as $unit)
<section class="fcard"><div class="row"><b class="roleBadge">{{ $unit->kode }}</b><span class="grow"></span><small>{{ $admins[$unit->id]??0 }} akun Master Data aktif</small></div>
<h2>{{ $unit->nama }}</h2>
@if($unit->alamat!=='-')<p>{{ $unit->alamat }}</p>@endif
@if($unit->telepon!=='-')<p>{{ $unit->telepon }}</p>@endif
<div class="row"><a class="btn ghost" href="/pengguna?unit={{ $unit->id }}&baru=admin">Buat akun Master Data</a><a href="/laporan?unit={{ $unit->id }}">Laporan →</a></div></section>
@endforeach</div>
<dialog id="newUnit"><h2>Tambah unit</h2><form action="/unit" method="post">@csrf
<label>Kode unit<input required name="kode" pattern="[a-zA-Z0-9][a-zA-Z0-9_-]{0,9}" maxlength="10" value="{{ old('kode') }}" placeholder="Contoh: SMP01"></label>
<label>Nama unit<input required name="nama" value="{{ old('nama') }}" maxlength="120" placeholder="Contoh: SMP Triatma"></label>
<label>Alamat (opsional)<input name="alamat" value="{{ old('alamat') }}"></label>
<label>Telepon (opsional)<input name="telepon" value="{{ old('telepon') }}"></label>
<button>Simpan unit</button></form></dialog>
@if(request('baru')||old('kode'))<script>document.getElementById('newUnit').showModal()</script>@endif
