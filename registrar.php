<?php
session_start();


if (!isset($_SESSION['id_usuario'])) {
    header("Location: login.php");
    exit();
}

// Restricción por rol
if (basename(__FILE__) == 'admin_dias.php' && $_SESSION['rol'] !== 'admin') {
    header("Location: index.php");
    exit();
}



require_once 'conexion.php';

$eventos = [];
$res_eventos = $conn->query("SELECT id, nombre_evento FROM eventos ORDER BY id DESC");
while ($ev = $res_eventos->fetch_assoc()) {
    $eventos[] = $ev;
}

$mostrar_modal = false;
$modal_titulo = "";
$modal_mensaje = "";
$modal_color = "danger";

$id_evento_filtrado = $_SESSION['id_evento'] ?? 0;
$id_dia_evento_filtrado = $_SESSION['id_dia_evento'] ?? 0;

if (isset($_POST['id_evento'], $_POST['id_dia_evento'], $_POST['mostrar'])) {
    $id_evento_filtrado = intval($_POST['id_evento']);
    $id_dia_evento_filtrado = intval($_POST['id_dia_evento']);
    $_SESSION['id_evento'] = $id_evento_filtrado;
    $_SESSION['id_dia_evento'] = $id_dia_evento_filtrado;

    // Activa la visualización de la tabla
    $mostrar_modal = true;
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['dni_completo']) && $id_evento_filtrado > 0 && $id_dia_evento_filtrado > 0) {
    $codigo = preg_replace('/[^0-9]/', '', $_POST['dni_completo']);
    $dni = (strlen($codigo) >= 10) ? substr($codigo, 2, 8) : $codigo;

    if (strlen($dni) == 8) {
        $stmt = $conn->prepare("SELECT COUNT(*) FROM inscritos WHERE dni_inscrito = ?");
        $stmt->bind_param("s", $dni);
        $stmt->execute();
        $stmt->bind_result($inscritos);
        $stmt->fetch();
        $stmt->close();

        if ($inscritos > 0) {
            $stmt = $conn->prepare("SELECT COUNT(*) FROM inscritos_recogieron WHERE dni_inscrito = ? AND id_dia_evento = ?");
            $stmt->bind_param("si", $dni, $id_dia_evento_filtrado);
            $stmt->execute();
            $stmt->bind_result($ya);
            $stmt->fetch();
            $stmt->close();

            if ($ya == 0) {
    // Validar que el id_dia_evento aún exista en la base de datos
    $verifica = $conn->prepare("SELECT COUNT(*) FROM dias_evento WHERE id = ?");
    $verifica->bind_param("i", $id_dia_evento_filtrado);
    $verifica->execute();
    $verifica->bind_result($existe);
    $verifica->fetch();
    $verifica->close();

    if ($existe > 0) {
        $stmt = $conn->prepare("INSERT INTO inscritos_recogieron (dni_inscrito, id_dia_evento) VALUES (?, ?)");
        $stmt->bind_param("si", $dni, $id_dia_evento_filtrado);
        $stmt->execute();
        $stmt->close();

        $modal_titulo = "✅ Registro exitoso";
        $modal_mensaje = "Break registrado correctamente para el DNI: <strong>$dni</strong>.";
        $modal_color = "success";
    } else {
        $modal_titulo = "Bienvenido";
        $modal_mensaje = "Hay eventos eliminados. Por favor seleccione el evento nuevamente.";
        $modal_color = "danger";

        // Limpiar la sesión para evitar errores en la próxima carga
        unset($_SESSION['id_evento']);
        unset($_SESSION['id_dia_evento']);
        $id_evento_filtrado = 0;
        $id_dia_evento_filtrado = 0;
    }
}


            else {
                $modal_titulo = "⚠️ Ya registrado";
                $modal_mensaje = "Usted ya recogió su Break.";
                $modal_color = "warning";
            }
        } else {
            $modal_titulo = "❌ No inscrito";
            $modal_mensaje = "El DNI <strong>$dni</strong> no está inscrito en el sistema.";
            $modal_color = "danger";
        }

        $mostrar_modal = true;
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Registro de Breaks</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body class="container py-5">
  <h1 class="text-center mb-5 text-primary"><i class="bi bi-cup-hot-fill"></i> Registro de Breaks</h1>


  <form method="POST" class="card p-4 shadow-sm mb-4 bg-light">
    <div class="row g-3 align-items-end">
      <div class="col-md-4">
        <label for="id_evento" class="form-label">Evento:</label>
        <select name="id_evento" id="id_evento" class="form-select" required>
          <option value="">Seleccione un evento</option>
          <?php foreach ($eventos as $ev): ?>
            <option value="<?= $ev['id'] ?>" <?= ($ev['id'] == $id_evento_filtrado) ? 'selected' : '' ?>>
              <?= htmlspecialchars($ev['nombre_evento']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4">
        <label for="id_dia_evento" class="form-label">Día del evento:</label>
        <select name="id_dia_evento" id="id_dia_evento" class="form-select" required <?= ($id_evento_filtrado ? '' : 'disabled') ?>>
          <option value="">Seleccione un día</option>
        </select>
      </div>
      <div class="col-md-4 d-grid">
        <button type="submit" name="mostrar" class="btn btn-secondary"><i class="bi bi-eye-fill me-1"></i>Mostrar</button>
      </div>
    </div>

    <div class="mt-4">
      <label for="dni_completo" class="form-label">Escanea o escribe el DNI:</label>
      <input type="text" name="dni_completo" id="dni_completo" class="form-control text-center fs-4 fw-bold" autocomplete="off">
    </div>
    <div class="d-grid mt-3">
      <button type="submit" class="btn btn-success"><i class="bi bi-person-check-fill me-1"></i>Registrar Break</button>
    </div>
  </form>

  <?php if ($mostrar_modal): ?>
    <div class="alert alert-<?= $modal_color ?> text-center fs-5 shadow-sm">
      <strong><?= $modal_titulo ?></strong><br><?= $modal_mensaje ?>
    </div>
  <?php endif; ?>

  <?php if ($id_evento_filtrado && $id_dia_evento_filtrado): ?>
    <?php
    $res_inscritos = $conn->query("
      SELECT i.dni_inscrito, i.apellido_paterno, i.apellido_materno, i.nombres,
        (SELECT COUNT(*) FROM inscritos_recogieron r WHERE r.dni_inscrito = i.dni_inscrito AND r.id_dia_evento = $id_dia_evento_filtrado) as recogio
      FROM inscritos i
      ORDER BY i.apellido_paterno, i.apellido_materno, i.nombres
    ");

    $datos = [];
    $recogidos = 0;
    while ($insc = $res_inscritos->fetch_assoc()) {
        $datos[] = $insc;
        if ($insc['recogio'] > 0) $recogidos++;
    }
    $total = count($datos);
    ?>

    <div class="card shadow-sm mt-4">
      <div class="card-header bg-dark text-white">
        <h5 class="mb-0"><i class="bi bi-table"></i> Estado de Breaks</h5>
      </div>

      <div class="card-body">
        <div class="row mb-3">
          <div class="col-md-6">
            <div class="alert alert-success text-center mb-0">
              ✅ Recogieron: <strong><?= $recogidos ?></strong>
            </div>
          </div>
          <div class="col-md-6">
            <div class="alert alert-danger text-center mb-0">
              ❌ Faltan: <strong><?= $total - $recogidos ?></strong>
            </div>
          </div>
        </div>

        <div class="table-responsive">
          <table class="table table-striped table-hover mb-0">
            <thead class="table-light text-center">
              <tr>
                <th>#</th>
                <th>DNI</th>
                <th>Apellidos y Nombres</th>
                <th>Estado</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($datos as $i => $insc): ?>
                <tr class="text-center">
                  <td><?= $i + 1 ?></td>
                  <td><?= $insc['dni_inscrito'] ?></td>
                  <td class="text-start"><?= htmlspecialchars($insc['apellido_paterno'] . ' ' . $insc['apellido_materno'] . ', ' . $insc['nombres']) ?></td>
                  <td>
                    <?= $insc['recogio'] > 0
                      ? '<span class="badge bg-success"><i class="bi bi-check-circle-fill me-1"></i>Recogió</span>'
                      : '<span class="badge bg-danger"><i class="bi bi-x-circle-fill me-1"></i>No recogió su Break</span>' ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  <?php endif; ?>

  <script>
    document.getElementById('id_evento').addEventListener('change', function () {
      const eventoId = this.value;
      const selectDia = document.getElementById('id_dia_evento');
      selectDia.innerHTML = '<option value="">Cargando...</option>';
      selectDia.disabled = true;

      if (eventoId) {
        fetch('obtener_dias_por_evento.php?id_evento=' + eventoId)
          .then(response => response.json())
          .then(data => {
            selectDia.innerHTML = '<option value="">Seleccione un día</option>';
            data.forEach(dia => {
              const opt = document.createElement('option');
              opt.value = dia.id;
              opt.textContent = `${dia.nombre_dia} - ${dia.fecha} ${dia.hora}`;
              if (dia.id == <?= $id_dia_evento_filtrado ?>) opt.selected = true;
              selectDia.appendChild(opt);
            });
            selectDia.disabled = false;
          });
      }
    });

    window.addEventListener('load', function () {
      if (<?= $id_evento_filtrado ?> > 0) {
        document.getElementById('id_evento').dispatchEvent(new Event('change'));
      }
    });
  </script>
</body>
</html>
<?php $conn->close(); ?>
