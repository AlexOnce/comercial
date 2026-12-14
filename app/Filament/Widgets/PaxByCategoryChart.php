<?php

namespace App\Filament\Widgets;

use Filament\Widgets\ChartWidget;
use App\Models\Vuelo;

class PaxByCategoryChart extends ChartWidget
{
    protected static ?int $sort = 3;

    protected ?string $heading = 'Distribución de PAX por Ruta Comercial';

    protected function getData(): array
    {
        $vuelos = Vuelo::with('ruta')->get();
        
        $data = $vuelos->groupBy(function ($vuelo) {
            return $vuelo->ruta ? "{$vuelo->ruta->origen} - {$vuelo->ruta->destino}" : 'Sin Ruta';
        })->map(fn ($items) => $items->sum('total_pax'));

        $labels = $data->keys()->toArray();

        return [
            'datasets' => [
                [
                    'label' => 'Total PAX',
                    'data' => $data->values()->toArray(),
                    'backgroundColor' => [
                        '#3b82f6', // blue
                        '#10b981', // emerald
                        '#f59e0b', // amber
                        '#ec4899', // pink
                        '#8b5cf6', // purple
                        '#ef4444', // red
                    ],
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'pie';
    }
}
