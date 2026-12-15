<div class="desk">
<div class="row titlebar"><div><small>FINTRAYA &nbsp; / &nbsp; {{ strtoupper(App\Unit::ROLES[$role]).($isCentral?'':' · '.App\Unit::name()) }}</small><h1>{{ $title }}</h1></div><span class="grow"></span>
@if($role==='yayasan'&&$t==='report')<a class="btn noprint" href="/unit?baru=1">+ Tambah unit</a>@endif
@if($sd&&in_array($t,['entry','report']))<a class="btn ghost noprint" href="/penerimaan-sd">Rekap & impor Excel SD</a>@endif
@if($t==='penerimaan')<a class="btn ghost noprint" href="/laporan">Laporan transaksi</a>@endif</div>
@if(session('ok'))<p class="notice">{{ session('ok') }}</p>@endif
@if($errors->any())<p class="error">{{ $errors->first() }}</p>@endif
@include($t==='penerimaan'?'admin.penerimaan':'receipts.'.$t)
</div>
