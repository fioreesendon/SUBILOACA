<?php
session_start();
include("conexion.php");

// Verificar sesión
if (!isset($_SESSION['usuario_id']) || $_SESSION['es_empleado'] != 1) {
  header("Location: login.php");
  exit();
}

// ====== SECCIONES ======
if (isset($_POST['agregar_seccion'])) {
  $nombre = $_POST['nombre_seccion'];
  $conn->query("INSERT INTO secciones (nombre) VALUES ('$nombre')");
}

if (isset($_POST['eliminar_seccion'])) {
  $id = $_POST['seccion_id'];
  $conn->query("DELETE FROM secciones WHERE id=$id");
}

// ====== PRODUCTOS ======
if (isset($_POST['agregar_producto'])) {
  $nombre = $_POST['nombre_producto'];
  $precio = $_POST['precio'];
  $imagen = $_POST['imagen'];
  $seccion = $_POST['seccion'];
  $stock_inicial = $_POST['stock'];

  // Insertar producto
  $conn->query("INSERT INTO productos (nombre, precio, imagen_url, seccion_id, stock) 
                VALUES ('$nombre','$precio','$imagen','$seccion','$stock_inicial')");
  $producto_id = $conn->insert_id;

  // Registrar movimiento de stock (entrada inicial)
  $conn->query("INSERT INTO stock (producto_id, cantidad, tipo) VALUES ($producto_id, $stock_inicial, 'entrada')");
}

if (isset($_POST['eliminar_producto'])) {
  $id = $_POST['producto_id'];
  $conn->query("DELETE FROM productos WHERE id=$id");
}

// ====== ACTUALIZAR STOCK ======
if (isset($_POST['actualizar_stock'])) {
  $id = $_POST['producto_id'];
  $nuevo_stock = $_POST['nuevo_stock'];

  // Obtener stock actual
  $res = $conn->query("SELECT stock FROM productos WHERE id=$id");
  $actual = $res->fetch_assoc()['stock'];
  $diferencia = $nuevo_stock - $actual;

  // Actualizar en productos
  $conn->query("UPDATE productos SET stock=$nuevo_stock WHERE id=$id");

  // Registrar en historial de stock
  if ($diferencia != 0) {
    $tipo = ($diferencia > 0) ? 'entrada' : 'salida';
    $conn->query("INSERT INTO stock (producto_id, cantidad, tipo) VALUES ($id, ABS($diferencia), '$tipo')");
  }
}

// ====== PROMOCIONES ======
if (isset($_POST['agregar_promo'])) {
  $titulo = $_POST['titulo'];
  $duracion = $_POST['duracion'];
  $descuento = $_POST['descuento'];
  $productos = $_POST['productos'];

  $conn->query("INSERT INTO promociones (titulo, duracion, descuento) VALUES ('$titulo','$duracion','$descuento')");
  $promo_id = $conn->insert_id;

  foreach ($productos as $p) {
    $conn->query("INSERT INTO promo_productos (promo_id, producto_id) VALUES ($promo_id, $p)");
  }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Panel de Empleados</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body { background-color: #f8f3ef; }
    .botones-top {
      display: flex; justify-content: center; gap: 15px; margin-bottom: 20px;
    }
    .botones-top button {
      background-color: #6f432a; color: white; border: none;
      padding: 10px 20px; border-radius: 10px; cursor: pointer;
    }
    .botones-top button:hover { background-color: #4b2b1d; }
    .seccion { display: none; }
    .seccion.activa { display: block; }
  </style>
</head>
<body class="p-4 bg-light">

  <h2 class="mb-3 text-center">Panel de Empleados</h2>

  <div class="botones-top">
    <button onclick="mostrar('stock')">Ver Stock</button>
    <button onclick="mostrar('gestion')">Gestión</button>
  </div>

  <!-- ====== SECCIÓN STOCK ====== -->
  <div id="stock" class="seccion activa">
    <div class="card mb-4 p-3">
      <h5>Control de Stock</h5>
      <table class="table table-striped table-bordered align-middle">
        <thead class="table-dark">
          <tr>
            <th>ID</th>
            <th>Producto</th>
            <th>Precio</th>
            <th>Sección</th>
            <th>Stock Actual</th>
            <th>Actualizar</th>
            <th>Historial</th>
            <th>Imagen</th>
          </tr>
        </thead>
        <tbody>
          <?php
          $res = $conn->query("SELECT p.*, s.nombre AS seccion 
                               FROM productos p 
                               LEFT JOIN secciones s ON p.seccion_id = s.id");
          if ($res->num_rows > 0) {
            while ($row = $res->fetch_assoc()) {
              echo "<tr>
                      <td>{$row['id']}</td>
                      <td>{$row['nombre']}</td>
                      <td>\${$row['precio']}</td>
                      <td>{$row['seccion']}</td>
                      <td><strong>{$row['stock']}</strong> unidades</td>
                      <td>
                        <form method='POST' class='d-flex align-items-center gap-2'>
                          <input type='hidden' name='producto_id' value='{$row['id']}'>
                          <input type='number' name='nuevo_stock' value='{$row['stock']}' min='0' class='form-control' style='width:90px'>
                          <button name='actualizar_stock' class='btn btn-success btn-sm'>✔</button>
                        </form>
                      </td>
                      <td>
                        <button type='button' class='btn btn-secondary btn-sm' onclick=\"verHistorial({$row['id']})\">Ver</button>
                      </td>
                      <td><img src='{$row['imagen_url']}' width='60' class='rounded'></td>
                    </tr>";
            }
          } else {
            echo "<tr><td colspan='8' class='text-center'>No hay productos registrados.</td></tr>";
          }
          ?>
        </tbody>
      </table>
    </div>

    <div id="historial" class="card p-3" style="display:none;">
      <h5>Historial de Movimientos</h5>
      <table class="table table-bordered" id="tablaHistorial">
        <thead>
          <tr>
            <th>Fecha</th>
            <th>Tipo</th>
            <th>Cantidad</th>
          </tr>
        </thead>
        <tbody></tbody>
      </table>
    </div>
  </div>

  <!-- ====== SECCIÓN GESTIÓN ====== -->
  <div id="gestion" class="seccion">
    <div class="card mb-4 p-3">
      <h5>Agregar Sección</h5>
      <form method="POST" class="d-flex gap-2">
        <input type="text" name="nombre_seccion" placeholder="Nombre de la sección" required class="form-control">
        <button name="agregar_seccion" class="btn btn-primary">Agregar</button>
      </form>
    </div>

    <div class="card mb-4 p-3">
      <h5>Eliminar Sección</h5>
      <form method="POST" class="d-flex gap-2">
        <select name="seccion_id" required class="form-control">
          <option value="">Seleccione sección</option>
          <?php
          $res = $conn->query("SELECT * FROM secciones");
          while ($row = $res->fetch_assoc()) {
            echo "<option value='{$row['id']}'>{$row['nombre']}</option>";
          }
          ?>
        </select>
        <button name="eliminar_seccion" class="btn btn-danger">Eliminar</button>
      </form>
    </div>

    <div class="card mb-4 p-3">
      <h5>Agregar Producto</h5>
      <form method="POST">
        <input type="text" name="nombre_producto" placeholder="Nombre del producto" required class="form-control mb-2">
        <input type="number" step="0.01" name="precio" placeholder="Precio" required class="form-control mb-2">
        <input type="number" name="stock" placeholder="Stock inicial" required min="0" class="form-control mb-2">
        <input type="text" name="imagen" placeholder="URL de la imagen (Google)" required class="form-control mb-2">
        <select name="seccion" required class="form-control mb-2">
          <option value="">Seleccione sección</option>
          <?php
          $res = $conn->query("SELECT * FROM secciones");
          while ($row = $res->fetch_assoc()) {
            echo "<option value='{$row['id']}'>{$row['nombre']}</option>";
          }
          ?>
        </select>
        <button name="agregar_producto" class="btn btn-success">Agregar</button>
      </form>
    </div>

    <div class="card mb-4 p-3">
      <h5>Agregar Promoción</h5>
      <form method="POST">
        <input type="text" name="titulo" placeholder="Título" required class="form-control mb-2">
        <input type="text" name="duracion" placeholder="Duración" required class="form-control mb-2">
        <input type="number" step="0.01" name="descuento" placeholder="Descuento (%)" required class="form-control mb-2">
        <label>Seleccionar productos:</label><br>
        <?php
        $res = $conn->query("SELECT * FROM productos");
        while ($row = $res->fetch_assoc()) {
          echo "<input type='checkbox' name='productos[]' value='{$row['id']}'> {$row['nombre']}<br>";
        }
        ?>
        <button name="agregar_promo" class="btn btn-warning mt-2">Agregar Promoción</button>
      </form>
    </div>
  </div>

  <script>
    function mostrar(seccion) {
      document.querySelectorAll('.seccion').forEach(div => div.classList.remove('activa'));
      document.getElementById(seccion).classList.add('activa');
    }

    function verHistorial(id) {
      fetch(`ver_historial.php?id=${id}`)
        .then(res => res.json())
        .then(data => {
          const tbody = document.querySelector('#tablaHistorial tbody');
          tbody.innerHTML = '';
          if (data.length === 0) {
            tbody.innerHTML = '<tr><td colspan="3">Sin movimientos.</td></tr>';
          } else {
            data.forEach(m => {
              tbody.innerHTML += `<tr>
                <td>${m.fecha}</td>
                <td>${m.tipo}</td>
                <td>${m.cantidad}</td>
              </tr>`;
            });
          }
          document.getElementById('historial').style.display = 'block';
          document.getElementById('historial').scrollIntoView({ behavior: 'smooth' });
        });
    }
  </script>

</body>
</html>
