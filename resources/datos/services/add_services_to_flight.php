<?php
include '../conexion.php'; 


$sql = "SELECT cs.nombre AS categoria, s.id AS servicio_id, s.nombre AS servicio
        FROM servicios s
        JOIN categorias_servicio cs ON s.categoria_id = cs.id
        ORDER BY cs.id, s.nombre";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$servicios = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Obtener los vuelos registrados
$sql_vuelos = "SELECT * FROM vuelos";
$stmt_vuelos = $pdo->prepare($sql_vuelos);
$stmt_vuelos->execute();
$vuelos = $stmt_vuelos->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $vuelo_id = $_POST['vuelo_id'];

    // Registrar cada servicio utilizado en el vuelo
    foreach ($_POST['servicios'] as $servicio_id => $data) {
        $constancias = $data['constancias'];
        $observaciones = $data['observaciones'];

        $sql = "INSERT INTO vuelos_servicios (vuelo_id, servicio_id, constancias, total, observaciones)
                VALUES (:vuelo_id, :servicio_id, :constancias, :total, :observaciones)";
        
        // Obtener el valor unitario del servicio
        $stmt_service = $pdo->prepare("SELECT valor_unitario FROM servicios WHERE id = :servicio_id");
        $stmt_service->execute([':servicio_id' => $servicio_id]);
        $service = $stmt_service->fetch(PDO::FETCH_ASSOC);
        $total = $service['valor_unitario'] * $constancias;

        // Insertar el servicio en la tabla vuelos_servicios
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':vuelo_id' => $vuelo_id,
            ':servicio_id' => $servicio_id,
            ':constancias' => $constancias,
            ':total' => $total,
            ':observaciones' => $observaciones
        ]);
    }

    echo "Servicios registrados exitosamente para el vuelo.";
}
?>

<form method="POST">
    <label for="vuelo_id">Seleccionar vuelo:</label>
    <select name="vuelo_id" required>
        <?php foreach ($vuelos as $vuelo): ?>
            <option value="<?= $vuelo['id'] ?>"><?= $vuelo['numero_vuelo'] ?> - <?= $vuelo['fecha'] ?></option>
        <?php endforeach; ?>
    </select>

    <h2>Servicios por categoría</h2>
    <?php foreach ($servicios as $servicio): ?>
        <div>
            <h3><?= $servicio['categoria'] ?></h3>
            <label for="servicio_<?= $servicio['servicio_id'] ?>">
                <?= $servicio['servicio'] ?>
                <input type="number" name="servicios[<?= $servicio['servicio_id'] ?>][constancias]" placeholder="Número de constancias">
                <input type="text" name="servicios[<?= $servicio['servicio_id'] ?>][observaciones]" placeholder="Observaciones">
            </label>
        </div>
    <?php endforeach; ?>

    <button type="submit">Registrar servicios para el vuelo</button>
</form>
