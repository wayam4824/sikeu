<?php

namespace App;

use Dompdf\Dompdf;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;

class Reports
{
    const LIST = ['harian' => 'Penerimaan harian', 'mingguan' => 'Penerimaan mingguan', 'bulanan' => 'Penerimaan bulanan', 'tahunan' => 'Penerimaan tahunan', 'penerimaan-biaya' => 'Penerimaan per biaya', 'piutang' => 'Usia tunggakan', 'gaji' => 'Rekap penggajian', 'honor' => 'Honor pegawai'];

    public static function permitted($t)
    {
        return auth()->user()->role==='admin';
    }

    public static function report($t, $r)
    {
        abort_unless(self::permitted($t), 403);
        $payroll = in_array($t, ['gaji', 'honor']);
        if ($payroll) {
            $q = Unit::table('slip')->where('status', 'Dibayar');
            foreach (['unit', 'jabatan', 'kategori'] as $k) {
                if ($r->filled($k)) {
                    $q->where($k, $r->$k);
                }
            }
            if ($r->filled('dari')) {
                $q->where('bulan', '>=', substr($r->dari, 0, 7));
            }
            if ($r->filled('sampai')) {
                $q->where('bulan', '<=', substr($r->sampai, 0, 7));
            }

            return $q->get()->map(function ($s) use ($t) {
                $a = ['bulan' => $s->bulan, 'nama' => $s->nama, 'unit' => $s->unit, 'jabatan' => $s->jabatan, 'kategori' => $s->kategori];

                return $a + ($t === 'honor' ? ['honor' => collect(json_decode($s->rincian))->filter(fn ($v) => $v[1] === 'Honor')->sum(fn ($v) => $v[2])] : ['bruto' => $s->bruto, 'potongan' => $s->potongan, 'neto' => $s->neto]);
            });
        }
        $q = Unit::table('tagihan as b')->join('mahasiswa as m', 'm.id', '=', 'b.mahasiswa_id')->join('prodi as p', 'p.id', '=', 'm.prodi_id')->join('jenis as j', 'j.id', '=', 'b.jenis_id');
        foreach (['prodi_id' => 'm.prodi_id', 'angkatan' => 'm.angkatan', 'periode_id' => 'b.periode_id', 'fakultas' => 'p.fakultas', 'jenis_id' => 'b.jenis_id'] as $k => $f) {
            if ($r->filled($k)) {
                $q->where($f, $r->$k);
            }
        }
        $debt = $t === 'piutang';
        $field = $debt ? 'c.tempo' : 'x.tanggal';
        if ($r->filled('dari')) {
            $q->where($field, '>=', $r->dari);
        }
        if ($r->filled('sampai')) {
            $q->where($field, '<=', $r->sampai);
        }
        if ($debt) {
            return $q->join('cicilan as c', 'c.tagihan_id', '=', 'b.id')->whereColumn('c.dibayar', '<', 'c.nominal')->where('c.tempo', '<', today()->toDateString())->orderBy('c.tempo')->get(['m.nim', 'm.nama', 'p.nama as prodi', 'j.nama as biaya', 'c.tempo', 'c.nominal', 'c.dibayar'])->map(fn ($v) => ['nim' => $v->nim, 'nama' => $v->nama, 'prodi' => $v->prodi, 'biaya' => $v->biaya, 'tempo' => $v->tempo, 'hari' => (int) today()->diffInDays($v->tempo, true), 'tunggakan' => $v->nominal - $v->dibayar]);
        }
        $rows = $q->join('alokasi as a', 'b.id', '=', 'a.tagihan_id')->join('pembayaran as x', 'x.id', '=', 'a.pembayaran_id')->where('x.status', 'Sah')->orderByDesc('x.tanggal')->get(['x.tanggal', 'j.nama', 'a.nominal', 'x.id']);

        return $rows->groupBy(fn ($v) => $t === 'penerimaan-biaya' ? $v->nama : date(match ($t) {
            'mingguan' => 'o-\WW','bulanan' => 'Y-m','tahunan' => 'Y',default => 'Y-m-d'
        }, strtotime($v->tanggal)))->map(fn ($g, $key) => ['kelompok' => $key, 'transaksi' => $g->pluck('id')->unique()->count(), 'penerimaan' => $g->sum('nominal')])->values();
    }

    public static function pdf($name, $html, $wide = false)
    {
        $pdf = new Dompdf;
        $pdf->setPaper('A4', $wide ? 'landscape' : 'portrait');
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->render();

        return response($pdf->output(), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'attachment; filename="Fintraya-'.$name.'.pdf"', 'Cache-Control' => 'private, no-store']);
    }

    public static function xlsx($name, $rows, $header = true)
    {
        return response()->streamDownload(function () use ($rows, $header) {
            $w = new Writer;
            $w->openToFile('php://output');
            if ($header && $rows->isNotEmpty()) {
                $w->addRow(Row::fromValues(array_keys($rows->first())));
            }
            foreach ($rows as $line) {
                $w->addRow(Row::fromValues(array_values($line)));
            }
            $w->close();
        }, 'Fintraya-'.$name.'.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }
}
