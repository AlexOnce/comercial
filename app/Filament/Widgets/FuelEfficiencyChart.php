<?php

namespace App\Filament\Widgets;

use Filament\Widgets\ChartWidget;
use App\Models\Ruta;
use App\Models\Vuelo;

class FuelEfficiencyChart extends ChartWidget
{
    protected static ?int $sort = 5;

    protected ?string $heading = 'Eficiencia por Ruta: Promedio PAX vs Promedio Combustible';
    
    protected ?string $maxHeight = '300px';

    protected function getData(): array
    {
        $rutas = Ruta::all();
        
        $paxData = [];
        $fuelData = [];
        $labels = [];

        foreach ($rutas as $ruta) {
            $vuelos = Vuelo::where('ruta_id', $ruta->id)->get();
            if ($vuelos->count() > 0) {
                $avgPax = $vuelos->avg('total_pax') ?? 0;
                $avgFuel = $vuelos->avg('costo_combustible') ?? 0;
                
                $labels[] = "{$ruta->origen} - {$ruta->destino}";
                $paxData[] = round($avgPax, 1);
                $fuelData[] = round($avgFuel / 100, 2); // Normalized for visualization
            }
        }

        return [
            'datasets' => [
                [
                    'label' => 'Promedio PAX',
                    'data' => $paxData,
                    'backgroundColor' => '#3b82f6',
                ],
                [
                    'label' => 'Costo Combustible (x100 Bs.)',
                    'data' => $fuelData,
                    'backgroundColor' => '#f43f5e',
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
