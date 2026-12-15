<?php

namespace App\Http\Controllers;

use App\Catalog as C;
use App\Dashboard;
use App\Ledger as L;
use App\Master;
use App\Payroll;
use App\Reports;
use App\Unit;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use OpenSpout\Reader\XLSX\Reader;

class Campus extends Controller
{
    public function page(Request $r, $t = 'home')
    {
        $u = $r->user();
        if (! Unit::allowed($u)) {
            auth()->logout();
            abort(403);
        }
        $r->validate(['dari' => 'nullable|date_format:Y-m-d', 'sampai' => 'nullable|date_format:Y-m-d', 'export' => 'nullable|in:xlsx,pdf']);
        $role = $u->role;
        if ($r->is('/')) {
            if (in_array($role, Unit::PERSONAL, true)) {
                return app(Family::class)->portal($r);
            }
            if (in_array($role, ['yayasan', 'pimpinan_yayasan', 'pimpinan_unit'], true)) {
                return app(Foundation::class)->index($r);
            }
            if ($role === 'kasir_unit' || $r->hasAny(['pilih', 'cari'])) {
                return app(Receipts::class)->index($r);
            }
        }
        abort_unless($role === 'admin', 403);
        if ($t === 'users') {
            return redirect('/pengguna');
        }
        $student = false;
        $report = isset(Reports::LIST[$t]);
        $home = $t === 'home';
        $edit = null;
        $rows = collect();
        $fields = [];
        $totals = [];
        $title = $home ? 'Ringkasan' : ($report ? Reports::LIST[$t] : (C::TABLES[$t][0] ?? abort(404)));
        if ($report) {
            $rows = Reports::report($t, $r);
        } elseif (! $home) {
            $q = C::scope($t);
            $fields = array_diff_key(C::fields($t), array_flip(['password', 'bukti', 'token', 'request_key', 'rincian']));
            if ($student) {
                $fields = array_diff_key($fields, array_flip(['petugas_id', 'pemeriksa_id', 'pembuat_id', 'kas_id', 'jadwal_id']));
            }
            if ($r->filled('edit')) {
                abort_unless(C::can($t, true), 403);
                $edit = (clone $q)->find($r->integer('edit'));
                abort_unless($edit && Master::editable($t, $edit), 404);
            }
            foreach (['status', 'mahasiswa_id', 'pegawai_id', 'periode_id', 'jenis_id', 'bulan', 'angkatan', 'prodi_id', 'penggajian_id', 'tagihan_id'] as $k) {
                if (isset($fields[$k]) && $r->filled($k)) {
                    $q->where($k, $r->$k);
                }
            }
            if ($t === 'tagihan' && ! $student && ($r->filled('prodi_id') || $r->filled('angkatan'))) {
                $members = Unit::table('mahasiswa')->select('id');
                foreach (['prodi_id', 'angkatan'] as $filter) {
                    if ($r->filled($filter)) {
                        $members->where($filter, $r->input($filter));
                    }
                }
                $q->whereIn('mahasiswa_id', $members);
            }
            if ($r->filled('q')) {
                $term = '%'.$r->input('q').'%';
                $q->where(function ($x) use ($fields, $term) {
                    $x->where('id', 'like', $term);
                    foreach ($fields as $k => $type) {
                        if (! str_contains($type, '@') && $type !== 'password') {
                            $x->orWhere($k, 'like', $term);
                        }
                    }
                    foreach (['mahasiswa' => 'nim', 'pegawai' => 'nip'] as $m => $n) {
                        if (isset($fields[$m.'_id'])) {
                            $x->orWhereIn($m.'_id', Unit::table($m)->select('id')->where(fn ($z) => $z->where('nama', 'like', $term)->orWhere($n, 'like', $term)));
                        }
                    }
                });
            }
            $date = isset($fields['tanggal']) ? 'tanggal' : (isset($fields['tempo']) ? 'tempo' : 'created_at');
            if ($r->filled('dari')) {
                $q->whereDate($date, '>=', $r->dari);
            }
            if ($r->filled('sampai')) {
                $q->whereDate($date, '<=', $r->sampai);
            }
            $q->orderByDesc('id');
            $rows = $r->filled('export') ? $q->get() : $q->paginate(18)->withQueryString();
        }
        if (! $home && ($report || $r->filled('export'))) {
            if (! $report) {
                $rows = $rows->map(function ($v) use ($fields) {
                    $row = ['id' => $v->id];
                    foreach ($fields as $k => $type) {
                        if ($k === 'role') {
                            $row[$k] = 'Master Data · '.Unit::name();

                            continue;
                        }
                        $row[$k] = str_contains($type, '@') ? C::ref(ltrim($type, '!?@'), $v->$k) : $v->$k;
                    }

                    return $row;
                });
            }
            foreach (['bruto', 'neto', 'potongan', 'honor', 'tunggakan', 'penerimaan', 'nominal', 'sisa', 'dibayar'] as $k) {
                if (isset($rows->first()[$k])) {
                    $totals[$k] = $rows->sum($k);
                }
            }
            if ($r->export === 'xlsx') {
                return Reports::xlsx($t, $rows);
            }
            if ($r->export === 'pdf') {
                return Reports::pdf($t, view('documents.print', compact('title', 'rows', 'totals'))->render(), true);
            }
        }

        $title = Unit::text($title);

        return view('layouts.campus', compact('u', 'role', 'student', 't', 'title', 'report', 'home', 'edit', 'rows', 'fields', 'totals') + ($home ? Dashboard::data($student) : []));
    }

