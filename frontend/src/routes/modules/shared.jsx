import ChangePasswordPage from "../../pages/account/ChangePasswordPage";
import GuidePage from "../../pages/account/GuidePage";

/** [Bersama] Menu untuk semua role. */
export const guideModule = {
  path: "panduan",
  label: "Panduan",
  icon: "guide",
  group: "Menu Utama",
  element: <GuidePage />,
};

export const changePasswordModule = {
  path: "ganti-password",
  label: "Ganti Password",
  icon: "password",
  group: "Pengaturan",
  element: <ChangePasswordPage />,
};
