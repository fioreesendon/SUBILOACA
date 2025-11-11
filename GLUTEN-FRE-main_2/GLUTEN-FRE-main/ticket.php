<?php
session_start();
include("conexion.php");

if (!isset($_GET['id'])) {
    die("Compra no especificada.");
}

$id = (int)$_GET['id'];

// Obtener compra
$compra = $conn->query("SELECT * FROM compras WHERE id = $id LIMIT 1");
if (!$compra || $compra->num_rows == 0) {
    die("Compra no encontrada.");
}
$c = $compra->fetch_assoc();

// Obtener items
$items = $conn->query("
  SELECT ci.*, p.nombre 
  FROM compra_items ci
  JOIN productos p ON p.id = ci.producto_id
  WHERE ci.compra_id = $id
");
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Ticket de compra #<?= $id ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body { background-color: #fffaf6; color: #4b2e1f; font-family: 'Segoe UI', sans-serif; }
    .ticket-container { max-width: 720px; margin: 40px auto; background: white; padding: 30px; border-radius: 15px; box-shadow: 0 3px 8px rgba(0,0,0,0.1);}
    h2 { color: #5b3a29; }
    .linea { border-top: 1px solid #ccc; margin: 15px 0; }
  </style>
</head>
<body>

<div class="ticket-container">
  <h2 class="text-center">✅ Compra registrada</h2>
  <p class="text-center text-muted">Ticket Nº <strong><?= $id ?></strong></p>

  <div class="linea"></div>

  <p><strong>Nombre:</strong> <?= htmlspecialchars($c['nombre']) ?></p>
  <p><strong>Teléfono:</strong> <?= htmlspecialchars($c['telefono']) ?></p>
  <p><strong>Dirección:</strong> <?= htmlspecialchars($c['direccion']) ?></p>
  <p><strong>Método de pago:</strong> <?= ucfirst($c['metodo_pago']) ?></p>
  <p><strong>Fecha:</strong> <?= $c['fecha'] ?></p>

  <div class="linea"></div>

  <h5>🛍️ Detalle de productos</h5>
  <table class="table table-sm">
    <thead>
      <tr>
        <th>Producto</th>
        <th>Cant.</th>
        <th>Precio</th>
        <th>Subtotal</th>
      </tr>
    </thead>
    <tbody>
      <?php $total = 0; while($it = $items->fetch_assoc()): 
        $sub = $it['cantidad'] * $it['precio'];
        $total += $sub; ?>
        <tr>
          <td><?= htmlspecialchars($it['nombre']) ?></td>
          <td><?= $it['cantidad'] ?></td>
          <td>$<?= number_format($it['precio'],2) ?></td>
          <td>$<?= number_format($sub,2) ?></td>
        </tr>
      <?php endwhile; ?>
    </tbody>
  </table>

  <div class="linea"></div>

  <h4 class="text-end">Total: $<?= number_format($total,2) ?></h4>

  <div class="text-center mt-4">
    <a href="index.php" class="btn btn-success">Volver al inicio</a>
    <button class="btn btn-outline-dark" onclick="window.print()">Imprimir Ticket</button>
  </div>
</div>

</body>
</html>
