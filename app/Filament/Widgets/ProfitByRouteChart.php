<?php

namespace App\Filament\Widgets;

use Filament\Widgets\ChartWidget;
use App\Models\Vuelo;

class ProfitByRouteChart extends ChartWidget
{
    protected static ?int $sort = 4;

    protected ?string $heading = 'Rentabilidad por Ruta';
    
    protected ?string $maxHeight = '300px';

    protected function getData(): array
    {
        $rutas = \App\Models\Ruta::orderBy('sort_order')->get();
        $labels = [];
        $profits = [];

        foreach ($rutas as $ruta) {
            $vueloIds = Vuelo::where('ruta_id', $ruta->id)->pluck('id');
            $vueloCount = $vueloIds->count();
            $cargoCount = \App\Models\Carga::where('ruta_id', $ruta->id)->count();

            if ($vueloCount > 0 || $cargoCount > 0) {
                $passengerRevenue = floatval(Vuelo::where('ruta_id', $ruta->id)->sum('ingreso_total'));
                $cargoRevenue = floatval(\App\Models\Carga::where('ruta_id', $ruta->id)->sum('ingresos_bs'));
                $fuelExpense = floatval(Vuelo::where('ruta_id', $ruta->id)->sum('costo_combustible'));
                $serviceExpense = 0; // Independizado a nivel regional

                $rentabilidad = ($passengerRevenue + $cargoRevenue) - $fuelExpense - $serviceExpense;

                $labels[] = $ruta->ruta_completa;
                $profits[] = round($rentabilidad, 2);
            }
        }

        return [
            'datasets' => [
                [
                    'label' => 'Rentabilidad (Bs.)',
                    'data' => $profits,
                    'backgroundColor' => '#3b82f6',
                    'borderColor' => '#2563eb',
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
