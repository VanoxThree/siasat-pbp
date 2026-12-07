<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SkalaNilaiRequest;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class SkalaNilaiController extends Controller
{
    /** [Admin] Daftar skala nilai, bobot tertinggi dulu. */
    public function index(): JsonResponse
    {
        $skala = $this->skalaQuery()
            ->orderByDesc('skala_nilai.bobot')
            ->orderByDesc('skala_nilai.nilai_min')
            ->get()
            ->map(fn (object $row): array => $this->formatSkala($row))
            ->all();

        return response()->json(['data' => $skala]);
    }

    /** [Admin] Tambah nilai huruf. */
    public function store(SkalaNilaiRequest $request): JsonResponse
    {
        $data = $request->validated();

        DB::table('skala_nilai')->insert($data);

        return response()->json([
            'message' => 'Skala nilai berhasil ditambahkan.',
            'data' => $this->formatSkala($this->findSkala($data['nilai_huruf'])),
        ], Response::HTTP_CREATED);
    }

    /** [Admin] Ubah nilai huruf; hurufnya tetap. */
    public function update(SkalaNilaiRequest $request, string $nilaiHuruf): JsonResponse
    {
        $nilaiHuruf = strtoupper($nilaiHuruf);

        if ($this->findSkala($nilaiHuruf) === null) {
            return $this->notFound();
        }

        DB::table('skala_nilai')
            ->where('nilai_huruf', $nilaiHuruf)
            ->update($request->validated());

        return response()->json([
            'message' => 'Skala nilai berhasil diperbarui.',
            'data' => $this->formatSkala($this->findSkala($nilaiHuruf)),
        ]);
    }

    /** [Admin] Hapus nilai huruf yang belum dipakai. */
    public function destroy(string $nilaiHuruf): JsonResponse
    {
        $nilaiHuruf = strtoupper($nilaiHuruf);

        if ($this->findSkala($nilaiHuruf) === null) {
            return $this->notFound();
        }

        if (DB::table('nilai')->where('nilai_huruf', $nilaiHuruf)->exists()) {
            return response()->json([
                'message' => 'Nilai huruf ini sudah dipakai oleh data nilai mahasiswa sehingga tidak dapat dihapus.',
            ], Response::HTTP_CONFLICT);
        }

        DB::table('skala_nilai')->where('nilai_huruf', $nilaiHuruf)->delete();

        return response()->json([
            'message' => 'Skala nilai berhasil dihapus.',
        ]);
    }

    private function skalaQuery(): Builder
    {
        return DB::table('skala_nilai')
            ->select('skala_nilai.*')
            ->selectSub(
                DB::table('nilai')
                    ->selectRaw('count(*)')
                    ->whereColumn('nilai.nilai_huruf', 'skala_nilai.nilai_huruf'),
                'jumlah_nilai',
            );
    }

    private function findSkala(string $nilaiHuruf): ?object
    {
        return $this->skalaQuery()->where('skala_nilai.nilai_huruf', $nilaiHuruf)->first();
    }

    private function notFound(): JsonResponse
    {
        return response()->json([
            'message' => 'Skala nilai tidak ditemukan.',
        ], Response::HTTP_NOT_FOUND);
    }

    /**
     * [Admin] Angka dikirim sebagai teks 2 desimal agar presisi.
     *
     * @return array<string, mixed>
     */
    private function formatSkala(object $row): array
    {
        return [
            'nilai_huruf' => $row->nilai_huruf,
            'bobot' => number_format((float) $row->bobot, 2, '.', ''),
            'nilai_min' => number_format((float) $row->nilai_min, 2, '.', ''),
            'nilai_max' => number_format((float) $row->nilai_max, 2, '.', ''),
            'jumlah_nilai' => (int) $row->jumlah_nilai,
        ];
    }
}
