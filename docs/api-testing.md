# Dokumentasi API dan Pengujian SIASAT

## 1. Persiapan client API

Semua endpoint aplikasi menggunakan prefix `/api`. Endpoint di bawah hanya contoh endpoint utama, bukan inventaris seluruh route.

### Environment variables

| Variable    | Contoh nilai                   |
| ----------- | ------------------------------ |
| `baseUrl`   | `http://127.0.0.1:8000`        |
| `username`  | `672025001`                    |
| `password`  | `password123`                  |
| `idKelas`   | `[ISI ID KELAS dari response]` |
| `idKrs`     | `[ISI ID KRS dari response]`   |
| `idTagihan` | `[ISI ID tagihan belum lunas]` |

Akun pada contoh adalah akun demo lokal. Jangan gunakan kredensial demo pada server production.

### Header dan autentikasi

Untuk request JSON, gunakan:

```http
Origin: http://localhost:5173
Accept: application/json
Content-Type: application/json
```

Header `Origin` (atau `Referer`) wajib dikirim di **setiap** request, termasuk `csrf-cookie` dan login. Postman/Bruno tidak mengirimnya otomatis. Tanpa header ini Sanctum tidak memakai sesi: login tetap `200`, tetapi `GET /api/auth/me` menghasilkan `401 Unauthorized`. Nilainya harus termasuk domain stateful Sanctum, misalnya `http://localhost:5173`.

API menggunakan session cookie Sanctum, bukan bearer token. Di Postman/Bruno:

1. Kirim `GET {{baseUrl}}/sanctum/csrf-cookie`.
2. Pastikan client menyimpan cookie `laravel-session` dan `XSRF-TOKEN`.
3. Pada request `POST`, `PUT`, dan `DELETE`, kirim cookie sesi serta header `X-XSRF-TOKEN` yang berisi nilai URL-decoded dari cookie `XSRF-TOKEN`.
4. Login melalui `POST /api/auth/login`. Gunakan cookie sesi yang sama pada request berikutnya. Logout untuk mengakhiri sesi.

Frontend SIASAT melakukan pengelolaan cookie dan CSRF secara otomatis.

### Koleksi Postman siap pakai

[`SIASAT_API.postman_collection.json`](SIASAT_API.postman_collection.json) menjalankan API-01 sampai API-15 berurutan. Header, token CSRF, dan ID diisi otomatis.

1. Jalankan backend dengan data demo yang masih baru.
2. Di Postman pilih **Import**, lalu pilih berkas tersebut.
3. Buka koleksinya dan pilih **Run**.

Koleksi ini mengubah data (KRS, nilai, pembayaran), jadi hanya untuk basis data pengembangan. Jika dijalankan ulang pada data yang sama, sebagian skenario akan gagal.

## 2. Cakupan endpoint utama

| Fitur                           | Metode dan endpoint                                                                                                                  | Role                |
| ------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------ | ------------------- |
| Health check                    | `GET /api/health`                                                                                                                    | Publik              |
| Login dan sesi                  | `POST /api/auth/login`, `GET /api/auth/me`, `POST /api/auth/logout`                                                                  | Publik / semua role |
| Pilihan kelas dan pengajuan KRS | `GET`, `POST /api/mahasiswa/registrasi-matakuliah`                                                                                   | Mahasiswa           |
| Persetujuan KRS                 | `GET /api/dosen/krs`, `POST /api/dosen/krs/{idKrs}/setujui`                                                                          | Dosen               |
| Input dan hasil nilai           | `PUT /api/dosen/nilai/{idKelas}`, `GET /api/mahasiswa/hasil-studi`                                                                   | Dosen / mahasiswa   |
| Tagihan dan pembayaran demo     | `GET /api/mahasiswa/tagihan`, `POST /api/mahasiswa/tagihan/{idTagihan}/va`, `POST /api/mahasiswa/tagihan/{idTagihan}/simulasi-bayar` | Mahasiswa           |

## 3. Contoh request dan response

Nilai ID, nama, tanggal, dan total pada response dapat berbeda sesuai isi database. Ganti contoh dengan response aktual setelah menjalankan request.

### 3.1 Health check

**Request**

