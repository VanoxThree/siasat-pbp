<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class ForgotPasswordRequest extends FormRequest
{
    /** [Bersama] Izin akses. */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * [Bersama] Aturan validasi.
     *
     * @return array{email: list<string>}
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'email', 'max:100'],
        ];
    }
}
