<?php
header('Content-Type: application/json');
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
include '../conexion.php';

if (!isset($_GET['id'])) {
    echo json_encode(['error' => 'ID de vuelo no proporcionado']);
    exit;
}

$id = intval($_GET['id']);

// Elimina los servicios asociados al vuelo
$stmt1 = $conexion->prepare("DELETE FROM vuelos_servicios WHERE vuelo_id = ?");
$stmt1->bind_param("i", $id);
$stmt1->execute();

// Elimina el vuelo
$stmt2 = $conexion->prepare("DELETE FROM vuelos WHERE id = ?");
$stmt2->bind_param("i", $id);
if ($stmt2->execute()) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['error' => 'No se pudo eliminar el vuelo']);
}
?>