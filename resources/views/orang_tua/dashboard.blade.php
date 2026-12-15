@php($rp=fn($v)=>'Rp '.number_format($v,0,',','.'))
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>{{ auth()->user()->role==="siswa"?"Portal siswa/mahasiswa":"Portal orang tua" }} · Fintraya</title>
<link rel="stylesheet" href="/campus.css"><link rel="stylesheet" href="/ui/style.css"><link rel="stylesheet" href="/ui/glass.css"><link rel="stylesheet" href="/ui/family.css"><script defer src="/ui/password.js"></script></head>
<body><div class="family"><div class="row">@include('components.brand')<span class="grow"></span><button class="ghost" onclick="document.getElementById('pw').showModal()">Sandi</button><form action="/logout" method="post">@csrf<button>Keluar</button></form></div>
<dialog id="pw"><form method="post" action="/aksi/sandi">@csrf<h2>Ganti sandi</h2><label>Sandi lama<input type="password" name="current_password" required></label><label>Sandi baru<input type="password" name="password" minlength="12" required></label><label>Konfirmasi sandi<input type="password" name="password_confirmation" required></label><button>Simpan</button> <button type="button" class="ghost" onclick="this.closest('dialog').close()">Batal</button></form></dialog>
<p>{{ auth()->user()->role==="siswa"?"Portal siswa/mahasiswa":"Portal orang tua" }} · {{ auth()->user()->name }} · Unit {{ App\Unit::name() }}</p>
@if(session('ok'))<p class="notice">{{ session('ok') }}</p>@endif
@if($errors->any())<p class="error">{{ $errors->first() }}</p>@endif
@if($child)
@if(count($children)>1)<div class="row">@foreach($children as $kid)<a class="btn {{ $kid->id===$child->id?'':'ghost' }}" href="/?anak={{ $kid->id }}">{{ $kid->nama }}</a>@endforeach</div>@endif
<section class="fbanner"><div>{{ $child->nama }} · {{ $child->nim }} · {{ App\Catalog::ref('prodi',$child->prodi_id) }}</div><p>Sisa tagihan</p><strong>{{ $rp($bills->sum('sisa')) }}</strong><p>{{ $bills->where('sisa','>',0)->count() }} tagihan terbuka · Terbayar {{ $rp($bills->sum('dibayar')) }}</p></section>
<div class="fcard"><div class="row"><h2>{{ auth()->user()->role==="siswa"?"Tagihan saya":"Tagihan anak" }}</h2><span class="grow"></span>@if($banks->count()&&$bills->contains(fn($b)=>$b->sisa>0&&!$pending->contains($b->id)))<button onclick="document.getElementById('transfer').showModal()">Kirim bukti transfer</button>@endif</div>
@forelse($bills as $b)
<div class="fline"><div><b>{{ $fees[$b->jenis_id] }} · {{ $b->siklus }}</b><br>{{ $b->sisa?'Jatuh tempo '.date('d/m/Y',strtotime($b->tempo)):'Lunas' }}</div><div>Terbayar {{ $rp($b->dibayar) }}<br><b>{{ $pending->contains($b->id)?'Menunggu verifikasi':'Sisa '.$rp($b->sisa) }}</b></div></div>
@empty<p>Belum ada tagihan.</p>@endforelse
@if(!$banks->count())<p>Hubungi admin unit untuk informasi rekening pembayaran.</p>@endif
</div>
<dialog id="transfer"><div class="row"><h2>Transfer bank</h2><span class="grow"></span><button class="ghost" onclick="this.closest('dialog').close()">Tutup</button></div>
<form action="/aksi/bayar" method="post" enctype="multipart/form-data">@csrf
<input type="hidden" name="metode" value="Transfer"><input type="hidden" name="request_key" value="{{ Str::uuid() }}">
<label>Rekening tujuan<select name="rekening_id" required>@foreach($banks as $bank)<option value="{{ $bank->id }}">{{ $bank->bank }} · {{ $bank->nomor }} · {{ $bank->pemilik }}</option>@endforeach</select></label>
<p>Isi nominal sesuai transfer. Kosongkan tagihan yang tidak dibayar. Saldo berubah setelah verifikasi.</p>
@foreach($bills->where('sisa','>',0) as $b)
@if(!$pending->contains($b->id))<label>{{ $fees[$b->jenis_id] }} · {{ $b->siklus }} · maks. {{ $rp($b->sisa) }}<input type="number" name="nilai[{{ $b->id }}]" min="0" max="{{ $b->sisa }}" placeholder="0"></label>@endif
@endforeach
<p>Total yang dilaporkan <b id="totalBayar">Rp 0</b></p><label>Nomor referensi bank<input name="referensi" maxlength="100" required></label><label>Bukti JPG, PNG atau PDF · maks. 3 MB<input type="file" name="bukti" accept=".jpg,.jpeg,.png,.pdf" required></label><button>Kirim untuk diperiksa</button></form></dialog>
<section class="fcard"><h2>Riwayat pembayaran</h2>
@forelse($payments as $p)<div class="fline"><div>{{ $p->nomor }}<br>{{ $p->tanggal??substr($p->created_at,0,10) }} · {{ $p->metode }}</div><div><b>{{ $rp($p->nominal) }}</b> · {{ $p->status }} @if($p->status==='Sah')<a href="/dokumen/kuitansi/{{ $p->id }}">Unduh kuitansi ↓</a>@endif</div></div>@empty<p>Belum ada pembayaran.</p>@endforelse</section>
@else<div class="fcard">Belum ada data siswa terhubung. Hubungi admin unit.</div>@endif
</div><script>
const transfer=document.querySelector('#transfer form');
transfer?.addEventListener('input',()=>{
 let total=0;
 transfer.querySelectorAll('input[type=number]').forEach(el=>total+=Number(el.value)||0);
 document.getElementById('totalBayar').textContent='Rp '+total.toLocaleString('id-ID');
});
</script></body></html>
