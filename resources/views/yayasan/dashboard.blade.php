@php
$embedded=$embedded??false;
$navigation=App\Http\Controllers\Foundation::navigation($u);
@endphp
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Fintraya · {{ $embedded?$title:$navigation[$tab][0] }}</title><link rel="stylesheet" href="/campus.css"><link rel="stylesheet" href="/ui/style.css"><link rel="stylesheet" href="/ui/yayasan.css"><script defer src="/ui/chart.js"></script><script defer src="/ui/yayasan.js"></script><link rel="stylesheet" href="/ui/glass.css"><script defer src="/ui/password.js"></script>@if($embedded)<link rel="stylesheet" href="/ui/family.css"><link rel="stylesheet" href="/ui/receipts.css?v=4">@endif</head>
<body class="foundation">
<header><x-brand/><span class="badge">{{ App\Unit::ROLES[$u->role] }}</span><span class="grow"></span><span class="desktop">{{ $u->name }}</span>
<button class="ghost" onclick="document.querySelector('#account').showModal()" aria-label="Ubah sandi"><x-i n="key-round"/></button>
<form action="/logout" method="post">@csrf<button class="bare"><x-i n="log-out"/>Keluar</button></form></header>
<dialog id="account"><form action="/aksi/sandi" method="post">@csrf<h2>Ganti kata sandi</h2>
<label>Sandi lama<input type="password" name="current_password" required></label><label>Sandi baru<input type="password" name="password" required minlength="12"></label><label>Ulangi sandi<input type="password" name="password_confirmation" required></label><button>Simpan</button> <button type="button" class="ghost" onclick="this.closest('dialog').close()">Batal</button></form></dialog>

