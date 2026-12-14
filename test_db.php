<?php
try {
    $pdo = new PDO("mysql:host=127.0.0.1;port=3306;dbname=comercial_datos", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $out = "=== DATABASE TABLES DIAGNOSTIC ===\n";
    
    // Check routes count
    $stmt = $pdo->query("SELECT COUNT(*) FROM routes");
    $routesCount = $stmt->fetchColumn();
    $out .= "routes table count: " . $routesCount . "\n";
    
    // Check rutas count
    $stmt = $pdo->query("SELECT COUNT(*) FROM rutas");
    $rutasCount = $stmt->fetchColumn();
    $out .= "rutas table count: " . $rutasCount . "\n";
    
    // Check flights count
    $stmt = $pdo->query("SELECT COUNT(*) FROM flights");
    $flightsCount = $stmt->fetchColumn();
    $out .= "flights table count: " . $flightsCount . "\n";
    
    // Check vuelos count
    $stmt = $pdo->query("SELECT COUNT(*) FROM vuelos");
    $vuelosCount = $stmt->fetchColumn();
    $out .= "vuelos table count: " . $vuelosCount . "\n";
    
    // Route samples
    $out .= "\n=== ROUTES SAMPLES ===\n";
    $stmt = $pdo->query("SELECT * FROM routes LIMIT 3");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $out .= "ID: {$row['id']}, Origin: " . ($row['origin'] ?? 'NULL') . ", Destination: " . ($row['destination'] ?? 'NULL') . "\n";
    }
    
    // Ruta samples
    $out .= "\n=== RUTAS SAMPLES ===\n";
    $stmt = $pdo->query("SELECT * FROM rutas LIMIT 3");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $out .= "ID: {$row['id']}, Origen: " . ($row['origen'] ?? 'NULL') . ", Destino: " . ($row['destino'] ?? 'NULL') . "\n";
    }
    
    // Check one flight
    $out .= "\n=== FLIGHT SAMPLE ===\n";
    $stmt = $pdo->query("SELECT * FROM flights LIMIT 1");
    if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $out .= "Flight ID: {$row['id']}, Route ID: " . ($row['route_id'] ?? 'NULL') . ", Vuelo: " . ($row['flight_number'] ?? 'NULL') . ", Fecha: " . ($row['operation_date'] ?? 'NULL') . "\n";
    }
    
    // Check one vuelo
    $out .= "\n=== VUELO SAMPLE ===\n";
    $stmt = $pdo->query("SELECT * FROM vuelos LIMIT 1");
    if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $out .= "Vuelo ID: {$row['id']}, Ruta ID: " . ($row['ruta_id'] ?? 'NULL') . ", Vuelo: " . ($row['numero_vuelo'] ?? 'NULL') . ", Fecha: " . ($row['fecha_operacion'] ?? 'NULL') . "\n";
    }
    
    file_put_contents(__DIR__.'/output.txt', $out);
    echo "DONE PDO\n";
} catch (Exception $e) {
    file_put_contents(__DIR__.'/output.txt', "ERROR: " . $e->getMessage());
    echo "ERROR\n";
}
