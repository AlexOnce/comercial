<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
header('Content-Type: application/json');
require_once '../conexion.php';

$vuelo_id = isset($_GET['vuelo_id']) ? intval($_GET['vuelo_id']) : 0;

if (!$vuelo_id) {
    echo json_encode(['error' => 'ID de vuelo no proporcionado']);
    exit;
}

$vuelo = null;
$resVuelo = $conexion->query("SELECT * FROM vuelos WHERE id = $vuelo_id");
if ($resVuelo && $resVuelo->num_rows > 0) {
    $vuelo = $resVuelo->fetch_assoc();
}

$sql = "SELECT 
            vs.id, 
            s.nombre AS servicio, 
            s.valor_unitario, 
            vs.constancias, 
            vs.total, 
            vs.observaciones, 
            c.nombre AS categoria
        FROM vuelos_servicios vs
        JOIN servicios s ON vs.servicio_id = s.id
        JOIN categorias_servicio c ON s.categoria_id = c.id
        WHERE vs.vuelo_id = $vuelo_id";

$result = $conexion->query($sql);

$servicios = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $cat = $row['categoria'];
        if (!isset($servicios[$cat])) $servicios[$cat] = [];
        $servicios[$cat][] = [
            'id' => $row['id'], 
            'servicio' => $row['servicio'],
            'valor_unitario' => $row['valor_unitario'],
            'constancias' => $row['constancias'],
            'total' => $row['total'],
            'observaciones' => $row['observaciones']
        ];
    }
}

echo json_encode([
    'vuelo' => $vuelo,
    'servicios' => $servicios
]);
$conexion->close();
?>