@php
$link=fn($page,$extra=[])=>url('/').'?'.http_build_query(array_merge(['halaman'=>$page,'unit'=>$selected?:null,'tahun'=>$year,'bulan'=>$month?:null],$extra));
$timed=in_array($tab,['ringkasan','laporan','gaji','penerimaan']);
@endphp
<nav class="topnav" aria-label="Menu yayasan">@foreach($navigation as $key=>[$name,$icon])
<a href="{{ $link($key) }}" @if($tab===$key) aria-current="page" @endif><x-i :n="$icon"/>{{ $name }}</a>
@endforeach<a href="/laporan" @if($tab==='rekap') aria-current="page" @endif><x-i n="receipt-text"/>Rekap penerimaan</a></nav>
<main><div class="wrap">
@if($embedded)
@include('receipts.panel')
@else
<section class="hero"><div><div class="kicker"><span></span> {{ strtoupper(App\Unit::ROLES[$u->role]) }} &nbsp; / &nbsp; {{ strtoupper($scope) }}</div>
<h1>{{ $tab==='ringkasan'?'Ringkasan keuangan':$navigation[$tab][0] }}</h1><p>{{ $info }}</p></div>
<div class="row">
@if($u->role==='yayasan'&&in_array($tab,['unit','ringkasan']))<a class="btn" href="/unit">Kelola unit</a><a class="btn" href="/unit?baru=1">+ Tambah unit</a>@endif
@if($tab==='akun')<a class="btn" href="/pengguna">Kelola pengguna</a>
@elseif($tab==='laporan')
@foreach(['xlsx'=>'Excel','pdf'=>'PDF'] as $fmt=>$label)<a class="btn" href="{{ $link('laporan',['export'=>$fmt]) }}"><x-i n="download"/>{{ $label }}</a>@endforeach<button class="ghost" onclick="print()">Cetak</button>
@else<a class="btn" href="{{ $link('laporan') }}">Buka laporan <x-i n="arrow-up-right"/></a>@endif
</div></section>
@if($errors->any())<p class="error">{{ $errors->first() }}</p>@endif @if(session('ok'))<p class="notice">{{ session('ok') }}</p>@endif
<form class="card row period" action="/" method="get">
<input type="hidden" name="halaman" value="{{ $tab }}"><label>Unit pendidikan<select name="unit">@if($u->role!=='pimpinan_unit')<option value="">Semua unit</option>@endif @foreach($directory as $id=>$name)<option value="{{ $id }}" @selected($id===$selected)>{{ $name }}</option>@endforeach</select></label>
@if($timed)<label>Tahun<input type="number" min="1900" max="2200" required name="tahun" value="{{ $year }}"></label>
<label>Bulan<select name="bulan"><option value="">Setahun penuh</option>@for($i=1;$i<=12;$i++)<option value="{{ $i }}" @selected($month===$i)>{{ today()->startOfYear()->month($i)->locale('id')->translatedFormat('F') }}</option>@endfor</select></label>
@else<input type="hidden" name="tahun" value="{{ $year }}"><input type="hidden" name="bulan" value="{{ $month?:null }}">@endif
<button><x-i n="list-filter"/>Tampilkan</button><a href="/?halaman={{ $tab }}">Reset</a>
</form>
@if($tab==='ringkasan'||$tab==='laporan')
<div class="stats">
@foreach([['Penerimaan','wallet-minimal',$total['Transaksi'].' transaksi sah','penerimaan'],['Gaji bersih','banknote','Dibayar pada '.$period,'gaji'],['Sisa tagihan','receipt-text','Seluruh periode','piutang'],['Menunggak','clock-3','Per '.$today,'piutang']] as [$key,$icon,$caption,$dest])
<a href="{{ $link($dest) }}" class="metric card"><div class="row"><i><x-i :n="$icon"/></i>{{ $key }}<span class="grow"></span><x-i n="arrow-up-right"/></div><strong>{{ $rp($total[$key]) }}</strong><small>{{ $caption }}</small></a>
@endforeach</div>
@if($tab==='ringkasan')
<div class="boards charts"><section class="card"><h2>Arus pembayaran</h2><small>{{ $period }} · {{ $scope }}</small><div class="plot"><canvas id="tren" aria-label="Penerimaan dan gaji" role="img"></canvas></div></section>
<section class="card"><h2>{{ $selected?'Jenis biaya':'Kontribusi unit' }}</h2><small>Penerimaan · {{ $period }}</small>
@php($parts=$selected?$types->pluck('Penerimaan','Jenis biaya'):$rows->pluck('Penerimaan','Unit'))
@forelse($parts as $label=>$amount)
<a href="{{ $selected?$link('laporan'):$link('ringkasan',['unit'=>array_search($label,$directory)]) }}" class="line"><div class="row">{{ $label }}<span class="grow"></span><b>{{ $rp($amount) }}</b></div><progress value="{{ $amount }}" max="{{ max(1,$total['Penerimaan']) }}"></progress></a>
@empty<p>Belum ada penerimaan.</p>@endforelse</section></div>
@endif
@include('yayasan.tables')
@else
@if(in_array($tab,['penerimaan','piutang','gaji']))
@php($metric=match($tab){'penerimaan'=>'Penerimaan','piutang'=>'Menunggak','gaji'=>'Gaji bersih'})
<div class="summaryline"><span>Total {{ strtolower($metric) }}</span><strong>{{ $rp($total[$metric]) }}</strong></div>
@endif
<section class="card latest"><div class="row"><h2>{{ $embedded?$title:$navigation[$tab][0] }}</h2><span class="grow"></span><small>{{ $pager?->total()??count($detail) }} baris</small></div>
<div class="scroll"><table><thead><tr>@foreach($labels as $label)<th>{{ $label }}</th>@endforeach</tr></thead><tbody>
@forelse($detail as $line)<tr>@foreach($line as $i=>$value)<td>
@if($i===0&&$tab!=='akun')<a href="{{ $link('ringkasan',['unit'=>array_search($value,$directory)]) }}">{{ $value }} ↗</a>
@else{{ $value }}@endif</td>@endforeach</tr>
@empty<tr><td colspan="{{ count($labels) }}">Belum ada data untuk pilihan ini.</td></tr>@endforelse
</tbody></table></div>
@if($pager && $pager->hasPages())<div class="row pages">
@if($pager->previousPageUrl())<a href="{{ $pager->previousPageUrl() }}">← Kembali</a>@endif
<span class="grow"></span>{{ $pager->currentPage() }} / {{ $pager->lastPage() }}
@if($pager->nextPageUrl())<a href="{{ $pager->nextPageUrl() }}">Berikutnya →</a>@endif</div>@endif
</section>
@endif
@endif
<footer>Fintraya - Financial Information System Triatma Surya Jaya</footer></div></main>
@if($embedded)
<script src="/ui/workspace.js"></script>
@else
<script id="data"  type="application/json">{!! json_encode(compact('axis','in','out'),JSON_HEX_TAG) !!}</script>
@endif</body></html>
