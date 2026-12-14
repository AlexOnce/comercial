<?php

namespace App\Filament\Widgets;

use Filament\Widgets\ChartWidget;
use App\Models\Vuelo;

class OperationsDistributionChart extends ChartWidget
{
    protected static ?int $sort = 6;

    protected ?string $heading = 'Perfil Operativo (Volumen de Vuelos por Ruta)';
    
    protected ?string $maxHeight = '300px';

    protected function getData(): array
    {
        $vuelos = Vuelo::with('ruta')->get();
        
        $grouped = $vuelos->groupBy(function ($vuelo) {
            return $vuelo->ruta ? "{$vuelo->ruta->origen} - {$vuelo->ruta->destino}" : 'Sin Ruta';
        })->map(fn ($items) => $items->count());

        $labels = $grouped->keys()->toArray();
        $values = $grouped->values()->toArray();

        return [
            'datasets' => [
                [
                    'label' => 'Número de Vuelos',
                    'data' => $values,
                    'fill' => true,
                    'backgroundColor' => 'rgba(16, 185, 129, 0.2)',
                    'borderColor' => '#10b981',
                    'pointBackgroundColor' => '#10b981',
                    'pointBorderColor' => '#fff',
                    'pointHoverBackgroundColor' => '#fff',
                    'pointHoverBorderColor' => '#10b981',
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'radar';
    }
}
