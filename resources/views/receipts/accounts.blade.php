<section class="fcard">
<div class="row"><h2>{{ $users->total() }} pengguna</h2><span class="grow"></span><button data-open="newUser">+ Tambah pengguna</button></div>
<form action="/pengguna" class="row">
@if($central)<label>Unit<select name="unit"><option value="">Semua unit</option>@foreach($units as $id=>$name)<option value="{{ $id }}" @selected($selected==$id)>{{ $name }}</option>@endforeach</select></label>@endif
<label>Cari nama atau email<input type="search" name="q" value="{{ request('q') }}"></label><button class="ghost">Tampilkan</button></form>
<div class="fscroll"><table><thead><tr><th>Pengguna</th><th>Peran</th><th>Unit</th><th>Status</th><th>Akses</th></tr></thead><tbody>
@foreach($users as $user)
<tr><td><b>{{ $user->name }}</b><small>{{ $user->email }}</small></td><td><span class="roleBadge">{{ $roles[$user->role] }}</span></td>
<td>{{ $units[$user->unit_id]??'Yayasan' }}</td><td>{{ $user->aktif==='Ya'?'Aktif':'Nonaktif' }}</td><td>
@if($user->id===auth()->id())Akun saya
@else
<button class="ghost" data-open="manage{{ $user->id }}">Kelola</button>
<dialog id="manage{{ $user->id }}"><h2>{{ $user->name }}</h2><p>{{ $user->email }} · {{ $roles[$user->role] }}</p>
<form method="post" action="/pengguna" onsubmit="return confirm('Ubah status akses akun ini?')">@csrf<input type="hidden" name="id" value="{{ $user->id }}"><button name="mode" value="akses" class="ghost">{{ $user->aktif==='Ya'?'Nonaktifkan':'Aktifkan' }}</button></form>
@if($user->role==='orang_tua')
<h3>Anak terhubung</h3>
@foreach($links[$user->id]??[] as $link)
@if(isset($kids[$link->mahasiswa_id]))
<form class="row" action="/pengguna" method="post" onsubmit="return confirm('Lepas hubungan ini?')">@csrf<input type="hidden" name="anak" value="{{ $link->mahasiswa_id }}"><input type="hidden" name="id" value="{{ $user->id }}">{{ $kids[$link->mahasiswa_id]->nama }} · {{ $link->hubungan }} <button class="ghost" name="mode" value="lepas">Lepas</button></form>
@endif
@endforeach
<form method="post" action="/pengguna">@csrf<input type="hidden" name="id" value="{{ $user->id }}"><label>Anak lain<select name="anak" required><option value="">Pilih anak</option>@foreach($kids->where('unit_id',$user->unit_id) as $kid)<option value="{{ $kid->id }}">{{ $kid->nama }} · {{ $kid->nim }}</option>@endforeach</select></label><label>Hubungan<select name="hubungan"><option>Ayah</option><option>Ibu</option><option>Wali</option></select></label><button name="mode" value="taut">Hubungkan</button></form>
@elseif($user->role==='siswa')
<p>Profil siswa · {{ $kids->firstWhere('akun_id',$user->id)?->nim }}</p>
@endif
<form action="/pengguna" method="post">@csrf<input type="hidden" name="id" value="{{ $user->id }}"><label>Sandi baru<input type="password" name="password" minlength="12" required maxlength="72" autocomplete="new-password"></label><button name="mode" value="sandi">Atur ulang sandi</button></form></dialog>
@endif</td></tr>
@endforeach</tbody></table></div>
<div class="row">@if($users->previousPageUrl())<a href="{{ $users->previousPageUrl() }}">← Sebelumnya</a>@endif Halaman {{ $users->currentPage() }} / {{ $users->lastPage() }} @if($users->nextPageUrl())<a href="{{ $users->nextPageUrl() }}">Berikutnya →</a>@endif</div>
</section>
<dialog id="newUser"><h2>Tambah pengguna</h2>
<form method="post" action="/pengguna" id="createUser">@csrf<input type="hidden" name="mode" value="baru">
<label>Peran<select name="role" required><option value="">Pilih peran</option>@foreach($roles as $key=>$label)<option value="{{ $key }}" @selected(old('role',request('baru'))===$key)>{{ $label }}</option>@endforeach</select></label>
<label>Unit<select name="unit_id" required><option value="">Pilih unit</option>@foreach($units as $id=>$name)<option value="{{ $id }}" @selected(old('unit_id',$selected)==$id)>{{ $name }}</option>@endforeach</select></label>
<label>Profil siswa / mahasiswa<select name="anak" required><option value="">Pilih nama dan nomor induk</option>@foreach($kids as $kid)<option data-unit="{{ $kid->unit_id }}" data-linked="{{ (int)!!$kid->akun_id }}" value="{{ $kid->id }}" @selected(old('anak')==$kid->id)>{{ $kid->nama }} · {{ $kid->nim }}</option>@endforeach</select><small>Pilih unit terlebih dahulu. Pastikan data siswa sudah ada di Pencatatan.</small></label>
<label>Hubungan<select name="hubungan" required><option>Ayah</option><option>Ibu</option><option>Wali</option></select></label>
<label>Nama pengguna<input name="name" required value="{{ old('name') }}"></label>
<label>Email<input name="email" type="email" required value="{{ old('email') }}"></label>
<label>Sandi awal · minimal 12 karakter<input type="password" name="password" required minlength="12" maxlength="72" autocomplete="new-password"></label>
<button>Simpan pengguna</button></form></dialog>
<script>
const form=document.getElementById('createUser'),fields=form.elements;
function toggleField(name,visible){fields[name].disabled=!visible;fields[name].closest('label').style.display=visible?'block':'none'}
function updateRole(){
 const role=fields['role'].value;
 toggleField('unit_id',!!role&&!['yayasan','pimpinan_yayasan'].includes(role));
 toggleField('anak',['siswa','orang_tua'].includes(role));
 toggleField('hubungan',role==='orang_tua');
 for(const opt of fields.anak.querySelectorAll('[data-unit]')){
 opt.disabled=opt.hidden=opt.dataset.unit!==fields.unit_id.value||(role==='siswa'&&opt.dataset.linked==='1');
 if(opt.disabled&&opt.selected)fields.anak.value='';
 }
}
form.addEventListener('change',updateRole); updateRole();
@if((request('baru')&&!session('ok'))||old('mode')==='baru')document.getElementById('newUser').showModal();@endif
</script>
