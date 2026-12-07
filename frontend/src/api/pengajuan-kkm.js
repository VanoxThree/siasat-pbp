import { apiFetch, apiRequest } from "./client";

const BASE_PATH = "/admin/pengajuan-kkm";

/** [Admin] Ambil daftar pengajuan. */
export function listPengajuanKkmRequest(filters = {}) {
  const params = new URLSearchParams(
    Object.entries(filters).filter(([, value]) => value),
  ).toString();

  return apiRequest(`${BASE_PATH}${params ? `?${params}` : ""}`, {
    method: "GET",
  });
}

export function setujuiPengajuanKkmRequest(id, payload) {
  return apiRequest(`${BASE_PATH}/${id}/setujui`, {
    method: "POST",
    body: payload,
  });
}

export function tolakPengajuanKkmRequest(id, payload) {
  return apiRequest(`${BASE_PATH}/${id}/tolak`, {
    method: "POST",
    body: payload,
  });
}

/** [Admin] Unduh bukti lewat fetch agar sesi Sanctum terbawa. */
export async function unduhBuktiPengajuanKkmRequest(id, namaFile) {
  const response = await apiFetch(`${BASE_PATH}/${id}/bukti`, { method: "GET" });

  if (!response.ok) {
    throw new Error("File bukti tidak dapat diunduh.");
  }

  const url = window.URL.createObjectURL(await response.blob());
  const link = document.createElement("a");
  link.href = url;
  link.download = namaFile;
  document.body.appendChild(link);
  link.click();
  link.remove();
  window.URL.revokeObjectURL(url);
}
