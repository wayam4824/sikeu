<dialog id="kas"><h2>{{ $cash?'Tutup':'Buka' }} kas tunai</h2>
@if($cash)<p>Saldo yang diharapkan {{ $rp($cash->modal+$cash->penerimaan) }}</p>@endif
<form method="post" action="/aksi/kas">@csrf<input name="mode" type="hidden" value="{{ $cash?'Tutup':'Buka' }}"><label>{{ $cash?'Uang aktual':'Modal awal' }} (Rp)<input type="number" name="jumlah" min="0" required></label><button>Simpan</button></form></dialog>
@if($admin)
@foreach(['siswa'=>'Tambah siswa','biaya'=>'Tambah biaya siswa','rekening'=>'Daftarkan rekening','mutasi'=>'Catat mutasi bank'] as $mode=>$label)
<dialog id="{{ $mode }}"><h2>{{ $label }}</h2><form method="post" action="/pencatatan">@csrf<input type="hidden" name="mode" value="{{ $mode }}">
@if($mode==='siswa')
<label>NIS / NIM<input name="nim" required></label><label>Nama<input name="nama" required></label><label>Kelas / Prodi<input name="kelas" required></label><label>Angkatan<input name="angkatan" type="number" value="{{ now()->year }}" required></label>
@elseif($mode==='biaya')
<input name="anak" type="hidden" value="{{ $child?->id }}"><p>{{ $child?->nama }} · {{ $child?->nim }}</p>
<label>Komponen<input name="biaya" required list="fees"></label><datalist id="fees">@foreach($fees->merge(App\SchoolBook::FEES)->unique() as $fee)<option value="{{ $fee }}">@endforeach</datalist>
<label>Siklus pembayaran<input name="siklus" required value="{{ now()->format('Y-m') }}"></label><label>Jatuh tempo<input type="date" name="tempo" required></label><label>Nominal (Rp)<input type="number" name="nominal" required min="1"></label>
@elseif($mode==='rekening')
@foreach($banks as $bank)<p>{{ $bank->bank }} · {{ $bank->nomor }} · {{ $bank->pemilik }}</p>@endforeach
<label>Bank<input name="bank" required></label><label>Nomor rekening<input name="nomor" required></label><label>Pemilik<input name="pemilik" required></label>
@else
<label>Rekening<select name="rekening_id" required>@foreach($banks as $bank)<option value="{{ $bank->id }}">{{ $bank->bank }} · {{ $bank->nomor }}</option>@endforeach</select></label>
<label>Tanggal mutasi<input name="tanggal" type="date" required></label><label>Referensi bank<input name="referensi" required></label><label>Jumlah (Rp)<input name="nominal" type="number" min="1" required></label>
@endif<button>Simpan</button></form></dialog>
@endforeach

@endif
