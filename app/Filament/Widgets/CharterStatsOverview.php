<?php

namespace App\Filament\Widgets;

use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use App\Models\Vuelo;

class CharterStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 2;

    public function getHeading(): ?string
    {
        $lastDate = \App\Models\Vuelo::where('tipo_vuelo', 'charter')->max('fecha_operacion');
        $dateStr = $lastDate ? \Carbon\Carbon::parse($lastDate)->format('d/m/Y') : 'N/A';
        return 'Vuelos Chárter - Datos consolidados hasta el ' . $dateStr;
    }

    protected function getColumns(): int
    {
        return 3;
    }

    protected function getStats(): array
    {
        $contratosCharter = \App\Models\ContratoCharter::count();
        $revenueCharter = floatval(\App\Models\ContratoCharter::sum('monto_total'));
        $fuelCostCharter = floatval(Vuelo::where('tipo_vuelo', 'charter')->sum('costo_combustible'));
        $serviceCostCharter = 0; 
        $expensesCharter = $fuelCostCharter + $serviceCostCharter;
        $netProfitCharter = $revenueCharter - $expensesCharter;
        $charterMargin = $revenueCharter > 0 ? round(($netProfitCharter / $revenueCharter) * 100, 1) : 0;

        $ultimosVuelosCharter = Vuelo::where('tipo_vuelo', 'charter')
            ->orderBy('fecha_operacion', 'desc')
            ->orderBy('id', 'desc')
            ->take(7)
            ->get()
            ->reverse()
            ->values();

        $charterProfitTrend = $ultimosVuelosCharter->map(function ($vuelo) {
            $gastos = floatval($vuelo->costo_combustible);
            return floatval($vuelo->ingreso_total) - $gastos;
        })->toArray();

        return [
            Stat::make('Ingresos Chárter', 'Bs. ' . number_format($revenueCharter, 2))
                ->description('N° de Contratos: ' . number_format($contratosCharter))
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('success')
                ->chart($charterProfitTrend)
                ->url(\App\Filament\Pages\ReporteCharter::getUrl()),

            Stat::make('Consumo Combustible', 'Bs. ' . number_format($fuelCostCharter, 2))
                ->description('Costo total de combustible chárter')
                ->descriptionIcon('heroicon-m-funnel')
                ->color('warning')
                ->url(\App\Filament\Pages\ReporteCharter::getUrl()),

            Stat::make('Rentabilidad Chárter', 'Bs. ' . number_format($netProfitCharter, 2))
                ->description("Margen de rentabilidad: {$charterMargin}%")
                ->descriptionIcon($netProfitCharter >= 0 ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-arrow-trending-down')
                ->color($netProfitCharter >= 0 ? 'success' : 'danger')
                ->chart($charterProfitTrend)
                ->url(\App\Filament\Pages\ReporteCharter::getUrl()),
        ];
    }
}