```http
GET {{baseUrl}}/api/health
Accept: application/json
```

**Contoh response — `200 OK`**

```json
{
  "status": "ok",
  "service": "siasat-api"
}
```

### 3.2 Login dan cek sesi

**Request login**

```http
POST {{baseUrl}}/api/auth/login
Accept: application/json
Content-Type: application/json
X-XSRF-TOKEN: {{xsrfToken}}
```

```json
{
  "username": "{{username}}",
  "password": "{{password}}"
}
```

**Contoh response login berhasil — `200 OK`**

```json
{
  "akun": {
    "id_akun": 5,
    "username": "672025001",
    "email": "672025001@student.siasat.test",
    "role": "MAHASISWA",
    "is_aktif": true,
    "last_login": "2026-12-07T10:00:00.000000Z",
    "profil": {
      "nim": "672025001",
      "nama": "Andreas Nugroho"
    }
  }
}
```

`profil` dapat berisi field tambahan, tergantung role. Simpan cookie dari response untuk request terautentikasi.

**Request cek sesi**

```http
GET {{baseUrl}}/api/auth/me
Accept: application/json
```

**Contoh response — `200 OK`**

```json
{
  "akun": {
    "id_akun": 5,
    "username": "672025001",
    "email": "672025001@student.siasat.test",
    "role": "MAHASISWA",
    "is_aktif": true,
    "last_login": "2026-12-07T10:00:00.000000Z",
    "profil": {
      "nim": "672025001",
      "nama": "Andreas Nugroho"
    }
  }
}
```

**Response login gagal — `401 Unauthorized`**

```json
{
  "message": "Username/email atau kata sandi salah."
}
```

**Request logout**

```http
POST {{baseUrl}}/api/auth/logout
Accept: application/json
X-XSRF-TOKEN: {{xsrfToken}}
```

**Contoh response — `200 OK`**

```json
{
  "message": "Berhasil keluar dari sesi."
}
```

Setelah logout, request `GET /api/auth/me` seharusnya menghasilkan `401 Unauthorized`.

### 3.3 Ajukan KRS sebagai mahasiswa

Sebelum mengirim pengajuan, periksa daftar kelas yang tersedia. Mahasiswa harus menyelesaikan registrasi ulang, melunasi tagihan registrasi, dan berada dalam periode KRS yang dibuka.

**Request daftar kelas**

```http
GET {{baseUrl}}/api/mahasiswa/registrasi-matakuliah
Accept: application/json
```

Gunakan `id_kelas` dari `data.items[]` pada response aktual. Catat response tersebut sebagai bukti daftar kelas.

**Request ajukan kelas**

```http
POST {{baseUrl}}/api/mahasiswa/registrasi-matakuliah
Accept: application/json
Content-Type: application/json
X-XSRF-TOKEN: {{xsrfToken}}
```

```json
{
  "id_kelas": {{idKelas}}
}
```

**Contoh response berhasil — `201 Created` (cuplikan)**

```json
{
  "message": "Mata kuliah diajukan, menunggu persetujuan dosen wali",
  "data": {
    "dibuka": true,
    "periode_label": "[PERIODE AKTIF]",
    "total_sks_diambil": 3,
    "items": [
      {
        "id_kelas": 1,
        "kode_mk": "[KODE MATA KULIAH]",
        "nama_mk": "[NAMA MATA KULIAH]",
        "status_krs": "DIAJUKAN"
      }
    ]
  }
}
```

Response aktual dapat memiliki field tambahan. Simpan seluruh response dari tool pengujian.

### 3.4 Setujui pengajuan KRS sebagai dosen

Login sebagai dosen wali mahasiswa. Daftar hanya menampilkan KRS yang menunggu persetujuan pada periode aktif.

**Request daftar KRS**

```http
GET {{baseUrl}}/api/dosen/krs
Accept: application/json
```

Ambil `id_krs` dari salah satu item dengan status `DIAJUKAN`.

**Request persetujuan**

```http
POST {{baseUrl}}/api/dosen/krs/{{idKrs}}/setujui
Accept: application/json
Content-Type: application/json
X-XSRF-TOKEN: {{xsrfToken}}
```

```json
{
  "keterangan": "Disetujui"
}
```

