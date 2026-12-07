<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    /** [Bersama] Izin akses. */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * [Bersama] Aturan validasi.
     *
     * @return array{username: list<string>, password: list<string>}
     */
    public function rules(): array
    {
        return [
            'username' => ['required', 'string', 'max:100'],
            'password' => ['required', 'string'],
        ];
    }
}
