/* public/assets/js/sections/auth/registro.js */

document.addEventListener("DOMContentLoaded", () => {
  const form = document.querySelector(".auth-form");
  const inputs = {
    nombre: document.getElementById("nombre"),
    apellidos: document.getElementById("apellidos"),
    email: document.getElementById("email"),
    pass: document.getElementById("contrasena"),
    confirm: document.getElementById("confirmar_contrasena"),
  };
  const submitBtn = form.querySelector('button[type="submit"]');
  const strengthBar = document.querySelector(".strength-bar");
  const strengthContainer = document.querySelector(".password-strength");
  const matchMessage = document.querySelector(".match-message");

  // --- 1. Funciones de Validación ---

  const validateRequired = (input) => {
    const isValid = input.value.trim().length > 0;
    toggleStatus(input, isValid);
    return isValid;
  };

  const validateEmail = (input) => {
    const isValid = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(input.value);
    toggleStatus(input, isValid);
    return isValid;
  };

  const validatePass = (input) => {
    const val = input.value;
    const isValid = val.length >= 8;
    toggleStatus(input, isValid);
    updateStrength(val); // Actualizar barra
    return isValid;
  };

  const validateMatch = () => {
    const pass = inputs.pass.value;
    const confirm = inputs.confirm.value;

    if (confirm.length === 0) {
      toggleStatus(inputs.confirm, null); // Neutro
      matchMessage.textContent = "";
      return false;
    }

    const isValid = pass === confirm;
    toggleStatus(inputs.confirm, isValid);

    if (isValid) {
      matchMessage.textContent = "Las contraseñas coinciden";
      matchMessage.className = "match-message match-success";
    } else {
      matchMessage.textContent = "Las contraseñas no coinciden";
      matchMessage.className = "match-message match-error";
    }
    return isValid;
  };

  // Helper visual
  const toggleStatus = (element, isValid) => {
    const wrapper = element.closest(".input-wrapper");
    if (isValid === null || element.value.trim() === "") {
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

  // Barra de Fuerza (Simple: Longitud)
  const updateStrength = (val) => {
    if (val.length === 0) {
      strengthContainer.classList.remove("active");
      return;
    }
    strengthContainer.classList.add("active");

    let strength = 0;
    if (val.length >= 8) strength += 30;
    if (val.length >= 12) strength += 30;
    if (/[A-Z]/.test(val) && /[0-9]/.test(val)) strength += 40;

    strengthBar.style.width = `${Math.min(strength, 100)}%`;

    if (strength < 40) strengthBar.style.backgroundColor = "#EF4444"; // Rojo
    else if (strength < 80)
      strengthBar.style.backgroundColor = "#F59E0B"; // Naranja
    else strengthBar.style.backgroundColor = "#10B981"; // Verde
  };

  // --- 2. Event Listeners ---

  inputs.nombre.addEventListener("blur", () => validateRequired(inputs.nombre));
  inputs.apellidos.addEventListener("blur", () =>
    validateRequired(inputs.apellidos)
  );
  inputs.email.addEventListener("blur", () => validateEmail(inputs.email));

  // Password events
  inputs.pass.addEventListener("input", () => {
    validatePass(inputs.pass);
    if (inputs.confirm.value.length > 0) validateMatch(); // Re-validar coincidencia al cambiar la original
  });

  inputs.confirm.addEventListener("input", validateMatch);

  // Limpiar errores al escribir
  Object.values(inputs).forEach((input) => {
    input.addEventListener("focus", () => {
      input.closest(".input-wrapper").classList.remove("is-invalid");
    });
  });

  // --- 3. Toggle Password (Múltiple) ---
  document.querySelectorAll(".toggle-password").forEach((btn) => {
    btn.addEventListener("click", () => {
      const input = btn.previousElementSibling; // El input está justo antes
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

  // --- 4. Submit Handler ---
  form.addEventListener("submit", (e) => {
    const v1 = validateRequired(inputs.nombre);
    const v2 = validateRequired(inputs.apellidos);
    const v3 = validateEmail(inputs.email);
    const v4 = validatePass(inputs.pass);
    const v5 = validateMatch();

    if (!v1 || !v2 || !v3 || !v4 || !v5) {
      e.preventDefault();
      // Shake Effect
      const card = form.closest(".auth-card");
      card.classList.remove("shake");
      void card.offsetWidth;
      card.classList.add("shake");
      return;
    }

    // Loading State
    submitBtn.disabled = true;
    submitBtn.style.width = `${submitBtn.offsetWidth}px`;
    submitBtn.innerHTML = '<i class="ph ph-spinner ph-spin"></i>';
  });
});
