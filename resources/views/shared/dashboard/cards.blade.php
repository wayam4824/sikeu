<div class="stats">
@foreach($stats as [$label,$value,$icon,$detail,$link])
<a class="metric card" href="/m/{{ $link }}">
<div class="row"><i><x-i :n="$icon"/></i>{{ $label }}<span class="grow"></span><x-i n="arrow-up-right"/></div>
<strong>{{ $value }}</strong><small>{{ $detail }}</small>
</a>
@endforeach
</div>
