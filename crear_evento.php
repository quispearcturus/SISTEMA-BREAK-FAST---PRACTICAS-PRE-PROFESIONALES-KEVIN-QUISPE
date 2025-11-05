<?php
$conn = new mysqli("localhost", "root", "", "refrigerio_db");
if ($conn->connect_error) die("Conexión fallida: " . $conn->connect_error);

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["crear_evento_submit"])) {
    $nombre_evento = trim($_POST["nombre_evento"]);
    $cantidad_breaks = intval($_POST["cantidad_breaks"]);

    if ($nombre_evento && $cantidad_breaks > 0) {
        // Insertar el evento
        $stmt = $conn->prepare("INSERT INTO eventos (nombre_evento) VALUES (?)");
        $stmt->bind_param("s", $nombre_evento);
        $stmt->execute();
        $id_evento = $stmt->insert_id;
        $stmt->close();

        // Insertar los días asociados
        for ($i = 1; $i <= $cantidad_breaks; $i++) {
            $nombre_dia = $_POST["nombre_dia_$i"];
            $fecha = $_POST["fecha_$i"];
            $hora = $_POST["hora_$i"];

            if ($nombre_dia && $fecha && $hora) {
                $stmt = $conn->prepare("INSERT INTO dias_evento (id_evento, nombre_dia, fecha, hora) VALUES (?, ?, ?, ?)");
                $stmt->bind_param("isss", $id_evento, $nombre_dia, $fecha, $hora);
                $stmt->execute();
                $stmt->close();
            }
        }
    }
}

header("Location: admin_dias.php");
exit();
?>
