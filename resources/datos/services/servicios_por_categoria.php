<?php
include '../conexion.php';
header('Content-Type: application/json');

$sql = "SELECT cs.nombre AS categoria, s.id AS servicio_id, s.nombre AS servicio, s.valor_unitario
        FROM servicios s
        JOIN categorias_servicio cs ON s.categoria_id = cs.id
        ORDER BY cs.nombre, s.nombre";

$stmt = $pdo->prepare($sql);
$stmt->execute();
$datos = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Agrupar por categoría
$categorizado = [];
foreach ($datos as $fila) {
    $categoria = $fila['categoria'];
    unset($fila['categoria']);
    $categorizado[$categoria][] = $fila;
}

echo json_encode($categorizado);
