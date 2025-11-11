document.addEventListener('DOMContentLoaded', () => {
  const searchInput = document.querySelector('.search-bar input');
  const searchButton = document.querySelector('.search-btn');

  // Función que vuelve a tomar todos los productos actuales (dinámicos)
  function obtenerProductos() {
    return document.querySelectorAll('.producto-card');
  }

  // Función para filtrar productos según el texto buscado
  function filtrarProductos() {
    const texto = searchInput.value.toLowerCase().trim();
    const productos = obtenerProductos();

    productos.forEach((producto) => {
      const nombre = producto.querySelector('h3').textContent.toLowerCase();

      if (nombre.includes(texto) || texto === '') {
        producto.style.display = 'block';
      } else {
        producto.style.display = 'none';
      }
    });
  }

  // Filtrado en vivo mientras se escribe
  searchInput.addEventListener('input', filtrarProductos);

  // Filtrado al hacer clic en el botón 
  searchButton.addEventListener('click', (e) => {
    e.preventDefault();
    filtrarProductos();
  });
});