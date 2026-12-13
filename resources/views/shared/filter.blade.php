<form class="row filters">
@if(!$report)<input name="q" value="{{ request('q') }}" placeholder="Cari data…" aria-label="Cari">
@if(isset($fields['status']))<input name="status" value="{{ request('status') }}" placeholder="Status">@endif
@endif
@if($report&&in_array($t,['gaji','honor']))
@foreach(['unit','jabatan','kategori'] as $k)<input name="{{ $k }}" placeholder="{{ $name($k) }}" value="{{ request($k) }}">@endforeach
@else
@foreach(['prodi','periode','jenis'] as $key)
@if(($report||isset($fields[$key.'_id'])||($t==='tagihan'&&$key==='prodi'))&&!$student)
<select name="{{ $key }}_id"><option value="">Semua {{ \App\Unit::text($key) }}</option>@foreach(\App\Unit::table($key)->get() as $opt)<option value="{{ $opt->id }}" @selected(request($key.'_id')==$opt->id)>{{ $opt->nama }}</option>@endforeach</select>
@endif
@endforeach
@if(!$report&&!$student&&in_array($t,['tagihan','mahasiswa']))<input name="angkatan" placeholder="Angkatan" value="{{ request('angkatan') }}">@endif
@if($report)<input name="fakultas"  placeholder="{{ \App\Unit::text('Fakultas') }}" value="{{ request('fakultas') }}"><input name="angkatan" placeholder="Angkatan" value="{{ request('angkatan') }}">@endif
@endif
<label>Dari<input type="date" name="dari" value="{{ request('dari') }}"></label><label>Sampai<input type="date" name="sampai" value="{{ request('sampai') }}"></label>
<button>Filter</button><a href="/m/{{ $t }}">Reset</a></form>
