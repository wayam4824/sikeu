<aside id="sidebar">
<div class="row"><x-brand/><span class="grow"></span><button class="bare mobile" data-menu aria-label="Tutup menu"><x-i n="x"/></button></div>
<nav><small>Menu utama</small>
<a href="/" class="nav {{ $home?'on':'' }}"><x-i n="layout-dashboard"/>Dashboard</a>
@foreach($groups as $group=>$items)
@php($links=collect($items)->filter(fn($k)=>isset(\App\Reports::LIST[$k])?\App\Reports::permitted($k):\App\Catalog::can($k)))
@if($links->count())
<details @if($links->contains($t)) open @endif><summary><x-i :n="$icons[$group]"/>{{ $group }}<x-i n="chevron-down"/></summary>
@foreach($links as $k)<a href="/m/{{ $k }}" class="nav sub {{ $t===$k?'on':'' }}">{{ \App\Unit::text(\App\Reports::LIST[$k]??\App\Catalog::TABLES[$k][0]) }}</a>@endforeach
</details>
@endif
@endforeach
</nav>
<div class="sidefoot">
<div class="school"><x-i n="landmark"/><div>{{ $camp }}<small>Unit {{ \App\Unit::name() }}</small></div></div>
<form action="/logout" method="post">@csrf<button class="bare"><x-i n="log-out"/>Keluar</button></form></div>
</aside>
