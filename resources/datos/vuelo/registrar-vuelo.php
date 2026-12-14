<?php
header('Content-Type: application/json');
include 'conexion.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    exit;
}

$datos = json_decode(file_get_contents("php://input"), true);

if (!isset($datos['numero_vuelo'], $datos['fecha'], $datos['numero_constancia'], $datos['regional_id'])) {
    echo json_encode(['success' => false, 'message' => 'Faltan datos']);
    exit;
}

$numero_vuelo = $datos['numero_vuelo'];
$fecha = $datos['fecha'];
$numero_constancia = $datos['numero_constancia'];
$regional_id = $datos['regional_id'];

$sql = "INSERT INTO vuelos (numero_vuelo, fecha, numero_constancia, regional_id)
        VALUES (?, ?, ?, ?)";
$stmt = $conexion->prepare($sql);

if ($stmt === false) {
    echo json_encode(['success' => false, 'message' => 'Error al preparar la consulta']);
    exit;
}

$stmt->bind_param("sssi", $numero_vuelo, $fecha, $numero_constancia, $regional_id);

if ($stmt->execute()) {
    echo json_encode([
        'success' => true,
        'message' => 'Vuelo registrado exitosamente',
        'vuelo_id' => $stmt->insert_id
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Error al insertar el vuelo']);
}
