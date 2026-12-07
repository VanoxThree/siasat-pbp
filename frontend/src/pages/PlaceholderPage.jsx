import Icon from "../components/ui/Icon";
import PageHeader from "../components/ui/PageHeader";

/** [Bersama] Halaman sementara. */
function PlaceholderPage({ title, icon = "file" }) {
  return (
    <>
      <PageHeader title={title} />
      <section className="app-card app-empty">
        <Icon name={icon} />
        <p className="app-empty-title">Halaman ini sedang dikerjakan</p>
        <p className="app-empty-text">
          Fitur {title} belum tersedia. Menu ini sudah siap dan akan terisi
          setelah fiturnya selesai dibuat.
        </p>
      </section>
    </>
  );
}

export default PlaceholderPage;
