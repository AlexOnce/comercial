<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$vuelo = App\Models\Vuelo::first();
if (!$vuelo) {
    echo "No vuelos found.\n";
    exit;
}

$service = App\Models\Service::first();
if (!$service) {
    echo "No services found.\n";
    exit;
}

echo "Vuelo ID: {$vuelo->id}\n";
echo "Service ID: {$service->id}\n";

$syncData = [
    $service->id => [
        'quantity' => 2,
        'unit_price' => $service->unit_value,
        'total_amount' => 2 * $service->unit_value,
        'service_observations' => 'Test observation via script'
    ]
];

try {
    $vuelo->services()->sync($syncData);
    echo "Sync successful.\n";
    $vuelo->refresh();
    print_r($vuelo->services->toArray());
} catch (\Exception $e) {
    echo "Sync failed: " . $e->getMessage() . "\n";
}
