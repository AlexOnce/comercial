<?php
// Autoload Laravel
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

// Excel values from the image
$excel = [
    'CBB-LPB' => [
        'B' => ['ADT' => 539, 'CHD' => 269, 'INF' => 53],
        'H' => ['ADT' => 511, 'CHD' => 261, 'INF' => 52],
        'K' => ['ADT' => 486, 'CHD' => 252, 'INF' => 49],
        'L' => ['ADT' => 459, 'CHD' => 243, 'INF' => 46],
        'M' => ['ADT' => 431, 'CHD' => 234],
        'N' => ['ADT' => 405, 'CHD' => 223],
        'O' => ['ADT' => 377, 'CHD' => 211],
        'P' => ['ADT' => 349, 'CHD' => 200],
        'Q' => ['ADT' => 324, 'CHD' => 189],
        'T' => ['ADT' => 297, 'CHD' => 175],
        'U' => ['ADT' => 270, 'CHD' => 162],
        'V' => ['ADT' => 243, 'CHD' => 148],
        'W' => ['ADT' => 216],
        'S' => ['SENIOR' => 323, 'DISC' => 269]
    ],
    'CBB-VVI' => [
        'B' => ['ADT' => 698, 'CHD' => 348, 'INF' => 69],
        'H' => ['ADT' => 663, 'CHD' => 338, 'INF' => 66],
        'K' => ['ADT' => 628, 'CHD' => 325, 'INF' => 64],
        'L' => ['ADT' => 593, 'CHD' => 314, 'INF' => 59],
        'M' => ['ADT' => 559, 'CHD' => 302],
        'N' => ['ADT' => 524, 'CHD' => 287],
        'O' => ['ADT' => 488, 'CHD' => 274],
        'P' => ['ADT' => 454, 'CHD' => 259],
        'Q' => ['ADT' => 420, 'CHD' => 243],
        'T' => ['ADT' => 383, 'CHD' => 228],
        'U' => ['ADT' => 348, 'CHD' => 209],
        'V' => ['ADT' => 314, 'CHD' => 193],
        'W' => ['ADT' => 279],
        'S' => ['SENIOR' => 418, 'DISC' => 348]
    ],
    'CBB-CIJ' => [
        'B' => ['ADT' => 1610, 'CHD' => 805, 'INF' => 161],
        'H' => ['ADT' => 1530, 'CHD' => 780, 'INF' => 153],
        'K' => ['ADT' => 1449, 'CHD' => 755, 'INF' => 146],
        'L' => ['ADT' => 1369, 'CHD' => 725, 'INF' => 137],
        'M' => ['ADT' => 1288, 'CHD' => 695],
        'N' => ['ADT' => 1208, 'CHD' => 662],
        'O' => ['ADT' => 1128, 'CHD' => 630],
        'P' => ['ADT' => 1046, 'CHD' => 597],
        'Q' => ['ADT' => 967, 'CHD' => 560],
        'T' => ['ADT' => 886, 'CHD' => 522],
        'U' => ['ADT' => 806, 'CHD' => 483],
        'V' => ['ADT' => 725, 'CHD' => 443],
        'W' => ['ADT' => 645],
        'S' => ['SENIOR' => 965, 'DISC' => 805]
    ],
    'LPB-CBB' => [
        'B' => ['ADT' => 539, 'CHD' => 269, 'INF' => 53],
        'H' => ['ADT' => 511, 'CHD' => 261, 'INF' => 52],
        'K' => ['ADT' => 486, 'CHD' => 252, 'INF' => 49],
        'L' => ['ADT' => 459, 'CHD' => 243, 'INF' => 46],
        'M' => ['ADT' => 431, 'CHD' => 234],
        'N' => ['ADT' => 405, 'CHD' => 223],
        'O' => ['ADT' => 377, 'CHD' => 211],
        'P' => ['ADT' => 349, 'CHD' => 200],
        'Q' => ['ADT' => 324, 'CHD' => 189],
        'T' => ['ADT' => 297, 'CHD' => 175],
        'U' => ['ADT' => 270, 'CHD' => 162],
        'V' => ['ADT' => 243, 'CHD' => 148],
        'W' => ['ADT' => 216],
        'S' => ['SENIOR' => 323, 'DISC' => 269]
    ],
    'LPB-VVI' => [
        'B' => ['ADT' => 1103, 'CHD' => 549, 'INF' => 110],
        'H' => ['ADT' => 1048, 'CHD' => 534, 'INF' => 105],
        'K' => ['ADT' => 993, 'CHD' => 516, 'INF' => 100],
        'L' => ['ADT' => 938, 'CHD' => 497, 'INF' => 94],
        'M' => ['ADT' => 883, 'CHD' => 477],
        'N' => ['ADT' => 828, 'CHD' => 454],
        'O' => ['ADT' => 772, 'CHD' => 432],
        'P' => ['ADT' => 718, 'CHD' => 408],
        'Q' => ['ADT' => 662, 'CHD' => 385],
        'T' => ['ADT' => 607, 'CHD' => 359],
        'U' => ['ADT' => 553, 'CHD' => 331],
        'V' => ['ADT' => 497, 'CHD' => 303],
        'W' => ['ADT' => 443],
        'S' => ['SENIOR' => 661, 'DISC' => 549]
    ],
    'LPB-CIJ' => [
        'B' => ['ADT' => 1536, 'CHD' => 768, 'INF' => 153],
        'H' => ['ADT' => 1382, 'CHD' => 706, 'INF' => 138],
        'K' => ['ADT' => 1229, 'CHD' => 638, 'INF' => 123],
        'L' => ['ADT' => 1105, 'CHD' => 587, 'INF' => 111],
        'M' => ['ADT' => 1076, 'CHD' => 579],
        'N' => ['ADT' => 1001, 'CHD' => 552],
        'O' => ['ADT' => 897, 'CHD' => 502],
        'P' => ['ADT' => 803, 'CHD' => 459],
        'Q' => ['ADT' => 760, 'CHD' => 440],
        'T' => ['ADT' => 702, 'CHD' => 415],
        'U' => ['ADT' => 606, 'CHD' => 363],
        'V' => ['ADT' => 553, 'CHD' => 337],
        'W' => ['ADT' => 502],
        'S' => ['SENIOR' => 920, 'DISC' => 768]
    ],
    'VVI-CBB' => [
        'B' => ['ADT' => 698, 'CHD' => 348, 'INF' => 69],
        'H' => ['ADT' => 663, 'CHD' => 338, 'INF' => 66],
        'K' => ['ADT' => 628, 'CHD' => 325, 'INF' => 64],
        'L' => ['ADT' => 593, 'CHD' => 314, 'INF' => 59],
        'M' => ['ADT' => 559, 'CHD' => 302],
        'N' => ['ADT' => 524, 'CHD' => 287],
        'O' => ['ADT' => 488, 'CHD' => 274],
        'P' => ['ADT' => 454, 'CHD' => 259],
        'Q' => ['ADT' => 420, 'CHD' => 243],
        'T' => ['ADT' => 383, 'CHD' => 228],
        'U' => ['ADT' => 348, 'CHD' => 209],
        'V' => ['ADT' => 314, 'CHD' => 193],
        'W' => ['ADT' => 279],
        'S' => ['SENIOR' => 418, 'DISC' => 348]
    ],
    'VVI-LPB' => [
        'B' => ['ADT' => 1103, 'CHD' => 549, 'INF' => 110],
        'H' => ['ADT' => 1048, 'CHD' => 534, 'INF' => 105],
        'K' => ['ADT' => 993, 'CHD' => 516, 'INF' => 100],
        'L' => ['ADT' => 938, 'CHD' => 497, 'INF' => 94],
        'M' => ['ADT' => 883, 'CHD' => 477],
        'N' => ['ADT' => 828, 'CHD' => 454],
        'O' => ['ADT' => 772, 'CHD' => 432],
        'P' => ['ADT' => 718, 'CHD' => 408],
        'Q' => ['ADT' => 662, 'CHD' => 385],
        'T' => ['ADT' => 607, 'CHD' => 359],
        'U' => ['ADT' => 553, 'CHD' => 331],
        'V' => ['ADT' => 497, 'CHD' => 303],
        'W' => ['ADT' => 443],
        'S' => ['SENIOR' => 661, 'DISC' => 549]
    ],
    'VVI-CIJ' => [
        'B' => ['ADT' => 1775, 'CHD' => 887, 'INF' => 177],
        'H' => ['ADT' => 1686, 'CHD' => 861, 'INF' => 169],
        'K' => ['ADT' => 1598, 'CHD' => 832, 'INF' => 161],
        'L' => ['ADT' => 1508, 'CHD' => 799, 'INF' => 152],
        'M' => ['ADT' => 1421, 'CHD' => 766],
        'N' => ['ADT' => 1331, 'CHD' => 732],
        'O' => ['ADT' => 1243, 'CHD' => 697],
        'P' => ['ADT' => 1154, 'CHD' => 657],
        'Q' => ['ADT' => 1065, 'CHD' => 618],
        'T' => ['ADT' => 976, 'CHD' => 576],
        'U' => ['ADT' => 888, 'CHD' => 532],
        'V' => ['ADT' => 799, 'CHD' => 488],
        'W' => ['ADT' => 710],
        'S' => ['SENIOR' => 1064, 'DISC' => 887]
    ],
    'CIJ-LPB' => [
        'B' => ['ADT' => 1536, 'CHD' => 768, 'INF' => 153],
        'H' => ['ADT' => 1382, 'CHD' => 706, 'INF' => 138],
        'K' => ['ADT' => 1229, 'CHD' => 638, 'INF' => 123],
        'L' => ['ADT' => 1105, 'CHD' => 587, 'INF' => 111],
        'M' => ['ADT' => 1076, 'CHD' => 579],
        'N' => ['ADT' => 1001, 'CHD' => 552],
        'O' => ['ADT' => 897, 'CHD' => 502],
        'P' => ['ADT' => 803, 'CHD' => 459],
        'Q' => ['ADT' => 760, 'CHD' => 440],
        'T' => ['ADT' => 702, 'CHD' => 415],
        'U' => ['ADT' => 606, 'CHD' => 363],
        'V' => ['ADT' => 553, 'CHD' => 337],
        'W' => ['ADT' => 502],
        'S' => ['SENIOR' => 920, 'DISC' => 768]
    ],
    'CIJ-VVI' => [
        'B' => ['ADT' => 1775, 'CHD' => 887, 'INF' => 177],
        'H' => ['ADT' => 1686, 'CHD' => 861, 'INF' => 169],
        'K' => ['ADT' => 1598, 'CHD' => 832, 'INF' => 161],
        'L' => ['ADT' => 1508, 'CHD' => 799, 'INF' => 152],
        'M' => ['ADT' => 1421, 'CHD' => 766],
        'N' => ['ADT' => 1331, 'CHD' => 732],
        'O' => ['ADT' => 1243, 'CHD' => 697],
        'P' => ['ADT' => 1154, 'CHD' => 657],
        'Q' => ['ADT' => 1065, 'CHD' => 618],
        'T' => ['ADT' => 976, 'CHD' => 576],
        'U' => ['ADT' => 888, 'CHD' => 532],
        'V' => ['ADT' => 799, 'CHD' => 488],
        'W' => ['ADT' => 710],
        'S' => ['SENIOR' => 1064, 'DISC' => 887]
    ],
    'CIJ-CBB' => [
        'B' => ['ADT' => 1610, 'CHD' => 805, 'INF' => 161],
        'H' => ['ADT' => 1530, 'CHD' => 780, 'INF' => 153],
        'K' => ['ADT' => 1449, 'CHD' => 755, 'INF' => 146],
        'L' => ['ADT' => 1369, 'CHD' => 725, 'INF' => 137],
        'M' => ['ADT' => 1288, 'CHD' => 695],
        'N' => ['ADT' => 1208, 'CHD' => 662],
        'O' => ['ADT' => 1128, 'CHD' => 630],
        'P' => ['ADT' => 1046, 'CHD' => 597],
        'Q' => ['ADT' => 967, 'CHD' => 560],
        'T' => ['ADT' => 886, 'CHD' => 522],
        'U' => ['ADT' => 806, 'CHD' => 483],
        'V' => ['ADT' => 725, 'CHD' => 443],
        'W' => ['ADT' => 645],
        'S' => ['SENIOR' => 965, 'DISC' => 805]
    ]
];

