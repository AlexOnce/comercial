<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS"); 
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With"); 

include('../conexion.php');

// Decodificar los datos enviados en formato JSON
$data = json_decode(file_get_contents('php://input'), true);

// Si no se decodificó correctamente, usamos $_POST (opcional)
if (!$data) {
    $data = $_POST;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Verificar que se han recibido todas las claves necesarias
    if (
        !isset($data['nombre']) ||
        !isset($data['apellidos']) ||
        !isset($data['correo']) ||
        !isset($data['password']) ||
        !isset($data['cedula']) ||
        !isset($data['rol']) ||
        !isset($data['regional_id'])
    ) {
        echo "Error: Falta información en la solicitud.";
        exit();
    }

    $nombre      = $data['nombre'];
    $apellidos   = $data['apellidos'];
    $correo      = $data['correo'];
    $password    = password_hash($data['password'], PASSWORD_DEFAULT);
    $cedula      = $data['cedula'];
    $rol         = $data['rol'];
    $regional_id = intval($data['regional_id']);

    // Consulta preparada para evitar inyección SQL
    $sql = "INSERT INTO usuarios (nombre, apellidos, correo, password, cedula, rol, regional_id) 
            VALUES (?, ?, ?, ?, ?, ?, ?)";

    // Preparar la consulta
    $stmt = $conexion->prepare($sql);

    if ($stmt === false) {
        echo "Error al preparar la consulta: " . $conexion->error;
        exit();
    }

    // Vincular los parámetros a la consulta
    $stmt->bind_param("sssssss", $nombre, $apellidos, $correo, $password, $cedula, $rol, $regional_id);

    // Ejecutar la consulta
    if ($stmt->execute()) {
        echo "Usuario creado exitosamente.";
    } else {
        echo "Error al crear el usuario: " . $stmt->error;
    }

    // Cerrar la consulta preparada
    $stmt->close();
}

// Cerrar la conexión
$conexion->close();
?>