`keterangan` opsional.

**Contoh response — `200 OK`**

```json
{
  "message": "KRS berhasil disetujui."
}
```

### 3.5 Input nilai dan lihat hasil studi

Nilai hanya dapat diperbarui oleh dosen pengampu untuk kelas pada periode aktif. Gunakan `id_krs` yang sudah disetujui.

**Request input nilai**

```http
PUT {{baseUrl}}/api/dosen/nilai/{{idKelas}}
Accept: application/json
Content-Type: application/json
X-XSRF-TOKEN: {{xsrfToken}}
```

```json
{
  "nilai": [
    {
      "id_krs": {{idKrs}},
      "nilai_angka": 85.5
    }
  ]
}
```

Nilai angka harus berada pada rentang `0` sampai `100`. Nilai huruf dihitung dari skala nilai di database.

**Contoh response — `200 OK`**

```json
{
  "message": "Nilai berhasil disimpan."
}
```

**Request hasil studi mahasiswa**

```http
GET {{baseUrl}}/api/mahasiswa/hasil-studi
Accept: application/json
```

Untuk memilih periode tertentu, tambahkan `?id_periode={{idPeriode}}`.

**Bentuk response — `200 OK` (cuplikan)**

```json
{
  "data": {
    "selected_id_periode": 1,
    "items": [
      {
        "kode_mk": "[KODE MATA KULIAH]",
        "nama_mk": "[NAMA MATA KULIAH]",
        "nilai_huruf": "[NILAI]",
        "sks": 3
      }
    ],
    "matakuliah_count": 1,
    "total_sks": 3,
    "ips": 3.5,
    "has_nilai": true
  }
}
```

### 3.6 Tagihan, virtual account, dan simulasi pembayaran

Gunakan akun mahasiswa dengan tagihan berstatus `BELUM_LUNAS`. Ambil `id_tagihan` dari response daftar tagihan.

**Request daftar tagihan**

```http
GET {{baseUrl}}/api/mahasiswa/tagihan
Accept: application/json
```

**Request buat virtual account**

```http
POST {{baseUrl}}/api/mahasiswa/tagihan/{{idTagihan}}/va
Accept: application/json
Content-Type: application/json
X-XSRF-TOKEN: {{xsrfToken}}
```

```json
{
  "bank": "BCA"
}
```

Bank yang tersedia: `BRI`, `BCA`, `BNI`, `Mandiri`, `Bank Jateng`.

**Contoh response — `201 Created` (cuplikan)**

```json
{
  "message": "Nomor VA [NOMOR VA] siap dibayar",
  "data": {
    "id_tagihan": 1,
    "status": "BELUM_LUNAS",
    "va_aktif": {
      "bank": "BCA",
      "nomor_va": "[NOMOR VA]",
      "nominal": 150000
    }
  }
}
```

**Request simulasi pembayaran**

Kirim setelah virtual account aktif. Fitur ini hanya untuk lingkungan lokal/non-production.

```http
POST {{baseUrl}}/api/mahasiswa/tagihan/{{idTagihan}}/simulasi-bayar
Accept: application/json
X-XSRF-TOKEN: {{xsrfToken}}
```

**Contoh response berhasil — `200 OK` (cuplikan)**

```json
{
  "message": "Simulasi pembayaran berhasil",
  "data": {
    "id_tagihan": 1,
    "status": "LUNAS",
    "total_harus_dibayar": 0
  }
}
```

## 4. Hasil test case

Catat status HTTP dan hasil aktual. Isi kolom **Aktual** serta **Hasil** setelah menjalankan setiap skenario.

