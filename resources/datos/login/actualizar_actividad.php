<?php
// --- Cabeceras CORS seguras ---
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS"); // Cambiado a solo POST/OPTIONS
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
header("Access-Control-Max-Age: 3600");
header('Content-Type: application/json');

// --- Manejo de solicitud preflight ---
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require '../conexion.php'; // <--- AJUSTA ESTA RUTA A TU ARCHIVO DE CONEXIÓN
// Incluir librerías JWT
require_once '../lib/php-jwt/src/JWT.php';
require_once '../lib/php-jwt/src/Key.php';
require_once '../lib/php-jwt/src/JWTExceptionWithPayloadInterface.php';
require_once '../lib/php-jwt/src/BeforeValidException.php';
require_once '../lib/php-jwt/src/ExpiredException.php';
require_once '../lib/php-jwt/src/SignatureInvalidException.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

$secret_key = "mySuperSecretKeyThatIsHardToGuess!@#$%^&*()1234567890"; // DEBE SER LA MISMA QUE EN login.php

$userId = null;

// --- INICIO: Validación JWT para obtener el ID de usuario ---
$headers = getallheaders();
$jwt = $headers['Authorization'] ?? '';

if (empty($jwt) || !str_starts_with($jwt, 'Bearer ')) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Token de autorización faltante o inválido.']);
    exit();
}

$jwt = substr($jwt, 7); // Eliminar 'Bearer '

try {
    $decoded = JWT::decode($jwt, new Key($secret_key, 'HS256'));
    $userId = $decoded->data->id; // Obtener el ID del usuario del payload del JWT

    // Puedes añadir más validaciones aquí si lo necesitas (ej. verificar que el usuario existe en DB)

} catch (Exception $e) {
    http_response_code(401); // No autorizado
    echo json_encode(['success' => false, 'message' => 'Token inválido o expirado: ' . $e->getMessage()]);
    exit();
}
// --- FIN: Validación JWT ---

if (!$userId) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'No se pudo identificar al usuario.']);
    exit();
}

// Ahora que tenemos un userId válido y autenticado, actualizamos su última conexión
$pdo = $conexion; // Asume que $conexion es tu objeto PDO/MySQLi de conexión a la BD

try {
    $update_sql = "UPDATE usuarios SET ultima_conexion = NOW() WHERE id = ?";
    $update_stmt = $pdo->prepare($update_sql);
    $update_stmt->bind_param("i", $userId);
    $update_stmt->execute();

    http_response_code(200);
    echo json_encode(['success' => true, 'message' => 'Última conexión actualizada.']);

} catch (Exception $e) {
    http_response_code(500); // Error interno del servidor
    error_log("Error de BD al actualizar última conexión por latido: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error interno del servidor al actualizar actividad.']);
}
?>