    public function act(Request $r, $t)
    {
        abort_unless(Unit::allowed($r->user()), 403);
        if (! in_array($t, ['sandi', 'kas', 'bayar'], true)) {
            L::requireAdmin();
        }
        if ($t === 'simpan') {
            abort_unless(is_string($r->modul) && $r->modul !== 'users' && C::can($r->modul, true), 403);
        }
        if (in_array($r->user()->role, Unit::PERSONAL, true)) {
            abort_unless($t === 'sandi' || ($t === 'bayar' && $r->input('metode') === 'Transfer'), 403);
        }
        if (in_array($r->user()->role, ['pimpinan_unit', 'pimpinan_yayasan', 'yayasan'], true) && $t !== 'sandi') {
            abort(403);
        }
        if (! in_array($r->user()->role, Unit::CENTRAL, true)) {
            Unit::id();
        }
        $id = $r->integer('id');
        $role = $r->user()->role;
        abort_unless($r->user()->aktif === 'Ya', 403);
        $file = null;
        try {
            if ($t === 'bayar') {
                $r->validate(['metode' => 'required|in:Tunai,Transfer']);
            }
            if ($t === 'bayar' && $r->input('metode') === 'Transfer') {
                if (! in_array($role, Unit::PERSONAL, true)) {
                    Unit::operator();
                }
                $r->validate(['bukti' => 'required|file|mimes:jpg,jpeg,png,pdf|max:3072', 'rekening_id' => ['required', 'integer', Rule::exists('rekening', 'id')->where('unit_id', Unit::id())], 'referensi' => 'required|string|max:100']);
                $file = $r->file('bukti')->store('bukti', 'local');
                L::check($file, 'Gagal menyimpan bukti.');
            }
            $message = DB::transaction(function () use ($r, $t, $id, $role, $file) {
                $r->validate(['catatan' => 'nullable|string|max:200', 'tanggal' => 'nullable|date_format:Y-m-d|before_or_equal:today']);
                $note = $r->catatan;
                switch ($t) {
                    case 'simpan':
                        Master::save($r->modul, $r->all(), $id);
                        break;
                    case 'impor':
                        $r->validate(['berkas' => 'required|file|mimes:xlsx|max:4096', 'modul' => 'required|in:mahasiswa,absensi,mutasi']);
                        $table = $r->modul;
                        abort_unless(C::can($table, true), 403);
                        $reader = new Reader;
                        $reader->open($r->file('berkas')->path());
                        $n = 0;
                        foreach ($reader->getSheetIterator() as $sheet) {
                            foreach ($sheet->getRowIterator() as $row) {
                                $values = array_map(fn ($v) => $v instanceof \DateTimeInterface ? $v->format('Y-m-d') : (trim((string) $v) === '' ? null : trim((string) $v)), $row->toArray());
                                if (! isset($header)) {
                                    $header = $values;

                                    continue;
                                }
                                L::check(count($header) >= count($values) && $n < 5000, 'Periksa kolom atau batas 5.000 baris.');
                                Master::save($table, array_combine($header, array_pad($values, count($header), null)));
                                $n++;
                            }break;
                        }
                        $reader->close();

                        return "$n baris berhasil diimpor.";
                    case 'terbit':
                        L::requireAdmin();

                        return L::publish($id).' tagihan baru diterbitkan.';
                    case 'denda':
                        L::requireAdmin();
                        L::fines();
                        break;
                    case 'bayar':
                        $d = $r->validate(['nilai' => 'required|array|max:100', 'nilai.*' => 'nullable|integer|min:0|max:999999999999', 'request_key' => 'required|uuid', 'diterima' => ($file === null ? 'required' : 'nullable').'|integer|min:0|max:9999999999999', 'referensi' => 'nullable|string|max:100', 'rekening_id' => 'nullable|integer']);
                        $pid = L::pay($d, $file);
                        $p = Unit::table('pembayaran')->find($pid);

                        return $p->nomor.($file === null ? ' • Kembalian Rp '.number_format($p->kembali, 0, ',', '.') : ' • Menunggu verifikasi');
                    case 'kas':
                        Unit::operator();
                        L::open();
                        L::lock('users', auth()->id());
                        $r->validate(['jumlah' => 'required|integer|min:0|max:999999999999', 'mode' => 'required|in:Buka,Tutup']);
                        $s = Unit::table('kas')->where(['kasir_id' => auth()->id(), 'status' => 'Buka'])->lockForUpdate()->first();
                        if ($r->mode === 'Buka') {
                            L::check(! $s, 'Sesi masih aktif.');
                            $id = L::insert('kas', ['kasir_id' => auth()->id(), 'modal' => $r->jumlah, 'penerimaan' => 0, 'status' => 'Buka']);
                        } else {
                            L::check($s, 'Sesi belum dibuka.');
                            $id = $s->id;
                            L::update('kas', $id, ['status' => 'Tutup', 'aktual' => $r->jumlah, 'selisih' => $r->jumlah - $s->modal - $s->penerimaan]);
                        }
                        C::log($r->mode, "kas#$id", ['jumlah' => $r->jumlah]);
                        break;
                    case 'putusan':
                        L::requireAdmin();
                        $r->validate(['modul' => 'required|in:pembayaran,koreksi,keringanan', 'aksi' => 'required|in:Terima,Tolak', 'catatan' => 'required_if:aksi,Tolak|nullable|string|max:200']);
                        L::decide($r->modul, $id, $r->aksi === 'Terima', $note);
                        break;
                    case 'gaji':
                        $r->validate(['bulan' => 'required|date_format:Y-m']);
                        Payroll::generate($r->bulan);
                        break;
                    case 'tahap':
                        Payroll::step($id, $r->aksi, $note, $r->tanggal);
                        break;
                    case 'tutup':
                        L::requireAdmin();
                        $r->validate(['bulan' => 'required|date_format:Y-m']);
                        L::check($r->bulan < now()->format('Y-m'), 'Pilih bulan yang telah selesai.');
                        L::open($r->bulan);
                        L::check(! Unit::table('kas')->where('status', 'Buka')->exists() && ! Unit::table('penggajian')->where('bulan', '<=', $r->bulan)->whereNotIn('status', ['Dibayar', 'Dibatalkan'])->exists(), 'Tutup kas dan selesaikan gaji dahulu.');
                        L::insert('tutup', ['bulan' => $r->bulan, 'petugas_id' => auth()->id()]);
                        C::log('Tutup periode', $r->bulan);
                        break;
                    case 'sandi':
                        $r->validate(['current_password' => 'required|current_password', 'password' => 'required|string|min:12|max:72|confirmed']);
                        DB::table('sessions')->where('user_id', $r->user()->id)->delete();
                        $r->user()->update(['password' => $r->password]);
                        $r->session()->regenerate();
                        if (! in_array($role, Unit::CENTRAL, true)) {
                            C::log('Ganti sandi', 'users#'.auth()->id());
                        }
                        break;
                    default:abort(404);
                }

                return 'Data berhasil disimpan.';
            });
        } catch (\Throwable $e) {
            if ($file) {
                Storage::disk('local')->delete($file);
            }
            if ($t === 'impor' && str_starts_with(get_class($e), 'OpenSpout')) {
                return back()->withErrors(['Berkas Excel tidak dapat dibaca. Periksa format .xlsx.']);
            }
            if ($e instanceof UniqueConstraintViolationException) {
                return back()->withInput($r->except(['password', 'current_password', 'password_confirmation']))->withErrors(['Data atau referensi sudah terdaftar.']);
            }
            throw $e;
        }

        return ($t === 'simpan' ? redirect('/m/'.$r->modul) : back())->with('ok', $message);
    }

