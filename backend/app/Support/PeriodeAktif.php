<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class PeriodeAktif
{
    /** [Dosen] Periode milik sebuah kelas. */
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

    /** [Dosen] Cek kelas di periode aktif. */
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
