# SIASAT PBP

SIASAT adalah aplikasi Sistem Informasi Akademik untuk mengelola aktivitas akademik mahasiswa, dosen, dan administrator. Repository ini terdiri dari frontend React dan backend API Laravel.

## Teknologi

- **Frontend:** React 19, React Router, Vite 8
- **Backend:** PHP `^8.3` (8.3 sampai sebelum 9.0), Laravel 13, Laravel Sanctum
- **Database:** MySQL

## Persyaratan

Pastikan perangkat Anda memiliki:

- PHP **8.3 sampai sebelum 9.0**, beserta ekstensi PHP yang dibutuhkan Laravel dan MySQL (`pdo_mysql`)
- Composer
- MySQL Server yang aktif
- Node.js dan npm yang kompatibel dengan Vite 8
- Git

## Instalasi dan konfigurasi

Jalankan perintah berikut dari direktori repository:

1. Pasang dependency backend dan siapkan file environment:

   ```bash
   cd backend
   composer install
   cp .env.example .env
   ```

2. Buat database dan user MySQL untuk aplikasi. Contoh berikut dijalankan di MySQL sebagai user yang berhak membuat database dan user:

   ```bash
   mysql -u root -p
   ```

   Jalankan SQL berikut di prompt MySQL. Ganti password contoh dan gunakan nilai yang sama pada `DB_PASSWORD` di `.env`:

   ```sql
   CREATE DATABASE siasat_pbp CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE USER 'siasat_app'@'127.0.0.1' IDENTIFIED BY 'ubah_password_ini';
   GRANT ALL PRIVILEGES ON siasat_pbp.* TO 'siasat_app'@'127.0.0.1';
   ```

   Pastikan pengaturan database pada `backend/.env` sesuai dengan database dan user yang dibuat:

   ```dotenv
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=siasat_pbp
   DB_USERNAME=siasat_app
   DB_PASSWORD=ubah_password_ini
   ```

3. Dari direktori `backend`, buat application key, lalu jalankan migrasi dan data demo:

   ```bash
   php artisan key:generate
   php artisan migrate --seed
   ```

4. Pasang dependency frontend:

   ```bash
   cd ../frontend
   npm install
   ```

### Environment backend

Salin `.env.example` menjadi `.env` di direktori `backend`. Template menggunakan MySQL lokal dengan database `siasat_pbp`; sesuaikan kredensialnya dengan MySQL Anda.

### Akun demo

Seeder membuat akun demo berikut. Semua akun ini menggunakan kata sandi **`password123`**:

| Role | Username |
| --- | --- |
| Admin | `admin` |
| Dosen | `dosen1`, `dosen2`, `dosen3` |
| Mahasiswa | `672025001`, `672025002`, `672025003`, `672025004` |

Akun dan kata sandi tersebut hanya untuk pengembangan lokal. Seeder demo tidak berjalan di production dan tidak mengubah database yang sudah berisi akun.

## Menjalankan aplikasi

Frontend dan backend dijalankan secara terpisah. Buka dua terminal dari direktori repository.

**Terminal 1 — backend API:**

```bash
cd backend
php artisan serve --host=127.0.0.1 --port=8000
```

**Terminal 2 — frontend:**

```bash
cd frontend
npm run dev
```

Buka URL yang ditampilkan Vite, biasanya `http://localhost:5173`. Konfigurasi Vite meneruskan request `/api` dan `/sanctum` ke backend `http://127.0.0.1:8000`.

Untuk menghentikan server, tekan `Ctrl+C` pada masing-masing terminal.

## Pemeriksaan dan build

Jalankan perintah dari direktori yang sesuai:

```bash
# Backend: jalankan test
cd backend
php artisan test

# Frontend: lint dan build production
cd ../frontend
npm run lint
npm run build
```

Hasil build frontend dibuat di `frontend/dist`.

## API

### Dasar penggunaan

