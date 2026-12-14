<?php
try {
    $pdo = new PDO("mysql:host=127.0.0.1;port=3306;dbname=comercial_datos", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "=== DATABASE TABLES DIAGNOSTIC ===<br>";
    
    // Check routes count
    $stmt = $pdo->query("SELECT COUNT(*) FROM routes");
    $routesCount = $stmt->fetchColumn();
    echo "routes table count: " . $routesCount . "<br>";
    
    // Check rutas count
    $stmt = $pdo->query("SELECT COUNT(*) FROM rutas");
    $rutasCount = $stmt->fetchColumn();
    echo "rutas table count: " . $rutasCount . "<br>";
    
    // Check flights count
    $stmt = $pdo->query("SELECT COUNT(*) FROM flights");
    $flightsCount = $stmt->fetchColumn();
    echo "flights table count: " . $flightsCount . "<br>";
    
    // Check vuelos count
    $stmt = $pdo->query("SELECT COUNT(*) FROM vuelos");
    $vuelosCount = $stmt->fetchColumn();
    echo "vuelos table count: " . $vuelosCount . "<br>";
    
    // Route samples
    echo "<br>=== ROUTES SAMPLES ===<br>";
    $stmt = $pdo->query("SELECT * FROM routes LIMIT 5");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo "ID: {$row['id']}, Origin: " . ($row['origin'] ?? 'NULL') . ", Destination: " . ($row['destination'] ?? 'NULL') . "<br>";
    }
    
    // Ruta samples
    echo "<br>=== RUTAS SAMPLES ===<br>";
    $stmt = $pdo->query("SELECT * FROM rutas LIMIT 5");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo "ID: {$row['id']}, Origen: " . ($row['origen'] ?? 'NULL') . ", Destino: " . ($row['destino'] ?? 'NULL') . "<br>";
    }
    
    // Check one flight
    echo "<br>=== FLIGHT SAMPLE ===<br>";
    $stmt = $pdo->query("SELECT * FROM flights LIMIT 1");
    if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo "Flight ID: {$row['id']}, Route ID: " . ($row['route_id'] ?? 'NULL') . ", Vuelo: " . ($row['flight_number'] ?? 'NULL') . ", Fecha: " . ($row['operation_date'] ?? 'NULL') . "<br>";
    }
    
    // Check one vuelo
    echo "<br>=== VUELO SAMPLE ===<br>";
    $stmt = $pdo->query("SELECT * FROM vuelos LIMIT 1");
    if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo "Vuelo ID: {$row['id']}, Ruta ID: " . ($row['ruta_id'] ?? 'NULL') . ", Vuelo: " . ($row['numero_vuelo'] ?? 'NULL') . ", Fecha: " . ($row['fecha_operacion'] ?? 'NULL') . "<br>";
    }
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage();
}
