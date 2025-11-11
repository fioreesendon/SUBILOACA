<?php
session_start();
include("conexion.php");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $email = $_POST['email'];
  $password = $_POST['password'];

  $sql = "SELECT * FROM usuarios WHERE email = '$email'";
  $resultado = $conn->query($sql);

  if ($resultado && $resultado->num_rows > 0) {
    $usuario = $resultado->fetch_assoc();

    if (password_verify($password, $usuario['password'])) {
      // Guardar sesión completa
      $_SESSION['usuario_id'] = $usuario['id'];
      $_SESSION['usuario_nombre'] = $usuario['nombre'];
      $_SESSION['es_empleado'] = $usuario['es_empleado']; // ✅ ahora se guarda esto también

      header("Location: index.php");
      exit;
    } else {
      $error = "Contraseña incorrecta.";
    }
  } else {
    $error = "No existe una cuenta con ese correo.";
  }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Iniciar Sesión - GlutenFree</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body {
      background-color: #fffaf6;
      color: #4b2e1f;
      font-family: 'Segoe UI', sans-serif;
    }
    .card {
      border-radius: 20px;
      box-shadow: 0 4px 8px rgba(0,0,0,0.1);
    }
    .btn-custom {
      background-color: #5b3a29;
      color: white;
      border-radius: 20px;
      border: none;
    }
    .btn-custom:hover {
      background-color: #3e2416;
    }
  </style>
</head>
<body class="d-flex justify-content-center align-items-center vh-100">

  <div class="card p-5" style="width:400px;">
    <h2 class="text-center mb-4">Iniciar Sesión</h2>

    <?php if (!empty($error)): ?>
      <div class="alert alert-danger"><?= $error ?></div>
    <?php endif; ?>

    <form method="POST">
      <div class="mb-3">
        <label for="email" class="form-label">Correo electrónico</label>
        <input type="email" class="form-control" name="email" required>
      </div>
      <div class="mb-3">
        <label for="password" class="form-label">Contraseña</label>
        <input type="password" class="form-control" name="password" required>
      </div>
      <button type="submit" class="btn btn-custom w-100">Entrar</button>
    </form>

    <div class="text-center mt-3">
      <a href="registro.php">¿No tenés cuenta? Registrate</a>
    </div>
  </div>

</body>
</html>
