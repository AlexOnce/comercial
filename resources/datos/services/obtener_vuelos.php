<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS"); 
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With"); 

include '../conexion.php';
header('Content-Type: application/json');

$sql = "SELECT v.id, v.numero_vuelo, v.fecha, v.numero_constancia, r.nombre AS regional
        FROM vuelos v
        JOIN regionales r ON v.regional_id = r.id
        ORDER BY v.fecha DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute();
$vuelos = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode($vuelos);
