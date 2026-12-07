<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class ResetPasswordRequest extends FormRequest
{
    /** [Bersama] Izin akses. */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * [Bersama] Aturan validasi.
     *
     * @return array{email: list<string>, token: list<string>, password: list<string>}
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'email', 'max:100'],
            'token' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ];
    }
}
