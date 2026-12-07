import { apiRequest } from "./client";

/** [Dosen] Daftar kelas, default periode aktif. */
export function fetchKelasPeriodeRequest(idPeriode) {
  const query = idPeriode
    ? `?id_periode=${encodeURIComponent(idPeriode)}`
    : "";
  return apiRequest(`/dosen/kelas${query}`);
}

/** [Dosen] Ambil rekap kehadiran. */
export function fetchRekapPresensiRequest(idKelas) {
  return apiRequest(`/dosen/presensi/${idKelas}/rekap`);
}

/** [Dosen] Ubah pertemuan. */
export function updatePertemuanRequest(idKelas, idPertemuan, data) {
  return apiRequest(`/dosen/presensi/${idKelas}/pertemuan/${idPertemuan}`, {
    method: "PATCH",
    body: data,
  });
}

/** [Dosen] Hapus pertemuan. */
export function deletePertemuanRequest(idKelas, idPertemuan) {
  return apiRequest(`/dosen/presensi/${idKelas}/pertemuan/${idPertemuan}`, {
    method: "DELETE",
  });
}
