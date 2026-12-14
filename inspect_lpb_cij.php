<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$vuelos = App\Models\Vuelo::with('ruta')->whereHas('ruta', function ($q) {
    $q->where('origen', 'LPB')->where('destino', 'CIJ');
})->get();

echo "Todos los vuelos LPB-CIJ:\n";
foreach ($vuelos as $v) {
    echo "ID: {$v->id}, Fecha: {$v->fecha_operacion->format('Y-m-d')}, Ingreso: {$v->ingreso_total}, Combustible: {$v->costo_combustible}\n";
}

// Let's also group by month to see which month has ~32,648
$porMes = $vuelos->groupBy(function($v) {
    return $v->fecha_operacion->format('Y-m');
});

foreach ($porMes as $mes => $vuelosMes) {
    $ingreso = $vuelosMes->sum('ingreso_total');
    $combustible = $vuelosMes->sum('costo_combustible');
    echo "\nMes: $mes - Ingreso: $ingreso - Combustible: $combustible\n";
}
