<dialog id="newAccount" aria-labelledby="newAccountTitle" style="width:min(680px,94vw);padding:24px">
<form action="/yayasan/akun" method="post">@csrf
<div class="row"><h2 id="newAccountTitle">Tambah Akun</h2><span class="grow"></span><button type="button" class="bare" aria-label="Tutup" onclick="this.closest('dialog').close()">✕</button></div>
@if($errors->account->any())<p class="error">{{ $errors->account->first() }}</p>@endif
<div class="grid" style="margin:20px 0">
<label>Nama *<input name="name" value="{{ old('name') }}" required></label>
<label>Email *<input name="email" type="email" value="{{ old('email') }}" required></label>
<label>Peran *<select name="role" required><option disabled value="" @selected(!old('role'))>Pilih peran</option>
@foreach(\App\Unit::ACCESS as $key=>$label)<option value="{{ $key }}" @selected(old('role')===$key)>{{ $label }}</option>@endforeach</select></label>
<label>Aktif *<select name="aktif"><option>Ya</option><option @selected(old('aktif')==='Tidak')>Tidak</option></select></label>
<label>Kata sandi *<input type="password" name="password" minlength="12" maxlength="72" autocomplete="new-password" placeholder="Minimal 12 karakter" required></label>
</div>
<p>Yayasan dapat melihat laporan seluruh unit dan membuat akun. Admin hanya mengelola unit yang dipilih.</p>
<div class="row"><span class="grow"></span><button type="button" class="ghost" onclick="this.closest('dialog').close()">Batal</button><button>Simpan data</button></div>
</form></dialog>
@if($errors->account->any())<script>document.getElementById('newAccount').showModal()</script>@endif
