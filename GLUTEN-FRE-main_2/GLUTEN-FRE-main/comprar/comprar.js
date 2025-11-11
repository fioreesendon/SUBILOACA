document.addEventListener("DOMContentLoaded", () => {
  const tablaCarrito = document.querySelector("#tablaCarrito tbody");
  const totalCarrito = document.getElementById("totalCarrito");
  const vaciarBtn = document.getElementById("vaciarCarrito");
  const comprarBtn = document.getElementById("comprarCarrito");

  let carrito = JSON.parse(localStorage.getItem("carrito")) || [];

  function mostrarCarrito() {
    tablaCarrito.innerHTML = "";
    let total = 0;

    carrito.forEach((item, index) => {
      const subtotal = item.precio * item.cantidad;
      total += subtotal;

      const fila = document.createElement("tr");
      fila.innerHTML = `
        <td>${item.nombre}</td>
        <td>${item.cantidad}</td>
        <td>$${item.precio.toFixed(2)}</td>
        <td>$${subtotal.toFixed(2)}</td>
      `;
      tablaCarrito.appendChild(fila);
    });

    totalCarrito.textContent = `Total: $${total.toFixed(2)}`;
  }

  mostrarCarrito();

  // Vaciar carrito
  vaciarBtn.addEventListener("click", () => {
    carrito = [];
    localStorage.setItem("carrito", JSON.stringify(carrito));
    mostrarCarrito();
  });

  // Confirmar compra y abrir WhatsApp
  comprarBtn.addEventListener("click", () => {
    if (carrito.length === 0) {
      alert("Tu carrito está vacío.");
      return;
    }

    const direccion = document.getElementById("direccion").value.trim();
    const metodoPago = document.getElementById("metodoPago").value;

    if (!direccion || !metodoPago) {
      alert("Por favor, completa la dirección y el método de pago.");
      return;
    }

    const total = carrito.reduce((acc, p) => acc + p.precio * p.cantidad, 0);

    const mensaje = encodeURIComponent(
      `🛒 *Nuevo pedido desde Gluten-Free Market*%0A
📍 Dirección: ${direccion}%0A
💳 Método de pago: ${metodoPago}%0A
-------------------------%0A
${carrito.map(p => `• ${p.nombre} x${p.cantidad} - $${p.precio * p.cantidad}`).join("%0A")}
-------------------------%0A
💰 *Total: $${total.toFixed(2)}*`
    );

    window.open(`https://wa.me/5491133638139?text=${mensaje}`, "_blank");

    // Vaciar carrito tras la compra
    localStorage.removeItem("carrito");
  });
});
