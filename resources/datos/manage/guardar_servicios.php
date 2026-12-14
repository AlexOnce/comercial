<?php
header("Access-Control-Allow-Origin: *"); // Ajusta el dominio en producción
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
header("Access-Control-Max-Age: 3600");
require_once '../conexion.php';

header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);

if (!is_array($data)) {
    echo json_encode(['success' => false, 'message' => 'Datos inválidos']);
    exit;
}

foreach ($data as $item) {
    $servicio_id = intval($item['servicio_id']);
    $valor_unitario = floatval($item['valor_unitario']);

    $stmt = $conexion->prepare("UPDATE servicios SET valor_unitario = ? WHERE id = ?");
    $stmt->bind_param("di", $valor_unitario, $servicio_id);
    $stmt->execute();
    $stmt->close();
}

echo json_encode(['success' => true]);
?>
