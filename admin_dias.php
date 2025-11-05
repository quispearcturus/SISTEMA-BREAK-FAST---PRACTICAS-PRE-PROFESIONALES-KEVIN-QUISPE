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

if (isset($_POST['eliminar_todo'])) {
    // Eliminar en orden respetando claves foráneas
    $conn->query("DELETE FROM inscritos_recogieron");
    $conn->query("DELETE FROM dias_evento");
    $conn->query("DELETE FROM eventos");
    $conn->query("DELETE FROM inscritos");

    header("Location: admin_dias.php");
    exit();
}



if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['crear_evento_submit'])) {
    if (!empty($_POST['nombre_evento']) && !empty($_POST['cantidad_breaks'])) {
        $nombre_evento = $_POST['nombre_evento'];
        $cantidad_breaks = intval($_POST['cantidad_breaks']);

        $stmt = $conn->prepare("INSERT INTO eventos (nombre_evento) VALUES (?)");
        $stmt->bind_param("s", $nombre_evento);
        $stmt->execute();
        $id_evento = $stmt->insert_id;
        $stmt->close();

        for ($i = 1; $i <= $cantidad_breaks; $i++) {
            $nombre_dia = $_POST['nombre_dia_' . $i];
            $fecha = $_POST['fecha_' . $i];
            $hora = $_POST['hora_' . $i];

            $stmt_dia = $conn->prepare("INSERT INTO dias_evento (id_evento, nombre_dia, fecha, hora) VALUES (?, ?, ?, ?)");
            $stmt_dia->bind_param("isss", $id_evento, $nombre_dia, $fecha, $hora);
            $stmt_dia->execute();
            $stmt_dia->close();
        }

        header("Location: admin_dias.php");
        exit();
    }
}

if (isset($_GET['eliminar_evento'])) {
    $id = intval($_GET['eliminar_evento']);

    // Paso 1: Obtener todos los id_dia_evento asociados al evento
    $result = $conn->query("SELECT id FROM dias_evento WHERE id_evento = $id");
    while ($row = $result->fetch_assoc()) {
        $id_dia_evento = $row['id'];

        // Paso 2: Eliminar registros relacionados en inscritos_recogieron
        $stmt0 = $conn->prepare("DELETE FROM inscritos_recogieron WHERE id_dia_evento = ?");
        $stmt0->bind_param("i", $id_dia_evento);
        $stmt0->execute();
        $stmt0->close();
    }

    // Paso 3: Eliminar los días del evento
    $stmt1 = $conn->prepare("DELETE FROM dias_evento WHERE id_evento = ?");
    $stmt1->bind_param("i", $id);
    $stmt1->execute();
    $stmt1->close();

    // Paso 4: Eliminar el evento
    $stmt2 = $conn->prepare("DELETE FROM eventos WHERE id = ?");
    $stmt2->bind_param("i", $id);
    $stmt2->execute();
    $stmt2->close();

    header("Location: admin_dias.php");
    exit();
}


