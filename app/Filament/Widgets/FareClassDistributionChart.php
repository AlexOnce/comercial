<?php

namespace App\Filament\Widgets;

use Filament\Widgets\ChartWidget;
use App\Models\DetalleVueloPasajero;

class FareClassDistributionChart extends ChartWidget
{
    protected ?string $heading = 'Distribución de Clases Tarifarias';

    protected function getData(): array
    {
        $paxes = DetalleVueloPasajero::with('claseTarifaria')
            ->selectRaw('clase_tarifaria_id, SUM(cantidad) as total_qty')
            ->groupBy('clase_tarifaria_id')
            ->get();

        $labels = [];
        $data = [];
        $colors = ['#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0', '#9966FF', '#FF9F40', '#E7E9ED', '#8B9C15'];

        foreach ($paxes as $pax) {
            $labels[] = $pax->claseTarifaria ? "Clase {$pax->claseTarifaria->letra}" : 'Desconocido';
            $data[] = $pax->total_qty;
        }

        return [
            'datasets' => [
                [
                    'label' => 'Pasajeros por Clase',
                    'data' => $data,
                    'backgroundColor' => array_slice($colors, 0, count($data)),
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
