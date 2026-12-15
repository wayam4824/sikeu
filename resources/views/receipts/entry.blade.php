<div class="fcard">
<div class="row"><h2>Pilih siswa</h2><span class="grow"></span>@if($admin)<button class="ghost" data-open="siswa">+ Siswa</button><button class="ghost" data-open="rekening">Rekening tujuan</button>@endif<button data-open="kas">{{ $cash?'Tutup kas':'Buka kas tunai' }}</button></div>
<form class="row" action="/pencatatan"><label>Cari nama, NIS atau NIM<input type="search" name="cari" value="{{ request('cari') }}" placeholder="Ketik nama atau nomor induk"></label><button>Cari</button></form>
@if(!$child||request()->filled('cari'))
<div class="choices">@forelse($list as $s)<a href="/pencatatan?pilih={{ $s->id }}"><b>{{ $s->nama }}</b><small>{{ $s->nim }}</small></a>@empty<p>Data tidak ditemukan. Tambahkan siswa atau ubah pencarian.</p>@endforelse</div>
@endif</div>
@if($child)
<section class="fbanner"><div class="row"><div>{{ $child->nama }} · {{ $child->nim }} · {{ App\Catalog::ref('prodi',$child->prodi_id) }}<p>Sisa tagihan</p><strong>{{ $rp($bills->sum('sisa')) }}</strong><p>Sudah dibayar {{ $rp($bills->sum('dibayar')) }}</p></div><span class="grow"></span>@if($admin)<button class="ghost" data-open="biaya">+ Biaya siswa</button>@endif<a class="btn ghost" href="/pencatatan">Ganti siswa</a></div></section>
<div class="fcard"><h2>Catat pembayaran</h2>
@if($bills->count())<div class="fscroll"><table><thead><tr><th>Komponen</th><th>Siklus</th><th>Tagihan neto</th><th>Terbayar</th><th>Sisa</th></tr></thead><tbody>
@foreach($bills as $b)<tr><td>{{ $fees[$b->jenis_id] }}</td><td>{{ $b->siklus }}</td><td>{{ $rp($b->sisa+$b->dibayar) }}</td><td>{{ $rp($b->dibayar) }}</td><td>{{ $rp($b->sisa) }}</td></tr>@endforeach</tbody></table></div>@endif
@if($bills->sum('sisa'))
@if(!$cash)<p class="notice">Buka kas tunai sebelum menerima uang tunai. Untuk transfer, pilih rekening tujuan.</p>@endif
@php($bills=$bills->where('sisa','>',0))
@include('receipts.pay')
@else<p>{{ $bills->count()?'Semua biaya sudah lunas.':'Tambahkan biaya siswa untuk mulai mencatat.' }}</p>@endif
</div>
@endif
@if($admin&&count($pending))
<div class="fcard"><div class="row"><h2>{{ count($pending) }} transfer menunggu verifikasi</h2><span class="grow"></span><button data-open="mutasi">Catat mutasi bank</button></div>
@foreach($pending as $p)<details><summary>{{ $people[$p->mahasiswa_id]->nama }} · {{ $rp($p->nominal) }} · {{ $p->referensi }}</summary>
<p>{{ $banks[$p->rekening_id]->bank??'' }} {{ $banks[$p->rekening_id]->nomor??'' }} · {{ $p->nomor }} @if($p->bukti)<a href="/dokumen/bukti/{{ $p->id }}">Unduh bukti</a>@endif</p>
<form class="row" method="post" action="/aksi/putusan" onsubmit="return confirm('Proses keputusan ini?')">@csrf<input type="hidden" name="modul" value="pembayaran"><input type="hidden" name="id" value="{{ $p->id }}"><label>Alasan jika ditolak<input name="catatan"></label><button name="aksi" value="Terima">Verifikasi</button><button name="aksi" value="Tolak" class="ghost">Tolak</button></form></details>@endforeach</div>
@endif
<div class="fcard"><div class="row"><h2>Penerimaan terbaru {{ $child?'· '.$child->nama:'' }}</h2><span class="grow"></span><a href="/laporan">Buka laporan →</a></div>
@forelse($latest as $p)<div class="fline"><div><b>{{ $people[$p->mahasiswa_id]->nama }}</b><small>{{ $p->tanggal }} · {{ $p->metode }}</small></div><b>{{ $rp($p->nominal) }}</b><a href="/dokumen/kuitansi/{{ $p->id }}">Kuitansi ↓</a></div>@empty<p>Belum ada penerimaan.</p>@endforelse</div>
@include('receipts.dialogs')
