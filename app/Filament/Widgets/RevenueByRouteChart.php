<?php

namespace App\Filament\Widgets;

use Filament\Widgets\ChartWidget;
use Filament\Support\RawJs;
use App\Models\Vuelo;
use App\Models\Ruta;
use App\Models\VueloServicio;

class RevenueByRouteChart extends ChartWidget
{
    protected static ?int $sort = 3;

    protected ?string $heading = 'Ingresos vs Gastos por Ruta';

    protected int | string | array $columnSpan = 'full';

    protected ?string $maxHeight = '350px';

    protected function getData(): array
    {
        $rutas = Ruta::orderBy('sort_order')->get();

        $labels = [];
        $paxRevenueData = [];
        $cargoRevenueData = [];
        $cargoWeightData = [];
        $fuelData = [];
        $serviceData = [];

        foreach ($rutas as $ruta) {
            $vuelos = Vuelo::where('ruta_id', $ruta->id)->whereIn('tipo_vuelo', ['comercial', 'especial']);
            $vueloCount = $vuelos->count();
            $cargoRevenue = floatval(\App\Models\Carga::where('ruta_id', $ruta->id)->sum('ingresos_bs'));
            $cargoWeight = floatval(\App\Models\Carga::where('ruta_id', $ruta->id)->sum('peso_kg'));
            
            if ($vueloCount > 0 || $cargoRevenue > 0) {
                $labels[] = $ruta->ruta_completa;
                $paxRevenueData[] = round(floatval($vuelos->sum('ingreso_total')), 2);
                $cargoRevenueData[] = round($cargoRevenue, 2);
                $cargoWeightData[] = round($cargoWeight, 2);
                $fuelData[] = round(floatval(Vuelo::where('ruta_id', $ruta->id)->whereIn('tipo_vuelo', ['comercial', 'especial'])->sum('costo_combustible')), 2);
                
                $serviceData[] = 0; // Independizado a nivel regional
            }
        }

        return [
            'datasets' => [
                [
                    'label' => 'Ingresos Pasajes (Bs.)',
                    'data' => $paxRevenueData,
                    'backgroundColor' => 'rgba(34, 197, 94, 0.7)',
                    'borderColor' => '#16a34a',
                    'borderWidth' => 1,
                    'yAxisID' => 'y',
                ],
                [
                    'label' => 'Ingresos Carga (Bs.)',
                    'data' => $cargoRevenueData,
                    'backgroundColor' => 'rgba(59, 130, 246, 0.7)',
                    'borderColor' => '#2563eb',
                    'borderWidth' => 1,
                    'yAxisID' => 'y',
                ],
                [
                    'label' => 'Peso Carga (Kg)',
                    'data' => $cargoWeightData,
                    'type' => 'line',
                    'fill' => false,
                    'backgroundColor' => 'rgba(139, 92, 246, 0.2)',
                    'borderColor' => '#7c3aed',
                    'borderWidth' => 3,
                    'yAxisID' => 'y1',
                    'tension' => 0.3,
                ],
                [
                    'label' => 'Combustible (Bs.)',
                    'data' => $fuelData,
                    'backgroundColor' => 'rgba(239, 68, 68, 0.7)',
                    'borderColor' => '#dc2626',
                    'borderWidth' => 1,
                    'yAxisID' => 'y',
                ],
                [
                    'label' => 'Servicios (Bs.)',
                    'data' => $serviceData,
                    'backgroundColor' => 'rgba(245, 158, 11, 0.7)',
                    'borderColor' => '#d97706',
                    'borderWidth' => 1,
                    'yAxisID' => 'y',
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getOptions(): RawJs
    {
        return RawJs::make(<<<JS
        {
            scales: {
                y: {
                    type: 'linear',
                    display: true,
                    position: 'left',
                    title: {
                        display: true,
                        text: 'Moneda (Bs.)'
                    }
                },
                y1: {
                    type: 'linear',
                    display: true,
                    position: 'right',
                    title: {
                        display: true,
                        text: 'Peso Carga (Kg)'
                    },
                    grid: {
                        drawOnChartArea: false,
                    },
                },
            },
            plugins: {
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            let label = context.dataset.label || '';
                            if (label) {
                                label += ': ';
                            }
                            if (context.parsed.y !== null) {
                                if (context.dataset.yAxisID === 'y1') {
                                    label += context.parsed.y.toLocaleString('es-BO', { minimumFractionDigits: 2 }) + ' Kg';
                                } else {
                                    label += 'Bs. ' + context.parsed.y.toLocaleString('es-BO', { minimumFractionDigits: 2 });
                                }
                            }
                            return label;
                        }
                    }
                }
            }
        }
        JS);
    }
}
