/* public/assets/js/sections/auth/resetear.js */

document.addEventListener("DOMContentLoaded", () => {
  const form = document.querySelector(".auth-form");
  const passInput = document.getElementById("contrasena");
  const confirmInput = document.getElementById("confirmar_contrasena");
  const submitBtn = form.querySelector('button[type="submit"]');

  // Elementos visuales
  const strengthContainer = document.querySelector(".password-strength");
  const strengthBar = document.querySelector(".strength-bar");
  const matchMessage = document.querySelector(".match-message");

  // --- Helpers Visuales ---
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

  // --- Barra de Fuerza ---
  const updateStrength = (val) => {
    if (val.length === 0) {
      strengthContainer.classList.remove("active");
      return;
    }
    strengthContainer.classList.add("active");

    let strength = 0;
    if (val.length >= 8) strength += 30;
    if (/[A-Z]/.test(val)) strength += 30;
    if (/[0-9]/.test(val)) strength += 40;

    strengthBar.style.width = `${Math.min(strength, 100)}%`;

    if (strength < 40) strengthBar.style.backgroundColor = "#EF4444"; // Rojo
    else if (strength < 80)
      strengthBar.style.backgroundColor = "#F59E0B"; // Naranja
    else strengthBar.style.backgroundColor = "#10B981"; // Verde
  };

  // --- Validaciones ---
  const validatePass = () => {
    const val = passInput.value;
    const isValid = val.length >= 8;
    toggleStatus(passInput, isValid);
    updateStrength(val);

    // Si ya escribió confirmación, re-validar coincidencia
    if (confirmInput.value.length > 0) validateMatch();

    return isValid;
  };

  const validateMatch = () => {
    const pass = passInput.value;
    const confirm = confirmInput.value;

    if (confirm.length === 0) {
      toggleStatus(confirmInput, null);
      matchMessage.textContent = "";
      return false;
    }

    const isValid = pass === confirm;
    toggleStatus(confirmInput, isValid);

    if (isValid) {
      matchMessage.textContent = "Coinciden correctamente";
      matchMessage.className = "match-message match-success";
    } else {
      matchMessage.textContent = "No coinciden";
      matchMessage.className = "match-message match-error";
    }
    return isValid;
  };

  // Listeners
  passInput.addEventListener("input", validatePass);
  confirmInput.addEventListener("input", validateMatch);

  // --- Toggle Password ---
  document.querySelectorAll(".toggle-password").forEach((btn) => {
    btn.addEventListener("click", () => {
      const input = btn.previousElementSibling;
      const icon = btn.querySelector("i");
      if (input.type === "password") {
        input.type = "text";
        icon.classList.replace("ph-eye-slash", "ph-eye");
      } else {
        input.type = "password";
        icon.classList.replace("ph-eye", "ph-eye-slash");
      }
    });
  });

  // --- Submit ---
  form.addEventListener("submit", (e) => {
    const v1 = validatePass();
    const v2 = validateMatch();

    if (!v1 || !v2) {
      e.preventDefault();
      const card = form.closest(".auth-card");
      card.classList.remove("shake");
      void card.offsetWidth;
      card.classList.add("shake");
      return;
    }

    submitBtn.disabled = true;
    submitBtn.style.width = `${submitBtn.offsetWidth}px`;
    submitBtn.innerHTML = '<i class="ph ph-spinner ph-spin"></i> Guardando...';
  });
});
