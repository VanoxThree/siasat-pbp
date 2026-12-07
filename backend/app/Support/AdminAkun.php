<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/** [Bersama] Pembuatan dan penghapusan akun. */
class AdminAkun
{
    /** [Bersama] Password awal akun baru. */
    public const PASSWORD_AWAL = 'password123';

    /** [Bersama] Buat akun aktif dan kembalikan ID. */
    public static function buat(string $role, string $username, string $email): int
    {
        return DB::table('akun')->insertGetId([
            'username' => $username,
            'email' => $email,
            'password_hash' => Hash::make(self::PASSWORD_AWAL),
            'role' => $role,
            'is_aktif' => true,
        ]);
    }

    /** [Bersama] Cabut semua sesi akun. */
    public static function cabutSesi(int $idAkun): void
    {
        DB::table('sessions')
            ->where('user_id', $idAkun)
            ->delete();
    }

    /** [Bersama] Hapus akun dan sesinya. */
    public static function hapus(int $idAkun): void
    {
        self::cabutSesi($idAkun);

        DB::table('akun')->where('id_akun', $idAkun)->delete();
    }
}
