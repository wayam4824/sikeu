@php
use App\Catalog as C;
use App\Reports as R;
use App\Master;
$rp=fn($v)=>'Rp '.number_format($v,0,',','.');
$name=fn($k)=>\App\Unit::text(['unit'=>'Bagian','nim'=>'NIM','nip'=>'NIP','role'=>'Peran','name'=>'Nama','tempo'=>'Jatuh tempo','prodi_id'=>'Program studi'][$k]??ucfirst(str_replace('_',' ',preg_replace('/_id$/','',$k))));
$camp=\App\Unit::table('kampus')->value('nama');
@endphp
@php
$icons=['Master Data'=>'graduation-cap','Penagihan'=>'receipt-text','Transaksi'=>'wallet','Penggajian'=>'users-round','Laporan'=>'chart-no-axes-combined','Sistem'=>'settings-2'];
@endphp
@php
$embedded=$embedded??false;
$canAdd=!$home&&!$report&&C::can($t,true)&&$t!=='kampus';
$alerts=[];
if(C::can('pembayaran')){
$waiting=C::scope('pembayaran')->where('status','Menunggu')->count();
if($waiting)$alerts['/m/pembayaran?status=Menunggu']="$waiting pembayaran menunggu verifikasi";
$soon=C::scope('tagihan')->where('sisa','>',0)->where('tempo','<=',today()->addDays(7)->toDateString())->count();
if($soon)$alerts['/m/tagihan']="$soon tagihan lewat tempo atau jatuh tempo dalam 7 hari";
}
if($role==='admin'){
$payCount=\App\Unit::table('penggajian')->whereIn('status',['Menunggu','Diajukan','Draft','Disetujui'])->count();
if($payCount)$alerts['/m/penggajian']="$payCount periode gaji perlu ditinjau";
}
$initials=collect(explode(' ',$u->name))->take(2)->map(fn($v)=>mb_strtoupper(mb_substr($v,0,1)))->implode('');
@endphp
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>{{ $title }} · Fintraya</title>
<link href="/campus.css?v=3" rel="stylesheet"><link href="/ui/style.css" rel="stylesheet">
@if($home)<script defer src="/ui/chart.js"></script><script defer src="/ui/charts.js"></script>@endif<link rel="stylesheet" href="/ui/glass.css"><script defer src="/ui/password.js"></script><link rel="stylesheet" href="/ui/family.css"><link rel="stylesheet" href="/ui/receipts.css?v=4"></head>
<body>
<div class="shade" data-menu></div>
@include('admin.menu')
<main>
@include('shared.header')
<div class="wrap" id="workspace" data-user="{{ $u->id }}" data-role="{{ $role }}">
@if($embedded)
@include('receipts.panel')
@else
<div class="row titlebar"><div><h1>{{ $home?'Dashboard':$title }}</h1><small>{{ $home?'Unit '.\App\Unit::name().' · '.$camp.' · '.$u->name:($report?'Laporan keuangan':$camp) }}</small></div><span class="grow"></span>
@if($home)<span class="date"><x-i n="calendar-days"/>{{ now()->locale('id')->translatedFormat('l, d F Y') }}</span>
@elseif(!in_array($t,['keluarga','penerimaan']))
<div class="row exports">@foreach(['xlsx'=>'Excel','pdf'=>'PDF'] as $fmt=>$label)<a class="btn ghost" href="{{ request()->fullUrlWithQuery(['export'=>$fmt]) }}"><x-i n="download"/>{{ $label }}</a>@endforeach<button class="ghost" onclick="print()">Cetak</button>
@if($canAdd)<button data-open="editor"><x-i n="plus"/>Tambah data</button>@endif
</div>
@endif</div>

@if(session('ok'))<p class="notice">{{ session('ok') }}</p>@endif
@if($errors->any())<p class="error">{{ $errors->first() }}</p>@endif
@if($home)
    @include($role.'.dashboard')
@else
    @include($role.'.'.$t)
@endif
@endif
<footer>Fintraya - Financial Information System Triatma Surya Jaya · Karanita Tech</footer></div></main>
<script src="/campus.js?v=4"></script><script src="/ui/app.js"></script><script src="/ui/workspace.js"></script></body></html>
