<div class="fcard">
<div class="row"><h2>{{ count($parents) }} akun orang tua</h2><span class="grow"></span><button data-open="baru">+ Buat akun</button><button class="ghost" data-open="tambah">Hubungkan anak</button></div>
<p>Periksa identitas dan hubungan keluarga sebelum memberi akses. Akun hanya dapat melihat anak yang terhubung di unit {{ \App\Unit::name() }}.</p>
@foreach(['baru'=>'Buat akun orang tua','tambah'=>'Hubungkan anak','sandi'=>'Atur ulang sandi'] as $mode=>$label)
<dialog id="{{ $mode }}" @if(old('mode')===$mode) data-show @endif>
<div class="row"><h2>{{ $label }}</h2><span class="grow"></span><button data-close class="ghost">Tutup</button></div>
<form method="post">@csrf<input type="hidden" name="mode" value="{{ $mode }}">
@if($mode==='baru')
<label>Nama orang tua<input name="name" required value="{{ old('name') }}"></label><label>Email<input name="email" type="email" required value="{{ old('email') }}"></label>
@else
<label>Akun<select name="akun_id" required><option value="">Pilih orang tua</option>@foreach($parents as $p)<option value="{{ $p->id }}">{{ $p->name }} · {{ $p->email }}</option>@endforeach</select></label>
@endif
@if($mode!=='tambah')<label>Sandi baru · minimal 12 karakter<input type="password" name="password" required minlength="12" maxlength="72" autocomplete="new-password"></label>@endif
@if($mode!=='sandi')
<label>Anak<select name="anak" required><option value="">Pilih anak</option>@foreach($students as $s)<option value="{{ $s->id }}">{{ $s->nama }} · {{ $s->nim }}</option>@endforeach</select></label>
<label>Hubungan<select name="hubungan" required><option>Ayah</option><option>Ibu</option><option>Wali</option></select></label>
@endif
<button>Simpan</button></form></dialog>
@endforeach
<div class="fscroll"><table><thead><tr><th>Akun</th><th>Anak terhubung</th><th>Akses</th></tr></thead><tbody>
@foreach($parents as $p)
<tr><td>{{ $p->name }}<br>{{ $p->email }}</td><td>
@forelse($links->get($p->id,[]) as $link)
<form class="row" method="post" onsubmit="return confirm('Putuskan akses ke anak ini?')">@csrf<input type="hidden" name="akun_id" value="{{ $p->id }}"><input type="hidden" name="anak" value="{{ $link->mahasiswa_id }}">{{ $link->hubungan }} · {{ $students[$link->mahasiswa_id]->nama }} ({{ $students[$link->mahasiswa_id]->nim }}) <button name="mode" value="lepas" class="ghost">Lepas</button></form>
@empty Belum terhubung @endforelse
</td><td><form class="row" method="post">@csrf<input type="hidden" name="akun_id" value="{{ $p->id }}">{{ $p->aktif==='Ya'?'Aktif':'Nonaktif' }} <button class="ghost" name="mode" value="akses">{{ $p->aktif==='Ya'?'Nonaktifkan':'Aktifkan' }}</button></form></td></tr>
@endforeach</tbody></table></div>
@if(count($parents))<button class="ghost" data-open="sandi">Atur ulang sandi</button>@endif
</div>
