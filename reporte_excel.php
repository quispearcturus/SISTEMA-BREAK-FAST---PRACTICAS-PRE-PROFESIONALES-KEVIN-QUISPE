<?php
require_once 'conexion.php';

if (!isset($_GET['id_evento'], $_GET['id_dia_evento'])) {
    die("Parámetros incompletos.");
}

$id_evento = intval($_GET['id_evento']);
$id_dia_evento = intval($_GET['id_dia_evento']);

header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=reporte_evento_{$id_evento}_dia_{$id_dia_evento}.xls");
header("Pragma: no-cache");
header("Expires: 0");

echo "<table border='1'>";
echo "<tr style='background-color:#cfe2ff;font-weight:bold;'>
        <th>DNI</th>
        <th>Apellido Paterno</th>
        <th>Apellido Materno</th>
        <th>Nombres</th>
        <th>Estado</th>
      </tr>";

$query = "
    SELECT i.dni_inscrito, i.apellido_paterno, i.apellido_materno, i.nombres,
        IF(EXISTS (
            SELECT 1 FROM inscritos_recogieron r
            WHERE r.dni_inscrito = i.dni_inscrito AND r.id_dia_evento = $id_dia_evento
        ), 1, 0) AS recogio
    FROM inscritos i
    ORDER BY recogio DESC, i.apellido_paterno, i.apellido_materno, i.nombres
";

$result = $conn->query($query);

while ($row = $result->fetch_assoc()) {
    $estado = $row['recogio'] ? '✅ Recogió' : '❌ No recogió';
    echo "<tr>
            <td>{$row['dni_inscrito']}</td>
            <td>{$row['apellido_paterno']}</td>
            <td>{$row['apellido_materno']}</td>
            <td>{$row['nombres']}</td>
            <td>{$estado}</td>
          </tr>";
}

echo "</table>";
$conn->close();
?>
