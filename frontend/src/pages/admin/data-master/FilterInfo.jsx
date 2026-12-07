/** [Admin] Jejak alur saat data difilter: Fakultas, Program Studi, Mata Kuliah. */
function FilterInfo({ trail, showAllLabel, onShowAll }) {
  return (
    <div className="app-toolbar app-toolbar--between">
      <nav aria-label="Jejak alur">
        {trail.map((step, index) => (
          <span key={index}>
            {index > 0 && <span aria-hidden="true"> › </span>}
            {step.onClick ? (
              <button
                type="button"
                className="app-link-button"
                onClick={step.onClick}
              >
                {step.label}
              </button>
            ) : (
              <strong aria-current="page">{step.label}</strong>
            )}
          </span>
        ))}
      </nav>
      <button
        type="button"
        className="app-button app-button--ghost app-button--small"
        onClick={onShowAll}
      >
        {showAllLabel}
      </button>
    </div>
  );
}

export default FilterInfo;
