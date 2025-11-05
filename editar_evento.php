<?php
require_once 'conexion.php';

if (!isset($_GET['id_evento'])) {
    die("ID de evento no especificado.");
}

$id_evento = intval($_GET['id_evento']);

// Actualizar evento y sus días
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nuevo_nombre = $_POST['nombre_evento'];

    $stmt = $conn->prepare("UPDATE eventos SET nombre_evento = ? WHERE id = ?");
    $stmt->bind_param("si", $nuevo_nombre, $id_evento);
    $stmt->execute();
    $stmt->close();

    // Actualizar cada break
    foreach ($_POST['breaks'] as $id_dia => $break) {
        $stmt = $conn->prepare("UPDATE dias_evento SET nombre_dia = ?, fecha = ?, hora = ? WHERE id = ?");
        $stmt->bind_param("sssi", $break['nombre'], $break['fecha'], $break['hora'], $id_dia);
        $stmt->execute();
        $stmt->close();
    }

    header("Location: admin_dias.php");
    exit();
}

// Obtener datos actuales
$stmt = $conn->prepare("SELECT nombre_evento FROM eventos WHERE id = ?");
$stmt->bind_param("i", $id_evento);
$stmt->execute();
$result = $stmt->get_result();
$evento = $result->fetch_assoc();
$stmt->close();

$dias = [];
$res_dias = $conn->query("SELECT id, nombre_dia, fecha, hora FROM dias_evento WHERE id_evento = $id_evento ORDER BY fecha, hora");
while ($row = $res_dias->fetch_assoc()) {
    $dias[] = $row;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Editar Evento</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="container py-5">
  <h2 class="text-primary mb-4">Editar Evento</h2>
  <form method="POST">
    <div class="mb-3">
      <label class="form-label">Nombre del Evento:</label>
      <input type="text" name="nombre_evento" value="<?= htmlspecialchars($evento['nombre_evento']) ?>" class="form-control" required>
    </div>

    <?php foreach ($dias as $dia): ?>
      <div class="mb-4 p-3 border rounded bg-light">
        <h5 class="text-secondary">Break: <?= htmlspecialchars($dia['nombre_dia']) ?></h5>
        <div class="mb-2">
          <label>Nombre del Break:</label>
          <input type="text" name="breaks[<?= $dia['id'] ?>][nombre]" value="<?= htmlspecialchars($dia['nombre_dia']) ?>" class="form-control" required>
        </div>
        <div class="mb-2">
          <label>Fecha:</label>
          <input type="date" name="breaks[<?= $dia['id'] ?>][fecha]" value="<?= $dia['fecha'] ?>" class="form-control" required>
        </div>
        <div class="mb-2">
          <label>Hora:</label>
          <input type="time" name="breaks[<?= $dia['id'] ?>][hora]" value="<?= $dia['hora'] ?>" class="form-control" required>
        </div>
      </div>
    <?php endforeach; ?>

    <button type="submit" class="btn btn-success">Guardar Cambios</button>
    <a href="admin_dias.php" class="btn btn-secondary">Cancelar</a>
  </form>
</body>
</html>
<?php $conn->close(); ?>
