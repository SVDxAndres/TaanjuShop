/* public/assets/js/sections/auth/login.js */

document.addEventListener("DOMContentLoaded", () => {
  const form = document.querySelector(".auth-form");
  const emailInput = document.getElementById("email");
  const passInput = document.getElementById("contrasena");
  const submitBtn = form.querySelector('button[type="submit"]');

  // Selector para el botón del ojo
  const togglePassBtn = document.querySelector(".toggle-password");

  // --- 1. Lógica de Mostrar/Ocultar Contraseña (NUEVO) ---
  if (togglePassBtn && passInput) {
    togglePassBtn.addEventListener("click", () => {
      const icon = togglePassBtn.querySelector("i");

      // Si es password, cambiar a text (mostrar)
      if (passInput.type === "password") {
        passInput.type = "text";
        icon.classList.remove("ph-eye-slash");
        icon.classList.add("ph-eye");
        togglePassBtn.setAttribute("aria-label", "Ocultar contraseña");
      } else {
        // Si es text, cambiar a password (ocultar)
        passInput.type = "password";
        icon.classList.remove("ph-eye");
        icon.classList.add("ph-eye-slash");
        togglePassBtn.setAttribute("aria-label", "Mostrar contraseña");
      }
    });
  }

  // --- 2. Validaciones en Tiempo Real ---
  const validateEmail = (input) => {
    // Regex estándar para email
    const isValid = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(input.value);
    toggleStatus(input, isValid);
    return isValid;
  };

  const validatePass = (input) => {
    // En Login solo validamos que no esté vacío.
    // No validamos longitud ni complejidad para no dar pistas a atacantes.
    const isValid = input.value.length > 0;
    toggleStatus(input, isValid);
    return isValid;
  };

  // Función helper para cambiar clases visuales
  const toggleStatus = (element, isValid) => {
    const wrapper = element.closest(".input-wrapper");
    // Si está vacío, quitamos estados (neutro)
    if (element.value.trim() === "") {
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

  // Event Listeners (Feedback al salir del campo)
  emailInput.addEventListener("blur", () => validateEmail(emailInput));
  passInput.addEventListener("blur", () => validatePass(passInput));

  // Limpiar error inmediatamente al escribir
  emailInput.addEventListener("input", () =>
    emailInput.closest(".input-wrapper").classList.remove("is-invalid")
  );
  passInput.addEventListener("input", () =>
    passInput.closest(".input-wrapper").classList.remove("is-invalid")
  );

  // --- 3. Manejo del Envío del Formulario ---
  form.addEventListener("submit", (e) => {
    // Validación final estricta antes de enviar
    const isEmailValid = validateEmail(emailInput);
    const isPassValid = validatePass(passInput);

    if (!isEmailValid || !isPassValid) {
      e.preventDefault(); // Detener envío

      // Efecto visual "Shake" (vibración)
      const card = form.closest(".auth-card");
      card.classList.remove("shake"); // Resetear clase por si acaso
      void card.offsetWidth; // Forzar reflow (truco de CSS para reiniciar animación)
      card.classList.add("shake");
      return;
    }

    // Estado de Carga (UX)
    submitBtn.disabled = true;
    const originalText = submitBtn.innerHTML;
    // Mantenemos el ancho para que el botón no "baile"
    submitBtn.style.width = `${submitBtn.offsetWidth}px`;
    submitBtn.innerHTML = '<i class="ph ph-spinner ph-spin"></i>';

    // Dejamos que el submit continúe al backend...
  });
});
