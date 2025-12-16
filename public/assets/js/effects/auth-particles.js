/* public/assets/js/effects/auth-particles.js */

// Cargar partículas solo cuando el DOM esté listo
document.addEventListener("DOMContentLoaded", async () => {
  await tsParticles.load("tsparticles", {
    fullScreen: { enable: true, zIndex: 0 }, // Fondo absoluto
    particles: {
      number: {
        value: 40, // Cantidad moderada, no saturar
        density: { enable: true, value_area: 800 },
      },
      color: {
        value: "#4F46E5", // Tu --color-primary
      },
      shape: {
        type: "circle", // Formas simples y limpias
      },
      opacity: {
        value: 0.3, // Muy sutil
        random: true,
      },
      size: {
        value: 3,
        random: true,
      },
      links: {
        enable: true,
        distance: 150,
        color: "#4F46E5",
        opacity: 0.2, // Conexiones muy tenues
        width: 1,
      },
      move: {
        enable: true,
        speed: 1.5, // Movimiento lento y relajante
        direction: "none",
        random: false,
        straight: false,
        out_mode: "out",
        attract: { enable: false, rotateX: 600, rotateY: 1200 },
      },
    },
    interactivity: {
      detect_on: "canvas",
      events: {
        onhover: { enable: true, mode: "grab" }, // Efecto al pasar el mouse
        onclick: { enable: true, mode: "push" },
        resize: true,
      },
      modes: {
        grab: { distance: 140, line_linked: { opacity: 0.5 } },
        push: { particles_nb: 3 },
      },
    },
    retina_detect: true,
  });
});
