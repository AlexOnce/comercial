<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS"); 
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With"); 
include '../conexion.php';

$numero_constancia = $_GET['constancia'];

$sqlVuelo = "SELECT id, numero_vuelo, fecha, regional_id FROM vuelos WHERE numero_constancia = ?";
$stmtVuelo = $conexion->prepare($sqlVuelo);
$stmtVuelo->bind_param("s", $numero_constancia);
$stmtVuelo->execute();
$resultVuelo = $stmtVuelo->get_result();

if ($resultVuelo->num_rows > 0) {
    $vuelo = $resultVuelo->fetch_assoc();
    $vuelo_id = $vuelo['id'];

    // Obtener servicios con categoría
    $sqlServicios = "
        SELECT 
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
    ";
    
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

        // Agrega el servicio a la categoría correspondiente
        $serviciosAgrupados[$categoria][] = [
            "servicio" => $fila['servicio'],
            "constancias" => $fila['constancias'],
            "total" => $fila['total'],
            "observaciones" => $fila['observaciones'],
            "valor_unitario" => $fila['valor_unitario']
        ];
    }

    // Armar respuesta
    $response = [
        "vuelo" => $vuelo,
        "servicios" => $serviciosAgrupados
    ];

    header('Content-Type: application/json');
    echo json_encode($response, JSON_PRETTY_PRINT);

} else {
    echo json_encode(["error" => "No se encontró el vuelo con la constancia: $numero_constancia"]);
}

$conexion->close();
?>
