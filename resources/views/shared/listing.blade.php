<section class="card listing">
@include('shared.filter')
@if($report)<div class="row">@foreach($totals as $k=>$v)<p class="notice">{{ $name($k) }} · {{ $rp($v) }}</p>@endforeach</div>@endif
@if($rows->isEmpty())<p class="empty">Belum ada data yang sesuai.</p>
@else
<div class="scroll"><table><thead><tr>
@if($report)
@foreach(array_keys($rows->first()) as $key)<th>{{ $name($key) }}</th>@endforeach
@else<th>ID</th><th>Aksi</th>@foreach($fields as $key=>$type)<th>{{ $name($key) }}</th>@endforeach<th>Dicatat</th>
@endif
</tr></thead><tbody>
@foreach($rows as $o)
<tr>
@if($report)
@foreach($o as $k=>$v)<td>{{ isset($totals[$k])?$rp($v):$v }}</td>@endforeach
@else
<td>#{{ $o->id }}</td><td>@include('shared.actions')</td>
@foreach($fields as $k=>$type)
<td>
@if($k==='role')Master Data · {{ \App\Unit::name() }}
@elseif($k==='status')<span class="chip {{ in_array($o->$k,['Sah','Lunas','Aktif','Dibayar','Disetujui'])?'green':'' }}">{{ $o->$k }}</span>
@elseif($type==='json')<details><summary>Detail</summary><pre>{{ json_encode(json_decode($o->$k),JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE) }}</pre></details>
@elseif(str_contains($type,'@')){{ \App\Catalog::ref(ltrim($type,'!?@'),$o->$k) }}
@elseif(in_array(trim($type,'!?'),['money','positive','signed'])&&$o->$k!==null){{ $rp($o->$k) }}
@else{{ $o->$k??'—' }}@endif
</td>
@endforeach<td>{{ $o->created_at }}</td>
@endif
</tr>
@endforeach
</tbody></table></div>
@if(!$report)<div class="row pages"><span>{{ $rows->firstItem() }}–{{ $rows->lastItem() }} dari {{ $rows->total() }}</span><span class="grow"></span>@if($rows->previousPageUrl())<a href="{{ $rows->previousPageUrl() }}">← Kembali</a>@endif @if($rows->nextPageUrl())<a href="{{ $rows->nextPageUrl() }}">Lanjut →</a>@endif</div>@endif
@endif
</section>
