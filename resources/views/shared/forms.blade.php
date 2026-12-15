@if(\App\Catalog::can($t,true)&&($t!=='kampus'||$edit))
<dialog id="editor" aria-labelledby="editorTitle" @if($edit||($errors->any()&&old('modul')===$t&&!old('importing'))) data-show @endif>
<div class="row modalbar"><h2 id="editorTitle">{{ $edit?'Edit':'Tambah' }} {{ $title }}</h2><span class="grow"></span><button type="button" class="bare" data-close aria-label="Tutup formulir"><x-i n="x"/></button></div>
@if($errors->any()&&old('modul')===$t)<div class="error" role="alert">{{ $errors->first() }}</div>@endif
<form method="post" action="/aksi/simpan">@csrf<input type="hidden" name="modul" value="{{ $t }}"><input type="hidden" name="id" value="{{ $edit?->id }}">
<div class="grid">
@foreach(\App\Catalog::fields($t) as $key=>$type)
@continue(str_contains($type,'!'))
@php
$required=!str_contains($type,'?')&&!($edit&&$key==='password');
$kind=trim($type,'?');$value=$key==='password'?'':old($key,$edit->$key??null);
@endphp
<label>{{ ['name'=>'Nama','password'=>'Kata sandi','role'=>'Peran','akun_id'=>'Akun','tempo'=>'Jatuh tempo','terbit'=>'Tanggal terbit','cicilan'=>'Jumlah cicilan','toleransi'=>'Toleransi (hari)','bulan'=>'Bulan','tarif'=>'Tarif per satuan','persen'=>'Persentase (0–100)'][$key]??$name($key) }}{{ $required?' *':'' }}
@if($key==='role')
<input type="hidden" name="role" value="admin"><input readonly value="Master Data · {{ \App\Unit::name() }}">
@elseif(str_starts_with($kind,'@'))
@php
$ref=substr($kind,1);
$opts=$ref==='tagihan'?\App\Catalog::scope($ref)->where('sisa','>',0):\App\Unit::table($ref);
if($ref==='users')$opts->where('role',$t);
if($ref==='pembayaran')$opts->where('status','Sah');
@endphp
<select name="{{ $key }}" @required($required)><option value="">{{ $required?'Pilih…':'—' }}</option>@foreach($opts->get() as $choice)<option value="{{ $choice->id }}" @selected($value==$choice->id)>{{ \App\Catalog::label($ref,$choice) }}</option>@endforeach</select>
@elseif(str_contains($kind,','))
<select name="{{ $key }}" required>@foreach(explode(',',$kind) as $ch)<option @selected($value===$ch) value="{{ $ch }}">{{ \App\Unit::text(ucfirst($ch)) }}</option>@endforeach</select>
@else
<input type="{{ in_array($kind,['date','month','email','password','text'])?$kind:'number' }}" name="{{ $key }}" value="{{ $value }}" @required($required) @if($kind==='password') minlength="12" autocomplete="new-password" @endif>
@endif
</label>
@endforeach
</div>
<p>{{ ['jadwal'=>'Kosongkan kelas/prodi dan angkatan untuk semua peserta didik aktif. Isi 1 untuk sekali bayar dan 0 untuk denda atau toleransi yang tidak berlaku. Bulan wajib untuk tagihan bulanan.','tarif'=>'Kolom opsional kosong berlaku umum. Prioritas tarif berdasarkan prodi, lalu angkatan, lalu jalur.','pegawai'=>'Isi gaji pokok 0 untuk mengikuti skala jabatan, golongan dan kategori saat menghitung gaji.', 'komponen'=>'Bulan kosong berlaku setiap periode. Volume dipakai untuk basis Volume. Isi 1 untuk basis lain.','users'=>'Minimal 12 karakter. Saat mengedit, kosongkan kata sandi untuk mempertahankan sandi lama.','mutasi'=>'Gunakan referensi unik yang sama dengan bukti transfer mahasiswa.','beasiswa'=>'Isi 0 pada nominal atau persentase yang tidak digunakan.'][$t]??'Kolom bertanda * wajib diisi.' }}</p>
<div class="modalfoot row"><button type="button" data-close class="ghost">Batal</button><button><x-i n="check"/>Simpan data</button></div></form></dialog>
@if(in_array($t,['mahasiswa','mutasi','absensi']))
<button class="ghost import" data-open="importer"><x-i n="file-text"/>Impor Excel</button><dialog id="importer" @if(old('importing')) data-show @endif><div class="row"><h2>Impor Excel</h2><span class="grow"></span><button data-close class="bare" aria-label="Tutup"><x-i n="x"/></button></div><p>Gunakan .xlsx dengan judul kolom berikut. Gunakan ID numerik untuk relasi.</p><code>{{ implode(' | ',array_keys(array_filter(\App\Catalog::fields($t),fn($v)=>!str_contains($v,'!')))) }}</code><form class="row" action="/aksi/impor" method="post" enctype="multipart/form-data">@csrf<input name="importing" value="1" type="hidden"><input name="modul" type="hidden" value="{{ $t }}"><input type="file" name="berkas" required accept=".xlsx"><button>Impor</button></form></dialog>
@endif
@endif
@if($t==='tagihan'&&$role==='admin')
<form action="/aksi/denda" method="post" class="card row">@csrf<button>Hitung denda hari ini</button><span>Denda mengikuti jadwal dan batas tiap tagihan.</span></form>
@endif
@if($t==='kas'&&$role==='admin')
@php $opened=\App\Catalog::scope('kas')->where('kasir_id',auth()->id())->where('status','Buka')->exists(); @endphp
<button class="import" data-open="cash">{{ $opened?'Tutup':'Buka' }} sesi kas</button>
<dialog id="cash"><div class="row"><h2>Sesi kas</h2><span class="grow"></span><button class="bare" data-close aria-label="Tutup"><x-i n="x"/></button></div>
<form class="row" action="/aksi/kas" method="post">@csrf<label>{{ $opened?'Total uang fisik termasuk modal':'Modal awal' }}<input name="jumlah" type="number" min="0" required></label><button name="mode" value="{{ $opened?'Tutup':'Buka' }}">{{ $opened?'Tutup':'Buka' }} sesi kas</button></form></dialog>
@endif
@if(($t==='penggajian'&&$role==='admin')||($t==='tutup'&&$role==='admin'))
<button class="import" data-open="month">{{ $t==='tutup'?'Tutup periode':'Hitung gaji' }}</button>
<dialog id="month"><div class="row"><h2>{{ $title }}</h2><span class="grow"></span><button data-close class="bare" aria-label="Tutup"><x-i n="x"/></button></div>
<form action="/aksi/{{ $t==='tutup'?'tutup':'gaji' }}" method="post" class="row" @if($t==='tutup') onsubmit="return confirm('Kunci periode ini dan semua bulan sebelumnya?')" @endif>@csrf<label>Bulan<input name="bulan" type="month" required></label><button>{{ $t==='tutup'?'Kunci sampai bulan ini':'Hitung gaji' }}</button></form></dialog>
@endif
@if($t==='pembayaran'&&($student||$role==='admin'))
<button data-open="checkout" class="import"><x-i n="wallet"/>{{ $student?'Konfirmasi transfer':'Buka loket pembayaran' }}</button>
<dialog id="checkout" @if(request('pilih')||request('cari')||old('request_key')) data-show @endif>
<div class="row modalbar"><h2>{{ $student?'Konfirmasi transfer':'Loket pembayaran' }}</h2><span class="grow"></span><button class="bare" data-close aria-label="Tutup"><x-i n="x"/></button></div>
@if($errors->any())<p class="error">{{ $errors->first() }}</p>@endif
@if(!$student)
<form class="row" method="get"><label>{{ \App\Unit::text('Cari mahasiswa') }}<input name="cari" value="{{ request('cari') }}" placeholder="{{ \App\Unit::text('NIM atau nama') }}" required></label><button>Cari</button><a href="/m/kas">Sesi kas →</a></form>
@if(request('cari'))
<div class="row">@foreach(\App\Unit::table('mahasiswa')->where(fn($q)=>$q->where('nama','like','%'.request('cari').'%')->orWhere('nim','like','%'.request('cari').'%'))->limit(20)->get() as $m)<a href="?pilih={{ $m->id }}">{{ $m->nim }} · {{ $m->nama }}</a>@endforeach</div>
@endif
@endif
@if($student||request('pilih'))
@php
$bills=\App\Catalog::scope('tagihan')->where('sisa','>',0)->when(!$student,fn($q)=>$q->where('mahasiswa_id',request('pilih')))->orderBy('tempo')->get();
@endphp
@if($bills->count())
<form id="pay" method="post" enctype="multipart/form-data" action="/aksi/bayar">@csrf<input type="hidden" name="request_key" value="{{ Str::uuid() }}">
<p>Isi nominal rupiah tanpa tanda titik untuk satu peserta didik. Kosongkan tagihan yang belum ingin dibayar.</p>
@foreach($bills as $b)
<div class="bill"><div>{{ \App\Catalog::label('tagihan',$b) }}<small>Jatuh tempo {{ $b->tempo }} · Sisa {{ $rp($b->sisa) }}</small></div>
<input type="number" name="nilai[{{ $b->id }}]" value="{{ old('nilai.'.$b->id) }}" min="0" max="{{ $b->sisa }}" placeholder="0" aria-label="Nominal tagihan {{ $b->id }}"><button class="ghost all" type="button">Penuh</button></div>
@endforeach
<label>Metode pembayaran<select name="metode" onchange="for(const el of this.form.querySelectorAll('[data-pay]'))el.hidden=el.disabled=el.dataset.pay!==this.value"><option>Tunai</option><option>Transfer</option></select></label>
<fieldset data-pay="Transfer" hidden disabled style="border:0">
<label>Rekening tujuan<select name="rekening_id" required>@foreach(\App\Unit::table('rekening')->get() as $bank)<option value="{{ $bank->id }}">{{ $bank->bank }} · {{ $bank->nomor }} a.n. {{ $bank->pemilik }}</option>@endforeach</select></label>
<label>Referensi bank<input name="referensi" value="{{ old('referensi') }}" required></label><label>Bukti JPG, PNG atau PDF (maks. 3 MB)<input type="file" name="bukti" accept=".jpg,.png,.pdf,.jpeg" required></label>
</fieldset><fieldset data-pay="Tunai" style="border:0">
<label>Uang diterima<input type="number" name="diterima" required></label>
</fieldset><h3 id="sum">Total Rp 0</h3><button>{{ $student?'Kirim untuk verifikasi':'Catat pembayaran' }}</button></form>
@else<p>Tidak ada tagihan tersisa.</p>@endif
@endif</dialog>
@endif