| ID     | Skenario                                             | Ekspektasi                                                                              | Aktual (status/body)                  | Hasil       |
| ------ | ---------------------------------------------------- | --------------------------------------------------------------------------------------- | ------------------------------------- | ----------- |
| API-01 | `GET /api/health`                                    | `200`; `status` bernilai `ok`.                                                          | `200`; `status` = `ok`. | Lulus |
| API-02 | Login dengan kredensial valid                        | `200`; response memuat `akun` dan cookie sesi.                                          | `200`; response memuat `akun` dengan role `MAHASISWA`. | Lulus |
| API-03 | Login dengan password salah                          | `401`; response memuat pesan kesalahan.                                                 | `401`; `Username/email atau kata sandi salah.` | Lulus |
| API-04 | `GET /api/auth/me` setelah login                     | `200`; role dan profil sesuai akun.                                                     | `200`; role `MAHASISWA`. | Lulus |
| API-05 | `GET /api/auth/me` tanpa sesi                        | `401 Unauthorized`.                                                                     | `401`; `Unauthenticated.` | Lulus |
| API-06 | Mahasiswa mengajukan kelas yang tersedia             | `201 Created`; pengajuan berstatus `DIAJUKAN`.                                          | `201`; `Mata kuliah diajukan, menunggu persetujuan dosen wali` | Lulus |
| API-07 | Mahasiswa mengajukan kelas yang sama lagi            | `409 Conflict`; kelas terdeteksi sudah diambil.                                         | `409`; `Matakuliah pada kelas ini sudah diambil.` | Lulus |
| API-08 | Dosen wali menyetujui KRS yang diajukan              | `200`; pesan sukses dan status berubah menjadi `DISETUJUI`.                             | `200`; `KRS berhasil disetujui.` | Lulus |
| API-09 | Dosen input nilai valid untuk peserta kelas          | `200`; pesan `Nilai berhasil disimpan.`                                                 | `200`; `Nilai berhasil disimpan.` | Lulus |
| API-10 | Dosen mengirim nilai di luar rentang                 | `422 Unprocessable Entity`.                                                             | `422`; `The nilai.0.nilai_angka field must not be greater than 100.` | Lulus |
| API-11 | Mahasiswa melihat hasil studi setelah nilai disimpan | `200`; nilai dan IPS sesuai data tersimpan.                                             | `200`; `ips` 4, `total_sks` 13. | Lulus |
| API-12 | Mahasiswa meminta VA untuk tagihan belum lunas       | `201 Created` jika VA baru dibuat; `200` jika VA aktif dengan bank yang sama sudah ada. | `201`; VA baru dibuat, tagihan `BELUM_LUNAS`. | Lulus |
| API-13 | Mahasiswa melakukan simulasi setelah VA dibuat       | `200`; status tagihan menjadi `LUNAS`.                                                  | `200`; tagihan `LUNAS`. | Lulus |
| API-14 | Mahasiswa mengakses `GET /api/admin/dasbor`          | `403 Forbidden`.                                                                        | `403`; `Anda tidak memiliki hak akses untuk fitur ini.` | Lulus |
| API-15 | Logout lalu periksa sesi                             | Logout `200`; request `GET /api/auth/me` berikutnya `401`.                              | Logout `200`; `/api/auth/me` berikutnya `401`. | Lulus |

**Catatan test / kendala data atau environment:**

Dijalankan 8 Desember 2026 dengan koleksi Postman di atas memakai Newman (bukan aplikasi Postman/Bruno), pada MariaDB 10.11 dengan data demo baru, commit `e0433ae`. API-12 hanya menguji pembuatan VA baru (`201`). Pesan validasi API-10 masih berbahasa Inggris.

## 5. Tangkapan layar fitur utama

### 5.1 Health check API

![Screenshot](images/1.png)

### 5.2 Login

![Screenshot](images/2.png)

### 5.3 Registrasi mata kuliah dan KRS

![Screenshot](images/3.png)
![Screenshot](images/4.png)

### 5.4 Persetujuan KRS dosen

![Screenshot](images/5.png)
![Screenshot](images/6.png)

### 5.5 Input nilai dan hasil studi

![Screenshot](images/7.png)
![Screenshot](images/8.png)
![Screenshot](images/9.png)

### 5.6 Tagihan dan pembayaran

![Screenshot](images/10.png)
![Screenshot](images/11.png)
![Screenshot](images/12.png)
![Screenshot](images/13.png)

## 6. Ringkasan

| Ringkasan       | Jumlah |
| --------------- | -----: |
| Total test case |     15 |
| Lulus           |     15 |
| Gagal           |      0 |
| Belum diuji     |      0 |

**Kesimpulan:** Ke-15 skenario menghasilkan status HTTP sesuai ekspektasi pada lingkungan di atas.
