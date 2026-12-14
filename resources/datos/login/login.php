<?php
// --- Cabeceras CORS seguras ---
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
header("Access-Control-Max-Age: 3600");

// --- Manejo de solicitud preflight ---
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit(); // No ejecutar nada más
}

require '../conexion.php';

// Incluir librerías JWT
require_once '../lib/php-jwt/src/JWT.php';
require_once '../lib/php-jwt/src/Key.php';
require_once '../lib/php-jwt/src/JWTExceptionWithPayloadInterface.php';
require_once '../lib/php-jwt/src/BeforeValidException.php';
require_once '../lib/php-jwt/src/ExpiredException.php';
require_once '../lib/php-jwt/src/SignatureInvalidException.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

$secret_key = "mySuperSecretKeyThatIsHardToGuess!@#$%^&*()1234567890"; // Cambia a algo más fuerte en producción
$issuedAt = time();
$expirationTime = $issuedAt + 3600; // 1 hora

// Leer datos del cuerpo de la solicitud
$input = file_get_contents("php://input");
$datos = json_decode($input, true);

// Validar existencia de los campos
if (!isset($datos['correo']) || !isset($datos['password'])) {
    http_response_code(400);
    echo json_encode(["success" => false, "message" => "Faltan campos requeridos."]);
    exit;
}

$correo = $datos['correo'];
$password = $datos['password'];

$sql = "SELECT * FROM usuarios WHERE correo = ?";
$stmt = $conexion->prepare($sql);
$stmt->bind_param("s", $correo);
$stmt->execute();
$resultado = $stmt->get_result();

if ($usuario = $resultado->fetch_assoc()) {
    if (password_verify($password, $usuario['password'])) {
        // --- INICIO: Agregar actualización de ultima_conexion aquí ---
        $update_sql = "UPDATE usuarios SET ultima_conexion = NOW() WHERE id = ?";
        $update_stmt = $conexion->prepare($update_sql);
        $update_stmt->bind_param("i", $usuario['id']);
        $update_stmt->execute();
        // --- FIN: Agregar actualización de ultima_conexion ---

        unset($usuario['password']); // Eliminar la contraseña del objeto antes de enviar

        // Crear payload JWT
        $payload = [
            "iat" => $issuedAt,
            "exp" => $expirationTime,
            "data" => [
                "id" => $usuario["id"],
                "correo" => $usuario["correo"],
                "rol" => $usuario["rol"],
                "regional_id" => $usuario["regional_id"]
            ]
        ];

        $jwt = JWT::encode($payload, $secret_key, 'HS256');

        echo json_encode([
            "success" => true,
            "token" => $jwt,
            "usuario" => $usuario,
            "exp" => $expirationTime
        ]);
    } else {
        echo json_encode(["success" => false, "message" => "Contraseña incorrecta"]);
    }
} else {
    echo json_encode(["success" => false, "message" => "Usuario no encontrado"]);
}
?>