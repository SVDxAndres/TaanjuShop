/* Lógica para el Catálogo */

// Referencias al DOM
const modal = document.getElementById("quick-view-modal");
const modalBody = document.getElementById("modal-body");

// Función Global para abrir el modal (llamada desde el HTML onclick)
window.abrirVistaRapida = function (idProducto) {
  if (!modal) return;

  // 1. Mostrar Modal
  modal.style.display = "flex";
  // Pequeño delay para la transición de opacidad
  setTimeout(() => modal.classList.add("active"), 10);

  // 2. Mostrar estado de carga (Simulado por ahora)
  modalBody.innerHTML = `
        <div style="text-align:center; padding: 2rem;">
            <div class="loader-spinner" style="justify-content:center; margin-bottom: 1rem;">
                <i class="ph ph-spinner" style="font-size: 2rem;"></i>
            </div>
            <p>Cargando vista rápida del producto ID: <strong>${idProducto}</strong>...</p>
            <small style="color: #666;">(Aquí cargaremos los detalles vía AJAX pronto)</small>
        </div>
    `;

  // NOTA: Aquí es donde más adelante haremos: fetch('/producto/quick-view/' + idProducto)...
};

// Función Global para cerrar
window.cerrarVistaRapida = function () {
  if (!modal) return;
  modal.classList.remove("active");
  setTimeout(() => {
    modal.style.display = "none";
  }, 300);
};

// Cerrar al dar clic fuera
if (modal) {
  modal.addEventListener("click", (e) => {
    if (e.target === modal) cerrarVistaRapida();
  });
}
