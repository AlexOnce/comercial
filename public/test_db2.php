<?php
try {
    $pdo = new PDO("mysql:host=127.0.0.1;port=3306;dbname=comercial_datos", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "=== TABLES ===<br>";
    $stmt = $pdo->query("SHOW TABLES");
    while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
        echo $row[0] . "<br>";
    }
    
    echo "<br>=== flight_service STRUCTURE ===<br>";
    try {
        $stmt = $pdo->query("DESCRIBE flight_service");
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            echo "Field: {$row['Field']}, Type: {$row['Type']}, Null: {$row['Null']}, Key: {$row['Key']}<br>";
        }
    } catch(Exception $e) {
        echo "Error describe: " . $e->getMessage() . "<br>";
    }
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage();
}
