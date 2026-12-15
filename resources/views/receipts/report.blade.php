<div class="fcard noprint"><form class="row" action="/laporan">
@if($central)<label>Unit<select name="unit"><option value="">Semua unit</option>@foreach(App\Unit::names() as $id=>$name)<option value="{{ $id }}" @selected(request('unit')==$id)>{{ $name }}</option>@endforeach</select></label>@endif
<label>Dari<input type="date" name="dari" value="{{ $from }}" required></label><label>Sampai<input type="date" name="sampai" value="{{ $to }}" required></label>
<label>Rekap<select name="grup">@foreach(['Transaksi','Harian','Bulanan','Unit','Kelas','Komponen','Siswa'] as $g)<option @selected($group===$g)>{{ $g }}</option>@endforeach</select></label>
<label>Nama / NIS / NIM<input name="cari" value="{{ request('cari') }}"></label><button>Tampilkan</button></form></div>
<div class="fbanner"><p>{{ $group }} · {{ $from }} — {{ $to }}</p><strong>{{ $rp($total) }}</strong><p>{{ $count }} transaksi sah</p></div>
<div class="fcard"><div class="row"><h2>Rincian penerimaan</h2><span class="grow"></span><a class="btn ghost noprint" href="{{ request()->fullUrlWithQuery(['export'=>'xlsx']) }}">Unduh Excel</a><button class="noprint" onclick="print()">Cetak / PDF</button></div>
@if($rows->count())<div class="fscroll"><table><thead><tr>@foreach(array_keys($rows->first()) as $col)<th>{{ $col }}</th>@endforeach</tr></thead><tbody>@foreach($rows as $key=>$line)<tr>@foreach($line as $col=>$value)<td>@if(!$central&&$col==='Kuitansi')<a href="/dokumen/kuitansi/{{ $ids[$key] }}">{{ $value }} ↓</a>@else{{ $col==='Jumlah'?$rp($value):$value }}@endif</td>@endforeach</tr>@endforeach</tbody></table></div>
@else<p>Belum ada pembayaran sah pada periode ini.</p>@endif</div>
