<?php

namespace App\Http\Requests\Admin;

use Carbon\Carbon;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class PeriodeAkademikRequest extends FormRequest
{
    /** [Admin] Izin akses. */
    public function authorize(): bool
    {
        return true;
    }

    /** [Admin] Jadwal wajib menyertakan jam. */
    private const FORMAT_WAKTU = 'date_format:Y-m-d\TH:i,Y-m-d\TH:i:s,Y-m-d H:i,Y-m-d H:i:s';

    /** [Admin] Ganti nilai bukan teks agar tidak galat 500. */
    protected function prepareForValidation(): void
    {
        foreach (['tgl_mulai', 'tgl_selesai', 'reg_ulang_buka', 'reg_ulang_tutup', 'krs_buka', 'krs_tutup'] as $kolom) {
            $nilai = $this->input($kolom);

            if ($nilai !== null && ! is_string($nilai)) {
                $this->merge([$kolom => 'tidak valid']);
            }
        }
    }

    /**
     * [Admin] Aturan validasi.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $idPeriode = $this->route('idPeriode');

        return [
            'tahun_ajaran' => [
                'bail',
                'required',
                'string',
                'regex:/^\d{4}\/\d{4}$/',
                function (string $attribute, mixed $value, Closure $fail): void {
                    [$awal, $akhir] = array_map('intval', explode('/', (string) $value));

                    if ($akhir !== $awal + 1) {
                        $fail('Tahun ajaran harus berurutan, misalnya 2026/2027.');
                    }
                },
            ],
            'tipe_semester' => [
                'required',
                Rule::in(['GANJIL', 'GENAP', 'PENDEK']),
                Rule::unique('periode_akademik', 'tipe_semester')
                    ->where('tahun_ajaran', $this->input('tahun_ajaran'))
                    ->ignore($idPeriode, 'id_periode'),
            ],
            'tgl_mulai' => ['bail', 'required', 'string', 'date_format:Y-m-d'],
            'tgl_selesai' => ['bail', 'required', 'string', 'date_format:Y-m-d', 'after:tgl_mulai'],
            'reg_ulang_buka' => ['bail', 'required', 'string', self::FORMAT_WAKTU],
            'reg_ulang_tutup' => ['bail', 'required', 'string', self::FORMAT_WAKTU, 'after:reg_ulang_buka'],
            'krs_buka' => ['bail', 'required', 'string', self::FORMAT_WAKTU],
            'krs_tutup' => ['bail', 'required', 'string', self::FORMAT_WAKTU, 'after:krs_buka'],
        ];
    }

    /**
     * [Admin] Jendela registrasi dan KRS harus dekat semesternya.
     *
     * @return array<int, Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                try {
                    $mulai = Carbon::parse((string) $this->input('tgl_mulai'))->startOfDay();
                    $selesai = Carbon::parse((string) $this->input('tgl_selesai'))->endOfDay();
                } catch (\Throwable) {
                    return;
                }

                $palingAwal = $mulai->copy()->subDays(180);

                foreach (['reg_ulang' => 'registrasi ulang', 'krs' => 'KRS'] as $kunci => $nama) {
                    $buka = Carbon::parse((string) $this->input("{$kunci}_buka"));
                    $tutup = Carbon::parse((string) $this->input("{$kunci}_tutup"));

                    if ($buka->lt($palingAwal)) {
                        $validator->errors()->add("{$kunci}_buka", "Pembukaan {$nama} terlalu jauh sebelum semester dimulai (maksimal 180 hari).");
                    }

                    if ($tutup->gt($selesai)) {
                        $validator->errors()->add("{$kunci}_tutup", "Penutupan {$nama} tidak boleh melewati tanggal selesai semester.");
                    }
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
            'string' => ':attribute harus berupa teks.',
            'date_format' => ':attribute harus berupa tanggal yang valid.',
            'reg_ulang_buka.date_format' => 'Pembukaan registrasi ulang harus berisi tanggal dan jam.',
            'reg_ulang_tutup.date_format' => 'Penutupan registrasi ulang harus berisi tanggal dan jam.',
            'krs_buka.date_format' => 'Pembukaan KRS harus berisi tanggal dan jam.',
            'krs_tutup.date_format' => 'Penutupan KRS harus berisi tanggal dan jam.',
            'tahun_ajaran.regex' => 'Tahun ajaran harus berformat 2026/2027.',
            'tipe_semester.in' => 'Tipe semester harus GANJIL, GENAP, atau PENDEK.',
            'tipe_semester.unique' => 'Periode untuk tahun ajaran dan tipe semester ini sudah ada.',
            'tgl_selesai.after' => 'Tanggal selesai harus setelah tanggal mulai.',
            'reg_ulang_tutup.after' => 'Penutupan registrasi ulang harus setelah pembukaannya.',
            'krs_tutup.after' => 'Penutupan KRS harus setelah pembukaannya.',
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
            'tahun_ajaran' => 'Tahun ajaran',
            'tipe_semester' => 'Tipe semester',
            'tgl_mulai' => 'Tanggal mulai',
            'tgl_selesai' => 'Tanggal selesai',
            'reg_ulang_buka' => 'Pembukaan registrasi ulang',
            'reg_ulang_tutup' => 'Penutupan registrasi ulang',
            'krs_buka' => 'Pembukaan KRS',
            'krs_tutup' => 'Penutupan KRS',
        ];
    }
}
