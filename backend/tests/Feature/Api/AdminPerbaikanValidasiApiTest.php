<?php

use Database\Seeders\SiasatDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(SiasatDemoSeeder::class);
    $this->admin = loginAs('admin');
});

function periodeUji(array $ubah = []): array
{
    return array_merge([
        'tahun_ajaran' => '2031/2032',
        'tipe_semester' => 'GANJIL',
        'tgl_mulai' => '2031-09-01',
        'tgl_selesai' => '2032-01-15',
        'reg_ulang_buka' => '2031-08-01T08:00',
        'reg_ulang_tutup' => '2031-08-20T17:00',
        'krs_buka' => '2031-08-03T08:00',
        'krs_tutup' => '2031-08-25T17:00',
    ], $ubah);
}

function keaktifanUji(array $ubah = []): array
{
    return array_merge([
        'nim' => '672025001',
        'id_kategori' => DB::table('kategori_keaktifan')->value('id_kategori'),
        'nama_kegiatan' => 'Seminar',
        'tanggal_kegiatan' => '2026-01-10',
        'poin' => 5,
    ], $ubah);
}

test('K-01 tanggal periode yang tidak wajar ditolak 422, bukan 500', function (string $kolom, mixed $nilai) {
    $this->actingAs($this->admin)->postJson('/api/admin/periode', periodeUji([$kolom => $nilai]))
        ->assertUnprocessable()->assertJsonValidationErrors($kolom);

    $id = DB::table('periode_akademik')->value('id_periode');

    $this->actingAs($this->admin)->putJson("/api/admin/periode/{$id}", periodeUji([$kolom => $nilai]))
        ->assertUnprocessable()->assertJsonValidationErrors($kolom);
})->with(['tgl_mulai', 'tgl_selesai', 'reg_ulang_buka', 'reg_ulang_tutup', 'krs_buka', 'krs_tutup'])
    ->with(['pecahan sangat besar' => [1e30], 'null byte' => ["2031-09\0-01"], 'array' => [['x']], 'teks' => ['besok']]);

test('K-14 jadwal tanpa jam ditolak dengan pesan yang jelas', function () {
    $this->actingAs($this->admin)->postJson('/api/admin/periode', periodeUji(['krs_tutup' => '2031-08-25']))
        ->assertUnprocessable()
        ->assertJsonPath('errors.krs_tutup.0', 'Penutupan KRS harus berisi tanggal dan jam.');
});

test('jadwal dengan format yang dipakai form dan database tetap diterima', function (string $waktu) {
    $this->actingAs($this->admin)->postJson('/api/admin/periode', periodeUji(['krs_tutup' => $waktu]))
        ->assertCreated();
})->with(['2031-08-25T17:00', '2031-08-25T17:00:59', '2031-08-25 17:00', '2031-08-25 17:00:00']);

test('K-02 tanggal kegiatan yang tidak wajar ditolak 422, bukan 500', function (mixed $nilai) {
    $this->actingAs($this->admin)->postJson('/api/admin/keaktifan', keaktifanUji(['tanggal_kegiatan' => $nilai]))
        ->assertUnprocessable()->assertJsonValidationErrors('tanggal_kegiatan');
})->with(['pecahan sangat besar' => [1e30], 'null byte' => ["2026-01-10\0x"], 'array' => [['x']]]);

test('K-12 nama fakultas tidak boleh kembar walau beda huruf besar atau spasi ujung', function () {
    $nama = DB::table('fakultas')->value('nama_fakultas');

    $this->actingAs($this->admin)
        ->postJson('/api/admin/fakultas', ['kode_fakultas' => 'QAF', 'nama_fakultas' => '  '.mb_strtoupper($nama).' '])
        ->assertUnprocessable()
        ->assertJsonPath('errors.nama_fakultas.0', 'Nama fakultas sudah dipakai.');
});

