<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS"); 
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With"); 

include '../conexion.php';
header('Content-Type: application/json');

$sql = "SELECT s.id, s.nombre, s.valor_unitario, cs.nombre AS categoria
        FROM servicios s
        JOIN categorias_servicio cs ON s.categoria_id = cs.id
        ORDER BY cs.id, s.nombre";

$stmt = $pdo->prepare($sql);
$stmt->execute();
$servicios = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode($servicios);