$eventos = [];
$res_eventos = $conn->query("SELECT id, nombre_evento FROM eventos ORDER BY id DESC");
while ($ev = $res_eventos->fetch_assoc()) {
    $ev['dias'] = [];
    $res_dias = $conn->query("SELECT nombre_dia, fecha, hora FROM dias_evento WHERE id_evento = " . $ev['id'] . " ORDER BY fecha, hora");
    while ($dia = $res_dias->fetch_assoc()) {
        $ev['dias'][] = $dia;
    }
    $eventos[] = $ev;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Administrar Eventos</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>

    body {
      background: linear-gradient(135deg, #f0f4f8, #ffffff);
    }
    .main-title {
      font-weight: bold;
    }
    .card {
      border-radius: 12px;
    }
    .form-control, .form-select {
      border-radius: 8px;
    }
    .table th, .table td {
      vertical-align: middle;
    }
    .btn {
      border-radius: 8px;
    }
    .table-hover tbody tr:hover {
      background-color: #f1f1f1;
    }
    .break-box {
      background-color: #f8f9fa;
      border-left: 5px solid #0d6efd;
    }
  </style>
  <script>
    function generarCamposBreaks() {
      const cantidad = parseInt(document.getElementById('cantidad_breaks').value);
      const contenedor = document.getElementById('breaks_container');
      contenedor.innerHTML = '';
      for (let i = 1; i <= cantidad; i++) {
        contenedor.innerHTML += `
          <div class="mb-4 p-3 border rounded break-box">
            <label class="form-label">Nombre del Break ${i}:</label>
            <input type="text" name="nombre_dia_${i}" class="form-control mb-2" value="Break ${i}" required>
            <label class="form-label">Fecha del Break ${i}:</label>
            <input type="date" name="fecha_${i}" class="form-control mb-2" required>
            <label class="form-label">Hora del Break ${i}:</label>
            <input type="time" name="hora_${i}" class="form-control" required>
          </div>
        `;
      }
    }
  </script>
</head>
<body>
  <div class="container py-5">
    <h1 class="text-center text-primary mb-5 main-title"><i class="bi bi-calendar-event-fill me-2"></i>Administración de Eventos y Días</h1>

    <div class="card p-4 mb-4 shadow-sm">
      <h4 class="mb-4 text-secondary"><i class="bi bi-plus-circle-fill me-2"></i>Crear nuevo evento</h4>
      <form method="POST">
        <div class="row mb-3">
          <div class="col-md-6">
            <label class="form-label">Nombre del Evento:</label>
            <input type="text" name="nombre_evento" class="form-control" required>
          </div>
          <div class="col-md-6">
            <label class="form-label">Cantidad de Breaks en el Evento:</label>
            <input type="number" name="cantidad_breaks" id="cantidad_breaks" class="form-control" min="1" required onchange="generarCamposBreaks()">
          </div>
        </div>
        <div id="breaks_container"></div>
        <div class="d-grid">
          <button type="submit" name="crear_evento_submit" class="btn btn-success mt-3">
            <i class="bi bi-check-circle-fill me-1"></i>Crear Evento
          </button>
        </div>
      </form>
    </div>

<div class="mb-5">
  <div class="p-4 bg-light border-start border-4 border-success rounded shadow-sm text-center">
    <h4 class="text-success fw-bold mb-2" style="font-size: 1.8rem;">
      <i class="bi bi-clipboard-data-fill me-2 text-success" style="font-size: 2rem;"></i>Reporte de Participación
    </h4>
    <p class="text-secondary mb-0" style="font-size: 1.1rem;">Genere un archivo Excel según el evento y el día del break.</p>
  </div>
</div>

  
  <form action="reporte_excel.php" method="GET" class="row g-2 align-items-end">
    <div class="col-md-5">
      <label class="form-label">Seleccionar Evento:</label>
      <select name="id_evento" class="form-select" required onchange="cargarDiasPorEvento(this.value)">
        <option value="">-- Seleccione --</option>
        <?php foreach ($eventos as $ev): ?>
          <option value="<?= $ev['id'] ?>"><?= htmlspecialchars($ev['nombre_evento']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-5">
      <label class="form-label">Seleccionar Día del Evento:</label>
      <select name="id_dia_evento" id="select_dia_evento" class="form-select" required>
        <option value="">-- Seleccione un evento primero --</option>
      </select>
    </div>
    <div class="col-md-2 d-grid">
      <button type="submit" class="btn btn-outline-success">
        <i class="bi bi-file-earmark-excel"></i> Generar Excel
      </button>
    </div>
  </form>
</div>

<script>
function cargarDiasPorEvento(eventoId) {
  const selectDia = document.getElementById('select_dia_evento');
  selectDia.innerHTML = '<option value="">Cargando...</option>';
  if (eventoId) {
    fetch('obtener_dias_por_evento.php?id_evento=' + eventoId)
      .then(response => response.json())
      .then(data => {
        selectDia.innerHTML = '<option value="">Seleccione un día</option>';
        data.forEach(dia => {
          const opt = document.createElement('option');
          opt.value = dia.id;
          opt.textContent = `${dia.nombre_dia} - ${dia.fecha} ${dia.hora}`;
          selectDia.appendChild(opt);
        });
      });
  }
}
</script>




    <div class="card p-4 shadow-sm">
      <h4 class="mb-4 text-secondary"><i class="bi bi-list-ul me-2"></i>Eventos Creados</h4>
      <?php if (count($eventos) > 0): ?>
        <div class="table-responsive">
          <table class="table table-bordered table-hover">
            <thead class="table-dark text-center">
              <tr>
                <th>Nombre del Evento</th>
                <th>Breaks</th>
                <th>Fechas y Horas</th>
                <th>Acciones</th>
              </tr>
            </thead>
            <tbody class="text-center">
              <?php foreach ($eventos as $evento): ?>
                <tr>
                  <td class="fw-bold"><?= htmlspecialchars($evento['nombre_evento']) ?></td>
                  <td><span class="badge bg-primary fs-6"><?= count($evento['dias']) ?></span></td>
                  <td class="text-start">
                    <?php foreach ($evento['dias'] as $dia): ?>
                      <div>
                        <i class="bi bi-clock-history text-muted"></i>
                        <?= htmlspecialchars($dia['nombre_dia']) ?> - <?= $dia['fecha'] ?> <?= $dia['hora'] ?>
                      </div>
                    <?php endforeach; ?>
                  </td>

                  <td>
                  <div class="d-flex justify-content-center gap-2">
                  
                  <a href="editar_evento.php?id_evento=<?= $evento['id'] ?>" class="btn btn-outline-primary btn-sm">
                    <i class="bi bi-pencil-fill"></i> Modificar
                  </a>

                    <a href="?eliminar_evento=<?= $evento['id'] ?>" class="btn btn-outline-danger btn-sm" onclick="return confirm('¿Está seguro de eliminar este evento?')">
                      <i class="bi bi-trash3-fill"></i> Eliminar
                    </a>
                  </div>
                </td>

                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php else: ?>
        <div class="alert alert-warning mt-3 text-center">
          <i class="bi bi-exclamation-circle-fill"></i> No hay eventos creados. Por favor cree un evento para comenzar.
        </div>
      <?php endif; ?>
    </div>

    <div class="mt-4 text-center">
  <form method="POST" onsubmit="return confirm('¿Estás seguro de eliminar todos los registros del sistema? Esta acción no se puede deshacer.')">
    <button type="submit" name="eliminar_todo" class="btn btn-outline-danger btn-lg shadow-sm">
      <i class="bi bi-exclamation-triangle-fill me-2"></i>Eliminar TODOS los registros del sistema
    </button>
  </form>
</div>





  </div>

  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
</body>
</html>

<?php $conn->close(); ?>