<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class ChangePasswordRequest extends FormRequest
{
    /** [Bersama] Izin akses. */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * [Bersama] Aturan validasi.
     *
     * @return array{current_password: list<string>, password: list<string>}
     */
    public function rules(): array
    {
        return [
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed', 'different:current_password'],
        ];
    }
}
