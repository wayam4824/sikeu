<div class="row">
@if(\App\Catalog::can($t,true)&&\App\Master::editable($t,$o))<a class="edit" href="{{ request()->fullUrlWithQuery(['edit'=>$o->id]) }}"><x-i n="pencil"/>Edit</a>@endif
@if($t==='jadwal'&&$role==='admin'&&$o->status==='Terjadwal')
<form method="post" action="/aksi/terbit" onsubmit="return confirm('Terbitkan seluruh tagihan sesuai jadwal ini?')">@csrf<button name="id" value="{{ $o->id }}">Terbitkan</button></form>
@endif
@if($t==='tagihan')<a href="/m/cicilan?tagihan_id={{ $o->id }}">Cicilan</a>@endif
@if($t==='pembayaran')
@if($o->bukti&&$role==='admin')<a href="/dokumen/bukti/{{ $o->id }}">Bukti</a>@endif
@if($o->status==='Sah')<a href="/dokumen/kuitansi/{{ $o->id }}">Kuitansi ↓</a>@endif
@endif
@if(($o->status??'')==='Menunggu'&&(($role==='admin'&&$t==='pembayaran')||($role==='admin'&&in_array($t,['koreksi','keringanan']))))
<form action="/aksi/putusan" method="post" class="row" onsubmit="return confirm('Simpan keputusan ini?')">@csrf<input type="hidden" name="id" value="{{ $o->id }}"><input type="hidden" name="modul" value="{{ $t }}"><input name="catatan" placeholder="Alasan jika ditolak"><button name="aksi" value="Terima">Terima</button><button class="ghost" name="aksi" value="Tolak">Tolak</button></form>
@endif
@if($t==='penggajian')
<a href="/m/slip?penggajian_id={{ $o->id }}">Rincian</a>
@php($act=match($o->status){'Draft'=>'Ajukan','Diajukan'=>'Validasi','Menunggu'=>'Setujui','Disetujui'=>'Bayar',default=>''})
@if($act!=='')
<form method="post" class="row" action="/aksi/tahap" onsubmit="return confirm('Lanjutkan proses gaji?')">@csrf<input type="hidden" name="id" value="{{ $o->id }}">
@if($act==='Bayar'&&$role==='admin')<input type="date" name="tanggal" required>@endif
<input name="catatan" placeholder="Referensi / alasan">
@if($act!=='')<button name="aksi" value="{{ $act }}">{{ $act }}</button>@endif
@if($act!=='Bayar'||$role==='admin')<button class="ghost" name="aksi" value="Batalkan">Batalkan</button>@endif</form>
@endif
@endif
@if($t==='slip')
@if($o->status==='Dibayar')<a href="/dokumen/slip/{{ $o->id }}">Slip PDF ↓</a>@endif
<details><summary>Komponen</summary>@foreach(json_decode($o->rincian) as $line)<p>{{ $line[0] }} · {{ $rp($line[2]) }}</p>@endforeach</details>
@endif
</div>
