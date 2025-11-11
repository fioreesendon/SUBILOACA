<?php
session_start();
include("conexion.php");

if (empty($_SESSION['carrito'])) {
    header("Location: carrito.php");
    exit();
}

$errores = [];
$exito = false;

// Número de WhatsApp destino (sin + ni 00). Ajusta si hace falta.
$waNumber = "5491133638139";

// Función Luhn para tarjeta
function luhn_check($number) {
    $sum = 0;
    $numdigits = strlen($number);
    $parity = $numdigits % 2;
    for ($i = 0; $i < $numdigits; $i++) {
        $digit = (int)$number[$i];
        if ($i % 2 == $parity) $digit *= 2;
        if ($digit > 9) $digit -= 9;
        $sum += $digit;
    }
    return ($sum % 10) == 0;
}

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre']);
    $telefono = trim($_POST['telefono']);
    $direccion = trim($_POST['direccion']);
    $numero = trim($_POST['numero']);
    $entre_calles = trim($_POST['entre_calles']);
    $forma_pago = $_POST['forma_pago'] ?? '';
    // Tarjeta (no se almacenará completa ni se enviará completa)
    $tarjeta_num = trim($_POST['tarjeta_num'] ?? '');
    $tarjeta_ccv = trim($_POST['tarjeta_ccv'] ?? '');
    $tarjeta_venc = trim($_POST['tarjeta_venc'] ?? '');
    // Transferencia
    $trans_banco = trim($_POST['trans_banco'] ?? '');
    $trans_cbu = trim($_POST['trans_cbu'] ?? '');
    $trans_alias = trim($_POST['trans_alias'] ?? '');
    $trans_importe = trim($_POST['trans_importe'] ?? '');
    $trans_fecha = trim($_POST['trans_fecha'] ?? '');

    // Validación campos obligatorios
    if (empty($nombre)) $errores[] = "El nombre es obligatorio.";
    if (empty($telefono)) $errores[] = "El teléfono es obligatorio.";
    if (empty($direccion)) $errores[] = "La dirección es obligatoria.";
    if (empty($numero)) $errores[] = "El número es obligatorio.";
    if (empty($forma_pago)) $errores[] = "Debes seleccionar una forma de pago.";

    // Teléfono: 10-11 dígitos (Argentina)
    if (!empty($telefono) && !preg_match('/^\d{10,11}$/', $telefono)) {
        $errores[] = "Número de teléfono inválido. Debe contener 10 a 11 dígitos (solo números).";
    }

    // Si tarjeta: validar formato y Luhn; solo guardaremos últimos 4 dígitos para referencia
    $tarjeta_last4 = null;
    if ($forma_pago === 'tarjeta') {
        if (!preg_match('/^\d{16}$/', $tarjeta_num)) {
            $errores[] = "Número de tarjeta inválido. Debe contener 16 dígitos.";
        } elseif (!luhn_check($tarjeta_num)) {
            $errores[] = "Número de tarjeta inválido según el algoritmo Luhn.";
        } else {
            $tarjeta_last4 = substr($tarjeta_num, -4);
        }
        if (!preg_match('/^\d{3,4}$/', $tarjeta_ccv)) {
            $errores[] = "CCV inválido. Debe contener 3 o 4 dígitos.";
        }
        if (!preg_match('/^(0[1-9]|1[0-2])\/\d{2}$/', $tarjeta_venc)) {
            $errores[] = "Fecha de vencimiento inválida. Formato MM/AA.";
        } else {
            $mes = (int)substr($tarjeta_venc, 0, 2);
            $anio = (int)substr($tarjeta_venc, 3, 2) + 2000;
            $fecha_actual = new DateTime();
            $fecha_venc = DateTime::createFromFormat('Y-m-d', "$anio-$mes-01");
            $fecha_venc->modify('last day of this month');
            if ($fecha_venc < $fecha_actual) {
                $errores[] = "La tarjeta está vencida.";
            }
        }
    }

    // Si transferencia: validar CBU (22 dígitos) y/o banco si es necesario
    if ($forma_pago === 'transferencia') {
        if (empty($trans_banco)) $errores[] = "Debe indicar el banco para la transferencia.";
        if (empty($trans_cbu) && empty($trans_alias)) {
            $errores[] = "Debe indicar CBU o Alias para la transferencia.";
        }
        if (!empty($trans_cbu) && !preg_match('/^\d{22}$/', $trans_cbu)) {
            $errores[] = "CBU inválido. Debe contener 22 dígitos (solo números).";
        }
        // importe opcional pero si viene, validar que sea numérico
        if (!empty($trans_importe) && !is_numeric(str_replace(',', '.', $trans_importe))) {
            $errores[] = "Importe de transferencia inválido.";
        }
    }

    // Si no hay errores, registrar y redirigir a WhatsApp con mensaje
    if (empty($errores)) {
        // Calcular total de la venta
        $total_venta = 0;
        foreach ($_SESSION['carrito'] as $item) {
            $total_venta += floatval($item['precio'] * $item['cantidad']);
        }

        // Insertar venta en tabla ventas
        $usuario_id = $_SESSION['usuario_id'] ?? 0;
        $stmt = $conn->prepare("INSERT INTO ventas (usuario_id, total) VALUES (?, ?)");
        if (!$stmt) {
            $errores[] = "Error al preparar la inserción de la venta: " . $conn->error;
        } else {
            $stmt->bind_param("id", $usuario_id, $total_venta);
            $stmt->execute();
            $venta_id = $stmt->insert_id;
            $stmt->close();

            // Insertar detalle en venta_detalle
            foreach ($_SESSION['carrito'] as $item) {
                $subtotal = floatval($item['precio'] * $item['cantidad']);
                $stmt_det = $conn->prepare("INSERT INTO venta_detalle (venta_id, producto_id, cantidad, precio_unitario, subtotal) VALUES (?, ?, ?, ?, ?)");
                if (!$stmt_det) {
                    $errores[] = "Error al preparar detalle: " . $conn->error;
                    break;
                }
                $stmt_det->bind_param("iiidd", $venta_id, $item['id'], $item['cantidad'], $item['precio'], $subtotal);
                $stmt_det->execute();
                $stmt_det->close();
            }
        }
    }

    // Si todo ok en BD, construimos el mensaje y redirigimos a WhatsApp
    if (empty($errores)) {
        // Construir lista de productos
        $lineas = [];
        foreach ($_SESSION['carrito'] as $item) {
            $lineas[] = "{$item['cantidad']} x {$item['nombre']} - \$" . number_format($item['precio'], 2) . " (Subtotal: \$" . number_format($item['precio'] * $item['cantidad'], 2) . ")";
        }
        $productos_text = implode("%0A", array_map('urlencode', $lineas)); // pre-encode líneas

        // Datos de pago
        $detalle_pago = "";
        if ($forma_pago === 'efectivo') {
            $detalle_pago = "Efectivo";
        } elseif ($forma_pago === 'tarjeta') {
            // Por seguridad, solo enviamos últimos 4 dígitos
            $detalle_pago = "Tarjeta (últimos 4 dígitos): " . ($tarjeta_last4 ?? '----') . " — No envíes datos completos por WhatsApp.";
        } elseif ($forma_pago === 'transferencia') {
            $detalle_pago = "Transferencia bancaria";
            if (!empty($trans_banco)) $detalle_pago .= " | Banco: $trans_banco";
            if (!empty($trans_cbu)) $detalle_pago .= " | CBU: $trans_cbu";
            if (!empty($trans_alias)) $detalle_pago .= " | Alias: $trans_alias";
            if (!empty($trans_importe)) $detalle_pago .= " | Importe transferido: $trans_importe";
            if (!empty($trans_fecha)) $detalle_pago .= " | Fecha transferencia: $trans_fecha";
        }

        // Armar mensaje (texto plano, luego urlencode)
        $msg_lines = [];
        $msg_lines[] = "Nueva orden desde Gluten-Free Market";
        $msg_lines[] = "Nombre: $nombre";
        $msg_lines[] = "Teléfono: $telefono";
        $msg_lines[] = "Dirección: $direccion, Nº $numero";
        if (!empty($entre_calles)) $msg_lines[] = "Entre calles: $entre_calles";
        $msg_lines[] = "Método de pago: $detalle_pago";
        $msg_lines[] = "----- Productos -----";
        // agregar productos (ya codificados por separado)
        // Primero juntamos productos en texto legible (sin urlencode aún)
        $productos_readable = [];
        foreach ($_SESSION['carrito'] as $item) {
            $productos_readable[] = "{$item['cantidad']} x {$item['nombre']} - \$" . number_format($item['precio'],2) . " (Subtotal: \$" . number_format($item['precio'] * $item['cantidad'],2) . ")";
        }
        foreach ($productos_readable as $p) $msg_lines[] = $p;
        $msg_lines[] = "Total: \$" . number_format($total_venta, 2);
        $msg_lines[] = "ID venta (interno): " . ($venta_id ?? 'N/A');
        $msg_lines[] = "Por favor confirmar recepción de los datos y próximos pasos.";

        // Unir y urlencode
        $mensaje = implode("%0A", array_map('urlencode', $msg_lines));

        // Vaciar carrito (ya guardada la venta)
        $_SESSION['carrito'] = [];

        // Redirigir a WhatsApp con mensaje prellenado
        $waUrl = "https://wa.me/{$waNumber}?text={$mensaje}";
        header("Location: {$waUrl}");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Confirmar Compra | Gluten-Free Market</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body { background-color: #fffaf6; color: #4b2e1f; font-family: 'Segoe UI', sans-serif; }
.container { max-width: 700px; margin-top: 30px; }
footer { text-align: center; padding: 20px 0; margin-top: 30px; background-color: #e3bca2; }
.small-note { font-size: 0.9rem; color: #6b6b6b; }
</style>
<script>
function mostrarCamposPago() {
    const pago = document.querySelector('input[name="forma_pago"]:checked')?.value;
    document.getElementById('datos_tarjeta').style.display = (pago === 'tarjeta') ? 'block' : 'none';
    document.getElementById('datos_transferencia').style.display = (pago === 'transferencia') ? 'block' : 'none';
}
document.addEventListener('DOMContentLoaded', function(){
    mostrarCamposPago();
});
</script>
</head>
<body>

<div class="container">
    <h2 class="mb-4">Formulario de Pago</h2>

    <?php if ($exito): ?>
        <div class="alert alert-success">¡Compra registrada y mensaje enviado a WhatsApp! Gracias por tu pedido.</div>
        <a href="index.php" class="btn btn-success">Volver a la tienda</a>
    <?php else: ?>
        <?php if ($errores): ?>
            <div class="alert alert-danger">
                <ul>
                    <?php foreach ($errores as $err) echo "<li>" . htmlspecialchars($err) . "</li>"; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="POST" novalidate>
            <div class="row">
                <div class="mb-3 col-12">
                    <label>Nombre:</label>
                    <input type="text" name="nombre" class="form-control" value="<?= htmlspecialchars($_POST['nombre'] ?? '') ?>" required>
                </div>
                <div class="mb-3 col-md-6">
                    <label>Teléfono:</label>
                    <input type="text" name="telefono" class="form-control" value="<?= htmlspecialchars($_POST['telefono'] ?? '') ?>" placeholder="ej. 1155554444" required>
                    <div class="small-note">Solo números, 10-11 dígitos (ej. 11xxxxxxxx).</div>
                </div>
                <div class="mb-3 col-md-6">
                    <label>Dirección (calle):</label>
                    <input type="text" name="direccion" class="form-control" value="<?= htmlspecialchars($_POST['direccion'] ?? '') ?>" required>
                </div>
                <div class="mb-3 col-md-4">
                    <label>Número:</label>
                    <input type="text" name="numero" class="form-control" value="<?= htmlspecialchars($_POST['numero'] ?? '') ?>" required>
                </div>
                <div class="mb-3 col-md-8">
                    <label>Entre calles:</label>
                    <input type="text" name="entre_calles" class="form-control" value="<?= htmlspecialchars($_POST['entre_calles'] ?? '') ?>">
                </div>
            </div>

            <div class="mb-3">
                <label>Forma de pago:</label><br>
                <div class="form-check form-check-inline">
                    <input type="radio" name="forma_pago" value="efectivo" class="form-check-input" onchange="mostrarCamposPago()" <?= (($_POST['forma_pago'] ?? '')==='efectivo')?'checked':'' ?>>
                    <label class="form-check-label">Efectivo</label>
                </div>
                <div class="form-check form-check-inline">
                    <input type="radio" name="forma_pago" value="tarjeta" class="form-check-input" onchange="mostrarCamposPago()" <?= (($_POST['forma_pago'] ?? '')==='tarjeta')?'checked':'' ?>>
                    <label class="form-check-label">Tarjeta</label>
                </div>
                <div class="form-check form-check-inline">
                    <input type="radio" name="forma_pago" value="transferencia" class="form-check-input" onchange="mostrarCamposPago()" <?= (($_POST['forma_pago'] ?? '')==='transferencia')?'checked':'' ?>>
                    <label class="form-check-label">Transferencia</label>
                </div>
            </div>

            <!-- Datos tarjeta -->
            <div id="datos_tarjeta" style="display:none;">
                <div class="row">
                    <div class="mb-3 col-md-8">
                        <label>Número de tarjeta:</label>
                        <input type="text" name="tarjeta_num" class="form-control" value="<?= htmlspecialchars($_POST['tarjeta_num'] ?? '') ?>" placeholder="16 dígitos">
                        <div class="small-note">Por seguridad, no se enviará el número completo por WhatsApp.</div>
                    </div>
                    <div class="mb-3 col-md-2">
                        <label>CCV:</label>
                        <input type="text" name="tarjeta_ccv" class="form-control" value="<?= htmlspecialchars($_POST['tarjeta_ccv'] ?? '') ?>" placeholder="3-4 dígitos">
                    </div>
                    <div class="mb-3 col-md-2">
                        <label>Vencimiento:</label>
                        <input type="text" name="tarjeta_venc" class="form-control" value="<?= htmlspecialchars($_POST['tarjeta_venc'] ?? '') ?>" placeholder="MM/AA">
                    </div>
                </div>
            </div>

            <!-- Datos transferencia -->
            <div id="datos_transferencia" style="display:none;">
                <div class="row">
                    <div class="mb-3 col-md-6">
                        <label>Banco:</label>
                        <input type="text" name="trans_banco" class="form-control" value="<?= htmlspecialchars($_POST['trans_banco'] ?? '') ?>">
                    </div>
                    <div class="mb-3 col-md-6">
                        <label>CBU (22 dígitos):</label>
                        <input type="text" name="trans_cbu" class="form-control" value="<?= htmlspecialchars($_POST['trans_cbu'] ?? '') ?>" placeholder="solo números">
                    </div>
                    <div class="mb-3 col-md-6">
                        <label>Alias:</label>
                        <input type="text" name="trans_alias" class="form-control" value="<?= htmlspecialchars($_POST['trans_alias'] ?? '') ?>">
                    </div>
                    <div class="mb-3 col-md-3">
                        <label>Importe (opcional):</label>
                        <input type="text" name="trans_importe" class="form-control" value="<?= htmlspecialchars($_POST['trans_importe'] ?? number_format(array_reduce($_SESSION['carrito'], function($s,$i){return $s + ($i['precio']*$i['cantidad']);}, 0),2)) ?>">
                    </div>
                    <div class="mb-3 col-md-3">
                        <label>Fecha transferencia (opcional):</label>
                        <input type="date" name="trans_fecha" class="form-control" value="<?= htmlspecialchars($_POST['trans_fecha'] ?? '') ?>">
                    </div>
                </div>
            </div>

            <div class="mt-3">
                <button type="submit" class="btn btn-success">Confirmar y enviar por WhatsApp</button>
                <a href="carrito.php" class="btn btn-secondary">Volver al carrito</a>
            </div>
        </form>
    <?php endif; ?>
</div>

<footer>
    &copy; 2025 Gluten-Free Market | Todos los derechos reservados
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
