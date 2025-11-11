window.addEventListener("DOMContentLoaded", () => {
  // Contenedor principal donde se verán las secciones
  const mainContainer = document.querySelector(".productos-section .container");
  if (!mainContainer) return;

  // Obtener datos guardados en localStorage
  const productosGuardados = JSON.parse(localStorage.getItem("productos")) || [];
  const seccionesGuardadas = JSON.parse(localStorage.getItem("secciones")) || [];

  // Limpiar el contenido existente
  mainContainer.innerHTML = "";

  // Si no hay secciones, mostrar un mensaje
  if (seccionesGuardadas.length === 0) {
    mainContainer.innerHTML = `<p style="text-align:center; color:#5e402a;">No hay secciones creadas aún.</p>`;
    return;
  }

  // Recorrer cada sección y mostrar los productos correspondientes
  seccionesGuardadas.forEach((seccion) => {
    // 🏷️ Título de la sección
    const titulo = document.createElement("h2");
    titulo.textContent = seccion;
    titulo.style.color = "#5e402a";
    titulo.style.margin = "40px 0 20px";
    titulo.style.textAlign = "center";
    mainContainer.appendChild(titulo);

    // 🧱 Contenedor de los productos de esa sección
    const grid = document.createElement("div");
    grid.classList.add("row", "productos-grid", "g-4");

    // Filtrar los productos que pertenecen a esta sección
    const productosSeccion = productosGuardados.filter(
      (p) => p.seccion === seccion
    );

    // Si no hay productos en esta sección, mostrar mensaje
    if (productosSeccion.length === 0) {
      const vacio = document.createElement("p");
      vacio.textContent = "No hay productos en esta sección.";
      vacio.style.textAlign = "center";
      vacio.style.color = "#888";
      grid.appendChild(vacio);
    } else {
      // Crear las tarjetas de producto
      productosSeccion.forEach((prod) => {
        const col = document.createElement("div");
        col.classList.add("col-md-4");

        const card = document.createElement("div");
        card.classList.add("producto-card");

        card.innerHTML = `
          <img src="${prod.imagen}" alt="${prod.nombre}" class="producto-img">
          <h3>${prod.nombre}</h3>
          <p class="precio">$${prod.precio}</p>
          <input type="number" min="1" value="1" class="cantidad">
          <button class="add-to-cart" data-nombre="${prod.nombre}" data-precio="${prod.precio}">
            Añadir al carrito
          </button>
        `;

        col.appendChild(card);
        grid.appendChild(col);
      });
    }

    // Agregar la sección con sus productos al contenedor principal
    mainContainer.appendChild(grid);
  });

  // 🛒 Actualizar contador del carrito
  const cartCount = document.getElementById("cartCount");
  let totalProductos = parseInt(cartCount.textContent) || 0;

  document.querySelectorAll(".add-to-cart").forEach((boton) => {
    boton.addEventListener("click", () => {
      const cantidad = parseInt(boton.previousElementSibling.value) || 1;
      totalProductos += cantidad;

      cartCount.textContent = totalProductos;
      cartCount.style.display = "flex";

      cartCount.animate(
        [
          { transform: "scale(1)", opacity: 1 },
          { transform: "scale(1.4)", opacity: 1 },
          { transform: "scale(1)", opacity: 1 }
        ],
        { duration: 300 }
      );
    });
  });
});
