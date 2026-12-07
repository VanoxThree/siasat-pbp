import { apiRequest } from "./client";

const BASE_PATH = "/admin/administrasi";

/** [Admin] Ambil ringkasan administrasi. */
export function listAdministrasiRequest(filters = {}) {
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

export function showAdministrasiRequest(nim) {
  return apiRequest(`${BASE_PATH}/${encodeURIComponent(nim)}`, {
    method: "GET",
  });
}
