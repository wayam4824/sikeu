<!doctype html><html><meta charset="utf-8"><style>body{font:12px Helvetica;color:#172847}header{border-bottom:2px solid #345dee;padding-bottom:14px}h1{font-size:21px}td,th{padding:7px;text-align:left;border-bottom:1px solid #dae0ed;overflow-wrap:anywhere}th{background:#eef3ff}table{border-collapse:collapse;width:100%}small{color:#536589}tr{page-break-inside:avoid}</style><body>
@php($camp=\App\Unit::table('kampus')->first())
<div style="border-bottom:2px solid #345dee;padding-bottom:14px"><b>{{ $camp->nama }}</b> &nbsp; / &nbsp; {{ $title }}<br><small>{{ $camp->alamat }} · {{ $camp->telepon }}</small></div>
@isset($rows)
<h1>{{ $title }}</h1><p>{{ request('dari') }} — {{ request('sampai') }} &nbsp; {{ $rows->count() }} baris</p>
@foreach($totals as $key=>$value) {{ ucfirst($key) }} Rp {{ number_format($value,0,',','.') }} &nbsp; @endforeach
@if($rows->isNotEmpty())
@foreach(array_chunk(array_keys($rows->first()),7) as $keys)
<table style="font-size:10px;margin-top:12px"><thead><tr><th>No</th>@foreach($keys as $key)<th>{{ str_replace('_',' ',$key) }}</th>@endforeach</tr></thead>
@foreach($rows as $row)<tr><td>{{ $loop->iteration }}</td>@foreach($keys as $key)<td>{{ Str::limit($row[$key]??'',200) }}</td>@endforeach</tr>@endforeach</table>
@endforeach
@endif
@elseif($qr)
<h1>{{ $v->nomor }}</h1>{{ App\Catalog::ref('mahasiswa',$v->mahasiswa_id) }} · {{ $v->tanggal }} · {{ $v->metode }}
<table>@foreach(\App\Unit::table('alokasi')->where('pembayaran_id',$v->id)->get() as $a)
<tr><td>{{ App\Catalog::ref('tagihan',$a->tagihan_id) }}</td><td>Rp {{ number_format($a->nominal,0,',','.') }}</td></tr>@endforeach</table>
<h2>Total Rp {{ number_format($v->nominal,0,',','.') }}</h2><p>Diterima Rp {{ number_format($v->diterima,0,',','.') }} · Kembali Rp {{ number_format($v->kembali,0,',','.') }}</p><img width="114" src="data:image/svg+xml;base64,{{ $qr }}"><br>Pindai untuk verifikasi kuitansi
@else
<h1>Slip gaji · {{ $v->bulan }}</h1><p>{{ $v->nama }} · {{ $v->jabatan }} · {{ $v->unit }}</p>
<table>@foreach(json_decode($v->rincian) as $line)<tr><td>{{ $line[0] }}</td><td>{{ $line[1] }}</td><td>Rp {{ number_format($line[2],0,',','.') }}</td></tr>@endforeach</table>
<p>Bruto Rp {{ number_format($v->bruto,0,',','.') }} · Potongan Rp {{ number_format($v->potongan,0,',','.') }}</p>
<h2>Gaji bersih Rp {{ number_format($v->neto,0,',','.') }}</h2>
@endif
<p><small>Fintraya - Financial Information System Triatma Surya Jaya · Dicetak {{ now()->format('d/m/Y H:i') }} WITA</small></p></body></html>
