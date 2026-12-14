<?php
include '../conexion.php';

$sql = "SELECT * FROM regionales";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$regionales = $stmt->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $numero_vuelo = $_POST['numero_vuelo'];
    $fecha = $_POST['fecha'];
    $numero_constancia = $_POST['numero_constancia'];
    $regional_id = $_POST['regional_id'];

    // Preparar la consulta SQL para registrar el vuelo
    $sql = "INSERT INTO vuelos (numero_vuelo, fecha, numero_constancia, regional_id) 
            VALUES (:numero_vuelo, :fecha, :numero_constancia, :regional_id)";
    $stmt = $pdo->prepare($sql);
    
    if ($stmt->execute([':numero_vuelo' => $numero_vuelo, ':fecha' => $fecha, 
                         ':numero_constancia' => $numero_constancia, ':regional_id' => $regional_id])) {
        echo "Vuelo registrado exitosamente.";
    } else {
        echo "Error al registrar el vuelo.";
    }
}
?>

<form method="POST">
    <label for="numero_vuelo">Número de vuelo:</label>
    <input type="text" id="numero_vuelo" name="numero_vuelo" required>
    
    <label for="fecha">Fecha del vuelo:</label>
    <input type="date" id="fecha" name="fecha" required>
    
    <label for="numero_constancia">Número de constancia:</label>
    <input type="text" id="numero_constancia" name="numero_constancia" required>
    
    <label for="regional_id">Región:</label>
    <select name="regional_id" required>
        <?php foreach ($regionales as $region): ?>
            <option value="<?= $region['id'] ?>"><?= $region['nombre'] ?></option>
        <?php endforeach; ?>
    </select>

    <button type="submit">Registrar vuelo</button>
</form>
