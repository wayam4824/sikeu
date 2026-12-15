<section class="card masterbar">
<h2>Persiapan gaji</h2>
<p>Periksa gaji pokok, kehadiran dan komponen sebelum menghitung gaji bulanan.</p>
<div class="row quick">
@foreach(['pegawai'=>'Penerima gaji','skala'=>'Skala gaji','absensi'=>'Kehadiran','komponen'=>'Komponen gaji','slip'=>'Slip gaji','gaji'=>'Laporan gaji','honor'=>'Honor'] as $key=>$label)
<a class="btn ghost" href="/m/{{ $key }}">{{ $label }}</a>
@endforeach
</div></section>
@include('shared.forms')
@include('shared.listing')
