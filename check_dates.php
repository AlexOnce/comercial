<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$minDate = \App\Models\Vuelo::min('fecha_operacion');
$maxDate = \App\Models\Vuelo::max('fecha_operacion');
$latestFlight = \App\Models\Vuelo::orderBy('fecha_operacion', 'desc')->first();

echo "Min date: " . ($minDate ? $minDate->format('Y-m-d') : 'NULL') . "\n";
echo "Max date: " . ($maxDate ? $maxDate->format('Y-m-d') : 'NULL') . "\n";
echo "Latest flight ID: {$latestFlight->id}, date: " . ($latestFlight->fecha_operacion ? $latestFlight->fecha_operacion->format('Y-m-d') : 'NULL') . "\n";