- Semua endpoint aplikasi menggunakan prefix **`/api`**.
- Daftar berikut mencakup seluruh **134 route API aplikasi** yang terdaftar di Laravel.
- Endpoint yang mengembalikan data umumnya menggunakan JSON. Endpoint berakhiran `/pdf` mengembalikan file PDF; endpoint unduh file mengembalikan file yang diminta.
- Request yang mengirim JSON sebaiknya menyertakan `Accept: application/json` dan `Content-Type: application/json`. Upload file menggunakan `multipart/form-data`.
- Autentikasi menggunakan session cookie Laravel Sanctum, bukan bearer token. Frontend sudah mengirim cookie, mengambil CSRF cookie, dan mengulang request satu kali jika token CSRF kedaluwarsa.
- Client selain frontend ini (Postman, Bruno) wajib mengirim header `Origin: http://localhost:5173` di setiap request. Tanpa itu `/api/auth/me` menghasilkan `401` walaupun login `200`. Contoh lengkap ada di [`docs/api-testing.md`](docs/api-testing.md).
- Untuk client selain frontend ini, ambil CSRF cookie melalui `GET /sanctum/csrf-cookie` sebelum request yang mengubah data, simpan cookie dari server, lalu kirim `X-XSRF-TOKEN` bersama cookie tersebut.
- `GET /api/auth/me` mengembalikan akun yang sedang login. Endpoint ber-role mensyaratkan akun aktif dengan role yang sesuai.
- Parameter dalam `{kurung}` adalah nilai dinamis, misalnya `{idKelas}`. `GET` juga menerima metode `HEAD`.

Contoh body login:

```json
{
  "username": "admin",
  "password": "password123"
}
```

`username` dapat berisi username atau alamat email. Login menghasilkan session cookie yang harus dipakai pada request terautentikasi berikutnya.

### Publik dan autentikasi

| Metode | Endpoint | Akses | Kegunaan |
| --- | --- | --- | --- |
| `GET` | `/api/health` | Publik | Memeriksa status API. |
| `POST` | `/api/auth/login` | Publik | Login menggunakan username/email dan kata sandi. |
| `POST` | `/api/auth/forgot-password` | Publik | Meminta token/link pengaturan ulang kata sandi. |
| `POST` | `/api/auth/reset-password` | Publik | Mengatur ulang kata sandi menggunakan token. |
| `GET` | `/api/auth/me` | Login | Mengambil akun dan profil sesi saat ini. |
| `POST` | `/api/auth/logout` | Login | Mengakhiri sesi. |
| `POST` | `/api/auth/change-password` | Login | Mengubah kata sandi akun saat ini. |

`POST /api/auth/login` dan endpoint reset kata sandi memiliki pembatasan laju request. Pada konfigurasi lokal, token reset dapat diperiksa di log backend.

### Mahasiswa

Seluruh endpoint pada bagian ini memerlukan role **MAHASISWA**.

