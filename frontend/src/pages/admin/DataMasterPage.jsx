import { useSearchParams } from "react-router";
import PageHeader from "../../components/ui/PageHeader";
import Tabs from "../../components/ui/Tabs";
import FakultasPanel from "./data-master/FakultasPanel";
import MatakuliahPanel from "./data-master/MatakuliahPanel";
import ProdiPanel from "./data-master/ProdiPanel";
import RuangPanel from "./data-master/RuangPanel";
import SkalaNilaiPanel from "./data-master/SkalaNilaiPanel";

/** [Admin] Daftar tab Data Master; tab disimpan di URL. */
const TABS = [
  { key: "fakultas", label: "Fakultas" },
  { key: "prodi", label: "Program Studi" },
  { key: "matakuliah", label: "Mata Kuliah" },
  { key: "ruang", label: "Ruang" },
  { key: "skala-nilai", label: "Skala Nilai" },
];

/** [Admin] Halaman Data Master. */
function DataMasterPage() {
  const [searchParams, setSearchParams] = useSearchParams();
  const requestedTab = searchParams.get("tab");
  const activeKey = TABS.some((tab) => tab.key === requestedTab)
    ? requestedTab
    : TABS[0].key;

  const fakultasId = searchParams.get("fakultas");
  const prodiId = searchParams.get("prodi");

  /** [Admin] Pindah tab dengan filter; tombol Kembali browser tetap berfungsi. */
  const openFiltered = (tab, name, id) =>
    setSearchParams({ tab, [name]: String(id) });
  const showAll = (tab) => setSearchParams({ tab }, { replace: true });
  const openFakultas = () => setSearchParams({ tab: "fakultas" });
  const openProdi = (id) => openFiltered("prodi", "fakultas", id);

  return (
    <div className="app-stack">
      <PageHeader
        title="Data Master"
        description="Fakultas, program studi, mata kuliah, ruang, dan skala nilai."
      />

      <Tabs
        tabs={TABS}
        activeKey={activeKey}
        onChange={(key) => setSearchParams({ tab: key }, { replace: true })}
        label="Jenis data master"
      />

      {activeKey === "fakultas" && (
        <FakultasPanel onOpenProdi={openProdi} />
      )}
      {activeKey === "prodi" && (
        <ProdiPanel
          fakultasId={fakultasId}
          onShowAll={() => showAll("prodi")}
          onOpenFakultas={openFakultas}
          onOpenMatakuliah={(id) => openFiltered("matakuliah", "prodi", id)}
        />
      )}
      {activeKey === "matakuliah" && (
        <MatakuliahPanel
          prodiId={prodiId}
          onShowAll={() => showAll("matakuliah")}
          onOpenFakultas={openFakultas}
          onOpenProdi={openProdi}
        />
      )}
      {activeKey === "ruang" && <RuangPanel />}
      {activeKey === "skala-nilai" && <SkalaNilaiPanel />}
    </div>
  );
}

export default DataMasterPage;
