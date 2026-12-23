<?php

namespace App\Filament\Pages;

use Filament\Pages\Dashboard as BaseDashboard;
use App\Filament\Widgets\ComercialStatsOverview;
use App\Filament\Widgets\CargaStatsOverview;
use App\Filament\Widgets\CharterStatsOverview;
use App\Filament\Widgets\SatStatsOverview;
use App\Filament\Widgets\ArrendamientosStatsOverview;
use App\Filament\Widgets\GlobalStatsOverview;
use App\Filament\Widgets\IngresoGastosPorRutaTable;
use App\Filament\Widgets\RevenueByRouteChart;

class Dashboard extends BaseDashboard
{
    protected static ?string $title = 'Inicio';
    protected static ?string $navigationLabel = 'Inicio';

    public function getWidgets(): array
    {
        return [
            ComercialStatsOverview::class,
            CharterStatsOverview::class,
            CargaStatsOverview::class,
            SatStatsOverview::class,
            ArrendamientosStatsOverview::class,
            GlobalStatsOverview::class,
            IngresoGastosPorRutaTable::class,
            RevenueByRouteChart::class,
        ];
    }
}
