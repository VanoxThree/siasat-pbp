import { apiRequest } from "./client";

const BASE_PATH = "/admin/keaktifan";

/** [Admin] Ambil daftar kegiatan. */
export function listKeaktifanRequest(filters = {}) {
  const params = new URLSearchParams();

  Object.entries(filters).forEach(([key, value]) => {
    if (value) {
      params.set(key, value);
    }
  });

  const query = params.toString();

  return apiRequest(`${BASE_PATH}${query ? `?${query}` : ""}`, {
    method: "GET",
  });
}

export function createKeaktifanRequest(payload) {
  return apiRequest(BASE_PATH, { method: "POST", body: payload });
}

export function updateKeaktifanRequest(id, payload) {
  return apiRequest(`${BASE_PATH}/${id}`, { method: "PUT", body: payload });
}

export function deleteKeaktifanRequest(id) {
  return apiRequest(`${BASE_PATH}/${id}`, { method: "DELETE" });
}
