const rupiah = new Intl.NumberFormat("id-ID", {
  style: "currency",
  currency: "IDR",
  minimumFractionDigits: 0,
  maximumFractionDigits: 2,
});

/** [Admin] Format angka ke rupiah. */
export function formatRupiah(value) {
  return rupiah.format(Number(value) || 0).replace(/\s/g, " ");
}

/** [Admin] Format tanggal dd/mm/yyyy. */
export function formatTanggal(value) {
  if (!value) {
    return "-";
  }

  const [tanggal, waktu] = value.replace("T", " ").split(" ");
  const [tahun, bulan, hari] = tanggal.split("-");
  const hasil = `${hari}/${bulan}/${tahun}`;

  return waktu ? `${hasil} ${waktu.slice(0, 5)}` : hasil;
}

/** [Admin] Jumlahkan nominal rincian. */
export function totalRincian(rows) {
  return rows.reduce((total, row) => {
    const nominal = Number(row.nominal);

    return total + (Number.isFinite(nominal) ? nominal : 0);
  }, 0);
}
