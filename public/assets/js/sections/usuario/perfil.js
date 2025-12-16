/* public/assets/js/sections/usuario/perfil.js */

document.addEventListener("DOMContentLoaded", () => {
  const form = document.querySelector(".profile-form");
  const inputs = {
    nombre: document.getElementById("nombre"),
    apellidos: document.getElementById("apellidos"),
    telefono: document.getElementById("telefono"),
  };
  const submitBtn = form.querySelector('button[type="submit"]');

  // 1. Validaciones
  const validateRequired = (input) => {
    const isValid = input.value.trim().length > 0;
    toggleStatus(input, isValid);
    return isValid;
  };

  // Helper visual (reusando lógica consistente de Auth)
  const toggleStatus = (element, isValid) => {
    const wrapper = element.closest(".input-wrapper");
    if (isValid) {
      wrapper.classList.add("is-valid");
      wrapper.classList.remove("is-invalid");
    } else {
      wrapper.classList.add("is-invalid");
      wrapper.classList.remove("is-valid");
    }
  };

  // Listeners
  inputs.nombre.addEventListener("blur", () => validateRequired(inputs.nombre));
  inputs.apellidos.addEventListener("blur", () =>
    validateRequired(inputs.apellidos)
  );

  // Limpiar error al escribir
  Object.values(inputs).forEach((input) => {
    input.addEventListener("input", () => {
      input.closest(".input-wrapper").classList.remove("is-invalid");
    });
  });

  // 2. Submit
  form.addEventListener("submit", (e) => {
    const v1 = validateRequired(inputs.nombre);
    const v2 = validateRequired(inputs.apellidos);

    if (!v1 || !v2) {
      e.preventDefault();
      // Shake effect
      const card = document.querySelector(".profile-card");
      card.classList.remove("shake");
      void card.offsetWidth;
      card.classList.add("shake");
      return;
    }

    // Loading state
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="ph ph-spinner ph-spin"></i> Guardando...';
  });
});