$errors = [];

$rutas = DB::table('rutas')->get();
$clases = DB::table('clases_tarifarias')->get()->keyBy('id');
$tipos = DB::table('tipos_pasajeros')->get()->keyBy('id');
$tarifas = DB::table('tarifas')->get();

foreach ($tarifas as $tarifa) {
    $ruta = $rutas->where('id', $tarifa->ruta_id)->first();
    if (!$ruta) continue;
    
    $clase = $clases->get($tarifa->clase_tarifaria_id);
    if (!$clase) continue;
    
    $tipo = $tipos->get($tarifa->tipo_pasajero_id);
    if (!$tipo) continue;
    
    $routeKey = "{$ruta->origen}-{$ruta->destino}";
    if (!isset($excel[$routeKey])) {
        $errors[] = "Ruta desconocida en Excel: {$routeKey}";
        continue;
    }
    
    $claseLetra = $clase->letra;
    if (!isset($excel[$routeKey][$claseLetra])) {
        continue;
    }
    
    $tipoCodigo = $tipo->codigo;
    if (!isset($excel[$routeKey][$claseLetra][$tipoCodigo])) {
        continue;
    }
    
    $expected = $excel[$routeKey][$claseLetra][$tipoCodigo];
    
    // Calculate displayed value in the new page:
    $calculated = ($tipoCodigo === 'INF') ? $tarifa->precio_boleto : ($tarifa->precio_boleto - 15);
    
    if (round($calculated) != round($expected)) {
        $errors[] = "Diferencia en {$routeKey} Clase {$claseLetra} Pasajero {$tipoCodigo}: DB original={$tarifa->precio_boleto}, Calculado={$calculated}, Esperado Excel={$expected}";
    }
}

if (empty($errors)) {
    echo "¡TODO CORRECTO! Todos los valores calculados coinciden perfectamente con los del Excel.\n";
} else {
    echo "Se encontraron " . count($errors) . " discrepancias:\n";
    foreach ($errors as $error) {
        echo "- " . $error . "\n";
    }
}
