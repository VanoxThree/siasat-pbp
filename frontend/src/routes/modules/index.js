import adminModules from "./admin";
import dosenModules from "./dosen";
import mahasiswaModules from "./mahasiswa";
import { changePasswordModule, guideModule } from "./shared";

/** [Bersama] Urutan array = urutan menu. Admin tanpa Panduan. */
export const roleModules = {
  MAHASISWA: [guideModule, ...mahasiswaModules, changePasswordModule],
  DOSEN: [guideModule, ...dosenModules, changePasswordModule],
  ADMIN: [...adminModules, changePasswordModule],
};

export const roleLabels = {
  MAHASISWA: "Mahasiswa",
  DOSEN: "Dosen",
  ADMIN: "Admin",
};
