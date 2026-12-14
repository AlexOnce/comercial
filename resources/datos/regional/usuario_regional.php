<?php
// Configuración de cabeceras CORS
header("Access-Control-Allow-Origin: *"); // Ajusta el dominio en producción
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
header("Access-Control-Max-Age: 3600");

// Responder OPTIONS para preflight CORS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Incluir librerías JWT
require_once '../lib/php-jwt/src/JWT.php';
require_once '../lib/php-jwt/src/Key.php';
require_once '../lib/php-jwt/src/JWTExceptionWithPayloadInterface.php';
require_once '../lib/php-jwt/src/BeforeValidException.php';
require_once '../lib/php-jwt/src/ExpiredException.php';
require_once '../lib/php-jwt/src/SignatureInvalidException.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

// Incluir conexión a la base de datos
include '../conexion.php';

$secret_key = "mySuperSecretKeyThatIsHardToGuess!@#$%^&*()1234567890";

// Función para obtener el header Authorization de forma robusta
function getAuthorizationHeader(){
    if (function_exists('apache_request_headers')) {
        $headers = apache_request_headers();
        foreach ($headers as $header => $value) {
            if (strtolower($header) === 'authorization') {
                return trim($value);
            }
        }
    }

    if (isset($_SERVER['HTTP_AUTHORIZATION'])) {
        return trim($_SERVER['HTTP_AUTHORIZATION']);
    }

    if (isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
        return trim($_SERVER['REDIRECT_HTTP_AUTHORIZATION']);
    }

    return null;
}

$authHeader = getAuthorizationHeader();

if (!$authHeader || !preg_match('/Bearer\s(\S+)/', $authHeader, $matches)) {
    http_response_code(401);
    echo json_encode(["message" => "Token de autenticación."]);
    exit;
}

$jwt = $matches[1];

try {
    $decoded_token = JWT::decode($jwt, new Key($secret_key, 'HS256'));

    $rol = $decoded_token->data->rol ?? null;
    $regional_id = $decoded_token->data->regional_id ?? null;

    if (!$rol) {
        throw new Exception("Rol de usuario no especificado en token.");
    }

    if ($rol === 'admin') {
        $query = "SELECT id, nombre FROM regionales";
    } else {
        if (!$regional_id) {
            throw new Exception("Regional ID no especificado para usuario no admin.");
        }
        $regional_id = intval($regional_id);
        $query = "SELECT id, nombre FROM regionales WHERE id = $regional_id";
    }

    $result = mysqli_query($conexion, $query);

    if (!$result) {
        throw new Exception("Error en consulta a base de datos: " . mysqli_error($conexion));
    }

    $data = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $data[] = $row;
    }

    header('Content-Type: application/json');
    echo json_encode($data);

} catch (Exception $e) {
    http_response_code(401);
    echo json_encode([
        "message" => "Acceso no autorizado: Token inválido o expirado.",
        "error_details" => $e->getMessage()
    ]);
    exit;
}
?>
