/** [Admin] Keterangan filter aktif dan tombol tampilkan semua. */
function FilterInfo({ text, onShowAll }) {
  return (
    <div className="app-toolbar app-toolbar--between">
      <p>{text}</p>
      <button
        type="button"
        className="app-button app-button--ghost app-button--small"
        onClick={onShowAll}
      >
        Tampilkan semua
      </button>
    </div>
  );
}

export default FilterInfo;
