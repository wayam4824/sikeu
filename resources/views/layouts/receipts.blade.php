@php
$rp=fn($n)=>'Rp '.number_format($n,0,',','.');
$u=auth()->user();$role=$u->role;
$admin=$role==='admin';$operator=in_array($role,['admin','kasir_unit']);$isCentral=in_array($role,App\Unit::CENTRAL);
$sd=$admin&&App\Unit::id()===3;
@endphp
@if($operator)
    @include('layouts.campus',['embedded'=>true,'home'=>false,'report'=>false])
@else
    @include('yayasan.dashboard',['embedded'=>true,'tab'=>['units'=>'unit','accounts'=>'akun','report'=>'rekap'][$t],'selected'=>0,'year'=>now()->year,'month'=>0])
@endif
