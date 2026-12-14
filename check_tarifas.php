<?php

use Illuminate\Support\Facades\DB;

// Este script verifica los datos de tarifas
require 'bootstrap/app.php';

$app = app();

// Contar tarifas totales
$total = DB::table('tarifas')->count();
echo "Total de tarifas: $total\n\n";

// Mostrar todas las tarifas
$tarifas = DB::table('tarifas')
    ->select('tarifas.id', 'tarifas.ruta_id', 'tarifas.clase_tarifaria_id', 'tarifas.tipo_pasajero_id', 'tarifas.precio_boleto',
             'rutas.origen', 'rutas.destino', 'clases_tarifarias.letra', 'tipos_pasajeros.codigo')
    ->leftJoin('rutas', 'tarifas.ruta_id', '=', 'rutas.id')
    ->leftJoin('clases_tarifarias', 'tarifas.clase_tarifaria_id', '=', 'clases_tarifarias.id')
    ->leftJoin('tipos_pasajeros', 'tarifas.tipo_pasajero_id', '=', 'tipos_pasajeros.id')
    ->orderBy('tarifas.ruta_id')
    ->get();

echo "ID\tRuta\t\t\tClase\tPasajero\tPrecio\n";
echo str_repeat("=", 80) . "\n";

foreach ($tarifas as $t) {
    $ruta = "{$t->origen}-{$t->destino}";
    echo "{$t->id}\t{$ruta}\t{$t->letra}\t{$t->codigo}\t{$t->precio_boleto}\n";
}

// Buscar duplicados
echo "\n\nBuscando duplicados (misma ruta, clase, tipo pasajero):\n";
echo str_repeat("=", 80) . "\n";

$duplicados = DB::table('tarifas')
    ->select('ruta_id', 'clase_tarifaria_id', 'tipo_pasajero_id', DB::raw('COUNT(*) as cantidad'))
    ->groupBy('ruta_id', 'clase_tarifaria_id', 'tipo_pasajero_id')
    ->having(DB::raw('COUNT(*)'), '>', 1)
    ->get();

if ($duplicados->count() > 0) {
    echo "Se encontraron " . $duplicados->count() . " combinaciones duplicadas:\n";
    foreach ($duplicados as $d) {
        echo "Ruta ID: {$d->ruta_id}, Clase ID: {$d->clase_tarifaria_id}, Pasajero ID: {$d->tipo_pasajero_id}, Cantidad: {$d->cantidad}\n";
    }
} else {
    echo "No hay duplicados en la BD.\n";
}
?>
