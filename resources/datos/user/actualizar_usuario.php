<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS"); 
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");

include('../conexion.php');

// Decodificamos los datos JSON enviados en el body
$data = json_decode(file_get_contents('php://input'), true);

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Verificar que se recibieron todos los campos
    if (
        !isset($data['id']) ||
        !isset($data['nombre']) ||
        !isset($data['apellidos']) ||
        !isset($data['correo']) ||
        !isset($data['cedula']) ||
        !isset($data['rol']) ||
        !isset($data['regional_id'])
    ) {
        echo json_encode(["message" => "Error: Faltan datos en la solicitud."]);
        exit();
    }

    $id         = intval($data['id']);
    $nombre     = $data['nombre'];
    $apellidos  = $data['apellidos'];
    $correo     = $data['correo'];
    // La contraseña se actualiza solo si se envía
    $password   = isset($data['password']) && !empty($data['password']) 
                    ? password_hash($data['password'], PASSWORD_DEFAULT) 
                    : null;
    $cedula     = $data['cedula'];
    $rol        = $data['rol'];
    $regional_id= intval($data['regional_id']);

    // Si se desea actualizar la contraseña, la incluimos en la consulta
    if ($password) {
        $sql = "UPDATE usuarios 
                SET nombre='$nombre', apellidos='$apellidos', correo='$correo', password='$password', cedula='$cedula', rol='$rol', regional_id='$regional_id', updated_at=NOW() 
                WHERE id='$id'";
    } else {
        $sql = "UPDATE usuarios 
                SET nombre='$nombre', apellidos='$apellidos', correo='$correo', cedula='$cedula', rol='$rol', regional_id='$regional_id', updated_at=NOW() 
                WHERE id='$id'";
    }

    if ($conexion->query($sql) === TRUE) {
        echo json_encode(["message" => "Usuario actualizado exitosamente."]);
    } else {
        echo json_encode(["message" => "Error al actualizar el usuario: " . $conexion->error]);
    }
}

$conexion->close();
?>
