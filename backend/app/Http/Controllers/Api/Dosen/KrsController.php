<?php

namespace App\Http\Controllers\Api\Dosen;

use App\Http\Controllers\Controller;
use App\Support\DosenProfil;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class KrsController extends Controller
{
    // [Dosen] Nilai status sesuai enum tabel krs.
    private const STATUS_MENUNGGU = 'DIAJUKAN';

    private const STATUS_SETUJU = 'DISETUJUI';

    private const STATUS_TOLAK = 'DITOLAK';

    /** [Dosen] Daftar KRS bimbingan yang menunggu persetujuan. */
    public function index(Request $request): JsonResponse
    {
        $dosen = DosenProfil::findByAkun((int) $request->user()->id_akun);

        if ($dosen === null) {
            return response()->json(['message' => 'Profil dosen tidak ditemukan.'], Response::HTTP_NOT_FOUND);
        }

        $idPeriodeAktif = DB::table('periode_akademik')->where('is_aktif', true)->value('id_periode');

        if ($idPeriodeAktif === null) {
            return response()->json(['data' => []]);
        }

        $rows = DB::table('krs')
            ->join('mahasiswa', 'mahasiswa.nim', '=', 'krs.nim')
            ->join('kelas', 'kelas.id_kelas', '=', 'krs.id_kelas')
            ->join('matakuliah', 'matakuliah.kode_mk', '=', 'kelas.kode_mk')
            ->where('mahasiswa.kode_dosen_pa', $dosen->kode_dosen)
            ->where('kelas.id_periode', $idPeriodeAktif)
            ->where('krs.status', self::STATUS_MENUNGGU)
            ->select([
                'krs.id_krs',
                'mahasiswa.nim',
                'mahasiswa.nama',
                'matakuliah.kode_mk',
                'matakuliah.nama_mk',
                'matakuliah.sks',
                'krs.status',
            ])
            ->orderBy('mahasiswa.nim')
            ->get();

        return response()->json(['data' => $rows]);
    }

    /** [Dosen] Setujui KRS. */
    public function setujui(Request $request, int $idKrs): JsonResponse
    {
        return $this->ubahStatus($request, $idKrs, self::STATUS_SETUJU, 'KRS berhasil disetujui.');
    }

    /** [Dosen] Tolak KRS. */
    public function tolak(Request $request, int $idKrs): JsonResponse
    {
        return $this->ubahStatus($request, $idKrs, self::STATUS_TOLAK, 'KRS ditolak.');
    }

    private function ubahStatus(Request $request, int $idKrs, string $status, string $pesan): JsonResponse
    {
        $validated = $request->validate([
            'keterangan' => ['nullable', 'string', 'max:100'],
        ]);

        $dosen = DosenProfil::findByAkun((int) $request->user()->id_akun);

        $krs = DB::table('krs')
            ->join('mahasiswa', 'mahasiswa.nim', '=', 'krs.nim')
            ->join('kelas', 'kelas.id_kelas', '=', 'krs.id_kelas')
            ->join('periode_akademik', 'periode_akademik.id_periode', '=', 'kelas.id_periode')
            ->where('krs.id_krs', $idKrs)
            ->where('mahasiswa.kode_dosen_pa', $dosen?->kode_dosen)
            ->select('krs.id_krs', 'krs.status', 'periode_akademik.is_aktif')
            ->first();

        if ($krs === null) {
            return response()->json(['message' => 'KRS tidak ditemukan.'], Response::HTTP_NOT_FOUND);
        }

        // [Dosen] N-04: KRS periode lalu tidak boleh diproses.
        if (! (bool) $krs->is_aktif) {
            return response()->json([
                'message' => 'KRS ini bukan dari periode akademik aktif, sehingga tidak dapat diproses.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        if ($krs->status !== self::STATUS_MENUNGGU) {
            return response()->json([
                'message' => 'KRS ini sudah diproses.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        // [Dosen] N-03: cek status di UPDATE agar keputusan serentak tidak saling timpa.
        $diubah = DB::table('krs')
            ->where('id_krs', $idKrs)
            ->where('status', self::STATUS_MENUNGGU)
            ->update([
                'status' => $status,
                'disetujui_oleh' => $dosen->kode_dosen,
                'tgl_persetujuan' => now(),
                'keterangan' => $validated['keterangan'] ?? null,
            ]);

        if ($diubah === 0) {
            return response()->json([
                'message' => 'KRS ini sudah diproses.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return response()->json(['message' => $pesan]);
    }
}
