<?php

use Illuminate\Support\Facades\DB;

require 'bootstrap/app.php';

// Habilitar query logging
DB::enableQueryLog();

// Cargar todas las tarifas como lo hace el Resource
$tarifas = \App\Models\Tarifa::with('ruta', 'claseTarifaria', 'tipoPasajero')->get();

// Mostrar las queries ejecutadas
$queries = DB::getQueryLog();
echo "=== QUERIES EJECUTADAS ===\n\n";
foreach ($queries as $query) {
    echo $query['query'] . "\n";
    if (!empty($query['bindings'])) {
        echo "Bindings: " . json_encode($query['bindings']) . "\n";
    }
    echo "\n";
}

// Mostrar el resultado
echo "\n=== TARIFAS CARGADAS ===\n";
echo "Total: " . $tarifas->count() . "\n\n";

foreach ($tarifas as $t) {
    echo "ID: {$t->id}\n";
    echo "  Ruta: {$t->ruta->origen} → {$t->ruta->destino}\n";
    echo "  Clase: {$t->claseTarifaria->letra}\n";
    echo "  Pasajero: {$t->tipoPasajero->codigo}\n";
    echo "  Precio: {$t->precio_boleto}\n\n";
}

// Verificar si hay duplicados exactamente
$grouped = $tarifas->groupBy(function($item) {
    return $item->ruta_id . '-' . $item->clase_tarifaria_id . '-' . $item->tipo_pasajero_id;
});

echo "=== ANÁLISIS DE DUPLICADOS ===\n";
foreach ($grouped as $key => $items) {
    if ($items->count() > 1) {
        echo "DUPLICADO ENCONTRADO: $key\n";
        echo "  Cantidad: " . $items->count() . "\n";
        foreach ($items as $item) {
            echo "    - ID {$item->id}: Precio {$item->precio_boleto}\n";
        }
    }
}

?>
