<?php

namespace App\Filament\Widgets;

use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use App\Models\Carga;

class CargaStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 3;

    public function getHeading(): ?string
    {
        $carga = \App\Models\Carga::orderBy('anio', 'desc')->orderBy('mes', 'desc')->first();
        $dateStr = $carga ? str_pad($carga->mes, 2, '0', STR_PAD_LEFT) . '/' . $carga->anio : 'N/A';
        return 'Carga Transportada - Datos consolidados hasta el mes ' . $dateStr;
    }

    protected function getColumns(): int
    {
        return 2;
    }

    protected function getStats(): array
    {
        $totalCargoWeight = floatval(Carga::sum('peso_kg'));
        $totalCargoIncome = floatval(Carga::sum('ingresos_bs'));

        $cargaTrend = Carga::orderBy('anio', 'desc')
            ->orderBy('mes', 'desc')
            ->take(6)
            ->get()
            ->reverse()
            ->values()
            ->pluck('peso_kg')
            ->map(fn($val) => floatval($val))
            ->toArray();

        return [
            Stat::make('Peso Total Carga', number_format($totalCargoWeight, 2) . ' Kg')
                ->description('Volumen total de carga transportada')
                ->descriptionIcon('heroicon-m-cube')
                ->color('gray')
                ->chart($cargaTrend)
                ->url(\App\Filament\Pages\ReporteCarga::getUrl()),

            Stat::make('Ingresos por Carga', 'Bs. ' . number_format($totalCargoIncome, 2))
                ->description('Ingresos generados por transporte de carga')
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('success')
                ->chart($cargaTrend)
                ->url(\App\Filament\Pages\ReporteCarga::getUrl()),
        ];
    }
}
