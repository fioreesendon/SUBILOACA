<?php
include("conexion.php");
$id = $_GET['id'];
$res = $conn->query("SELECT cantidad, tipo, fecha FROM stock WHERE producto_id=$id ORDER BY fecha DESC");
$data = [];
while ($row = $res->fetch_assoc()) $data[] = $row;
echo json_encode($data);
?>