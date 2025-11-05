<?php
require_once 'conexion.php';

if (isset($_GET['id_evento'])) {
    $id_evento = intval($_GET['id_evento']);
    
    $stmt = $conn->prepare("SELECT id, nombre_dia, fecha, hora FROM dias_evento WHERE id_evento = ? ORDER BY fecha, hora");
    $stmt->bind_param("i", $id_evento);
    $stmt->execute();
    
    $result = $stmt->get_result();
    $dias = [];

    while ($row = $result->fetch_assoc()) {
        $dias[] = $row;
    }

    echo json_encode($dias);
    
    $stmt->close();
}

$conn->close();

