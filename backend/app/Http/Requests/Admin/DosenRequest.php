<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class DosenRequest extends FormRequest
{
    /** [Admin] Izin akses. */
    public function authorize(): bool
    {
        return true;
    }

    /** [Admin] Seragamkan huruf kode, username, dan email. */
    protected function prepareForValidation(): void
    {
        $normalised = [];

        if (is_string($this->input('kode_dosen'))) {
            $normalised['kode_dosen'] = Str::upper(trim($this->input('kode_dosen')));
        }

        if (is_string($this->input('username'))) {
            $normalised['username'] = Str::lower(trim($this->input('username')));
        }

        if (is_string($this->input('email'))) {
            $normalised['email'] = Str::lower(trim($this->input('email')));
        }

        $this->merge($normalised);
    }

    /**
     * [Admin] Kode dan username hanya saat tambah.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $kodeDosen = $this->route('kodeDosen');
        $idAkun = $kodeDosen === null
            ? null
            : DB::table('dosen')->where('kode_dosen', strtoupper((string) $kodeDosen))->value('id_akun');

        $rules = [
            'nama_dosen' => ['required', 'string', 'max:100'],
            'nidn' => [
                'nullable',
                'string',
                'max:20',
                'regex:/^[0-9]+$/',
                Rule::unique('dosen', 'nidn')->ignore($kodeDosen === null ? null : strtoupper((string) $kodeDosen), 'kode_dosen'),
            ],
            'email' => [
                'required',
                'string',
                'email:rfc',
                'max:100',
                Rule::unique('akun', 'email')->ignore($idAkun, 'id_akun'),
            ],
        ];

        if ($kodeDosen === null) {
            $rules['kode_dosen'] = [
                'bail',
                'required',
                'string',
                'max:10',
                'regex:/^[A-Z0-9]+$/',
                Rule::unique('dosen', 'kode_dosen'),
            ];
            $rules['username'] = [
                'bail',
                'required',
                'string',
                'max:50',
                'regex:/^[a-z0-9._-]+$/',
                Rule::unique('akun', 'username'),
            ];
        }

        return $rules;
    }

    /**
     * [Admin] Pesan validasi.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'max' => ':attribute maksimal :max karakter.',
            'email' => ':attribute harus berupa alamat email yang valid.',
            'kode_dosen.regex' => 'Kode dosen hanya boleh berisi huruf dan angka tanpa spasi.',
            'kode_dosen.unique' => 'Kode dosen sudah dipakai.',
            'username.regex' => 'Username hanya boleh berisi huruf kecil, angka, titik, garis bawah, dan tanda hubung.',
            'username.unique' => 'Username sudah dipakai.',
            'nidn.regex' => 'NIDN hanya boleh berisi angka.',
            'nidn.unique' => 'NIDN sudah dipakai dosen lain.',
            'email.unique' => 'Email sudah dipakai akun lain.',
        ];
    }

    /**
     * [Admin] Nama isian.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'kode_dosen' => 'Kode dosen',
            'nama_dosen' => 'Nama dosen',
            'nidn' => 'NIDN',
            'username' => 'Username',
            'email' => 'Email',
        ];
    }
}
