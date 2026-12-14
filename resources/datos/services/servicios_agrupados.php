<?php
header("Access-Control-Allow-Origin: *");
header('Content-Type: application/json');
include '../conexion.php';

$sql = "SELECT s.id, s.nombre, s.valor_unitario, c.nombre AS categoria
        FROM servicios s
        JOIN categorias_servicio c ON s.categoria_id = c.id
        ORDER BY c.id, s.nombre";
$result = $conexion->query($sql);

$agrupado = [];

while ($row = $result->fetch_assoc()) {
    $categoria = $row['categoria'];
    if (!isset($agrupado[$categoria])) {
        $agrupado[$categoria] = [];
    }
    $agrupado[$categoria][] = $row;
}

echo json_encode($agrupado);
