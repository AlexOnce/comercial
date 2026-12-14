<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
include '../conexion.php';

$numero_constancia = isset($_GET['constancia']) ? $_GET['constancia'] : '';
$fecha = isset($_GET['fecha']) ? $_GET['fecha'] : '';
$regional = isset($_GET['regional']) ? $_GET['regional'] : '';
$numero_vuelo = isset($_GET['vuelo']) ? $_GET['vuelo'] : ''; 
$condiciones = [];
$tipos = '';
$parametros = [];

if (!empty($numero_constancia)) {
    $condiciones[] = "numero_constancia = ?";
    $tipos .= "s";
    $parametros[] = $numero_constancia;
}

if (!empty($fecha)) {
    $condiciones[] = "fecha = ?";
    $tipos .= "s";
    $parametros[] = $fecha;
}

if (!empty($regional)) {
    $condiciones[] = "regional_id = ?";
    $tipos .= "s";
    $parametros[] = $regional;
}

if (!empty($numero_vuelo)) { 
    $condiciones[] = "numero_vuelo = ?";
    $tipos .= "s";
    $parametros[] = $numero_vuelo;
}

$condicionSQL = count($condiciones) ? "WHERE " . implode(" AND ", $condiciones) : "";

$sqlVuelo = "SELECT id, numero_constancia, numero_vuelo, fecha, regional_id FROM vuelos $condicionSQL";
$stmtVuelo = $conexion->prepare($sqlVuelo);
if ($tipos && count($parametros)) {
    $stmtVuelo->bind_param($tipos, ...$parametros);
}
$stmtVuelo->execute();
$resultVuelo = $stmtVuelo->get_result();

if ($resultVuelo->num_rows > 0) {
    $vuelo = $resultVuelo->fetch_assoc();
    $vuelo_id = $vuelo['id'];

    $sqlServicios = "
    SELECT 
        s.id,  -- Se agrega para tener el id disponible (opcional)
        s.nombre AS servicio,
        cs.nombre AS categoria,
        vs.constancias,
        vs.total,
        vs.observaciones,
        s.valor_unitario
    FROM vuelos_servicios vs
    JOIN servicios s ON vs.servicio_id = s.id
    JOIN categorias_servicio cs ON s.categoria_id = cs.id
    WHERE vs.vuelo_id = ?
    ORDER BY s.id ASC";
    $stmtServicios = $conexion->prepare($sqlServicios);
    $stmtServicios->bind_param("i", $vuelo_id);
    $stmtServicios->execute();
    $resultServicios = $stmtServicios->get_result();

    $serviciosAgrupados = [];

    while ($fila = $resultServicios->fetch_assoc()) {
        $categoria = $fila['categoria'];

        if (!isset($serviciosAgrupados[$categoria])) {
            $serviciosAgrupados[$categoria] = [];
        }

        $serviciosAgrupados[$categoria][] = [
            "servicio" => $fila['servicio'],
            "constancias" => $fila['constancias'],
            "total" => $fila['total'],
            "observaciones" => $fila['observaciones'],
            "valor_unitario" => $fila['valor_unitario']
        ];
    }

    $response = [
        "vuelo" => $vuelo,
        "servicios" => $serviciosAgrupados
    ];

    header('Content-Type: application/json');
    echo json_encode($response, JSON_PRETTY_PRINT);
} else {
    echo json_encode(["error" => "No se encontró el vuelo con los criterios ingresados."]);
}

$conexion->close();
