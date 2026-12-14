<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\FlightOperation;

class FlightOperationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $data = [
            [
                'operation_date' => '2026-05-01',
                'flight_number' => 'AV101',
                'route' => 'LPB-VVI',
                'category' => 'menor_1_hora',
                'pax' => 50,
                'amount_with_a7' => 15000.00,
                'amount_without_a7' => 12000.00,
                'fuel_cost' => 8000.00,
            ],
            [
                'operation_date' => '2026-05-02',
                'flight_number' => 'AV202',
                'route' => 'VVI-MIA',
                'category' => 'mayor_1_hora',
                'pax' => 120,
                'amount_with_a7' => 45000.00,
                'amount_without_a7' => 38000.00,
                'fuel_cost' => 32000.00,
            ],
            [
                'operation_date' => '2026-05-03',
                'flight_number' => 'AV303',
                'route' => 'LPB-CUZ',
                'category' => 'mayor_1_hora',
                'pax' => 80,
                'amount_with_a7' => 25000.00,
                'amount_without_a7' => 21000.00,
                'fuel_cost' => 25000.00,
            ],
            [
                'operation_date' => '2026-05-04',
                'flight_number' => 'AV404',
                'route' => 'VVI-LPB',
                'category' => 'menor_1_hora',
                'pax' => 60,
                'amount_with_a7' => 18000.00,
                'amount_without_a7' => 15000.00,
                'fuel_cost' => 7000.00,
            ],
            [
                'operation_date' => '2026-05-05',
                'flight_number' => 'AV505',
                'route' => 'MIA-VVI',
                'category' => 'transito',
                'pax' => 10,
                'amount_with_a7' => 5000.00,
                'amount_without_a7' => 4000.00,
                'fuel_cost' => null,
            ],
        ];

        foreach ($data as $item) {
            FlightOperation::create($item);
        }
    }
}
