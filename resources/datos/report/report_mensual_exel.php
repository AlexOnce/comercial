<?php
header("Access-Control-Allow-Origin: *"); // Ajusta el dominio en producción
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
header("Access-Control-Max-Age: 3600");
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

include '../conexion.php';

$mysqli = new mysqli($host, $usuario, $clave, $base_de_datos
);
if ($mysqli->connect_error) {
    http_response_code(500);
    echo json_encode(['error' => 'Error de conexión a la base de datos']);
    exit;
}

// Parámetros
$regional_id = isset($_GET['regional_id']) ? intval($_GET['regional_id']) : 0;
$desde = $_GET['desde'] ?? '';
$hasta = $_GET['hasta'] ?? '';

// Validación básica
if (!$regional_id || !$desde || !$hasta) {
    http_response_code(400);
    echo json_encode(['error' => 'Parámetros inválidos']);
    exit;
}

// Obtener lista de servicios fijos
$servicios = [];
$sql_servicios = "
    SELECT s.id, s.nombre, s.valor_unitario, c.nombre AS categoria
    FROM servicios s
    JOIN categorias_servicio c ON s.categoria_id = c.id
    ORDER BY c.nombre, s.nombre
";
$res_servicios = $mysqli->query($sql_servicios);
while ($row = $res_servicios->fetch_assoc()) {
    $servicios[$row['id']] = [
        'nombre' => $row['nombre'],
        'valor_unitario' => floatval($row['valor_unitario']),
        'categoria' => $row['categoria']
    ];
}

// Obtener vuelos (constancias)
$sql_vuelos = "
    SELECT id, numero_vuelo, numero_constancia, fecha
    FROM vuelos
    WHERE regional_id = ? AND fecha BETWEEN ? AND ?
    ORDER BY fecha
";
$stmt = $mysqli->prepare($sql_vuelos);
$stmt->bind_param("iss", $regional_id, $desde, $hasta);
$stmt->execute();
$res_vuelos = $stmt->get_result();

$data = [];

while ($vuelo = $res_vuelos->fetch_assoc()) {
    $vuelo_id = $vuelo['id'];

    // Obtener servicios para este vuelo
    $sql_detalles = "
        SELECT 
            vs.servicio_id,
            vs.constancias,
            vs.total,
            vs.observaciones
        FROM vuelos_servicios vs
        WHERE vs.vuelo_id = ?
    ";
    $stmt_detalle = $mysqli->prepare($sql_detalles);
    $stmt_detalle->bind_param("i", $vuelo_id);
    $stmt_detalle->execute();
    $res_detalle = $stmt_detalle->get_result();

    $servicios_por_vuelo = [];
    while ($s = $res_detalle->fetch_assoc()) {
        $servicio_id = $s['servicio_id'];
        $servicios_por_vuelo[$servicio_id] = [
            'constancias' => intval($s['constancias']),
            'total' => floatval($s['total']),
            'observaciones' => $s['observaciones']
        ];
    }

    $data[] = [
        'fecha' => $vuelo['fecha'],
        'numero_vuelo' => $vuelo['numero_vuelo'],
        'numero_constancia' => $vuelo['numero_constancia'],
        'servicios' => $servicios_por_vuelo
    ];
}

// Respuesta
echo json_encode([
    'servicios_fijos' => $servicios,
    'vuelos' => $data
]);