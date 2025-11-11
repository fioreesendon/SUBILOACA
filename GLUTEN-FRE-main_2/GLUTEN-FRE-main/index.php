<?php
session_start();
include("conexion.php");
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Gluten-Free Market</title>

  <!-- Bootstrap -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Iconos -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">

  <style>
    html, body {
      height: 100%;
      margin: 0;
      display: flex;
      flex-direction: column;
      background-color: #fffaf6;
      color: #4b2e1f;
      font-family: 'Segoe UI', sans-serif;
    }

    main { flex: 1; }

    .navbar {
      background-color: #e3bca2;
      padding: 0.8rem 1rem;
    }

    .navbar-brand {
      font-weight: bold;
      color: #4b2e1f !important;
    }

    .search-box {
      flex-grow: 1;
      max-width: 500px;
      margin: 0 auto;
      position: relative;
    }

    .search-box input {
      border-radius: 30px 0 0 30px;
      border: 1px solid #a57456;
      padding-left: 15px;
      height: 42px;
    }

    .search-box button {
      border-radius: 0 30px 30px 0;
      border: 1px solid #a57456;
      background-color: #5b3a29;
      color: white;
      height: 42px;
    }

    #resultados-busqueda {
      position: absolute;
      top: 50px;
      left: 0;
      background: white;
      width: 100%;
      border: 1px solid #ccc;
      border-radius: 8px;
      display: none;
      z-index: 1000;
      max-height: 300px;
      overflow-y: auto;
      box-shadow: 0 3px 6px rgba(0,0,0,0.1);
    }

    #resultados-busqueda div {
      padding: 10px 14px;
      cursor: pointer;
      transition: 0.2s;
    }

    #resultados-busqueda div:hover {
      background-color: #f7f2ee;
    }

    .btn-custom {
      background-color: #5b3a29;
      color: white;
      border-radius: 20px;
      padding: 8px 16px;
      border: none;
      transition: 0.3s;
    }

    .btn-custom:hover { background-color: #3e2416; }

    .user-info {
      display: flex;
      align-items: center;
      gap: 8px;
      background-color: #fff;
      border-radius: 25px;
      padding: 6px 14px;
      box-shadow: 0 2px 5px rgba(0,0,0,0.1);
      font-weight: 500;
      color: #4b2e1f;
    }

    .user-info i {
      background-color: #5b3a29;
      color: #fff;
      border-radius: 50%;
      padding: 6px;
      font-size: 1rem;
    }

    .offcanvas { background-color: #5b3a29; color: white; }

    .offcanvas a {
      color: white;
      text-decoration: none;
      font-size: 1.1rem;
    }

    .offcanvas a:hover { text-decoration: underline; }

    .submenu { margin-left: 15px; margin-top: 5px; }

    .product-card {
      background-color: white;
      border-radius: 15px;
      box-shadow: 0 3px 8px rgba(0, 0, 0, 0.1);
      padding: 15px;
      transition: 0.3s;
    }

    .product-card:hover { transform: translateY(-5px); }

    footer {
      background-color: #e3bca2;
      text-align: center;
      padding: 20px 0;
      color: #4b2e1f;
      margin-top: auto;
      width: 100%;
    }

    .precio-original {
      text-decoration: line-through;
      color: #888;
      font-size: 0.9em;
    }

    .precio-descuento {
      color: #198754;
      font-weight: bold;
    }

    /* 🔴 Contador del carrito */
    .cart-icon {
      position: relative;
      margin-right: 10px;
      cursor: pointer;
    }

    .cart-count {
      position: absolute;
      top: -6px;
      right: -8px;
      background-color: red;
      color: white;
      border-radius: 50%;
      padding: 2px 6px;
      font-size: 12px;
      font-weight: bold;
    }
  </style>
</head>
<body>

  <!-- Navbar -->
  <nav class="navbar navbar-expand-lg shadow-sm">
    <div class="container-fluid">
      <button class="btn" type="button" data-bs-toggle="offcanvas" data-bs-target="#menuLateral">
        <i class="bi bi-list fs-3 text-dark"></i>
      </button>

      <a class="navbar-brand ms-2" href="index.php">
        <img src="logo.png" alt="Logo" style="height:40px; margin-right:8px;">
        Gluten-Free Market
      </a>

      <!-- Buscador -->
      <form class="d-flex search-box" method="GET" action="index.php" onsubmit="return false;">
        <input type="search" id="buscarInput" class="form-control" placeholder="Buscar..." autocomplete="off">
        <button type="submit" class="btn"><i class="bi bi-search"></i></button>
        <div id="resultados-busqueda"></div>
      </form>

      <!-- 🔹 Botón del carrito -->
      <div class="cart-icon me-3" onclick="window.location='carrito.php'">
        <i class="bi bi-cart-fill fs-4 text-dark"></i>
        <span id="cart-count" class="cart-count" style="display:none;">0</span>
      </div>

      <div class="d-flex align-items-center ms-3">
        <?php if (isset($_SESSION['usuario_id'])): ?>
          <div class="user-info me-3">
            <i class="bi bi-person-fill"></i>
            <span>Hola, <strong><?= htmlspecialchars($_SESSION['usuario_nombre'] ?? 'Usuario') ?></strong></span>
          </div>
          <?php if (!empty($_SESSION['es_empleado']) && $_SESSION['es_empleado'] == 1): ?>
            <a href="panel.php" class="btn btn-custom me-2">Panel</a>
          <?php endif; ?>
          <a href="logout.php" class="btn btn-custom">Salir</a>
        <?php else: ?>
          <a href="registro.php" class="btn btn-custom me-2">Regístrese</a>
          <a href="login.php" class="btn btn-custom">Iniciar sesión</a>
        <?php endif; ?>
      </div>
    </div>
  </nav>

  <!-- Menú lateral -->
  <div class="offcanvas offcanvas-start" tabindex="-1" id="menuLateral">
    <div class="offcanvas-header">
      <h5 class="offcanvas-title">Menú</h5>
      <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body">
      <ul class="list-unstyled">
        <li class="mb-3">
          <a data-bs-toggle="collapse" href="#submenuProductos" role="button" aria-expanded="false" aria-controls="submenuProductos">
            Productos <i class="bi bi-chevron-down"></i>
          </a>
          <div class="collapse submenu" id="submenuProductos">
            <?php
            $seccionesMenu = $conn->query("SELECT * FROM secciones ORDER BY nombre");
            if ($seccionesMenu->num_rows > 0):
              while ($sec = $seccionesMenu->fetch_assoc()):
                echo "<div><a href='#seccion{$sec['id']}' data-bs-dismiss='offcanvas'>{$sec['nombre']}</a></div>";
              endwhile;
            else:
              echo "<div class='text-white-50'>Sin secciones</div>";
            endif;
            ?>
          </div>
        </li>
        <li class="mb-3"><a href="#ofertas" data-bs-dismiss="offcanvas">Ofertas</a></li>
        <li class="mb-3"><a href="#">Contacto</a></li>
        <?php if (isset($_SESSION['es_empleado']) && $_SESSION['es_empleado'] == 1): ?>
          <li class="mt-4"><a href="panel.php">Panel de Empleado</a></li>
        <?php endif; ?>
      </ul>
    </div>
  </div>

  <!-- Contenido principal -->
  <main class="container my-5">
    <?php
    $secciones = $conn->query("SELECT * FROM secciones");
    if ($secciones->num_rows > 0):
      while ($sec = $secciones->fetch_assoc()):
        echo "<h2 id='seccion{$sec['id']}' class='mb-4'>{$sec['nombre']}</h2>";
        $productos = $conn->query("SELECT * FROM productos WHERE seccion_id = {$sec['id']}");
        if ($productos->num_rows > 0): ?>
          <div class="row g-4 mb-5">
            <?php while ($p = $productos->fetch_assoc()): ?>
              <div class="col-md-3 col-sm-6">
                <div class="product-card">
                  <img src="<?= $p['imagen_url'] ?>" class="img-fluid mb-3 rounded" alt="<?= $p['nombre'] ?>">
                  <h5><?= $p['nombre'] ?></h5>
                  <p class="text-success fw-bold">$<?= number_format($p['precio'], 2) ?></p>
                  <p class="text-muted small">Stock: <?= $p['stock'] ?></p>
                  <button class="btn btn-custom w-100" onclick="agregarAlCarrito(<?= $p['id'] ?>)">Agregar al carrito</button>
                </div>
              </div>
            <?php endwhile; ?>
          </div>
        <?php else: ?>
          <p class="text-muted">No hay productos en esta sección.</p>
        <?php endif;
      endwhile;
    else:
      echo "<p class='text-center'>No hay secciones creadas todavía.</p>";
    endif;
    ?>
  </main>

  <footer>
    <p>&copy; 2025 Gluten-Free Market | Todos los derechos reservados</p>
  </footer>

  <!-- Scripts -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

  <script>
  // 🛒 Agregar al carrito (AJAX con stock real)
  function agregarAlCarrito(id) {
    fetch(`carrito.php?agregar=${id}&ajax=1`)
      .then(res => res.text())
      .then(cantidad => {
        const contador = document.getElementById('cart-count');
        if (parseInt(cantidad) > 0) {
          contador.textContent = cantidad;
          contador.style.display = 'inline';
        } else {
          contador.style.display = 'none';
        }
      });
  }
  </script>

</body>
</html>
