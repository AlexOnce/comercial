<?php
header('Content-Type: application/json');
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
require_once '../conexion.php';

$data = json_decode(file_get_contents('php://input'), true);

// Verifica que se haya enviado un ID de vuelo
if (!isset($data['id']) || empty($data['id'])) {
    echo json_encode(['error' => 'ID de vuelo no proporcionado']);
    exit;
}

// Actualiza la tabla de vuelos
$stmt = $conexion->prepare("UPDATE vuelos SET numero_constancia=?, fecha=?, numero_vuelo=?, regional_id=? WHERE id=?");
$stmt->bind_param(
    "ssssi",
    $data['numero_constancia'],
    $data['fecha'],
    $data['numero_vuelo'],
    $data['regional_id'],
    $data['id']
);
$stmt->execute();

// Procesa los servicios
if (isset($data['servicios']) && is_array($data['servicios'])) {
    foreach ($data['servicios'] as $servicio) {
        // Buscar el ID del servicio por su nombre
        $stmt_servicio = $conexion->prepare("SELECT id, valor_unitario FROM servicios WHERE nombre = ? LIMIT 1");
        $stmt_servicio->bind_param("s", $servicio['servicio']);
        $stmt_servicio->execute();
        $res = $stmt_servicio->get_result();
        $row = $res->fetch_assoc();

        if (!$row) continue;

        $servicio_id = $row['id'];
        $valor_unitario = $row['valor_unitario'];
        $constancias = isset($servicio['constancias']) ? (int)$servicio['constancias'] : 0;
        $total = $constancias * $valor_unitario;
        $observaciones = $servicio['observaciones'] ?? '';

        // Si ya existe un registro (por ID), actualiza
        if (isset($servicio['id']) && !empty($servicio['id'])) {
            $stmt2 = $conexion->prepare("UPDATE vuelos_servicios SET constancias=?, total=?, observaciones=? WHERE id=?");
            $stmt2->bind_param("idsi", $constancias, $total, $observaciones, $servicio['id']);
            $stmt2->execute();
        } else {
            // Inserta nuevo servicio si al menos se ingresó alguna constancia u observación
            if ($constancias > 0 || !empty($observaciones)) {
                $stmt3 = $conexion->prepare("INSERT INTO vuelos_servicios (vuelo_id, servicio_id, constancias, total, observaciones) VALUES (?, ?, ?, ?, ?)");
                $stmt3->bind_param("iiids", $data['id'], $servicio_id, $constancias, $total, $observaciones);
                $stmt3->execute();
            }
        }
    }
}

echo json_encode(['success' => true]);
$conexion->close();
?>