    public function document($kind, $id)
    {
        abort_unless(auth()->user()->aktif === 'Ya', 403);
        if ($kind === 'slip') {
            L::requireAdmin();
        }
        if ($kind === 'bukti') {
            L::requireAdmin();
            $p = Unit::table('pembayaran')->find($id);
            abort_unless($p?->bukti, 404);

            return Storage::disk('local')->download($p->bukti);
        }
        $t = $kind === 'slip' ? 'slip' : 'pembayaran';
        if (in_array(auth()->user()->role, Unit::PERSONAL, true)) {
            abort_unless($kind === 'kuitansi', 403);
            $v = Unit::table('pembayaran')->whereIn('mahasiswa_id', Unit::children())->find($id);
        } elseif ($kind === 'slip') {
            $v = Unit::table('slip')->find($id);
        } else {
            abort_unless(in_array(auth()->user()->role, ['admin', 'kasir_unit', 'pimpinan_unit'], true) && $kind === 'kuitansi', 403);
            $v = Unit::table('pembayaran')->find($id);
        }
        abort_unless($v && $v->status === ($t === 'slip' ? 'Dibayar' : 'Sah'), 404);
        $qr = null;
        $title = 'Slip gaji';
        if ($t === 'pembayaran') {
            $title = 'Kuitansi pembayaran';
            $writer = new Writer(new ImageRenderer(new RendererStyle(160), new SvgImageBackEnd));
            $qr = base64_encode($writer->writeString(rtrim(config('app.url'), '/').'/cek/'.$v->token));
        }

        return Reports::pdf($kind.'-'.$id, view('documents.print', compact('title', 'v', 'qr'))->render());
    }
}
