<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class FakultasRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Trim and uppercase the code so uniqueness does not depend on letter case.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('nama_fakultas'))) {
            $this->merge(['nama_fakultas' => trim($this->input('nama_fakultas'))]);
        }

        if (is_string($this->input('kode_fakultas'))) {
            $this->merge([
                'kode_fakultas' => Str::upper(trim($this->input('kode_fakultas'))),
            ]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'kode_fakultas' => [
                'required',
                'string',
                'max:10',
                'regex:/^[A-Z0-9]+$/',
                Rule::unique('fakultas', 'kode_fakultas')->ignore($this->route('idFakultas'), 'id_fakultas'),
            ],
            'nama_fakultas' => ['required', 'string', 'max:100'],
        ];
    }

    /**
     * The faculty name must be unique regardless of letter case.
     *
     * @return list<callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $exists = DB::table('fakultas')
                    ->whereRaw('lower(nama_fakultas) = ?', [Str::lower($this->input('nama_fakultas'))])
                    ->when($this->route('idFakultas') !== null, fn ($query) => $query->where('id_fakultas', '!=', $this->route('idFakultas')))
                    ->exists();

                if ($exists) {
                    $validator->errors()->add('nama_fakultas', 'Nama fakultas sudah dipakai.');
                }
            },
        ];
    }

    /**
     * Get the Indonesian validation messages for the request.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'max' => ':attribute maksimal :max karakter.',
            'kode_fakultas.regex' => 'Kode fakultas hanya boleh berisi huruf dan angka tanpa spasi.',
            'kode_fakultas.unique' => 'Kode fakultas sudah dipakai.',
        ];
    }

    /**
     * Get the Indonesian attribute names for the request.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'kode_fakultas' => 'Kode fakultas',
            'nama_fakultas' => 'Nama fakultas',
        ];
    }
}
