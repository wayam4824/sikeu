<?php

namespace App;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final class Unit
{
    const NAMES = [1 => 'Kampus', 2 => 'TK', 3 => 'SD', 4 => 'SMK'];

    const ROLES = ['pimpinan_yayasan' => 'Pimpinan Yayasan', 'yayasan' => 'Admin Yayasan', 'pimpinan_unit' => 'Pimpinan Unit', 'admin' => 'Master Data', 'kasir_unit' => 'Kasir Unit', 'siswa' => 'Siswa/Mahasiswa', 'orang_tua' => 'Ortu Siswa'];

    const CENTRAL = ['pimpinan_yayasan', 'yayasan'];

    const PERSONAL = ['orang_tua', 'siswa'];

    public static function names(): array
    {
        return DB::table('units as u')->join('kampus as k', 'k.unit_id', '=', 'u.id')->orderBy('u.id')->pluck('k.nama', 'u.id')->all();
    }

    public static function allowed($u): bool
    {
        if (! $u || $u->aktif !== 'Ya' || ! isset(self::ROLES[$u->role])) {
            return false;
        }

        return in_array($u->role, self::CENTRAL, true) ? $u->unit_id === null : isset(self::names()[$u->unit_id]);
    }

    public static function operator()
    {
        abort_unless(in_array(auth()->user()->role, ['admin', 'kasir_unit'], true) && self::id() > 0, 403);
    }

    private static ?int $job = null;

    public static function id(): int
    {
        if (self::$job !== null) {
            return self::$job;
        }
        $u = auth()->user();
        abort_unless(self::allowed($u) && $u->unit_id !== null, 403);

        return (int) $u->unit_id;
    }

    public static function run(int $id, callable $task): mixed
    {
        if (! app()->runningInConsole() || ! isset(self::names()[$id])) {
            throw new \LogicException('Konteks unit tidak valid');
        }
        $old = self::$job;
        self::$job = $id;
        try {
            return $task();
        } finally {
            self::$job = $old;
        }
    }

    public static function table(string $table): Builder
    {
        $words = explode(' ', $table);

        return DB::table($table)->where(end($words).'.unit_id', self::id());
    }

    public static function children()
    {
        if (auth()->user()->role === 'siswa') {
            return self::table('mahasiswa')->where('akun_id', auth()->id())->select('id as mahasiswa_id');
        }
        abort_unless(auth()->user()->role === 'orang_tua', 403);

        return self::table('wali')->where('akun_id', auth()->id())->select('mahasiswa_id');
    }

    public static function name(): string
    {
        return self::names()[self::id()];
    }

    public static function school(): bool
    {
        return self::id() !== 1;
    }

    public static function text(string $text): string
    {
        if (! self::school()) {
            return $text;
        }

        return strtr($text, ['Mahasiswa' => 'Siswa', 'mahasiswa' => 'siswa', 'NIM' => 'NIS', 'Nim' => 'NIS', 'Program studi' => 'Kelas', 'program studi' => 'kelas', 'Prodi' => 'Kelas', 'prodi' => 'kelas', 'Fakultas' => 'Jenjang / jurusan', 'fakultas' => 'jenjang / jurusan', 'kampus' => 'sekolah', 'Periode akademik' => 'Periode ajaran']);
    }
}
