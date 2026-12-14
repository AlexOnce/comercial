<?php
include '../conexion.php';
header('Content-Type: application/json');

$datos = json_decode(file_get_contents("php://input"), true);

if (!isset($datos['vuelo_id'], $datos['servicios'])) {
    http_response_code(400);
    echo json_encode(["error" => "Faltan datos."]);
    exit;
}

$total_vuelo = 0;

foreach ($datos['servicios'] as $servicio) {
    $servicio_id = $servicio['servicio_id'];
    $constancias = $servicio['constancias'];
    $observaciones = $servicio['observaciones'] ?? '';

    $stmt_valor = $pdo->prepare("SELECT valor_unitario FROM servicios WHERE id = ?");
    $stmt_valor->execute([$servicio_id]);
    $valor = $stmt_valor->fetchColumn();

    $total = $valor * $constancias;
    $total_vuelo += $total;

    $sql = "INSERT INTO vuelos_servicios (vuelo_id, servicio_id, constancias, total, observaciones)
            VALUES (:vuelo_id, :servicio_id, :constancias, :total, :observaciones)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':vuelo_id' => $datos['vuelo_id'],
        ':servicio_id' => $servicio_id,
        ':constancias' => $constancias,
        ':total' => $total,
        ':observaciones' => $observaciones
    ]);
}

echo json_encode(["mensaje" => "Servicios registrados", "total_vuelo" => $total_vuelo]);
