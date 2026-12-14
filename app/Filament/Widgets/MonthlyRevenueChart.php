<?php

namespace App\Filament\Widgets;

use Filament\Widgets\ChartWidget;
use App\Models\Vuelo;

class MonthlyRevenueChart extends ChartWidget
{
    protected static ?int $sort = 2;

    protected ?string $heading = 'Tendencia de Ingresos Mensuales';
    
    protected int | string | array $columnSpan = 'full';

    protected ?string $maxHeight = '300px';

    protected function getData(): array
    {
        $currentYear = date('Y');

        $passengerData = Vuelo::selectRaw('SUM(ingreso_total) as total, MONTH(fecha_operacion) as month')
            ->whereYear('fecha_operacion', $currentYear)
            ->groupBy('month')
            ->orderBy('month')
            ->get()
            ->pluck('total', 'month');

        $cargoData = \App\Models\Carga::selectRaw('SUM(ingresos_bs) as total, mes as month')
            ->where('anio', $currentYear)
            ->groupBy('month')
            ->orderBy('month')
            ->get()
            ->pluck('total', 'month');

        $months = [
            1 => 'Ene', 2 => 'Feb', 3 => 'Mar', 4 => 'Abr', 5 => 'May', 6 => 'Jun',
            7 => 'Jul', 8 => 'Ago', 9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Dic'
        ];

        $labels = [];
        $valuesTotal = [];
        $valuesPax = [];
        $valuesCarga = [];

        foreach ($months as $num => $name) {
            $labels[] = $name;
            $paxVal = floatval($passengerData->get($num, 0));
            $cargoVal = floatval($cargoData->get($num, 0));

            $valuesPax[] = $paxVal;
            $valuesCarga[] = $cargoVal;
            $valuesTotal[] = $paxVal + $cargoVal;
        }

        return [
            'datasets' => [
                [
                    'label' => 'Total Ingresos (Bs.)',
                    'data' => $valuesTotal,
                    'fill' => 'start',
                    'borderColor' => '#10b981',
                    'backgroundColor' => 'rgba(16, 185, 129, 0.05)',
                ],
                [
                    'label' => 'Ingresos Pasajes (Bs.)',
                    'data' => $valuesPax,
                    'fill' => 'start',
                    'borderColor' => '#3b82f6',
                    'backgroundColor' => 'rgba(59, 130, 246, 0.02)',
                ],
                [
                    'label' => 'Ingresos Carga (Bs.)',
                    'data' => $valuesCarga,
                    'fill' => 'start',
                    'borderColor' => '#f59e0b',
                    'backgroundColor' => 'rgba(245, 158, 11, 0.02)',
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
