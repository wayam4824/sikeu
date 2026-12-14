<?php

namespace App;

use ZipArchive;

final class SchoolBook
{
    const FEES = ['Uang Gedung', 'SPP', 'Sarpras', 'Seragam', 'Ekstrakurikuler'];

    const MONTHS = [1 => 'JANUARI', 'FEBRUARI', 'MARET', 'APRIL', 'MEI', 'JUNI', 'JULI', 'AGUSTUS', 'SEPTEMBER', 'OKTOBER', 'NOVEMBER', 'DESEMBER'];

    private ZipArchive $zip;

    private array $strings = [];

    private array $paths = [];

    private int $remaining = 36000000;

    // Only read cached cell values. Never extract archive paths or evaluate formulas/VBA.
    private function xml($path)
    {
        $size = $this->zip->statName($path)['size'] ?? 0;
        Ledger::check($size > 0 && $size <= 10000000 && ($this->remaining -= $size) >= 0, 'Isi buku kerja tidak lengkap atau terlalu besar.');
        $raw = $this->zip->getFromName($path, $size);
        Ledger::check($raw && ! str_contains($raw, "\0") && stripos($raw, '<!DOCTYPE') === false, 'XML tidak didukung.');
        $xml = @simplexml_load_string($raw, \SimpleXMLElement::class, LIBXML_NONET | LIBXML_COMPACT);
        Ledger::check($xml !== false, 'Struktur Excel tidak valid.');

        return $xml;
    }

    private function value($node)
    {
        $s = (string) $node->t;
        foreach ($node->r as $r) {
            $s .= (string) $r->t;
        }

        return trim($s);
    }

    public function __construct($path)
    {
        $this->zip = new ZipArchive;
        Ledger::check($this->zip->open($path, ZipArchive::RDONLY) === true, 'Gunakan berkas Excel .xlsm atau .xlsx tanpa kata sandi.');
        $wb = $this->xml('xl/workbook.xml');
        Ledger::check(! in_array((string) $wb->workbookPr['date1904'], ['1', 'true']), 'Gunakan sistem tanggal 1900.');
        $rels = [];
        foreach ($this->xml('xl/_rels/workbook.xml.rels')->Relationship as $rel) {
            $target = preg_replace('~^/?xl/~', '', (string) $rel['Target']);
            if (preg_match('~^worksheets/sheet[0-9]+\.xml$~D', $target)) {
                $rels[(string) $rel['Id']] = 'xl/'.$target;
            }
        }
        foreach ($wb->sheets->sheet as $sheet) {
            $id = (string) $sheet->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')->id;
            if (isset($rels[$id])) {
                $this->paths[self::clean($sheet['name'])] = $rels[$id];
            }
        }
        if ($this->zip->locateName('xl/sharedStrings.xml') !== false) {
            foreach ($this->xml('xl/sharedStrings.xml')->si as $item) {
                $this->strings[] = $this->value($item);
            }
        }
    }

    private function rows($name, $start)
    {
        $path = $this->paths[self::clean($name)] ?? null;
        if (! $path) {
            return;
        }
        $xml = $this->xml($path);
        foreach ($xml->sheetData->row as $row) {
            $line = (int) $row['r'];
            if ($line < $start) {
                continue;
            }
            $data = array_fill(0, 12, '');
            foreach ($row->c as $cell) {
                if (! preg_match('/^([A-L])\d+$/', (string) $cell['r'], $m)) {
                    continue;
                }
                $v = trim((string) $cell->v);
                if (isset($cell->f) && ! isset($cell->v) && in_array($m[1], ['F', 'G', 'H', 'I', 'J'], true)) {
                    $v = '#TANPA_NILAI';
                }
                $data[ord($m[1]) - 65] = match ((string) $cell['t']) {
                    's' => $this->strings[(int) $v] ?? '','inlineStr' => $this->value($cell->is),default => $v
                };
            }
            yield $line => $data;
        }
    }

    public static function clean($s)
    {
        return mb_strtoupper(preg_replace('/\s+/u', ' ', trim((string) $s)));
    }

    private function amounts($r, $start)
    {
        $v = array_slice($r, $start, 5);
        foreach ($v as $k => $n) {
            if ($n === '') {
                $n = 0;
            }
            if (! is_numeric($n) || $n < 0 || $n > 99999999999 || (float) (int) $n !== (float) $n) {
                return null;
            }
            $v[$k] = (int) $n;
        }

        return $v;
    }

