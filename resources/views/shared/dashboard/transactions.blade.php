<section class="card latest"><div class="row"><h2>Transaksi terbaru</h2><span class="grow"></span><a href="/m/pembayaran">Lihat semua <x-i n="arrow-right"/></a></div>
<div class="scroll"><table><thead><tr><th>{{ \App\Unit::text('Mahasiswa') }}</th><th>No. transaksi</th><th>Tanggal</th><th>Metode</th><th>Nominal</th><th>Status</th></tr></thead>
@forelse($recent as $v)
@php($person=\App\Unit::table('mahasiswa')->find($v->mahasiswa_id))
<tr><td><div class="row"><span class="avatar">{{ collect(explode(' ',$person->nama))->take(2)->map(fn($word)=>mb_substr($word,0,1))->implode('') }}</span><div><b>{{ $person->nama }}</b><small>{{ $person->nim }}</small></div></div></td><td>{{ $v->nomor }}</td><td>{{ \Carbon\Carbon::parse($v->tanggal??$v->created_at)->locale('id')->translatedFormat('d M Y') }}</td><td>{{ $v->metode }}</td><td><b>{{ $rp($v->nominal) }}</b></td><td><span class="chip {{ $v->status==='Sah'?'green':'' }}">{{ $v->status }}</span></td></tr>
@empty<tr><td colspan="6">Belum ada transaksi.</td></tr>@endforelse
</table></div></section>
