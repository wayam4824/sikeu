@php($num=fn($v)=>number_format($v,0,',','.'))
@if(isset($ready))
<div class="fcard">
<h2>Pratinjau {{ $year }}/{{ $year+1 }} · {{ count($ready) }} siswa siap</h2>
<p>Belum ada perubahan. Perbaiki catatan di Excel sebelum konfirmasi agar saldo awal lengkap. {{ $history?'Pembayaran arsip akan langsung berstatus Sah setelah dikonfirmasi.':'Riwayat pembayaran tidak ikut diimpor.' }} SPP dibagi 12 cicilan, jatuh tempo tanggal {{ $day }}. Biaya lain jatuh tempo {{ $day }} Juli. Saldo awal jatuh tempo 30 Juni {{ $year }}.</p>
<p>Angkatan awal siswa baru diisi {{ $year }} bila L1 bukan ANGKATAN atau nilai kosong. Periksa kembali di menu Siswa.</p>
@if(count($issues))<details open><summary>{{ count($issues) }} catatan pemeriksaan</summary><div style="max-height:210px;overflow:auto">@foreach($issues as $msg)<p>{{ $msg }}</p>@endforeach</div></details>@endif
<div class="fscroll"><table><thead><tr><th>NIS</th><th>Nama</th><th>Kelas</th><th>Saldo awal</th>@foreach(App\SchoolBook::FEES as $fee)<th>{{ $fee }}</th>@endforeach<th>Realisasi</th><th>Sisa</th></tr></thead><tbody>
@foreach($ready as $s)<tr><td>{{ $s['id'] }}</td><td>{{ $s['name'] }}</td><td>{{ $s['class'] }}</td><td>{{ $num(array_sum($s['old'])) }}</td>@foreach($s['budget'] as $v)<td>{{ $num($v) }}</td>@endforeach<td>{{ $num(array_sum($s['paid'])) }}</td><td>{{ $num(array_sum($s['old'])+array_sum($s['budget'])-array_sum($s['paid'])) }}</td></tr>@endforeach
</tbody></table></div>
@if($ready)
<p>{{ collect($ready)->sum(fn($s)=>count($s['history'])) }} pembayaran · Saldo awal {{ $rp(collect($ready)->sum(fn($s)=>array_sum($s['old']))) }} · Anggaran {{ $rp(collect($ready)->sum(fn($s)=>array_sum($s['budget']))) }} · Realisasi {{ $rp(collect($ready)->sum(fn($s)=>array_sum($s['paid']))) }}</p>
<form method="post" enctype="multipart/form-data" action="/penerimaan-sd">@csrf
<input type="hidden" name="tahun" value="{{ $year }}"><input type="hidden" name="hari" value="{{ $day }}"><input type="hidden" name="arsip" value="{{ (int)$history }}">
<label>Pilih ulang berkas yang sama untuk konfirmasi. Berkas asli tidak disimpan di server.<input name="berkas" type="file" required accept=".xlsm,.xlsx"></label>
<label><input style="width:auto" type="checkbox" name="setuju" value="1" required> Saya telah memeriksa saldo awal, pembayaran dan data yang dilewati. Simpan hanya daftar siap di atas.</label>
<button name="mode" value="simpan">Terbitkan tagihan dan simpan</button> <a href="/penerimaan-sd">Batalkan</a></form>
@else<a href="/penerimaan-sd">Kembali</a>@endif
</div>
@else
<div class="fcard noprint">
<div class="row"><h2>Juli {{ $year }} – Juni {{ $year+1 }}</h2><span class="grow"></span><button class="ghost" data-open="imporSD">Impor Excel</button><a class="btn" href="/m/pembayaran">Catat pembayaran</a></div>
<form method="get" class="row">
<label>Tahun awal<input type="number" name="tahun" min="2000" max="2099" value="{{ $year }}" required></label>
<label>Kelas<select name="kelas"><option value="">Semua kelas</option>@foreach($classes as $id=>$nameClass)<option value="{{ $id }}" @selected(request('kelas')==$id)>{{ $nameClass }}</option>@endforeach</select></label>
<label>Komponen<select name="biaya"><option value="">Semua biaya</option>@foreach(App\SchoolBook::FEES as $i=>$fee)<option value="{{ $i }}" @selected(request('biaya')===(string)$i)>{{ $fee }}</option>@endforeach</select></label>
<label>NIS / Nama<input name="cari" value="{{ request('cari') }}"></label>
<label>Laporan<select name="mode">@foreach(['siswa'=>'Per siswa','kelas'=>'Rekap kelas','biaya'=>'Rekap biaya','tunggakan'=>'Tunggakan','jurnal'=>'Jurnal pembayaran'] as $key=>$label)<option value="{{ $key }}" @selected($mode===$key)>{{ $label }}</option>@endforeach</select></label><button>Tampilkan</button></form></div>
<section class="fbanner"><div>SD · {{ $year }}/{{ $year+1 }} · {{ $mode==='tunggakan'?'Tagihan lewat tempo':'Sisa tagihan' }}</div><strong>{{ $rp($summary[$mode==='tunggakan'?'Lewat tempo':'Sisa']) }}</strong><div class="row">
@foreach(['Saldo awal','Anggaran','Realisasi','Lewat tempo'] as $key)<p>{{ $key }} <b>{{ $rp($summary[$key]) }}</b></p>@endforeach</div></section>
<div class="fcard">
<div class="row"><h2>{{ count($rows) }} baris</h2><span class="grow"></span><a class="btn ghost noprint" href="{{ request()->fullUrlWithQuery(['export'=>'xlsx']) }}">Unduh Excel</a><button class="ghost noprint" onclick="print()">Cetak / PDF</button></div>
<p>Saldo awal + anggaran neto − pembayaran sah = sisa. Lewat tempo hanya menghitung cicilan yang sudah melewati tanggal jatuh tempo.</p>
@if($mode==='tunggakan')<p>Kolom per komponen menunjukkan nominal lewat tempo. Kolom lainnya merangkum tagihan yang menunggak.</p>@endif
@if($rows)<div class="fscroll"><table><thead><tr>@foreach(array_keys(reset($rows)) as $col)<th>{{ $col }}</th>@endforeach</tr></thead><tbody>
@foreach($rows as $key=>$line)<tr>@foreach($line as $col=>$value)<td>@if($col==='Nama'&&$mode!=='jurnal')<a href="/m/pembayaran?pilih={{ $ids[$key] }}">{{ $value }}</a>@else{{ is_int($value)||is_float($value)?$num($value):$value }}@endif</td>@endforeach</tr>@endforeach
</tbody></table></div>@else<p>Belum ada data yang sesuai. Periksa pilihan tahun dan kelas.</p>@endif
</div>
<dialog id="imporSD"><div class="row"><h2>Impor awal SD</h2><span class="grow"></span><button class="ghost" data-close>Tutup</button></div>
<p>Gunakan salinan buku kerja. Periksa NIS, nama, kelas dan anggaran F–J di database SISWA. Untuk tunggakan tahun lalu, tambahkan NIS di kolom J lembar TUNGGAKAN TH LALU. Baris tanpa pasangan dilewati. Siswa dengan nama yang sama ditahan untuk verifikasi.</p>
<form method="post" enctype="multipart/form-data" action="/penerimaan-sd">@csrf
<label>Berkas .xlsm / .xlsx · maks. 12 MB<input name="berkas" type="file" accept=".xlsm,.xlsx" required></label>
<label>Tahun mulai Juli<input type="number" name="tahun" value="{{ $year }}" min="2000" max="2099" required></label>
<label>Tanggal jatuh tempo (1–28)<input name="hari" type="number" min="1" max="28" value="10" required></label>
<label>Data<select name="arsip"><option value="1">Anggaran, saldo awal dan pembayaran bulanan</option><option value="0">Hanya anggaran dan saldo awal</option></select></label>
<p>Untuk migrasi awal. Hindari penerbitan ulang tagihan yang sudah diimpor. Data awal akan diperiksa sebelum disimpan.</p>
<button name="mode" value="cek">Periksa berkas</button></form></dialog>
@endif
