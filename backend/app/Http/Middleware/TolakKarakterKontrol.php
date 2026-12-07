<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Menolak karakter kontrol (misalnya null byte) pada isian Admin, supaya tidak tersimpan ke database
 * dan tidak merusak tampilan atau file CSV. Isian penjelasan tetap boleh memakai baris baru dan tab.
 */
class TolakKarakterKontrol
{
    private const BOLEH_BARIS_BARU = ['keterangan', 'alasan'];

    public function handle(Request $request, Closure $next): Response
    {
        $this->periksa($request->all());

        return $next($request);
    }

    /**
     * @param  array<array-key, mixed>  $data
     */
    private function periksa(array $data, string $awalan = ''): void
    {
        foreach ($data as $kunci => $nilai) {
            if (is_array($nilai)) {
                $this->periksa($nilai, $awalan.$kunci.'.');

                continue;
            }

            if (! is_string($nilai)) {
                continue;
            }

            $pola = in_array($kunci, self::BOLEH_BARIS_BARU, true)
                ? '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/'
                : '/[\x00-\x1F\x7F]/';

            if (preg_match($pola, $nilai) === 1) {
                throw ValidationException::withMessages([
                    $awalan.$kunci => 'Isian tidak boleh mengandung karakter kontrol seperti baris baru atau null byte.',
                ]);
            }
        }
    }
}
