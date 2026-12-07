<?php

namespace App\Support;

use Illuminate\Contracts\Database\Query\Builder;

class Pencarian
{
    /** [Admin] Pola LIKE harfiah dengan escape "!". */
    public static function pola(string $kata): string
    {
        return '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], trim($kata)).'%';
    }

    /** [Admin] Cari berdasarkan NIM atau nama. */
    public static function mahasiswa(Builder $query, string $kata): void
    {
        $pola = self::pola($kata);

        $query->where(function (Builder $where) use ($pola): void {
            $where->whereRaw("mahasiswa.nim like ? escape '!'", [$pola])
                ->orWhereRaw("mahasiswa.nama like ? escape '!'", [$pola]);
        });
    }
}
