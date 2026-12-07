<?php

use Database\Seeders\SiasatDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(SiasatDemoSeeder::class);
    $this->admin = loginAs('admin');
    $this->mk = DB::table('krs')
        ->join('kelas', 'kelas.id_kelas', '=', 'krs.id_kelas')
        ->join('periode_akademik', 'periode_akademik.id_periode', '=', 'kelas.id_periode')
        ->join('matakuliah', 'matakuliah.kode_mk', '=', 'kelas.kode_mk')
        ->where('periode_akademik.is_aktif', true)
        ->where('krs.status', 'DISETUJUI')
        ->first(['matakuliah.*']);
});

function isianMk(object $mk, array $ubah = []): array
{
    return array_merge([
        'kode_mk' => $mk->kode_mk,
        'id_prodi' => $mk->id_prodi,
        'nama_mk' => $mk->nama_mk,
        'sks_teori' => $mk->sks_teori,
        'sks_praktik' => $mk->sks_praktik,
        'semester_paket' => $mk->semester_paket,
    ], $ubah);
}

function prodiLain(object $mk): int
{
    $prodi = (array) DB::table('prodi')->where('id_prodi', $mk->id_prodi)->first();
    unset($prodi['id_prodi']);

    return DB::table('prodi')->insertGetId(array_merge($prodi, ['kode_prodi' => 'QAP', 'nama_prodi' => 'Prodi QA']), 'id_prodi');
}

function ubahMk(object $mk, array $ubah)
{
    return test()->actingAs(test()->admin)->putJson("/api/admin/matakuliah/{$mk->kode_mk}", isianMk($mk, $ubah));
}

test('S-05 SKS tidak dapat diubah saat ada peserta di periode aktif', function () {
    ubahMk($this->mk, ['sks_teori' => $this->mk->sks_teori + 1, 'nama_mk' => 'Nama Baru'])
        ->assertConflict()
        ->assertJsonPath('message', 'SKS dan program studi tidak dapat diubah karena mata kuliah ini sedang diambil mahasiswa pada periode aktif.');

    expect(DB::table('matakuliah')->where('kode_mk', $this->mk->kode_mk)->first())
        ->sks->toEqual($this->mk->sks)
        ->nama_mk->toBe($this->mk->nama_mk);
});

test('S-05 program studi tidak dapat diubah saat ada peserta di periode aktif', function () {
    ubahMk($this->mk, ['id_prodi' => prodiLain($this->mk)])->assertConflict();
});

test('S-05 KRS yang masih diajukan juga mengunci', function () {
    DB::table('krs')->join('kelas', 'kelas.id_kelas', '=', 'krs.id_kelas')->where('kelas.kode_mk', $this->mk->kode_mk)
        ->pluck('krs.id_krs')
        ->each(fn ($id) => DB::table('krs')->where('id_krs', $id)->update(['status' => 'DIAJUKAN']));

    ubahMk($this->mk, ['sks_teori' => $this->mk->sks_teori + 1])->assertConflict();
});

test('nama dan paket semester tetap dapat diubah walau ada peserta', function () {
    ubahMk($this->mk, ['nama_mk' => 'Nama Baru', 'semester_paket' => 7])
        ->assertOk()
        ->assertJsonPath('data.nama_mk', 'Nama Baru');
});

test('pembagian teori dan praktik boleh diubah selama total SKS tetap', function () {
    $total = $this->mk->sks_teori + $this->mk->sks_praktik;

    ubahMk($this->mk, ['sks_teori' => $total, 'sks_praktik' => 0])->assertOk();
});

test('SKS dapat diubah bila hanya KRS ditolak atau batal, atau pesertanya di periode lama', function (string $kasus) {
    $krs = DB::table('krs')->join('kelas', 'kelas.id_kelas', '=', 'krs.id_kelas')->where('kelas.kode_mk', $this->mk->kode_mk);

    if ($kasus === 'periode lama') {
        DB::table('periode_akademik')->update(['is_aktif' => false]);
    } else {
        $krs->pluck('krs.id_krs')->each(fn ($id) => DB::table('krs')->where('id_krs', $id)->update(['status' => $kasus]));
    }

    ubahMk($this->mk, ['sks_teori' => $this->mk->sks_teori + 1])->assertOk();
})->with(['DITOLAK', 'BATAL', 'periode lama']);
