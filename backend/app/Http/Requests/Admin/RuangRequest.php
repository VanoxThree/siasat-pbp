<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class RuangRequest extends FormRequest
{
    /** [Admin] Izin akses. */
    public function authorize(): bool
    {
        return true;
    }

    /** [Admin] Rapikan dan kapitalkan kode. */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('kode_ruang'))) {
            $this->merge([
                'kode_ruang' => Str::upper(trim($this->input('kode_ruang'))),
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
            'kode_ruang' => [
                'required',
                'string',
                'max:20',
                'regex:/^[A-Z0-9-]+$/',
                Rule::unique('ruang', 'kode_ruang')->ignore($this->route('idRuang'), 'id_ruang'),
            ],
            'nama_ruang' => ['required', 'string', 'max:50'],
            'kapasitas' => ['required', 'integer', 'min:1', 'max:1000'],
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
            'integer' => ':attribute harus berupa bilangan bulat.',
            'min' => ':attribute minimal :min.',
            'max' => ':attribute maksimal :max.',
            'kode_ruang.max' => 'Kode ruang maksimal :max karakter.',
            'nama_ruang.max' => 'Nama ruang maksimal :max karakter.',
            'kode_ruang.regex' => 'Kode ruang hanya boleh berisi huruf, angka, dan tanda hubung tanpa spasi.',
            'kode_ruang.unique' => 'Kode ruang sudah dipakai.',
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
            'kode_ruang' => 'Kode ruang',
            'nama_ruang' => 'Nama ruang',
            'kapasitas' => 'Kapasitas',
        ];
    }
}
