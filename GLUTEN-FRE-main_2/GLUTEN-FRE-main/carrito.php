<?php
session_start();
include("conexion.php");

// Inicializar carrito si no existe
if (!isset($_SESSION['carrito'])) $_SESSION['carrito'] = [];

// Agregar producto
if (isset($_GET['agregar'])) {
  $id = intval($_GET['agregar']);
  $producto = $conn->query("SELECT * FROM productos WHERE id = $id AND stock > 0")->fetch_assoc();

  if ($producto) {
    if (isset($_SESSION['carrito'][$id])) {
      $_SESSION['carrito'][$id]['cantidad']++;
    } else {
      $_SESSION['carrito'][$id] = [
        'id' => $producto['id'],
        'nombre' => $producto['nombre'],
        'precio' => $producto['precio'],
        'imagen' => $producto['imagen_url'],
        'cantidad' => 1
      ];
    }
    $conn->query("UPDATE productos SET stock = stock - 1 WHERE id = $id");
  }

  header("Location: carrito.php");
  exit();
}

// Eliminar producto
if (isset($_GET['eliminar'])) {
  $id = intval($_GET['eliminar']);
  if (isset($_SESSION['carrito'][$id])) {
    $cantidad = $_SESSION['carrito'][$id]['cantidad'];
    $conn->query("UPDATE productos SET stock = stock + $cantidad WHERE id = $id");
    unset($_SESSION['carrito'][$id]);
  }
  header("Location: carrito.php");
  exit();
}

// Vaciar carrito
if (isset($_GET['vaciar'])) {
  foreach ($_SESSION['carrito'] as $item) {
    $conn->query("UPDATE productos SET stock = stock + {$item['cantidad']} WHERE id = {$item['id']}");
  }
  $_SESSION['carrito'] = [];
  header("Location: carrito.php");
  exit();
}

// Confirmar compra
if (isset($_GET['confirmar'])) {
  $_SESSION['carrito'] = [];
  header("Location: carrito.php?compra=ok");
  exit();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Carrito | Gluten-Free Market</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
  <style>
    html, body {
      height: 100%;
      display: flex;
      flex-direction: column;
      background-color: #fffaf6;
      color: #4b2e1f;
      font-family: 'Segoe UI', sans-serif;
      margin: 0;
    }

    main {
      flex: 1;
      padding-bottom: 50px;
    }

    .navbar {
      background-color: #e3bca2;
      padding: 0.8rem 1rem;
    }

    .navbar-brand {
      font-weight: bold;
      color: #4b2e1f !important;
    }

    .btn-custom {
      background-color: #5b3a29;
      color: white;
      border-radius: 20px;
      padding: 8px 16px;
      border: none;
      transition: 0.3s;
    }

    .btn-custom:hover {
      background-color: #3e2416;
    }

    .cart-card {
      background-color: white;
      border-radius: 15px;
      box-shadow: 0 3px 8px rgba(0, 0, 0, 0.1);
      padding: 20px;
      margin-bottom: 20px;
    }

    .cart-item img {
      width: 100px;
      height: 100px;
      object-fit: cover;
      border-radius: 8px;
    }

    footer {
      background-color: #e3bca2;
      text-align: center;
      padding: 20px 0;
      color: #4b2e1f;
      width: 100%;
      margin-top: auto;
    }

    .cart-header {
      font-weight: bold;
      font-size: 1.5rem;
      margin-bottom: 25px;
      text-align: center;
    }

    .cart-total {
      font-size: 1.3rem;
      font-weight: bold;
      color: #198754;
      text-align: right;
      margin-top: 20px;
    }

    .offcanvas {
      background-color: #5b3a29;
      color: white;
    }

    .offcanvas a {
      color: white;
      text-decoration: none;
      font-size: 1.1rem;
    }

    .offcanvas a:hover {
      text-decoration: underline;
    }

    .submenu {
      margin-left: 15px;
      margin-top: 5px;
    }

    .empty-cart {
      text-align: center;
      margin-top: 60px;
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

      <div class="ms-auto d-flex align-items-center">
        <?php if (isset($_SESSION['usuario_id'])): ?>
          <div class="me-3">
            <i class="bi bi-person-fill"></i> <?= htmlspecialchars($_SESSION['usuario_nombre'] ?? 'Usuario') ?>
          </div>
          <a href="logout.php" class="btn btn-custom">Salir</a>
        <?php else: ?>
          <a href="registro.php" class="btn btn-custom me-2">Registrarse</a>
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
                echo "<div><a href='index.php#seccion{$sec['id']}' data-bs-dismiss='offcanvas'>{$sec['nombre']}</a></div>";
              endwhile;
            else:
              echo "<div class='text-white-50'>Sin secciones</div>";
            endif;
            ?>
          </div>
        </li>
        <li class="mb-3"><a href="index.php#ofertas" data-bs-dismiss="offcanvas">Ofertas</a></li>
        <li class="mb-3"><a href="#">Contacto</a></li>
        <?php if (!empty($_SESSION['es_empleado']) && $_SESSION['es_empleado'] == 1): ?>
          <li class="mt-4"><a href="panel.php">Panel de Empleado</a></li>
        <?php endif; ?>
      </ul>
    </div>
  </div>

  <!-- Contenido principal -->
  <main class="container my-5">
    <h2 class="cart-header"><i class="bi bi-cart4"></i> Tu Carrito de Compras</h2>

    <?php if (empty($_SESSION['carrito'])): ?>
      <div class="empty-cart">
        <h5>🛒 Tu carrito está vacío</h5>
        <a href="index.php" class="btn btn-custom mt-3">
          <i class="bi bi-shop"></i> Volver a la tienda
        </a>
      </div>
    <?php else: ?>
      <?php $total = 0; ?>
      <?php foreach ($_SESSION['carrito'] as $item): 
        $subtotal = $item['precio'] * $item['cantidad'];
        $total += $subtotal;
      ?>
        <div class="cart-card row align-items-center">
          <div class="col-md-2 text-center">
            <img src="<?= $item['imagen'] ?>" alt="<?= htmlspecialchars($item['nombre']) ?>">
          </div>
          <div class="col-md-4">
            <h5><?= htmlspecialchars($item['nombre']) ?></h5>
            <p class="text-success fw-bold mb-1">$<?= number_format($item['precio'], 2) ?></p>
            <small class="text-muted">Cantidad: <?= $item['cantidad'] ?></small>
          </div>
          <div class="col-md-3 text-end">
            <strong>$<?= number_format($subtotal, 2) ?></strong>
          </div>
          <div class="col-md-3 text-end">
<a href="carrito.php?eliminar=<?= urlencode($item['id']) ?>" class="btn btn-danger btn-sm">
              <i class="bi bi-trash"></i> Quitar
            </a>
          </div>
        </div>
      <?php endforeach; ?>

      <div class="cart-total">Total: $<?= number_format($total, 2) ?></div>

      <div class="text-end mt-4">
        <a href="index.php" class="btn btn-secondary btn-custom me-2">
          <i class="bi bi-arrow-left"></i> Seguir comprando
        </a>
        <a href="carrito.php?vaciar=1" class="btn btn-danger btn-custom me-2">
          <i class="bi bi-trash"></i> Vaciar carrito
        </a>
      <div class="text-end mt-3">
  <a href="confirmar_compra.php" class="btn btn-success btn-lg">
    Finalizar compra
  </a>
    </div>

      </div>
    <?php endif; ?>
  </main>

  <footer>
    <p>&copy; 2025 Gluten-Free Market | Todos los derechos reservados</p>
  </footer>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
