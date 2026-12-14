<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
header('Content-Type: application/json');
require_once '../conexion.php';

$sql = "SELECT 
            s.id, 
            s.nombre, 
            c.nombre AS categoria,
            COALESCE(SUM(vs.constancias), 0) AS constancias
        FROM servicios s
        LEFT JOIN categorias_servicio c ON s.categoria_id = c.id
        LEFT JOIN vuelos_servicios vs ON vs.servicio_id = s.id
        GROUP BY s.id, s.nombre, c.nombre";

$result = $conexion->query($sql);

$servicios = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $servicios[] = [
            'id' => $row['id'],
            'nombre' => $row['nombre'],
            'categoria' => $row['categoria'],
            'constancias' => $row['constancias']
        ];
    }
    echo json_encode($servicios);
} else {
    echo json_encode(['error' => 'No se pudieron obtener los servicios']);
}
$conexion->close();