| Metode | Endpoint | Kegunaan |
| --- | --- | --- |
| `GET` | `/api/mahasiswa/session-check` | Memastikan sesi dan role mahasiswa. |
| `GET` | `/api/mahasiswa/home` | Data halaman utama mahasiswa. |
| `PUT` | `/api/mahasiswa/data-administrasi` | Memperbarui data administrasi mahasiswa. |
| `GET` | `/api/mahasiswa/registrasi-ulang` | Melihat status registrasi ulang. |
| `POST` | `/api/mahasiswa/registrasi-ulang` | Mengajukan registrasi ulang. |
| `GET` | `/api/mahasiswa/registrasi-matakuliah` | Melihat pilihan mata kuliah untuk KRS. |
| `POST` | `/api/mahasiswa/registrasi-matakuliah` | Mengajukan mata kuliah/KRS. |
| `GET` | `/api/mahasiswa/kartu-studi` | Melihat kartu studi. |
| `GET` | `/api/mahasiswa/kartu-studi/pdf` | Mengunduh kartu studi dalam PDF. |
| `DELETE` | `/api/mahasiswa/kartu-studi/{idKrs}` | Membatalkan/menghapus pengajuan KRS. |
| `GET` | `/api/mahasiswa/hasil-studi` | Melihat hasil studi. |
| `GET` | `/api/mahasiswa/hasil-studi/pdf` | Mengunduh hasil studi dalam PDF. |
| `GET` | `/api/mahasiswa/transkrip` | Melihat transkrip. |
| `GET` | `/api/mahasiswa/transkrip/pdf` | Mengunduh transkrip dalam PDF. |
| `GET` | `/api/mahasiswa/keaktifan` | Melihat data dan poin keaktifan. |
| `POST` | `/api/mahasiswa/keaktifan/pengajuan` | Mengajukan kegiatan keaktifan beserta bukti. |
| `GET` | `/api/mahasiswa/keaktifan/pengajuan/{idPengajuan}/bukti` | Mengunduh bukti pengajuan. |
| `GET` | `/api/mahasiswa/jadwal` | Melihat jadwal kuliah. |
| `GET` | `/api/mahasiswa/unduh-jadwal` | Mendapatkan rekap jadwal untuk diunduh. |
| `GET` | `/api/mahasiswa/unduh-jadwal/pdf` | Mengunduh jadwal dalam PDF. |
| `GET` | `/api/mahasiswa/kelas/{idKelas}/peserta` | Melihat peserta kelas. |
| `GET` | `/api/mahasiswa/kelas/{idKelas}/presensi` | Melihat presensi kelas. |
| `POST` | `/api/mahasiswa/kelas/{idKelas}/pertemuan/{idPertemuan}/hadir` | Mencatat kehadiran pada pertemuan. |
| `PUT` | `/api/mahasiswa/kelas/{idKelas}/pertemuan/{idPertemuan}/pesan` | Memperbarui pesan/keterangan kehadiran. |
| `GET` | `/api/mahasiswa/kelas/{idKelas}/files/{idFile}` | Mengunduh file materi kelas. |
| `GET` | `/api/mahasiswa/tagihan` | Melihat tagihan mahasiswa. |
| `POST` | `/api/mahasiswa/tagihan/{idTagihan}/va` | Meminta penerbitan virtual account. |
| `POST` | `/api/mahasiswa/tagihan/{idTagihan}/simulasi-bayar` | Menjalankan simulasi pembayaran lokal. |
| `GET` | `/api/mahasiswa/rekap-pembayaran` | Melihat rekap pembayaran. |
| `GET` | `/api/mahasiswa/rekap-pembayaran/pdf` | Mengunduh rekap pembayaran dalam PDF. |

### Dosen

Seluruh endpoint pada bagian ini memerlukan role **DOSEN**.

| Metode | Endpoint | Kegunaan |
| --- | --- | --- |
| `GET` | `/api/dosen/session-check` | Memastikan sesi dan role dosen. |
| `GET` | `/api/dosen/home` | Data halaman utama dosen. |
| `GET` | `/api/dosen/kelas` | Melihat daftar kelas yang diajar. |
| `GET` | `/api/dosen/kelas/{idKelas}` | Melihat detail kelas. |
| `GET` | `/api/dosen/krs` | Melihat pengajuan KRS mahasiswa. |
| `POST` | `/api/dosen/krs/{idKrs}/setujui` | Menyetujui pengajuan KRS. |
| `POST` | `/api/dosen/krs/{idKrs}/tolak` | Menolak pengajuan KRS. |
| `GET` | `/api/dosen/nilai/{idKelas}` | Melihat daftar nilai kelas. |
| `PUT` | `/api/dosen/nilai/{idKelas}` | Memperbarui nilai mahasiswa di kelas. |
| `GET` | `/api/dosen/materi/{idKelas}` | Melihat materi dan pertemuan kelas. |
| `PUT` | `/api/dosen/materi/{idKelas}/pertemuan/{idPertemuan}` | Memperbarui tautan materi pertemuan. |
| `POST` | `/api/dosen/materi/{idKelas}/file` | Mengunggah file materi. |
| `DELETE` | `/api/dosen/materi/{idKelas}/file/{idFile}` | Menghapus file materi. |
| `GET` | `/api/dosen/presensi/{idKelas}` | Melihat presensi kelas. |
| `POST` | `/api/dosen/presensi/{idKelas}/pertemuan` | Membuat pertemuan presensi. |
| `GET` | `/api/dosen/presensi/{idKelas}/pertemuan/{idPertemuan}` | Melihat detail presensi pertemuan. |
| `PUT` | `/api/dosen/presensi/{idKelas}/pertemuan/{idPertemuan}` | Memperbarui data presensi pertemuan. |
| `POST` | `/api/dosen/presensi/{idKelas}/pertemuan/{idPertemuan}/buka` | Membuka presensi pertemuan. |
| `POST` | `/api/dosen/presensi/{idKelas}/pertemuan/{idPertemuan}/tutup` | Menutup presensi pertemuan. |
| `GET` | `/api/dosen/presensi/{idKelas}/rekap` | Melihat rekap presensi kelas. |

