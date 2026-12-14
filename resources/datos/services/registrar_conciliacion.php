<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS"); 
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With"); 

include '../conexion.php';
header('Content-Type: application/json');

$data = json_decode(file_get_contents("php://input"), true);
$vuelo_id = $data['vuelo_id'];
$servicios = $data['servicios'];

foreach ($servicios as $item) {
    $servicio_id = $item['servicio_id'];
    $constancias = $item['constancias'];
    $observaciones = $item['observaciones'];

    $stmt_valor = $pdo->prepare("SELECT valor_unitario FROM servicios WHERE id = ?");
    $stmt_valor->execute([$servicio_id]);
    $valor_unitario = $stmt_valor->fetchColumn();
    $total = $valor_unitario * $constancias;

    $stmt_insert = $pdo->prepare("INSERT INTO vuelos_servicios (vuelo_id, servicio_id, constancias, total, observaciones)
                                  VALUES (?, ?, ?, ?, ?)");
    $stmt_insert->execute([$vuelo_id, $servicio_id, $constancias, $total, $observaciones]);
}

echo json_encode("Conciliación registrada correctamente.");
