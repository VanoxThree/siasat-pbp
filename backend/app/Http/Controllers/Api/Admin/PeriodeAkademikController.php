<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PeriodeAkademikRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class PeriodeAkademikController extends Controller
{
    /**
     * [Admin] Tabel yang membuat periode tidak bisa dihapus.
     *
     * @var list<string>
     */
    private const REFERENCING_TABLES = ['registrasi_ulang', 'tagihan', 'kelas'];

    /** [Admin] Daftar periode, terbaru dulu. */
    public function index(): JsonResponse
    {
        $periode = DB::table('periode_akademik')
            ->orderByDesc('tgl_mulai')
            ->orderByDesc('id_periode')
            ->get()
            ->map(fn (object $row): array => $this->formatPeriode($row))
            ->all();

        return response()->json(['data' => $periode]);
    }

    /** [Admin] Tambah periode, status awal nonaktif. */
    public function store(PeriodeAkademikRequest $request): JsonResponse
    {
        $idPeriode = DB::table('periode_akademik')->insertGetId([
            ...$this->payloadFrom($request),
            'is_aktif' => false,
        ]);

        return response()->json([
            'message' => 'Periode akademik berhasil ditambahkan.',
            'data' => $this->formatPeriode($this->findPeriode($idPeriode)),
        ], Response::HTTP_CREATED);
    }

    /** [Admin] Ubah data periode. */
    public function update(PeriodeAkademikRequest $request, int $idPeriode): JsonResponse
    {
        if ($this->findPeriode($idPeriode) === null) {
            return $this->notFound();
        }

        DB::table('periode_akademik')
            ->where('id_periode', $idPeriode)
            ->update($this->payloadFrom($request));

        return response()->json([
            'message' => 'Periode akademik berhasil diperbarui.',
            'data' => $this->formatPeriode($this->findPeriode($idPeriode)),
        ]);
    }

    /** [Admin] Jadikan satu-satunya periode aktif. */
    public function activate(int $idPeriode): JsonResponse
    {
        if ($this->findPeriode($idPeriode) === null) {
            return $this->notFound();
        }

        DB::transaction(function () use ($idPeriode): void {
            DB::table('periode_akademik')
                ->where('id_periode', '!=', $idPeriode)
                ->where('is_aktif', true)
                ->update(['is_aktif' => false]);

            DB::table('periode_akademik')
                ->where('id_periode', $idPeriode)
                ->update(['is_aktif' => true]);
        });

        return response()->json([
            'message' => 'Periode akademik berhasil diaktifkan.',
            'data' => $this->formatPeriode($this->findPeriode($idPeriode)),
        ]);
    }

    /** [Admin] Nonaktifkan periode. */
    public function deactivate(int $idPeriode): JsonResponse
    {
        if ($this->findPeriode($idPeriode) === null) {
            return $this->notFound();
        }

        DB::table('periode_akademik')
            ->where('id_periode', $idPeriode)
            ->update(['is_aktif' => false]);

        return response()->json([
            'message' => 'Periode akademik berhasil dinonaktifkan.',
            'data' => $this->formatPeriode($this->findPeriode($idPeriode)),
        ]);
    }

    /** [Admin] Hapus periode nonaktif yang belum dipakai. */
    public function destroy(int $idPeriode): JsonResponse
    {
        $periode = $this->findPeriode($idPeriode);

        if ($periode === null) {
            return $this->notFound();
        }

        if ((bool) $periode->is_aktif) {
            return response()->json([
                'message' => 'Periode yang sedang aktif tidak dapat dihapus. Nonaktifkan terlebih dahulu.',
            ], Response::HTTP_CONFLICT);
        }

        foreach (self::REFERENCING_TABLES as $table) {
            if (DB::table($table)->where('id_periode', $idPeriode)->exists()) {
                return response()->json([
                    'message' => 'Periode ini sudah dipakai oleh data lain sehingga tidak dapat dihapus.',
                ], Response::HTTP_CONFLICT);
            }
        }

        DB::table('periode_akademik')->where('id_periode', $idPeriode)->delete();

        return response()->json([
            'message' => 'Periode akademik berhasil dihapus.',
        ]);
    }

    /**
     * [Admin] Ubah input tervalidasi menjadi kolom.
     *
     * @return array<string, string>
     */
    private function payloadFrom(PeriodeAkademikRequest $request): array
    {
        $validated = $request->validated();

        return [
            'tahun_ajaran' => $validated['tahun_ajaran'],
            'tipe_semester' => $validated['tipe_semester'],
            'tgl_mulai' => Carbon::parse($validated['tgl_mulai'])->toDateString(),
            'tgl_selesai' => Carbon::parse($validated['tgl_selesai'])->toDateString(),
            'reg_ulang_buka' => Carbon::parse($validated['reg_ulang_buka'])->toDateTimeString(),
            'reg_ulang_tutup' => Carbon::parse($validated['reg_ulang_tutup'])->toDateTimeString(),
            'krs_buka' => Carbon::parse($validated['krs_buka'])->toDateTimeString(),
            'krs_tutup' => Carbon::parse($validated['krs_tutup'])->toDateTimeString(),
        ];
    }

    private function findPeriode(int $idPeriode): ?object
    {
        return DB::table('periode_akademik')->where('id_periode', $idPeriode)->first();
    }

    private function notFound(): JsonResponse
    {
        return response()->json([
            'message' => 'Periode akademik tidak ditemukan.',
        ], Response::HTTP_NOT_FOUND);
    }

    /**
     * [Admin] Format periode beserta status jendela waktu.
     *
     * @return array<string, mixed>
     */
    private function formatPeriode(object $row): array
    {
        return [
            'id_periode' => (int) $row->id_periode,
            'tahun_ajaran' => $row->tahun_ajaran,
            'tipe_semester' => $row->tipe_semester,
            'tgl_mulai' => Carbon::parse($row->tgl_mulai)->toDateString(),
            'tgl_selesai' => Carbon::parse($row->tgl_selesai)->toDateString(),
            'reg_ulang_buka' => Carbon::parse($row->reg_ulang_buka)->format('Y-m-d\TH:i'),
            'reg_ulang_tutup' => Carbon::parse($row->reg_ulang_tutup)->format('Y-m-d\TH:i'),
            'krs_buka' => Carbon::parse($row->krs_buka)->format('Y-m-d\TH:i'),
            'krs_tutup' => Carbon::parse($row->krs_tutup)->format('Y-m-d\TH:i'),
            'is_aktif' => (bool) $row->is_aktif,
            'status_reg_ulang' => $this->windowStatus($row->reg_ulang_buka, $row->reg_ulang_tutup),
            'status_krs' => $this->windowStatus($row->krs_buka, $row->krs_tutup),
        ];
    }

    /** [Admin] Status jendela: belum buka, buka, atau tutup. */
    private function windowStatus(string $buka, string $tutup): string
    {
        $now = now();

        if ($now->lt(Carbon::parse($buka))) {
            return 'BELUM_DIBUKA';
        }

        return $now->lte(Carbon::parse($tutup)) ? 'DIBUKA' : 'DITUTUP';
    }
}
