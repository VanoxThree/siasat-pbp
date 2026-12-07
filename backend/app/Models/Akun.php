<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class Akun extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /** [Bersama] Nama tabel. */
    protected $table = 'akun';

    /** [Bersama] Primary key. */
    protected $primaryKey = 'id_akun';

    /** [Bersama] Tabel akun hanya punya created_at. */
    public const CREATED_AT = 'created_at';

    public const UPDATED_AT = null;

    /** [Bersama] Kolom password untuk login. */
    protected $authPasswordName = 'password_hash';

    /**
     * [Bersama] Kolom yang boleh diisi massal.
     *
     * @var list<string>
     */
    protected $fillable = [
        'username',
        'email',
        'password_hash',
        'role',
        'is_aktif',
        'last_login',
    ];

    /**
     * [Bersama] Kolom tersembunyi.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password_hash',
    ];

    /**
     * [Bersama] Konversi tipe kolom.
     *
     * @return array{is_aktif: string, last_login: string, created_at: string, password_hash: string}
     */
    protected function casts(): array
    {
        return [
            'is_aktif' => 'boolean',
            'last_login' => 'datetime',
            'created_at' => 'datetime',
            'password_hash' => 'hashed',
        ];
    }

    /** [Bersama] Cek role akun. */
    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }
}
