<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** [Admin] Validasi pembuatan akun admin. */
class AkunAdminRequest extends FormRequest
{
    /** [Admin] Izin akses. */
    public function authorize(): bool
    {
        return true;
    }

    /** [Admin] Seragamkan huruf username dan email. */
    protected function prepareForValidation(): void
    {
        $normalised = [];

        if (is_string($this->input('username'))) {
            $normalised['username'] = Str::lower(trim($this->input('username')));
        }

        if (is_string($this->input('email'))) {
            $normalised['email'] = Str::lower(trim($this->input('email')));
        }

        $this->merge($normalised);
    }

    /**
     * [Admin] Aturan validasi.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'username' => [
                'bail',
                'required',
                'string',
                'max:50',
                'regex:/^[a-z0-9._-]+$/',
                Rule::unique('akun', 'username'),
            ],
            'email' => [
                'required',
                'string',
                'email:rfc',
                'max:100',
                Rule::unique('akun', 'email'),
            ],
        ];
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
            'username.regex' => 'Username hanya boleh berisi huruf kecil, angka, titik, garis bawah, dan tanda hubung.',
            'username.unique' => 'Username sudah dipakai.',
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
            'username' => 'Username',
            'email' => 'Email',
        ];
    }
}
