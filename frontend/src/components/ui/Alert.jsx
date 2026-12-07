/** [Bersama] Pesan hasil aksi: success atau danger. */
function Alert({ type = "danger", children }) {
  return (
    <div
      className={`app-alert app-alert--${type}`}
      role={type === "danger" ? "alert" : "status"}
    >
      {children}
    </div>
  );
}

export default Alert;
