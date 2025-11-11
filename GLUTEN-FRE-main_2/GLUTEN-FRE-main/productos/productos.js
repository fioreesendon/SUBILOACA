document.addEventListener("DOMContentLoaded", () => {
  const productosContainer = document.querySelector(".productos-grid");
  const productosGuardados = JSON.parse(localStorage.getItem("productos")) || [];
  const cartCount = document.getElementById("cartCount");

  let carrito = JSON.parse(localStorage.getItem("carrito")) || [];

  //  Mostrar productos
  if (productosGuardados.length > 0 && productosContainer) {
    productosGuardados.forEach((prod) => {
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
      productosContainer.appendChild(card);
    });
  }

  // Mostrar contador inicial
  actualizarBadge();

  // Evento: agregar producto al carrito
  document.querySelectorAll(".add-to-cart").forEach((boton) => {
    boton.addEventListener("click", () => {
      const nombre = boton.dataset.nombre;
      const precio = parseFloat(boton.dataset.precio);
      const cantidad = parseInt(boton.previousElementSibling.value) || 1;

      const existente = carrito.find((p) => p.nombre === nombre);
      if (existente) {
        existente.cantidad += cantidad;
      } else {
        carrito.push({ nombre, precio, cantidad });
      }

      localStorage.setItem("carrito", JSON.stringify(carrito));
      actualizarBadge();
    });
  });

  // Actualizar contador del carrito
  function actualizarBadge() {
    carrito = JSON.parse(localStorage.getItem("carrito")) || [];
    const total = carrito.reduce((acc, p) => acc + p.cantidad, 0);

    if (cartCount) {
      if (total > 0) {
        cartCount.textContent = total;
        cartCount.style.display = "flex";
      } else {
        cartCount.style.display = "none";
      }
    }
  }

  window.addEventListener("storage", actualizarBadge);
});
