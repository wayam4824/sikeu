<form id="pay" method="post" enctype="multipart/form-data" action="/aksi/bayar">@csrf<input type="hidden" name="request_key" value="{{ Str::uuid() }}">
<p>Isi nominal rupiah tanpa tanda titik untuk satu peserta didik. Kosongkan tagihan yang belum ingin dibayar.</p>
@foreach($bills as $b)
<div class="bill"><div>{{ \App\Catalog::label('tagihan',$b) }}<small>Jatuh tempo {{ $b->tempo }} · Sisa {{ $rp($b->sisa) }}</small></div>
<input type="number" name="nilai[{{ $b->id }}]" value="{{ old('nilai.'.$b->id) }}" min="0" max="{{ $b->sisa }}" placeholder="0" aria-label="Nominal tagihan {{ $b->id }}"><button class="ghost all" type="button">Penuh</button></div>
@endforeach
<label>Metode pembayaran<select name="metode" onchange="for(const el of this.form.querySelectorAll('[data-pay]'))el.hidden=el.disabled=el.dataset.pay!==this.value"><option>Tunai</option><option>Transfer</option></select></label>
<fieldset data-pay="Transfer" hidden disabled style="border:0">
<label>Rekening tujuan<select name="rekening_id" required>@foreach(\App\Unit::table('rekening')->get() as $bank)<option value="{{ $bank->id }}">{{ $bank->bank }} · {{ $bank->nomor }} a.n. {{ $bank->pemilik }}</option>@endforeach</select></label>
<label>Referensi bank<input name="referensi" value="{{ old('referensi') }}" required></label><label>Bukti JPG, PNG atau PDF (maks. 3 MB)<input type="file" name="bukti" accept=".jpg,.png,.pdf,.jpeg" required></label>
</fieldset><fieldset data-pay="Tunai" style="border:0">
<label>Uang diterima<input type="number" name="diterima" required></label>
</fieldset><h3 id="sum">Total Rp 0</h3><button>Simpan pembayaran</button></form>