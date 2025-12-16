/* public/assets/js/sections/usuario/panel.js */

document.addEventListener("DOMContentLoaded", () => {
  // 1. Saludo Dinámico
  const greetingElement = document.getElementById("greeting-time");
  if (greetingElement) {
    const hour = new Date().getHours();
    let greeting = "Hola";

    if (hour >= 5 && hour < 12) greeting = "Buenos días";
    else if (hour >= 12 && hour < 19) greeting = "Buenas tardes";
    else greeting = "Buenas noches";

    greetingElement.textContent = greeting;
  }

  // 2. Animación Escalonada de Tarjetas (Staggered Animation)
  const cards = document.querySelectorAll(".stat-card");

  cards.forEach((card, index) => {
    setTimeout(() => {
      // Usamos requestAnimationFrame para suavidad
      requestAnimationFrame(() => {
        card.style.opacity = "1";
        card.style.transform = "translateY(0)";
      });
    }, index * 150); // 150ms de retraso entre cada una
  });
});
