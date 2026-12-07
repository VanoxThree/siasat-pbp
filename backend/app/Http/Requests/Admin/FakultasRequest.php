<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class FakultasRequest extends FormRequest
{
    /** [Admin] Izin akses. */
    public function authorize(): bool
    {
        return true;
    }

    /** [Admin] Rapikan dan kapitalkan kode. */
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
     * [Admin] Aturan validasi.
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
     * [Admin] Nama fakultas unik tanpa beda huruf.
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
     * [Admin] Pesan validasi.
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
     * [Admin] Nama isian.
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
