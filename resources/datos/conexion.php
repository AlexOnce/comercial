<?php
$host = 'localhost'; 
$usuario = 'root';  
$clave = '';        
$base_de_datos = 'kqlurhnh_conciliacion';

$conexion = new mysqli($host, $usuario, $clave, $base_de_datos);

if ($conexion->connect_error) {
    die("Conexión fallida: " . $conexion->connect_error);
}
$conexion->set_charset("utf8");
?>
