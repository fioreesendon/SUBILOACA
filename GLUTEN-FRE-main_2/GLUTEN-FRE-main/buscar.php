<?php
include("conexion.php");

$q = isset($_GET['q']) ? trim($_GET['q']) : '';

if ($q === '') {
  echo '';
  exit;
}

// 🔎 Buscar por nombre de producto, sección o promoción
$sql = "
  (SELECT nombre, 'Producto' AS tipo, CONCAT('#seccion', seccion_id) AS destino
   FROM productos
   WHERE nombre LIKE '%$q%')
  UNION
  (SELECT nombre, 'Sección' AS tipo, CONCAT('#seccion', id) AS destino
   FROM secciones
   WHERE nombre LIKE '%$q%')
  UNION
  (SELECT titulo AS nombre, 'Oferta' AS tipo, CONCAT('#promo', id) AS destino
   FROM promociones
   WHERE titulo LIKE '%$q%')
  LIMIT 10
";

$result = $conn->query($sql);

if ($result && $result->num_rows > 0) {
  while ($row = $result->fetch_assoc()) {
    echo "
      <div class='resultado-item' data-destino='{$row['destino']}'>
        <strong>{$row['nombre']}</strong> 
        <span class='text-muted' style='font-size: 0.9em;'>({$row['tipo']})</span>
      </div>
    ";
  }
} else {
  echo "<div class='text-muted p-2'>No se encontraron resultados.</div>";
}
?>
