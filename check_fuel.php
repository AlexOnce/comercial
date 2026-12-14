<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$routes = App\Models\Ruta::all();

foreach ($routes as $route) {
    $vuelos = App\Models\Vuelo::where('ruta_id', $route->id)->get();
    $combustible = $vuelos->sum('costo_combustible');
    $pax = $vuelos->sum('total_pax');
    $ingreso = $vuelos->sum('ingreso_total');
    echo "Ruta {$route->origen}-{$route->destino} (ID {$route->id}): Vuelos: {$vuelos->count()}, PAX: $pax, Ingreso: $ingreso, Combustible: $combustible\n";
}

$sinRuta = App\Models\Vuelo::whereNull('ruta_id')->orWhere('ruta_id', 0)->get();
$combustibleSinRuta = $sinRuta->sum('costo_combustible');
echo "\nVuelos sin ruta: {$sinRuta->count()}, Combustible: $combustibleSinRuta\n";