    public function plan($year, $history)
    {
        Ledger::check(isset($this->paths['DATABASE SISWA']), 'Lembar database SISWA tidak ditemukan.');
        $all = [];
        $issues = [];
        $blocked = [];
        $blank = array_fill(0, 5, 0);
        $seen = [];
        $header = false;
        $entry = false;
        foreach ($this->rows('database SISWA', 1) as $n => $r) {
            $id = self::clean($r[0]);
            if ($n < 3 || $id === 'NIS') {
                if ($n === 1) {
                    $entry = self::clean($r[11]) === 'ANGKATAN';
                }
                if (array_map([self::class, 'clean'], array_slice($r, 5, 5)) === array_map('strtoupper', self::FEES)) {
                    $header = true;
                }

                continue;
            }
            if ($id === '') {
                if ($r[1] && $r[3]) {
                    $issues[] = "database SISWA $n · NIS kosong";
                }

continue;
            }
            if (isset($seen[$id])) {
                $blocked[$id] = 'NIS ganda';

                continue;
            }
            $seen[$id] = true;
            $budget = $this->amounts($r, 5);
            if (! $entry) {
                $r[11] = '';
            }
            if (($r[11] !== '' && (! preg_match('/^[0-9]{4}$/D', $r[11]) || $r[11] > $year)) || ! $r[1] || ! $r[3] || ! preg_match('/^[A-Z0-9.\/_-]{1,40}$/D', $id) || mb_strlen($r[1]) > 150 || mb_strlen($r[3]) > 40 || $budget === null) {
                $issues[] = "database SISWA $n · $id · periksa kelas, nama, NIS atau nominal";

                continue;
            }
            $all[$id] = ['id' => $id, 'name' => $r[1], 'class' => self::clean($r[3]), 'entry' => (int) ($r[11] ?: $year), 'budget' => $budget, 'old' => $blank, 'paid' => $blank, 'history' => []];
        }
        Ledger::check($header && count($all) > 0 && count($all) <= 2500, 'Periksa judul kolom F–J, kelas dan NIS di database SISWA (maks. 2.500 siswa).');
        $names = [];
        foreach ($all as $s) {
            $names[self::clean($s['name'])][] = $s['id'];
        }
        foreach ($this->rows('TUNGGAKAN TH LALU', 2) as $n => $r) {
            if (! $r[1]) {
                continue;
            }
            $v = $this->amounts($r, 3);
            if ($v !== null && ! array_sum($v)) {
                continue;
            }
            $id = self::clean($r[9]);
            if (! $v || ! isset($all[$id]) || self::clean($r[1]) !== self::clean($all[$id]['name'])) {
                $matches = $names[self::clean($r[1])] ?? [];
                foreach ($matches as $possible) {
                    $blocked[$possible] = 'Konfirmasi NIS tunggakan di J'.$n;
                }
                $suggest = $matches ? ' · NIS dengan nama sama (verifikasi dahulu) '.implode(', ', $matches) : '';
                $issues[] = "Tunggakan $n · {$r[1]} · cek nominal, nama dan isi NIS di J".$suggest;
                if (isset($all[$id])) {
                    $blocked[$id] = 'Tunggakan tidak cocok';
                }

continue;
            }
            if (array_sum($all[$id]['old'])) {
                $blocked[$id] = 'Saldo awal ganda';
            }
            $all[$id]['old'] = $v;
        }
        $dates = 0;
        $moves = 0;
        if ($history) {
            foreach (self::MONTHS as $m => $sheet) {
                Ledger::check(isset($this->paths[$sheet]), "Lembar $sheet tidak ada. Lengkapi 12 lembar jika mengimpor riwayat.");
                foreach ($this->rows($sheet, 5) as $n => $r) {
                    $id = self::clean($r[2]);
                    $v = $this->amounts($r, 5);
                    if ($v !== null && ! array_sum($v)) {
                        continue;
                    }
                    if (! $id) {
                        if ($r[1]) {
                            $issues[] = "$sheet $n · transaksi tanpa NIS";
                        }

continue;
                    }
                    if (! isset($all[$id])) {
                        $issues[] = "$sheet $n · $id tidak ditemukan";

                        continue;
                    }
                    $date = is_numeric($r[1]) && $r[1] > 30000 && $r[1] < 80000 ? gmdate('Y-m-d', ((int) $r[1] - 25569) * 86400) : '';
                    if (! $v || ! $date || $date < "$year-07-01" || $date >= ($year + 1).'-07-01' || $date > today()->toDateString() || ($r[3] !== '' && self::clean($r[3]) !== self::clean($all[$id]['name']))) {
                        $blocked[$id] = "$sheet $n · cek nama, tanggal atau nominal";

                        continue;
                    }
                    if ((int) substr($date, 5, 2) !== $m) {
                        $dates++;
                        $issues[] = "$sheet $n · $id · mengikuti tanggal $date";
                    }
                    $all[$id]['history'][] = [$date, $v, "$sheet $n", mb_substr($r[10], 0, 140)];
                    foreach ($v as $i => $a) {
                        $all[$id]['paid'][$i] += $a;
                    }
                    $moves++;
                }
            }
        }
        Ledger::check($moves <= 10000, 'Maksimal 10.000 pembayaran per berkas.');
        if ($dates) {
            $issues[] = "$dates transaksi memiliki bulan berbeda dari nama lembar. Laporan mengikuti tanggal transaksi.";
        }
        $existing = Unit::table('mahasiswa')->get()->keyBy(fn ($s) => self::clean($s->nim));
        $classes = Unit::table('prodi')->pluck('nama', 'id');
        $used = Unit::table('tagihan as b')->join('jadwal as j', 'j.id', '=', 'b.jadwal_id')->where('j.terbit', '>=', "$year-07-01")->where('j.terbit', '<', ($year + 1).'-07-01')->pluck('b.mahasiswa_id')->flip();
        $ready = [];
        foreach ($all as $id => $s) {
            $student = $existing[$id] ?? null;
            if ($student && (self::clean($student->nama) !== self::clean($s['name']) || $student->status !== 'Aktif' || preg_replace('/^KELAS /', '', self::clean($classes[$student->prodi_id])) !== preg_replace('/^KELAS /', '', $s['class']))) {
                $blocked[$id] = 'Identitas, kelas atau status berbeda dari sistem';
            }
            if ($student && (isset($used[$student->id]) || array_sum($s['old']))) {
                $blocked[$id] = 'Sudah memiliki tagihan tahun ini atau berisiko menggandakan saldo awal';
            }
            foreach ($s['paid'] as $i => $amount) {
                if ($amount > $s['budget'][$i] + $s['old'][$i]) {
                    $blocked[$id] = self::FEES[$i].' melebihi anggaran dan saldo awal';
                }
            }
            if (isset($blocked[$id])) {
                $issues[] = "$id · {$s['name']} · dilewati: ".$blocked[$id];

                continue;
            }
            $s['existing'] = $student?->id;
            $ready[] = $s;
        }

        return compact('ready','issues');
    }
}