test('K-12 fakultas boleh disimpan ulang dengan namanya sendiri', function () {
    $fakultas = DB::table('fakultas')->first();

    $this->actingAs($this->admin)->putJson("/api/admin/fakultas/{$fakultas->id_fakultas}", [
        'kode_fakultas' => $fakultas->kode_fakultas,
        'nama_fakultas' => $fakultas->nama_fakultas,
    ])->assertOk();
});

test('K-13 karakter kontrol ditolak dan tidak tersimpan', function (string $nama) {
    $this->actingAs($this->admin)->postJson('/api/admin/fakultas', ['kode_fakultas' => 'QAF', 'nama_fakultas' => $nama])
        ->assertUnprocessable()->assertJsonValidationErrors('nama_fakultas');

    expect(DB::table('fakultas')->where('kode_fakultas', 'QAF')->exists())->toBeFalse();
})->with(['null byte' => ["Fak\0ultas"], 'baris baru' => ["Fak\nultas"], 'tab' => ["Fak\tultas"], 'DEL' => ["Fak\x7Fultas"]]);

test('K-13 isian bersarang juga diperiksa', function () {
    $this->actingAs($this->admin)->postJson('/api/admin/tagihan', [
        'nim' => '672025003',
        'id_periode' => 1,
        'jenis' => 'REGISTRASI',
        'detail' => [['nama_komponen' => "B\0PP", 'nominal' => 1000]],
    ])->assertUnprocessable()->assertJsonValidationErrors('detail.0.nama_komponen');
});

test('K-13 keterangan boleh beberapa baris tetapi tidak boleh null byte', function () {
    $this->actingAs($this->admin)->postJson('/api/admin/keaktifan', keaktifanUji(['keterangan' => "Baris satu\r\nBaris dua"]))
        ->assertCreated();

    $this->actingAs($this->admin)->postJson('/api/admin/keaktifan', keaktifanUji(['keterangan' => "a\0b"]))
        ->assertUnprocessable()->assertJsonValidationErrors('keterangan');
});

test('K-13 huruf beraksen dan emoji tetap diterima', function () {
    $this->actingAs($this->admin)->postJson('/api/admin/fakultas', ['kode_fakultas' => 'QAF', 'nama_fakultas' => "Fakultas Éducation d'Art 🎨"])
        ->assertCreated();
});

test('S-04 pesan nominal bayar menampilkan sen apa adanya', function (string $nominal, string $tampil) {
    $id = $this->actingAs($this->admin)->postJson('/api/admin/tagihan', [
        'nim' => '672025003',
        'id_periode' => 1,
        'jenis' => 'REGISTRASI',
        'detail' => [['nama_komponen' => 'BPP', 'nominal' => $nominal]],
    ])->assertCreated()->json('data.id_tagihan');

    $this->actingAs($this->admin)->postJson("/api/admin/tagihan/{$id}/va")->assertCreated();

    $this->actingAs($this->admin)
        ->postJson("/api/admin/tagihan/{$id}/pembayaran", ['channel' => 'ATM', 'ref_bank' => 'S04', 'nominal_bayar' => 1])
        ->assertUnprocessable()
        ->assertJsonPath('errors.nominal_bayar.0', "Nominal bayar harus sama dengan nominal virtual account (Rp {$tampil}).");
})->with([['1000000.50', '1.000.000,50'], ['1000000.05', '1.000.000,05'], ['1000000', '1.000.000']]);

test('G-02 virtual account buatan Admin berlaku sampai akhir hari', function () {
    Carbon::setTestNow('2026-12-07 09:15:00');

    $id = $this->actingAs($this->admin)->postJson('/api/admin/tagihan', [
        'nim' => '672025003',
        'id_periode' => 1,
        'jenis' => 'REGISTRASI',
        'detail' => [['nama_komponen' => 'BPP', 'nominal' => 1000]],
    ])->assertCreated()->json('data.id_tagihan');

    $this->actingAs($this->admin)->postJson("/api/admin/tagihan/{$id}/va", ['masa_berlaku_hari' => 3])->assertCreated();

    expect((string) DB::table('virtual_account')->where('id_tagihan', $id)->value('expired_at'))
        ->toStartWith('2026-12-10 23:59:59');
});