### Admin

Seluruh endpoint pada bagian ini memerlukan role **ADMIN**.

| Metode | Endpoint | Kegunaan |
| --- | --- | --- |
| `GET` | `/api/admin/session-check` | Memastikan sesi dan role admin. |
| `GET` | `/api/admin/dasbor` | Data dasbor admin. |
| `GET` | `/api/admin/riwayat` | Melihat riwayat aktivitas admin. |
| `GET` | `/api/admin/pemantauan` | Melihat daftar kelas untuk dipantau. |
| `GET` | `/api/admin/pemantauan/{idKelas}` | Melihat detail pemantauan kelas. |
| `POST` | `/api/admin/pemantauan/{idKelas}/krs/{idKrs}/tarik` | Menarik KRS mahasiswa dari kelas. |
| `PUT` | `/api/admin/pemantauan/{idKelas}/nilai/{idKrs}` | Mengoreksi nilai KRS. |
| `GET` | `/api/admin/pengajuan-kkm` | Melihat pengajuan KKM mahasiswa. |
| `GET` | `/api/admin/pengajuan-kkm/{idPengajuan}/bukti` | Mengunduh bukti pengajuan KKM. |
| `POST` | `/api/admin/pengajuan-kkm/{idPengajuan}/setujui` | Menyetujui pengajuan KKM. |
| `POST` | `/api/admin/pengajuan-kkm/{idPengajuan}/tolak` | Menolak pengajuan KKM. |
| `GET` | `/api/admin/rekap/jadwal` | Melihat rekap jadwal. |
| `GET` | `/api/admin/rekap/jadwal/pdf` | Mengunduh rekap jadwal dalam PDF. |
| `GET` | `/api/admin/rekap/pembayaran` | Melihat rekap pembayaran. |
| `GET` | `/api/admin/rekap/pembayaran/pdf` | Mengunduh rekap pembayaran dalam PDF. |
| `GET` | `/api/admin/periode` | Melihat periode akademik. |
| `POST` | `/api/admin/periode` | Membuat periode akademik. |
| `PUT` | `/api/admin/periode/{idPeriode}` | Memperbarui periode akademik. |
| `DELETE` | `/api/admin/periode/{idPeriode}` | Menghapus periode akademik. |
| `POST` | `/api/admin/periode/{idPeriode}/aktifkan` | Mengaktifkan periode akademik. |
| `POST` | `/api/admin/periode/{idPeriode}/nonaktifkan` | Menonaktifkan periode akademik. |
| `GET` | `/api/admin/fakultas` | Melihat data fakultas. |
| `POST` | `/api/admin/fakultas` | Membuat fakultas. |
| `PUT` | `/api/admin/fakultas/{idFakultas}` | Memperbarui fakultas. |
| `DELETE` | `/api/admin/fakultas/{idFakultas}` | Menghapus fakultas. |
| `GET` | `/api/admin/prodi` | Melihat data program studi. |
| `POST` | `/api/admin/prodi` | Membuat program studi. |
| `PUT` | `/api/admin/prodi/{idProdi}` | Memperbarui program studi. |
| `DELETE` | `/api/admin/prodi/{idProdi}` | Menghapus program studi. |
| `GET` | `/api/admin/matakuliah` | Melihat data mata kuliah. |
| `POST` | `/api/admin/matakuliah` | Membuat mata kuliah. |
| `PUT` | `/api/admin/matakuliah/{kodeMk}` | Memperbarui mata kuliah. |
| `DELETE` | `/api/admin/matakuliah/{kodeMk}` | Menghapus mata kuliah. |
| `GET` | `/api/admin/ruang` | Melihat data ruang. |
| `POST` | `/api/admin/ruang` | Membuat ruang. |
| `PUT` | `/api/admin/ruang/{idRuang}` | Memperbarui ruang. |
| `DELETE` | `/api/admin/ruang/{idRuang}` | Menghapus ruang. |
| `GET` | `/api/admin/skala-nilai` | Melihat skala nilai. |
| `POST` | `/api/admin/skala-nilai` | Membuat skala nilai. |
| `PUT` | `/api/admin/skala-nilai/{nilaiHuruf}` | Memperbarui skala nilai. |
| `DELETE` | `/api/admin/skala-nilai/{nilaiHuruf}` | Menghapus skala nilai. |
| `GET` | `/api/admin/tagihan` | Melihat daftar tagihan. |
| `GET` | `/api/admin/tagihan/usulan` | Melihat usulan tagihan. |
| `POST` | `/api/admin/tagihan` | Membuat tagihan. |
| `GET` | `/api/admin/tagihan/{idTagihan}` | Melihat detail tagihan. |
| `PUT` | `/api/admin/tagihan/{idTagihan}` | Memperbarui tagihan. |
| `POST` | `/api/admin/tagihan/{idTagihan}/va` | Menerbitkan virtual account. |
| `POST` | `/api/admin/tagihan/{idTagihan}/pembayaran` | Mencatat pembayaran. |
| `POST` | `/api/admin/tagihan/{idTagihan}/batalkan` | Membatalkan tagihan. |
| `GET` | `/api/admin/kategori-keaktifan` | Melihat kategori keaktifan. |
| `POST` | `/api/admin/kategori-keaktifan` | Membuat kategori keaktifan. |
| `PUT` | `/api/admin/kategori-keaktifan/{idKategori}` | Memperbarui kategori keaktifan. |
| `DELETE` | `/api/admin/kategori-keaktifan/{idKategori}` | Menghapus kategori keaktifan. |
| `GET` | `/api/admin/keaktifan` | Melihat data keaktifan. |
| `POST` | `/api/admin/keaktifan` | Membuat data keaktifan. |
| `PUT` | `/api/admin/keaktifan/{idKeaktifan}` | Memperbarui data keaktifan. |
| `DELETE` | `/api/admin/keaktifan/{idKeaktifan}` | Menghapus data keaktifan. |
| `GET` | `/api/admin/administrasi` | Melihat data administrasi mahasiswa. |
| `GET` | `/api/admin/administrasi/{nim}` | Melihat detail administrasi mahasiswa. |
| `GET` | `/api/admin/dosen` | Melihat data dosen. |
| `POST` | `/api/admin/dosen` | Membuat data dosen. |
| `PUT` | `/api/admin/dosen/{kodeDosen}` | Memperbarui data dosen. |
| `DELETE` | `/api/admin/dosen/{kodeDosen}` | Menghapus data dosen. |
| `GET` | `/api/admin/mahasiswa` | Melihat data mahasiswa. |
| `POST` | `/api/admin/mahasiswa` | Membuat data mahasiswa. |
| `PUT` | `/api/admin/mahasiswa/{nim}` | Memperbarui data mahasiswa. |
| `DELETE` | `/api/admin/mahasiswa/{nim}` | Menghapus data mahasiswa. |
| `GET` | `/api/admin/akun` | Melihat akun pengguna. |
| `POST` | `/api/admin/akun` | Membuat akun pengguna. |
| `POST` | `/api/admin/akun/{idAkun}/aktifkan` | Mengaktifkan akun. |
| `POST` | `/api/admin/akun/{idAkun}/nonaktifkan` | Menonaktifkan akun. |
| `POST` | `/api/admin/akun/{idAkun}/reset-password` | Mengatur ulang kata sandi akun. |
| `DELETE` | `/api/admin/akun/{idAkun}` | Menghapus akun pengguna. |
| `GET` | `/api/admin/kelas` | Melihat data kelas. |
| `POST` | `/api/admin/kelas` | Membuat kelas. |
| `PUT` | `/api/admin/kelas/{idKelas}` | Memperbarui kelas. |
| `DELETE` | `/api/admin/kelas/{idKelas}` | Menghapus kelas. |

Selain endpoint aplikasi di atas, Laravel menyediakan `GET /sanctum/csrf-cookie` untuk memperoleh CSRF cookie dan `GET /up` untuk health check framework.
