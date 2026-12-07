<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PembayaranRequest;
use App\Http\Requests\Admin\TagihanRequest;
use App\Http\Requests\Admin\VirtualAccountRequest;
use App\Support\Pencarian;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class TagihanController extends Controller
{
    private const KODE_JENIS = ['REGISTRASI' => 'R', 'PELUNASAN' => 'P'];

    /** [Admin] Prefix VA terbitan Admin, beda dari data demo (8808). */
    private const PREFIX_VA = '8809';

    /** [Admin] Daftar tagihan dengan VA aktif, bisa difilter. */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'id_periode' => ['nullable', 'integer', 'min:1', 'max:999999999'],
            'status' => ['nullable', 'in:BELUM_LUNAS,LUNAS,BATAL'],
            'jenis' => ['nullable', 'in:'.implode(',', array_keys(self::KODE_JENIS))],
            'q' => ['nullable', 'string', 'max:100'],
        ], [
            'status.in' => 'Filter status tidak dikenal.',
            'jenis.in' => 'Filter jenis tidak dikenal.',
        ]);

        $this->kedaluwarsakanVa();

        $query = $this->tagihanQuery()
            ->orderByDesc('tagihan.id_tagihan');

        if ($request->filled('id_periode')) {
            $query->where('tagihan.id_periode', (int) $request->input('id_periode'));
        }

        foreach (['status', 'jenis'] as $filter) {
            if ($request->filled($filter)) {
                $query->where("tagihan.{$filter}", (string) $request->input($filter));
            }
        }

        if ($request->filled('q')) {
            Pencarian::mahasiswa($query, (string) $request->input('q'));
        }

        $rows = $query->get();
        $vaAktif = $this->vaAktifPerTagihan($rows->pluck('id_tagihan')->all());

        return response()->json([
            'data' => $rows
                ->map(fn (object $row): array => $this->formatTagihan($row, $vaAktif[$row->id_tagihan] ?? null))
                ->all(),
        ]);
    }

    /** [Admin] Detail tagihan, VA, dan pembayaran. */
    public function show(int $idTagihan): JsonResponse
    {
        $this->kedaluwarsakanVa();

        $tagihan = $this->findTagihan($idTagihan);

        if ($tagihan === null) {
            return $this->notFound();
        }

        return response()->json(['data' => $this->formatLengkap($tagihan)]);
    }

    /** [Admin] Usulan rincian dari biaya prodi. */
    public function usulan(Request $request): JsonResponse
    {
        $input = $request->validate([
            'nim' => ['required', 'string', 'exists:mahasiswa,nim'],
            'id_periode' => ['required', 'integer', 'exists:periode_akademik,id_periode'],
            'jenis' => ['required', 'in:REGISTRASI,PELUNASAN'],
        ], [
            'required' => ':attribute wajib diisi.',
            'nim.exists' => 'Mahasiswa dengan NIM tersebut tidak ditemukan.',
            'id_periode.exists' => 'Periode akademik tidak ditemukan.',
            'jenis.in' => 'Jenis tagihan tidak valid.',
        ], [
            'nim' => 'NIM',
            'id_periode' => 'Periode akademik',
            'jenis' => 'Jenis tagihan',
        ]);

        $nim = Str::upper(trim($input['nim']));
        $mahasiswa = DB::table('mahasiswa')
            ->join('prodi', 'prodi.id_prodi', '=', 'mahasiswa.id_prodi')
            ->where('mahasiswa.nim', $nim)
            ->select('mahasiswa.nim', 'mahasiswa.nama', 'prodi.nama_prodi', 'prodi.biaya_registrasi', 'prodi.biaya_bpp', 'prodi.biaya_per_sks')
            ->first();

        if ($mahasiswa === null) {
            throw ValidationException::withMessages(['nim' => 'Mahasiswa dengan NIM tersebut tidak ditemukan.']);
        }

        $detail = [];
        $catatan = [];

        if ($input['jenis'] === 'REGISTRASI') {
            if ((float) $mahasiswa->biaya_registrasi > 0) {
                $detail[] = ['nama_komponen' => 'Biaya registrasi', 'nominal' => (float) $mahasiswa->biaya_registrasi];
            }

            if ((float) $mahasiswa->biaya_bpp > 0) {
                $detail[] = ['nama_komponen' => 'BPP', 'nominal' => (float) $mahasiswa->biaya_bpp];
            }

            if ($detail === []) {
                $catatan[] = "Biaya registrasi dan BPP prodi {$mahasiswa->nama_prodi} belum diisi. Isi rincian secara manual atau lengkapi biaya prodi di Data Master.";
            }
        } else {
            $totalSks = (int) DB::table('krs')
                ->join('kelas', 'kelas.id_kelas', '=', 'krs.id_kelas')
                ->join('matakuliah', 'matakuliah.kode_mk', '=', 'kelas.kode_mk')
                ->where('krs.nim', $nim)
                ->where('krs.status', 'DISETUJUI')
                ->where('kelas.id_periode', (int) $input['id_periode'])
                ->sum('matakuliah.sks');

            if ($totalSks === 0) {
                $catatan[] = 'Mahasiswa ini belum punya KRS yang disetujui pada periode tersebut, sehingga SKS belum bisa dihitung.';
            } elseif ((float) $mahasiswa->biaya_per_sks <= 0) {
                $catatan[] = "Biaya per SKS prodi {$mahasiswa->nama_prodi} belum diisi. Lengkapi di Data Master.";
            } else {
                $detail[] = [
                    'nama_komponen' => "Uang kuliah ({$totalSks} sks)",
                    'nominal' => $totalSks * (float) $mahasiswa->biaya_per_sks,
                ];
            }
        }

        return response()->json(['data' => [
            'nim' => $mahasiswa->nim,
            'nama' => $mahasiswa->nama,
            'detail' => $detail,
            'catatan' => $catatan,
        ]]);
    }

    /** [Admin] Terbitkan tagihan; total dari rincian (BR-06). */
    public function store(TagihanRequest $request): JsonResponse
    {
        $data = $request->validated();

        $idTagihan = DB::transaction(function () use ($data): int {
            $this->kunciMahasiswa($data['nim']);

            // [Admin] Cek ulang setelah kunci untuk cegah tagihan ganda.
            if (TagihanRequest::tagihanHidupAda($data['nim'], $data['id_periode'], $data['jenis'])) {
                throw ValidationException::withMessages(['jenis' => TagihanRequest::PESAN_GANDA]);
            }

            $urutan = DB::table('tagihan')
                ->where('nim', $data['nim'])
                ->where('id_periode', $data['id_periode'])
                ->where('jenis', $data['jenis'])
                ->count() + 1;

            $idTagihan = DB::table('tagihan')->insertGetId([
                'nim' => $data['nim'],
                'id_periode' => $data['id_periode'],
                'jenis' => $data['jenis'],
                'no_tagihan' => sprintf('INV/%d/%s/%s/%d', $data['id_periode'], $data['nim'], self::KODE_JENIS[$data['jenis']], $urutan),
                'jatuh_tempo' => $data['jatuh_tempo'] ?? null,
                'total_tagihan' => $this->totalDetail($data['detail']),
                'status' => 'BELUM_LUNAS',
                'created_at' => now(),
            ]);

            $this->simpanDetail($idTagihan, $data['detail']);

            return $idTagihan;
        });

        return response()->json([
            'message' => 'Tagihan berhasil diterbitkan.',
            'data' => $this->formatLengkap($this->findTagihan($idTagihan)),
        ], Response::HTTP_CREATED);
    }

    /** [Admin] Ubah tagihan belum lunas dan batalkan VA lama. */
    public function update(TagihanRequest $request, int $idTagihan): JsonResponse
    {
        $this->kedaluwarsakanVa();

        $tagihan = $this->findTagihan($idTagihan);

        if ($tagihan === null) {
            return $this->notFound();
        }

        $data = $request->validated();
        $vaDibatalkan = 0;

        DB::transaction(function () use ($data, $idTagihan, &$vaDibatalkan): void {
            if ($this->kunciTagihan($idTagihan)->status !== 'BELUM_LUNAS') {
                $this->tolak('Hanya tagihan yang belum lunas yang dapat diubah.');
            }

            DB::table('tagihan')->where('id_tagihan', $idTagihan)->update([
                'jatuh_tempo' => $data['jatuh_tempo'] ?? null,
                'total_tagihan' => $this->totalDetail($data['detail']),
            ]);

            DB::table('tagihan_detail')->where('id_tagihan', $idTagihan)->delete();
            $this->simpanDetail($idTagihan, $data['detail']);

            $vaDibatalkan = DB::table('virtual_account')
                ->where('id_tagihan', $idTagihan)
                ->where('status', 'AKTIF')
                ->update(['status' => 'BATAL']);
        });

        return response()->json([
            'message' => $vaDibatalkan > 0
                ? 'Tagihan berhasil diperbarui. Virtual account lama dibatalkan, silakan terbitkan yang baru.'
                : 'Tagihan berhasil diperbarui.',
            'data' => $this->formatLengkap($this->findTagihan($idTagihan)),
        ]);
    }

    /** [Admin] Terbitkan virtual account. */
    public function terbitkanVa(VirtualAccountRequest $request, int $idTagihan): JsonResponse
    {
        $this->kedaluwarsakanVa();

        $tagihan = $this->findTagihan($idTagihan);

        if ($tagihan === null) {
            return $this->notFound();
        }

        DB::transaction(function () use ($idTagihan, $request): void {
            $terkini = $this->kunciTagihan($idTagihan);

            if ($terkini->status !== 'BELUM_LUNAS') {
                $this->tolak('Virtual account hanya dapat diterbitkan untuk tagihan yang belum lunas.');
            }

            if (DB::table('virtual_account')->where('id_tagihan', $idTagihan)->where('status', 'AKTIF')->exists()) {
                $this->tolak('Tagihan ini masih punya virtual account yang aktif.');
            }

            $idVa = DB::table('virtual_account')->insertGetId([
                'id_tagihan' => $idTagihan,
                'nomor_va' => 'TMP'.Str::random(15),
                'nominal' => $terkini->total_tagihan,
                'expired_at' => now()->addDays($request->masaBerlaku())->endOfDay(),
                'status' => 'AKTIF',
                'created_at' => now(),
            ]);

            DB::table('virtual_account')->where('id_va', $idVa)->update([
                'nomor_va' => self::PREFIX_VA.str_pad((string) $idVa, 12, '0', STR_PAD_LEFT),
            ]);
        });

        return response()->json([
            'message' => 'Virtual account berhasil diterbitkan.',
            'data' => $this->formatLengkap($this->findTagihan($idTagihan)),
        ], Response::HTTP_CREATED);
    }

    /** [Admin] Catat pembayaran; lunas bila nominal pas. */
    public function catatPembayaran(PembayaranRequest $request, int $idTagihan): JsonResponse
    {
        $this->kedaluwarsakanVa();

        $tagihan = $this->findTagihan($idTagihan);

        if ($tagihan === null) {
            return $this->notFound();
        }

        $data = $request->validated();

        DB::transaction(function () use ($data, $idTagihan): void {
            if ($this->kunciTagihan($idTagihan)->status !== 'BELUM_LUNAS') {
                $this->tolak('Pembayaran hanya dapat dicatat untuk tagihan yang belum lunas.');
            }

            $va = DB::table('virtual_account')
                ->where('id_tagihan', $idTagihan)
                ->where('status', 'AKTIF')
                ->lockForUpdate()
                ->first();

            if ($va === null) {
                $this->tolak('Belum ada virtual account yang aktif. Terbitkan virtual account terlebih dahulu.');
            }

            if (round((float) $data['nominal_bayar'], 2) !== round((float) $va->nominal, 2)) {
                throw ValidationException::withMessages([
                    'nominal_bayar' => 'Nominal bayar harus sama dengan nominal virtual account (Rp '.$this->rupiah((float) $va->nominal).').',
                ]);
            }

            if (DB::table('pembayaran')->where('ref_bank', $data['ref_bank'])->exists()) {
                throw ValidationException::withMessages(['ref_bank' => PembayaranRequest::PESAN_REF_GANDA]);
            }

            DB::table('pembayaran')->insert([
                'id_va' => $va->id_va,
                'waktu_bayar' => now(),
                'nominal_bayar' => $data['nominal_bayar'],
                'channel' => $data['channel'],
                'ref_bank' => $data['ref_bank'],
                'created_at' => now(),
            ]);

            DB::table('virtual_account')->where('id_va', $va->id_va)->update(['status' => 'TERBAYAR']);
            DB::table('tagihan')->where('id_tagihan', $idTagihan)->update([
                'status' => 'LUNAS',
                'tgl_lunas' => now(),
            ]);
        });

        return response()->json([
            'message' => 'Pembayaran berhasil dicatat. Tagihan lunas.',
            'data' => $this->formatLengkap($this->findTagihan($idTagihan)),
        ], Response::HTTP_CREATED);
    }

    /** [Admin] Batalkan tagihan belum lunas. */
    public function batalkan(int $idTagihan): JsonResponse
    {
        $this->kedaluwarsakanVa();

        $tagihan = $this->findTagihan($idTagihan);

        if ($tagihan === null) {
            return $this->notFound();
        }

        DB::transaction(function () use ($idTagihan): void {
            $status = $this->kunciTagihan($idTagihan)->status;

            if ($status === 'LUNAS') {
                $this->tolak('Tagihan yang sudah lunas tidak dapat dibatalkan.');
            }

            if ($status === 'BATAL') {
                $this->tolak('Tagihan ini sudah dibatalkan.');
            }

            DB::table('virtual_account')
                ->where('id_tagihan', $idTagihan)
                ->where('status', 'AKTIF')
                ->update(['status' => 'BATAL']);

            DB::table('tagihan')->where('id_tagihan', $idTagihan)->update(['status' => 'BATAL']);
        });

        return response()->json([
            'message' => 'Tagihan berhasil dibatalkan.',
            'data' => $this->formatLengkap($this->findTagihan($idTagihan)),
        ]);
    }

    /** [Admin] Kunci tagihan; harus query pertama dalam transaksi. */
    private function kunciTagihan(int $idTagihan): object
    {
        DB::table('tagihan')->where('id_tagihan', $idTagihan)->update(['status' => DB::raw('status')]);

        return DB::table('tagihan')->where('id_tagihan', $idTagihan)->lockForUpdate()->first();
    }

    /** [Admin] Kunci mahasiswa saat membuat tagihan baru. */
    private function kunciMahasiswa(string $nim): void
    {
        DB::table('mahasiswa')->where('nim', $nim)->update(['nama' => DB::raw('nama')]);
    }

    /** [Admin] Batalkan transaksi dengan respons 409. */
    private function tolak(string $message): never
    {
        throw new HttpResponseException($this->conflict($message));
    }

    /** [Admin] Tandai VA kedaluwarsa. */
    private function kedaluwarsakanVa(): void
    {
        DB::table('virtual_account')
            ->where('status', 'AKTIF')
            ->where('expired_at', '<', now())
            ->update(['status' => 'KEDALUWARSA']);
    }

    /**
     * @param  list<array{nama_komponen: string, nominal: numeric-string|int|float}>  $detail
     */
    private function totalDetail(array $detail): float
    {
        return round(array_sum(array_map(fn (array $row): float => (float) $row['nominal'], $detail)), 2);
    }

    /**
     * @param  list<array{nama_komponen: string, nominal: numeric-string|int|float}>  $detail
     */
    private function simpanDetail(int $idTagihan, array $detail): void
    {
        DB::table('tagihan_detail')->insert(array_map(fn (array $row): array => [
            'id_tagihan' => $idTagihan,
            'nama_komponen' => $row['nama_komponen'],
            'nominal' => $row['nominal'],
        ], $detail));
    }

    private function tagihanQuery(): Builder
    {
        return DB::table('tagihan')
            ->join('mahasiswa', 'mahasiswa.nim', '=', 'tagihan.nim')
            ->join('prodi', 'prodi.id_prodi', '=', 'mahasiswa.id_prodi')
            ->join('periode_akademik', 'periode_akademik.id_periode', '=', 'tagihan.id_periode')
            ->select(
                'tagihan.*',
                'mahasiswa.nama',
                'prodi.nama_prodi',
                'periode_akademik.tahun_ajaran',
                'periode_akademik.tipe_semester',
            );
    }

    private function findTagihan(int $idTagihan): ?object
    {
        return $this->tagihanQuery()->where('tagihan.id_tagihan', $idTagihan)->first();
    }

    /**
     * @param  list<int|string>  $ids
     * @return array<int, object>
     */
    private function vaAktifPerTagihan(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        return DB::table('virtual_account')
            ->whereIn('id_tagihan', $ids)
            ->where('status', 'AKTIF')
            ->get()
            ->keyBy('id_tagihan')
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function formatLengkap(object $tagihan): array
    {
        $vaList = DB::table('virtual_account')
            ->where('id_tagihan', $tagihan->id_tagihan)
            ->orderByDesc('id_va')
            ->get();

        $pembayaran = DB::table('pembayaran')
            ->join('virtual_account', 'virtual_account.id_va', '=', 'pembayaran.id_va')
            ->where('virtual_account.id_tagihan', $tagihan->id_tagihan)
            ->orderByDesc('pembayaran.id_pembayaran')
            ->select('pembayaran.*', 'virtual_account.nomor_va')
            ->get();

        $aktif = $vaList->firstWhere('status', 'AKTIF');

        return $this->formatTagihan($tagihan, $aktif) + [
            'detail' => DB::table('tagihan_detail')
                ->where('id_tagihan', $tagihan->id_tagihan)
                ->orderBy('id_detail')
                ->get()
                ->map(fn (object $row): array => [
                    'nama_komponen' => $row->nama_komponen,
                    'nominal' => (float) $row->nominal,
                ])
                ->all(),
            'virtual_account' => $vaList->map(fn (object $va): array => [
                'id_va' => (int) $va->id_va,
                'nomor_va' => $va->nomor_va,
                'nominal' => (float) $va->nominal,
                'expired_at' => $va->expired_at,
                'status' => $va->status,
                'created_at' => $va->created_at,
            ])->all(),
            'pembayaran' => $pembayaran->map(fn (object $row): array => [
                'id_pembayaran' => (int) $row->id_pembayaran,
                'nomor_va' => $row->nomor_va,
                'waktu_bayar' => $row->waktu_bayar,
                'nominal_bayar' => (float) $row->nominal_bayar,
                'channel' => $row->channel,
                'ref_bank' => $row->ref_bank,
            ])->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatTagihan(object $row, ?object $vaAktif): array
    {
        return [
            'id_tagihan' => (int) $row->id_tagihan,
            'no_tagihan' => $row->no_tagihan,
            'nim' => $row->nim,
            'nama' => $row->nama,
            'nama_prodi' => $row->nama_prodi,
            'id_periode' => (int) $row->id_periode,
            'periode' => $row->tahun_ajaran.' '.$row->tipe_semester,
            'jenis' => $row->jenis,
            'total_tagihan' => (float) $row->total_tagihan,
            'status' => $row->status,
            'jatuh_tempo' => $row->jatuh_tempo,
            'tgl_lunas' => $row->tgl_lunas,
            'created_at' => $row->created_at,
            'va_aktif' => $vaAktif === null ? null : [
                'nomor_va' => $vaAktif->nomor_va,
                'nominal' => (float) $vaAktif->nominal,
                'expired_at' => $vaAktif->expired_at,
            ],
        ];
    }

    private function notFound(): JsonResponse
    {
        return response()->json([
            'message' => 'Tagihan tidak ditemukan.',
        ], Response::HTTP_NOT_FOUND);
    }

    private function conflict(string $message): JsonResponse
    {
        return response()->json(['message' => $message], Response::HTTP_CONFLICT);
    }

    /** [Admin] Format rupiah tanpa membulatkan sen. */
    private function rupiah(float $nominal): string
    {
        $desimal = (int) round($nominal * 100) % 100 === 0 ? 0 : 2;

        return number_format($nominal, $desimal, ',', '.');
    }
}
