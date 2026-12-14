<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$tarifas = \App\Models\Tarifa::with(['claseTarifaria', 'tipoPasajero'])->get();
foreach($tarifas as $t) {
    echo $t->claseTarifaria->letra . " - " . $t->tipoPasajero->codigo . " = " . $t->precio_boleto . "\n";
}
