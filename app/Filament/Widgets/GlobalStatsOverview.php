<?php

namespace App\Filament\Widgets;

use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use App\Models\Vuelo;
use App\Models\Carga;
use App\Models\ContratoCharter;
use Illuminate\Support\Facades\DB;

class GlobalStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 6;

    public function getHeading(): ?string
    {
        $lastDate = Vuelo::max('fecha_operacion');
        $dateStr = $lastDate ? \Carbon\Carbon::parse($lastDate)->format('d/m/Y') : 'N/A';
        return 'Cálculos Globales (Ingresos vs Egresos) - Datos consolidados hasta el ' . $dateStr;
    }

    protected function getColumns(): int
    {
        return 3;
    }

    protected function getStats(): array
    {
        // Ingresos
        $ingresoPax = floatval(Vuelo::whereIn('tipo_vuelo', ['comercial', 'especial'])->sum('ingreso_total'));
        $ingresoCarga = floatval(Carga::sum('ingresos_bs'));
        $ingresoCharter = floatval(ContratoCharter::sum('monto_total'));

        $totalIngresos = $ingresoPax + $ingresoCarga + $ingresoCharter;

        // Egresos
        $costoCombustibleGeneral = floatval(Vuelo::sum('costo_combustible')); // Incluye todos los tipos
        $costoSat = floatval(DB::table('registro_servicios_sat_detalles')->sum('amount_bob'));

        $totalEgresos = $costoCombustibleGeneral + $costoSat;

        // Utilidad
        $utilidadNeta = $totalIngresos - $totalEgresos;
        $margen = $totalIngresos > 0 ? round(($utilidadNeta / $totalIngresos) * 100, 1) : 0;

        // Color dinámico
        $profitColor = $utilidadNeta >= 0 ? 'success' : 'danger';
        $profitIcon = $utilidadNeta >= 0 ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-arrow-trending-down';

        return [
            Stat::make('Total Ingresos Globales', 'Bs. ' . number_format($totalIngresos, 2))
                ->description('Pasajes, Carga y Chárter')
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('success'),

            Stat::make('Total Egresos Globales', 'Bs. ' . number_format($totalEgresos, 2))
                ->description('Combustible general y Servicios SAT')
                ->descriptionIcon('heroicon-m-arrow-trending-down')
                ->color('danger'),

            Stat::make('Utilidad Parcial', 'Bs. ' . number_format($utilidadNeta, 2))
                ->description("Margen global: {$margen}%")
                ->descriptionIcon($profitIcon)
                ->color($profitColor),
        ];
    }
}
