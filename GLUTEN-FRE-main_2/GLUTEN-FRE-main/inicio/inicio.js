const sidebar = document.getElementById("sidebar");
const openBtn = document.getElementById("openSidebar");
const closeBtn = document.getElementById("closeSidebar");
const overlay = document.getElementById("sidebarOverlay");

openBtn.addEventListener("click", function (e) {
  e.stopPropagation();
  sidebar.style.left = "0";
  overlay.style.display = "block";
  document.body.style.overflow = "hidden";
});

closeBtn.addEventListener("click", function () {
  sidebar.style.left = "-260px";
  overlay.style.display = "none";
  document.body.style.overflow = "auto";
});

document.addEventListener("click", function (e) {
  const clickedInsideSidebar = sidebar.contains(e.target);
  const clickedOpenBtn = openBtn.contains(e.target);

  const isSidebarOpen = sidebar.style.left === "0px";

  if (isSidebarOpen && !clickedInsideSidebar && !clickedOpenBtn) {
    sidebar.style.left = "-260px";
    overlay.style.display = "none";
    document.body.style.overflow = "auto";
  }
});

// --- DESPLEGAR CONTENIDO DE "PRODUCTOS" ---
const productosBtn = document.getElementById("productosBtn");
const productosContent = document.getElementById("productosContent");

productosBtn.addEventListener("click", function (e) {
  e.preventDefault(); // Evita que recargue la página
  // Alterna entre mostrar y ocultar
  if (productosContent.style.display === "none") {
    productosContent.style.display = "block";
  } else {
    productosContent.style.display = "none";
  }
});

window.addEventListener("DOMContentLoaded", () => {
  // === PROMOCIONES ===
  const promocionesGuardadas = JSON.parse(localStorage.getItem("promociones")) || [];
  const promoContainer = document.querySelector(".promos-grid");

  if (promoContainer) {
    promoContainer.innerHTML = "";

    if (promocionesGuardadas.length === 0) {
      promoContainer.innerHTML = `<p style="text-align:center; color:#5e402a;">No hay promociones activas.</p>`;
    } else {
      promocionesGuardadas.forEach((promo) => {
        const card = document.createElement("div");
        card.classList.add("promo-card");
        card.innerHTML = `
          <img src="${promo.imagen}" alt="${promo.titulo}" class="promo-img">
          <h3>${promo.titulo}</h3>
          <p>${promo.descripcion}</p>
          <span class="precio-descuento">${promo.descuento}% OFF</span>
        `;
        promoContainer.appendChild(card);
      });
    }
  }
});
