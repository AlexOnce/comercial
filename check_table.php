<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$columns = Illuminate\Support\Facades\Schema::getColumnListing('flight_service');
print_r($columns);

echo "\nData in flight_service:\n";
$data = Illuminate\Support\Facades\DB::table('flight_service')->get();
print_r($data);

// Insert a fake service record for flight_id = 30 to test if the table allows it
try {
    Illuminate\Support\Facades\DB::table('flight_service')->insert([
        'flight_id' => 30, // Using 30 as an example flight ID
        'service_id' => 1,
        'quantity' => 2,
        'unit_price' => 50.00,
        'total_amount' => 100.00,
        'service_observations' => 'Test',
        'created_at' => now(),
        'updated_at' => now()
    ]);
    echo "\nInserted test record.\n";
} catch (\Exception $e) {
    echo "\nError inserting test record: " . $e->getMessage() . "\n";
}
