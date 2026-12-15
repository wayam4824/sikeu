<section class="card masterbar"><div class="row"><h2>Master Data</h2><span class="grow"></span><a class="btn" href="/pencatatan">Catat pembayaran</a></div>
<div class="row quick">
@foreach(['mahasiswa'=>'Mahasiswa','prodi'=>'Program studi','periode'=>'Periode akademik','jenis'=>'Jenis biaya','tarif'=>'Tarif','rekening'=>'Rekening'] as $key=>$label)
<a class="btn ghost" href="/m/{{ $key }}">{{ App\Unit::text($label) }}</a>
@endforeach
<a class="btn ghost" href="/pengguna">Pengguna</a><a class="btn ghost" href="/m/penggajian">Penggajian</a></div></section>
@include('shared.dashboard.cards')
@include('shared.dashboard.charts')
@include('shared.dashboard.transactions')
