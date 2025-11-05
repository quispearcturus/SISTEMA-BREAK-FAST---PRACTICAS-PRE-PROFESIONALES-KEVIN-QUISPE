<?php
session_start();
require_once 'conexion.php';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $usuario = $_POST["usuario"];
    $clave = $_POST["clave"];

    $stmt = $conn->prepare("SELECT id, rol, contraseña FROM usuarios WHERE nombre_usuario = ?");
    $stmt->bind_param("s", $usuario);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows === 1) {
        $stmt->bind_result($id_usuario, $rol, $clave_hash);
        $stmt->fetch();

        if (hash('sha256', $clave) === $clave_hash) {
            $_SESSION["id_usuario"] = $id_usuario;
            $_SESSION["rol"] = $rol;

            if ($rol === 'admin') {
                header("Location: http://localhost/SISTEMABREAK/admin_dias.php");
            } else {
                header("Location: http://localhost/SISTEMABREAK/registrar.php");
            }
            exit;
        }
    }

    $error = "Usuario o clave incorrectos.";
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Iniciar Sesión</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
  <style>
    body {
      background: linear-gradient(to right, #1e2a3a, #2e3f54);
      height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      font-family: 'Segoe UI', sans-serif;
    }

    .login-card {
      background: rgba(255, 255, 255, 0.08);
      backdrop-filter: blur(12px);
      border: 1px solid rgba(255, 255, 255, 0.15);
      border-radius: 16px;
      padding: 30px 25px;
      box-shadow: 0 10px 25px rgba(0,0,0,0.3);
      width: 100%;
      max-width: 390px;
      color: white;
    }

    .login-icon {
      font-size: 3.5rem;
      color: #0d6efd;
    }

    .form-control {
      border-radius: 10px;
      background-color: rgba(255, 255, 255, 0.1);
      color: white;
      border: 1px solid rgba(255, 255, 255, 0.2);
    }

    .form-control::placeholder {
      color: rgba(255, 255, 255, 0.7);
    }

    .form-label {
      color: #f0f0f0;
    }

    .btn-primary {
      border-radius: 10px;
      font-weight: bold;
    }

    .login-title {
      font-weight: bold;
      color: white;
    }

    .alert-danger {
      background-color: rgba(255, 0, 0, 0.1);
      color: #ff6b6b;
      border: 1px solid rgba(255, 0, 0, 0.2);
    }
  </style>
</head>
<body>
  <div class="login-card text-center">
    <div class="mb-3">
      <i class="bi bi-person-circle login-icon"></i>
      <h3 class="login-title mt-2">Inicio de Sesión</h3>
    </div>

    <?php if (isset($error)): ?>
      <div class="alert alert-danger"><?= $error ?></div>
    <?php endif; ?>

    <form method="POST">
      <div class="mb-3 text-start">
        <label for="usuario" class="form-label">Usuario</label>
        <input type="text" class="form-control" id="usuario" name="usuario" placeholder="Ingrese su usuario" required>
      </div>
      <div class="mb-4 text-start">
        <label for="clave" class="form-label">Contraseña</label>
        <input type="password" class="form-control" id="clave" name="clave" placeholder="Ingrese su clave" required>
      </div>
      <button type="submit" class="btn btn-primary w-100"><i class="bi bi-box-arrow-in-right me-1"></i>Ingresar</button>
    </form>
  </div>
</body>
</html>
