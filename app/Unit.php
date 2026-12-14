<?php

namespace App;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final class Unit
{
    const NAMES = [1 => 'Kampus', 2 => 'TK', 3 => 'SD', 4 => 'SMK'];

    const ACCESS = ['yayasan' => 'Yayasan', 'tk' => 'Admin TK', 'sd' => 'Admin SD', 'smk' => 'Admin SMK', 'kampus' => 'Admin Kampus'];

    public static function allowed($u): bool
    {
        return $u && $u->aktif === 'Ya' && (($u->role === 'yayasan' && $u->unit_id === null) || (in_array($u->role, ['admin', 'orang_tua'], true) && isset(self::NAMES[$u->unit_id])));
    }

    private static ?int $job = null;

    public static function id(): int
    {
        if (self::$job !== null) {
            return self::$job;
        }
        $u = auth()->user();
        abort_unless($u && $u->aktif === 'Ya' && in_array($u->role, ['admin', 'orang_tua'], true) && isset(self::NAMES[$u->unit_id]), 403);

        return (int) $u->unit_id;
    }

    public static function run(int $id, callable $task): mixed
    {
        if (! app()->runningInConsole() || ! isset(self::NAMES[$id])) {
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
        abort_unless(auth()->user()->role === 'orang_tua', 403);

        return self::table('wali')->where('akun_id', auth()->id())->select('mahasiswa_id');
    }

    public static function name(): string
    {
        return self::NAMES[self::id()];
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
