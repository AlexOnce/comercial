<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

include '../conexion.php';

// Obtener los datos enviados en JSON
$datos = json_decode(file_get_contents("php://input"), true);

if (!$datos || !isset($datos['vuelo']) || !isset($datos['servicios'])) {
    echo json_encode(['error' => true, 'message' => 'Datos incompletos.']);
    exit();
}

$vuelo = $datos['vuelo'];
$servicios = $datos['servicios'];

// Insertar el vuelo
$stmt = $conexion->prepare("INSERT INTO vuelos (numero_vuelo, fecha, numero_constancia, regional_id) VALUES (?, ?, ?, ?)");
$stmt->bind_param("sssi", $vuelo['numero_vuelo'], $vuelo['fecha'], $vuelo['numero_constancia'], $vuelo['regional_id']);

if (!$stmt->execute()) {
    echo json_encode(['error' => true, 'message' => 'Error al registrar vuelo.']);
    exit();
}

// Obtener el ID del vuelo recién insertado
$vuelo_id = $conexion->insert_id;

// Insertar los servicios relacionados
foreach ($servicios as $servicio) {
    $servicio_id = $servicio['servicio_id'];
    $constancias = $servicio['constancias'];
    $observaciones = $servicio['observaciones'];

    // Obtener valor_unitario
    $result = $conexion->query("SELECT valor_unitario FROM servicios WHERE id = $servicio_id");
    $valor_unitario = 0;
    if ($row = $result->fetch_assoc()) {
        $valor_unitario = $row['valor_unitario'];
    }

    $total = $valor_unitario * $constancias;

    // Insertar en vuelos_servicios
    $stmt_vs = $conexion->prepare("INSERT INTO vuelos_servicios (vuelo_id, servicio_id, constancias, total, observaciones) VALUES (?, ?, ?, ?, ?)");
    $stmt_vs->bind_param("iiids", $vuelo_id, $servicio_id, $constancias, $total, $observaciones);
    $stmt_vs->execute();
}

echo json_encode(['error' => false, 'message' => 'Vuelo y servicios registrados correctamente.']);
