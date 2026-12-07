<?php

namespace App\Http\Middleware;

use App\Support\RiwayatAdmin;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/** [Admin] Catat setiap perubahan data yang berhasil. */
class CatatRiwayatAdmin
{
    /** [Admin] Daftar terbatas agar password tidak ikut tercatat. */
    private const PENGENAL = [
        'akun' => ['username'],
        'dosen' => ['kode_dosen', 'nama_dosen'],
        'fakultas' => ['kode_fakultas', 'nama_fakultas'],
        'kategori-keaktifan' => ['nama_kategori'],
        'keaktifan' => ['nim', 'nama_kegiatan'],
        'kelas' => ['kode_mk', 'kode_kelas'],
        'mahasiswa' => ['nim', 'nama'],
        'matakuliah' => ['kode_mk', 'nama_mk'],
        'periode' => ['tahun_ajaran', 'tipe_semester'],
        'prodi' => ['kode_prodi', 'nama_prodi'],
        'ruang' => ['kode_ruang', 'nama_ruang'],
        'skala-nilai' => ['nilai_huruf'],
        'tagihan' => ['nim', 'jenis'],
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // [Admin] Koreksi nilai dan tarik KRS mencatat sendiri.
        if ($request->isMethodSafe() || ! $response->isSuccessful() || $request->routeIs('api.admin.nilai.koreksi', 'api.admin.krs.tarik')) {
            return $response;
        }

        // [Admin] Gagal mencatat tidak boleh tampak gagal menyimpan.
        try {
            $aksi = Str::after((string) $request->route()?->getName(), 'api.admin.');

            RiwayatAdmin::catat($request, $aksi, $this->sasaran($request, $aksi));
        } catch (Throwable $galat) {
            report($galat);
        }

        return $response;
    }

    private function sasaran(Request $request, string $aksi): ?string
    {
        [$modul, $tindakan] = array_pad(explode('.', $aksi, 2), 2, '');

        // [Admin] Data baru dikenali dari isian karena belum ada ID di URL.
        $bagian = $tindakan === 'store'
            ? array_map(fn (string $nama) => $request->input($nama), self::PENGENAL[$modul] ?? [])
            : array_values($request->route()?->parameters() ?? []);

        $teks = implode(' / ', array_filter($bagian, fn ($nilai): bool => is_scalar($nilai) && (string) $nilai !== ''));

        return $teks === '' ? null : $teks;
    }
}
