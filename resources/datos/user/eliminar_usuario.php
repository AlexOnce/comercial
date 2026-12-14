<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");

include('../conexion.php');

// Decodificar los datos JSON enviados en el body
$data = json_decode(file_get_contents('php://input'), true);

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (!isset($data['id'])) {
        echo json_encode(["message" => "Error: Falta el ID del usuario."]);
        exit();
    }
    $id = intval($data['id']);

    $sql = "DELETE FROM usuarios WHERE id='$id'";

    if ($conexion->query($sql) === TRUE) {
        echo json_encode(["message" => "Usuario eliminado exitosamente."]);
    } else {
        echo json_encode(["message" => "Error al eliminar el usuario: " . $conexion->error]);
    }
}

$conexion->close();
?>
