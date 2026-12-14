<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
header("Access-Control-Max-Age: 3600");
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require '../conexion.php'; 

try {
    $sql = "SELECT 
                u.id, 
                u.nombre, 
                u.apellidos, 
                u.correo, 
                u.cedula, 
                u.rol, 
                u.regional_id,
                r.nombre AS regional,
                u.created_at, 
                u.updated_at,
                u.ultima_conexion
            FROM 
                usuarios u
            LEFT JOIN 
                regionales r ON u.regional_id = r.id
            ORDER BY 
                u.id DESC";

    $stmt = $conexion->prepare($sql);
    $stmt->execute();
    $resultado = $stmt->get_result();

    $usuarios = [];
    while ($row = $resultado->fetch_assoc()) {
        $usuarios[] = $row;
    }

    echo json_encode($usuarios);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["error" => "Error al consultar usuarios: " . $e->getMessage()]);
}
