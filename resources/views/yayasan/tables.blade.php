<section class="card latest" id="ringkasan">
<div class="row"><h2>Rekap per unit</h2><span class="grow"></span><small>{{ $period }}</small></div>
<div class="scroll"><table><thead><tr>@foreach(array_keys($total) as $key)<th>{{ $key }}</th>@endforeach</tr></thead>
<tbody>@foreach($rows as $line)<tr>@foreach($line as $key=>$value)<td>{{ in_array($key,['Unit','Transaksi'])?$value:$rp($value) }}</td>@endforeach</tr>@endforeach
<tr class="sum">@foreach($total as $key=>$value)<td>{{ in_array($key,['Unit','Transaksi'])?$value:$rp($value) }}</td>@endforeach</tr></tbody></table></div>
<p class="note">{{ $desc }}</p></section>
<section class="card latest" id="jenis"><div class="row"><h2>Penerimaan per jenis biaya</h2><span class="grow"></span><small>{{ $period }}</small></div>
<div class="scroll"><table><thead><tr><th>Unit</th><th>Jenis biaya</th><th>Penerimaan</th></tr></thead>
@forelse($types as $line)<tr><td>{{ $line['Unit'] }}</td><td>{{ $line['Jenis biaya'] }}</td><td>{{ $rp($line['Penerimaan']) }}</td></tr>
@empty<tr><td colspan="3">Belum ada penerimaan pada periode ini.</td></tr>@endforelse
</table></div></section>
