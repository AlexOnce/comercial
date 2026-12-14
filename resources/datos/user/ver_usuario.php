<?php
include('conexion.php');
if (isset($_GET['id'])) {
    $id = $_GET['id'];

    $sql = "
        SELECT 
            u.nombre AS usuario_nombre, 
            u.apellidos, 
            u.cedula, 
            r.nombre AS regional, 
            u.created_at, 
            u.updated_at
        FROM usuarios u
        LEFT JOIN regionales r ON u.regional_id = r.id
        WHERE u.id = $id
    ";

    $result = $conexion->query($sql);
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        echo "Nombre: " . $row["usuario_nombre"] . " " . $row["apellidos"] . "<br>";
        echo "Cédula: " . $row["cedula"] . "<br>";
        echo "Región: " . $row["regional"] . "<br>";
        echo "Fecha de creación: " . $row["created_at"] . "<br>";
        echo "Fecha de actualización: " . $row["updated_at"] . "<br>";
    } else {
        echo "No se encontró el usuario.";
    }
} else {
    echo "ID de usuario no proporcionado.";
}
$conexion->close();
?>
