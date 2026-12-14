<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

include '../conexion.php';

$data = json_decode(file_get_contents('php://input'), true);

if (!$data) {
    http_response_code(400);
    echo json_encode(["mensaje" => "Datos inválidos"]);
    exit();
}

// Insertar vuelo
$vuelo = $data['vuelo'];
$servicios = $data['servicios']; // array con datos por servicio_id

$stmt = $conexion->prepare("INSERT INTO vuelos (numero_vuelo, fecha, numero_constancia, regional_id)
                            VALUES (?, ?, ?, ?)");
$stmt->bind_param("sssi", $vuelo['numero_vuelo'], $vuelo['fecha'], $vuelo['numero_constancia'], $vuelo['regional_id']);

if ($stmt->execute()) {
    $vuelo_id = $conexion->insert_id;
} else {
    http_response_code(500);
    echo json_encode(["mensaje" => "Error al registrar vuelo"]);
    exit();
}

// Insertar servicios relacionados
foreach ($servicios as $servicio) {
    $servicio_id = $servicio['servicio_id'];
    $constancias = $servicio['constancias'];
    $observaciones = $servicio['observaciones'];

    // Obtener el valor unitario del servicio
    $query = "SELECT valor_unitario FROM servicios WHERE id = ?";
    $stmt_valor = $conexion->prepare($query);
    $stmt_valor->bind_param("i", $servicio_id);
    $stmt_valor->execute();
    $stmt_valor->bind_result($valor_unitario);
    $stmt_valor->fetch();
    $stmt_valor->close();

    $total = $valor_unitario * $constancias;

    // Insertar en vuelos_servicios
    $stmt_insert = $conexion->prepare("INSERT INTO vuelos_servicios (vuelo_id, servicio_id, constancias, total, observaciones)
                                       VALUES (?, ?, ?, ?, ?)");
    $stmt_insert->bind_param("iiids", $vuelo_id, $servicio_id, $constancias, $total, $observaciones);
    $stmt_insert->execute();
}

echo json_encode(["mensaje" => "Vuelo y servicios registrados correctamente."]);
?>
