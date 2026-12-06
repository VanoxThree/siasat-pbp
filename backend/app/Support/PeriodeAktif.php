<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class PeriodeAktif
{
    /**
     * Periode akademik milik sebuah kelas, lengkap dengan rentang tanggal dan status aktif.
     */
    public static function periodeKelas(int $idKelas): ?object
    {
        return DB::table('kelas')
            ->join('periode_akademik', 'periode_akademik.id_periode', '=', 'kelas.id_periode')
            ->where('kelas.id_kelas', $idKelas)
            ->select([
                'periode_akademik.id_periode',
                'periode_akademik.tahun_ajaran',
                'periode_akademik.tipe_semester',
                'periode_akademik.tgl_mulai',
                'periode_akademik.tgl_selesai',
                'periode_akademik.is_aktif',
            ])
            ->first();
    }

    /**
     * Apakah kelas berada pada periode akademik yang sedang aktif.
     */
    public static function kelasAktif(int $idKelas): bool
    {
        $periode = self::periodeKelas($idKelas);

        return $periode !== null && (bool) $periode->is_aktif;
    }

    public static function pesanKelasTidakAktif(): string
    {
        return 'Kelas ini bukan dari periode akademik aktif, sehingga data tidak dapat diubah.';
    }
}
