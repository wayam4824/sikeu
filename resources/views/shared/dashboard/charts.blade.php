<div class="boards charts">
<section class="card"><div class="row"><h2>{{ $caption }}</h2><span class="grow"></span>
@if($money)<select id="period" aria-label="Rentang waktu grafik"><option value="6">6 bulan terakhir</option><option value="12">12 bulan terakhir</option><option value="3">3 bulan terakhir</option></select>@endif</div>
<div class="row charttools"><small id="periodTotal" aria-live="polite"></small><span class="grow"></span>
<div class="switcher"><button data-chart="line" aria-label="Grafik garis" aria-pressed="{{ $money?'true':'false' }}"><x-i n="chart-line"/></button><button data-chart="bar" aria-label="Grafik batang" aria-pressed="{{ $money?'false':'true' }}"><x-i n="chart-column"/></button></div></div>
<div class="plot"><canvas id="flow" role="img" aria-label="{{ $caption }}"></canvas></div>
<details class="srdata"><summary>Data grafik</summary>@foreach($axis as $i=>$label)<div>{{ $label }} · {{ $money?$rp($trend[$i]):$trend[$i] }}</div>@endforeach</details>
</section>
<section class="card"><h2>{{ $donut }}</h2><small>Semua periode</small>
<div class="circle"><canvas id="share" aria-label="{{ $donut }}" role="img"></canvas><div><b>{{ $percent }}%</b><small>{{ $middle }}</small></div></div>
@foreach($breakdown as $key=>$amount)<div class="legend row"><i></i>{{ $key }}<span class="grow"></span><b>{{ $money?$rp($amount):$amount }}</b></div>@endforeach
</section></div>
<script id="series" type="application/json">{!! json_encode(compact('axis','trend','breakdown','money'), JSON_HEX_TAG) !!}</script>
