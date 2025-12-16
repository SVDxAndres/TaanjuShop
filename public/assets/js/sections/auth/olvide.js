/* public/assets/js/sections/auth/olvide.js */

document.addEventListener("DOMContentLoaded", () => {
  const form = document.querySelector(".auth-form");
  const emailInput = document.getElementById("email");
  const submitBtn = form.querySelector('button[type="submit"]');

  // Validación Visual
  const validateEmail = () => {
    const isValid = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailInput.value);
    const wrapper = emailInput.closest(".input-wrapper");

    if (emailInput.value.trim() === "") {
      wrapper.classList.remove("is-valid", "is-invalid");
      return false;
    }

    if (isValid) {
      wrapper.classList.add("is-valid");
      wrapper.classList.remove("is-invalid");
    } else {
      wrapper.classList.add("is-invalid");
      wrapper.classList.remove("is-valid");
    }
    return isValid;
  };

  emailInput.addEventListener("blur", validateEmail);
  emailInput.addEventListener("input", () =>
    emailInput.closest(".input-wrapper").classList.remove("is-invalid")
  );

  // Envío
  form.addEventListener("submit", (e) => {
    if (!validateEmail()) {
      e.preventDefault();
      const card = form.closest(".auth-card");
      card.classList.remove("shake");
      void card.offsetWidth; // Trigger reflow
      card.classList.add("shake");
      return;
    }

    // Estado de carga
    submitBtn.disabled = true;
    submitBtn.style.width = `${submitBtn.offsetWidth}px`; // Congelar ancho
    submitBtn.innerHTML = '<i class="ph ph-spinner ph-spin"></i> Enviando...';
  });
});
