<?php
header("Access-Control-Allow-Origin: *"); // Ajusta el dominio en producción
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
header("Access-Control-Max-Age: 3600");
require_once '../conexion.php'; // Asegúrate de que la ruta sea correcta

header('Content-Type: application/json');

$sql = "
    SELECT 
        cs.id AS categoria_id,
        cs.nombre AS categoria_nombre,
        s.id AS servicio_id,
        s.nombre AS servicio_nombre,
        s.valor_unitario
    FROM categorias_servicio cs
    INNER JOIN servicios s ON cs.id = s.categoria_id
    ORDER BY cs.nombre ASC, s.nombre ASC
";

$result = $conexion->query($sql);

if (!$result) {
    echo json_encode(['error' => 'Error en la consulta']);
    exit;
}

$categorias = [];

while ($row = $result->fetch_assoc()) {
    $categoria_id = $row['categoria_id'];
    
    if (!isset($categorias[$categoria_id])) {
        $categorias[$categoria_id] = [
            'categoria_id' => $categoria_id,
            'categoria_nombre' => $row['categoria_nombre'],
            'servicios' => []
        ];
    }

    $categorias[$categoria_id]['servicios'][] = [
        'servicio_id' => $row['servicio_id'],
        'servicio_nombre' => $row['servicio_nombre'],
        'valor_unitario' => $row['valor_unitario']
    ];
}

// Convertimos a array indexado
echo json_encode(array_values($categorias));
?>
