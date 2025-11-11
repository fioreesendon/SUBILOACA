<?php
// procesar_compra.php
session_start();
include("conexion.php");

// Requiere login
if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}
$usuario_id = (int)$_SESSION['usuario_id'];

// Solo POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: confirmar_compra.php");
    exit();
}

// Recibir datos del formulario
$nombre    = $conn->real_escape_string(trim($_POST['nombre'] ?? ''));
$telefono  = $conn->real_escape_string(trim($_POST['telefono'] ?? ''));
$direccion = $conn->real_escape_string(trim($_POST['direccion'] ?? ''));
$metodo    = $_POST['pago'] ?? '';
$total_form = floatval($_POST['total'] ?? 0);

// obtener carrito real desde BD para evitar fraude
$carrito_q = $conn->query("SELECT id FROM carritos WHERE usuario_id = $usuario_id LIMIT 1");
if (!$carrito_q) { die("Error DB"); }
if ($carrito_q->num_rows === 0) {
    die("<script>alert('Carrito no encontrado.'); window.location='productos.php';</script>");
}
$carrito_id = (int)$carrito_q->fetch_assoc()['id'];

// total real desde bd
$total_q = $conn->query("
  SELECT SUM(ci.cantidad * p.precio) AS total
  FROM carrito_items ci
  JOIN productos p ON p.id = ci.producto_id
  WHERE ci.carrito_id = $carrito_id
");
$total_row = $total_q ? $total_q->fetch_assoc() : null;
$total_real = floatval($total_row['total'] ?? 0.0);

// validar que total coincida (o permitir diferencia mínima)
if (abs($total_real - $total_form) > 0.5) { // si difiere más de 50 centavos -> recalcular
    $total_used = $total_real;
} else {
    $total_used = $total_real;
}

if ($total_used <= 0) {
    echo "<script>alert('Tu carrito está vacío.'); window.location='productos.php';</script>";
    exit();
}

// Manejo por método
if ($metodo === 'mp') {
    // Mercado Pago redirección (link de alias) -> reemplazar alias si hace falta
    $alias = "gonzalo.tho"; // cambiá por tu alias/receiver
    $monto = number_format($total_used, 2, '.', '');
    $descripcion = urlencode("Compra Pilchex - usuario $usuario_id");
    $mp_link = "https://www.mercadopago.com.ar/pay?alias=$alias&amount=$monto&description=$descripcion";
    header("Location: $mp_link");
    exit();
}

if ($metodo === 'efectivo') {
    $efectivo_entregado = floatval($_POST['efectivo_entregado'] ?? 0);
    if ($efectivo_entregado < $total_used) {
        echo "<script>alert('El monto entregado es menor que el total. Ingresá un monto válido.'); window.history.back();</script>";
        exit();
    }
    $vuelto = $efectivo_entregado - $total_used;
    $estado = 'pagado'; // ya pago en efectivo
}

if ($metodo === 'tarjeta') {
    // Campos de tarjeta (solo simulación). Podrías validar formato simple.
    $tarjeta_num = $conn->real_escape_string($_POST['tarjeta_num'] ?? '');
    $tarjeta_venc = $conn->real_escape_string($_POST['tarjeta_venc'] ?? '');
    $tarjeta_cvv = $conn->real_escape_string($_POST['tarjeta_cvv'] ?? '');
    // en un sistema real usarías un gateway. Aquí guardamos de forma parcial (NO guardar CVV en producción).
    $estado = 'pagado';
}

// INSERTAR la compra en BD
$stmt = $conn->prepare("INSERT INTO compras (usuario_id, total, fecha, nombre, direccion, telefono, metodo_pago, estado) VALUES (?,?,?,?,?,?,?,?)");
$fecha = date('Y-m-d H:i:s');
$metodo_pago_db = $metodo;
$estado_db = $estado ?? 'pendiente';
$stmt->bind_param("idssssis", $usuario_id, $total_used, $fecha, $nombre, $direccion, $telefono, $metodo_pago_db);
// nota: la última 's' esperaba string; ajusto: bind_param types
// corregir bind para tipos: usuario_id=int, total=double, fecha=string, nombre=string, direccion=string, telefono=string, metodo_pago=string, estado=string
$stmt->close();

// Usamos query simple para evitar confusión con bind types
$nombre_esc = $conn->real_escape_string($nombre);
$direccion_esc = $conn->real_escape_string($direccion);
$telefono_esc = $conn->real_escape_string($telefono);
$metodo_esc = $conn->real_escape_string($metodo_pago_db);
$estado_esc = $conn->real_escape_string($estado_db);

$ins = $conn->query("INSERT INTO compras (usuario_id, total, fecha, nombre, direccion, telefono, metodo_pago, estado) VALUES ($usuario_id, $total_used, '$fecha', '$nombre_esc', '$direccion_esc', '$telefono_esc', '$metodo_esc', '$estado_esc')");
if (!$ins) {
    die("Error al registrar la compra: " . $conn->error);
}
$compra_id = $conn->insert_id;

// Guardar items (y actualizar stock)
$items_q = $conn->query("SELECT ci.producto_id, ci.cantidad, p.precio FROM carrito_items ci JOIN productos p ON p.id = ci.producto_id WHERE ci.carrito_id = $carrito_id");
if ($items_q && $items_q->num_rows > 0) {
    while ($it = $items_q->fetch_assoc()) {
        $pid = (int)$it['producto_id'];
        $cant = (int)$it['cantidad'];
        $precio = floatval($it['precio']);

        // insertar detalle
        $conn->query("INSERT INTO compra_items (compra_id, producto_id, cantidad, precio) VALUES ($compra_id, $pid, $cant, $precio)");

        // restar stock
        $conn->query("UPDATE productos SET stock = GREATEST(stock - $cant, 0) WHERE id = $pid");
    }
}

// Vaciar carrito (eliminar items)
$conn->query("DELETE FROM carrito_items WHERE carrito_id = $carrito_id");

// Opcional: si querés mantener carrito fila, la dejás vacía.
// Redireccionar a ticket o mostrar resultado con vuelto si efectivo
if ($metodo === 'efectivo') {
    $vuelto_formatted = number_format($vuelto, 2, ',', '.');
    echo "<script>alert('Compra registrada. Vuelto: $ $vuelto_formatted'); window.location='ticket.php?id=$compra_id';</script>";
    exit();
} else {
    // tarjeta o mp (tarjeta se guardó como pagado), mp ya redirigió antes
    echo "<script>alert('Compra registrada correctamente.'); window.location='ticket.php?id=$compra_id';</script>";
    exit();
}
