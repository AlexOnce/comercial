<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
header('Content-Type: application/json');
require_once '../conexion.php';

$regional_id = isset($_GET['regional_id']) ? intval($_GET['regional_id']) : 0;
$desde = isset($_GET['desde']) ? $_GET['desde'] : '';
$hasta = isset($_GET['hasta']) ? $_GET['hasta'] : '';

if (!$regional_id || !$desde || !$hasta) {
    echo json_encode([]);
    exit;
}

// 1. Traer todos los vuelos de la regional y rango de fechas
$sqlVuelos = "SELECT v.id, v.numero_constancia, v.numero_vuelo, v.fecha, r.nombre as regional
              FROM vuelos v
              JOIN regionales r ON v.regional_id = r.id
              WHERE v.regional_id = $regional_id
                AND v.fecha BETWEEN '$desde' AND '$hasta'
              ORDER BY v.fecha ASC, v.numero_vuelo ASC";
$resVuelos = $conexion->query($sqlVuelos);

$vuelos = [];
if ($resVuelos) {
    while ($vuelo = $resVuelos->fetch_assoc()) {
        $vuelo_id = $vuelo['id'];

        // 2. Traer los servicios de cada vuelo
        $sqlServicios = "SELECT 
                            c.nombre AS categoria,
                            s.nombre AS servicio,
                            s.valor_unitario,
                            vs.constancias,
                            vs.total,
                            vs.observaciones
                        FROM vuelos_servicios vs
                        JOIN servicios s ON vs.servicio_id = s.id
                        JOIN categorias_servicio c ON s.categoria_id = c.id
                        WHERE vs.vuelo_id = $vuelo_id
                        ORDER BY c.id, s.nombre";
        $resServicios = $conexion->query($sqlServicios);

        $servicios = [];
        if ($resServicios) {
            while ($serv = $resServicios->fetch_assoc()) {
                $servicios[] = [
                    'categoria' => $serv['categoria'],
                    'servicio' => $serv['servicio'],
                    'valor_unitario' => $serv['valor_unitario'],
                    'constancias' => $serv['constancias'],
                    'total' => $serv['total'],
                    'observaciones' => $serv['observaciones']
                ];
            }
        }

        $vuelos[] = [
            'numero_constancia' => $vuelo['numero_constancia'],
            'numero_vuelo' => $vuelo['numero_vuelo'],
            'fecha' => $vuelo['fecha'],
            'regional' => $vuelo['regional'],
            'servicios' => $servicios
        ];
    }
}

echo json_encode($vuelos);
$conexion->close();
?>