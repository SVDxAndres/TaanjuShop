/* public/assets/js/layout/header.js */

document.addEventListener("DOMContentLoaded", () => {
  // 1. Efecto Sticky Navbar (Sombra al hacer scroll)
  const navbar = document.querySelector(".navbar");

  const handleScroll = () => {
    if (window.scrollY > 10) {
      navbar.classList.add("scrolled");
    } else {
      navbar.classList.remove("scrolled");
    }
  };

  window.addEventListener("scroll", handleScroll);

  // 2. Dropdown de Usuario (Click para abrir/cerrar)
  const userBtn = document.querySelector("#user-menu-btn");
  const userDropdown = document.querySelector(".user-dropdown");

  if (userBtn && userDropdown) {
    userBtn.addEventListener("click", (e) => {
      e.stopPropagation(); // Evitar que el click cierre inmediatamente
      userDropdown.classList.toggle("active");
    });

    // Cerrar al hacer click fuera
    document.addEventListener("click", (e) => {
      if (!userDropdown.contains(e.target)) {
        userDropdown.classList.remove("active");
      }
    });
  }

  // 3. Placeholder para Menú Móvil (Expandiremos luego)
  const mobileBtn = document.querySelector(".mobile-toggle");
  if (mobileBtn) {
    mobileBtn.addEventListener("click", () => {
      // Aquí iría la lógica para abrir un sidebar o menú full-screen
      alert("Menú móvil próximamente");
    });
  }
});
