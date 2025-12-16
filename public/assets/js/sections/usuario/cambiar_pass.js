/* public/assets/js/sections/usuario/cambiar_pass.js */

document.addEventListener("DOMContentLoaded", () => {
  const form = document.querySelector(".security-form");
  const inputs = {
    actual: document.getElementById("contrasena_actual"),
    nueva: document.getElementById("contrasena_nueva"),
    confirmar: document.getElementById("confirmar_contrasena"),
  };
  const submitBtn = form.querySelector('button[type="submit"]');

  // --- Toggle Password (Funciona para múltiples campos) ---
  document.querySelectorAll(".toggle-password").forEach((btn) => {
    btn.addEventListener("click", () => {
      const input = btn.previousElementSibling; // El input asociado
      const icon = btn.querySelector("i");

      if (input.type === "password") {
        input.type = "text";
        icon.classList.replace("ph-eye-slash", "ph-eye");
        btn.setAttribute("aria-label", "Ocultar contraseña");
      } else {
        input.type = "password";
        icon.classList.replace("ph-eye", "ph-eye-slash");
        btn.setAttribute("aria-label", "Mostrar contraseña");
      }
    });
  });

  // --- Validaciones ---
  const toggleStatus = (element, isValid) => {
    const wrapper = element.closest(".input-wrapper");
    if (element.value === "") {
      wrapper.classList.remove("is-valid", "is-invalid");
      return;
    }
    if (isValid) {
      wrapper.classList.add("is-valid");
      wrapper.classList.remove("is-invalid");
    } else {
      wrapper.classList.add("is-invalid");
      wrapper.classList.remove("is-valid");
    }
  };

  // Validar longitud nueva
  inputs.nueva.addEventListener("input", () => {
    const isValid = inputs.nueva.value.length >= 8;
    toggleStatus(inputs.nueva, isValid);
    // Si ya hay confirmación, revalidar coincidencia
    if (inputs.confirmar.value) checkMatch();
  });

  // Validar coincidencia
  const checkMatch = () => {
    const isValid =
      inputs.nueva.value === inputs.confirmar.value &&
      inputs.confirmar.value.length > 0;
    toggleStatus(inputs.confirmar, isValid);
    return isValid;
  };

  inputs.confirmar.addEventListener("input", checkMatch);

  // --- Submit ---
  form.addEventListener("submit", (e) => {
    const v1 = inputs.actual.value.length > 0;
    const v2 = inputs.nueva.value.length >= 8;
    const v3 = checkMatch();

    if (!v1 || !v2 || !v3) {
      e.preventDefault();
      // Efecto visual simple en el botón si falla
      submitBtn.classList.add("btn-shake");
      setTimeout(() => submitBtn.classList.remove("btn-shake"), 400);
      return;
    }

    // Loading
    submitBtn.disabled = true;
    submitBtn.innerHTML =
      '<i class="ph ph-spinner ph-spin"></i> Actualizando...';
  });
});
