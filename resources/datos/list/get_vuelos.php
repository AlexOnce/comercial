<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
header('Content-Type: application/json');
require_once '../conexion.php';

$page = isset($_GET['pagina']) ? (int) $_GET['pagina'] : 1;
$limit = isset($_GET['limite']) ? (int) $_GET['limite'] : 10;
$offset = ($page - 1) * $limit;

$condiciones = [];
$parametros = [];

if (!empty($_GET['constancia'])) {
    $condiciones[] = "numero_constancia LIKE ?";
    $parametros[] = '%' . $_GET['constancia'] . '%';
}
if (!empty($_GET['fecha'])) {
    $condiciones[] = "fecha = ?";
    $parametros[] = $_GET['fecha'];
}
if (!empty($_GET['regional'])) {
    $condiciones[] = "regional_id = ?";
    $parametros[] = $_GET['regional'];
}
if (!empty($_GET['vuelo'])) {
    $condiciones[] = "numero_vuelo LIKE ?";
    $parametros[] = '%' . $_GET['vuelo'] . '%';
}

$sqlBase = "FROM vuelos";
if ($condiciones) {
    $sqlBase .= " WHERE " . implode(" AND ", $condiciones);
}

// Consulta total
$sqlTotal = "SELECT COUNT(*) " . $sqlBase;
$stmtTotal = $conexion->prepare($sqlTotal);
if ($parametros) {
    $types = str_repeat("s", count($parametros));
    $stmtTotal->bind_param($types, ...$parametros);
}
$stmtTotal->execute();
$stmtTotal->bind_result($total);
$stmtTotal->fetch();
$stmtTotal->close();

// Consulta paginada
$sql = "SELECT * " . $sqlBase . " LIMIT ? OFFSET ?";
$stmt = $conexion->prepare($sql);

// Agrega los valores y los parámetros
$tipos = str_repeat("s", count($parametros)) . "ii"; // 's' para strings, 'i' para limit y offset
$valores = array_merge($parametros, [$limit, $offset]);

$stmt->bind_param($tipos, ...$valores);
$stmt->execute();
$resultado = $stmt->get_result();
$vuelos = $resultado->fetch_all(MYSQLI_ASSOC);
$stmt->close();

echo json_encode(['vuelos' => $vuelos, 'total' => $total]);

