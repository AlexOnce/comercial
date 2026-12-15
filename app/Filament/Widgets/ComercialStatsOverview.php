<?php

namespace App\Filament\Widgets;

use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use App\Models\Vuelo;

class ComercialStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    public function getHeading(): ?string
    {
        $lastDate = \App\Models\Vuelo::whereIn('tipo_vuelo', ['comercial', 'especial'])->max('fecha_operacion');
        $dateStr = $lastDate ? \Carbon\Carbon::parse($lastDate)->format('d/m/Y') : 'N/A';
        return 'Vuelos Comerciales - Datos consolidados hasta el ' . $dateStr;
    }
    protected function getColumns(): int
    {
        return 3;
    }

    protected function getStats(): array
    {
        // --- CÁLCULO DE DATOS COMERCIALES Y ESPECIALES ---
        $vuelosComerciales = Vuelo::where('tipo_vuelo', 'comercial')->count();
        $vuelosEspeciales = Vuelo::where('tipo_vuelo', 'especial')->count();
        $totalVuelos = $vuelosComerciales + $vuelosEspeciales;

        $paxComercial = Vuelo::where('tipo_vuelo', 'comercial')->sum('total_pax');
        $paxEspecial = Vuelo::where('tipo_vuelo', 'especial')->sum('total_pax');
        $totalPax = $paxComercial + $paxEspecial;

        // Occupancy calculation excluding virtual joined-leg flights and specific routes
        $excludedRouteIds = \App\Models\Ruta::getExcludedOccupancyRouteIds();
        $vuelosComercialesOccupancy = Vuelo::fisicos()
            ->where('tipo_vuelo', 'comercial')
            ->whereNotIn('ruta_id', $excludedRouteIds)
            ->count();
        $paxComercialOccupancy = (int) Vuelo::fisicos()
            ->where('tipo_vuelo', 'comercial')
            ->whereNotIn('ruta_id', $excludedRouteIds)
            ->selectRaw('COALESCE(SUM(GREATEST(0, total_pax - COALESCE(pax_infantes, 0)) + COALESCE(pax_transito, 0)), 0) as total_asientos')
            ->value('total_asientos');

        $totalOccupancy = $vuelosComercialesOccupancy > 0 ? round(($paxComercialOccupancy / ($vuelosComercialesOccupancy * 70)) * 100, 1) : 0;

        $totalPassengerIncome = floatval(Vuelo::whereIn('tipo_vuelo', ['comercial', 'especial'])->sum('ingreso_total'));

        // --- CÁLCULO DE COMBUSTIBLE Y RENTABILIDAD COMERCIAL ---
        $totalCombustibleLitros = floatval(Vuelo::whereIn('tipo_vuelo', ['comercial', 'especial'])->sum('cantidad_suministrada_gls'));
        $totalCombustibleCosto = floatval(Vuelo::whereIn('tipo_vuelo', ['comercial', 'especial'])->sum('costo_combustible'));

        $totalGastos = $totalCombustibleCosto;
        $netProfit = $totalPassengerIncome - $totalGastos;
        $profitMargin = $totalPassengerIncome > 0 ? round(($netProfit / $totalPassengerIncome) * 100, 1) : 0;

        // --- TENDENCIAS ---
        $ultimosVuelos = Vuelo::whereIn('tipo_vuelo', ['comercial', 'especial'])
            ->with('services')
            ->orderBy('fecha_operacion', 'desc')
            ->orderBy('id', 'desc')
            ->take(7)
            ->get()
            ->reverse()
            ->values();

        $paxTrend = $ultimosVuelos->pluck('total_pax')->toArray();
        $revenueTrend = $ultimosVuelos->map(fn($v) => floatval($v->ingreso_total))->toArray();
        
        $profitTrend = $ultimosVuelos->map(function ($vuelo) {
            $gastos = floatval($vuelo->costo_combustible);
            return floatval($vuelo->ingreso_total) - $gastos;
        })->toArray();

        $fuelTrend = $ultimosVuelos->map(fn($v) => floatval($v->cantidad_suministrada_gls))->toArray();

        $occupancyTrend = Vuelo::fisicos()
            ->where('tipo_vuelo', 'comercial')
            ->whereNotIn('ruta_id', $excludedRouteIds)
            ->orderBy('fecha_operacion', 'desc')
            ->orderBy('id', 'desc')
            ->take(7)
            ->get()
            ->reverse()
            ->values()
            ->map(fn($v) => round(($v->asientos_ocupados / 70) * 100, 1))
            ->toArray();

        $vuelosTrend = Vuelo::whereIn('tipo_vuelo', ['comercial', 'especial'])
            ->selectRaw('fecha_operacion, count(*) as count')
            ->groupBy('fecha_operacion')
            ->orderBy('fecha_operacion', 'desc')
            ->take(7)
            ->get()
            ->reverse()
            ->values()
            ->pluck('count')
            ->toArray();

        $occupancyColor = 'danger';
        if ($totalOccupancy >= 70) {
            $occupancyColor = 'success';
        } elseif ($totalOccupancy >= 50) {
            $occupancyColor = 'warning';
        }

        return [
            Stat::make('Vuelos Operados', number_format($totalVuelos) . ' Vuelos')
                ->description("Comercial: " . number_format($vuelosComerciales))
                ->descriptionIcon('heroicon-m-paper-airplane')
                ->color('info')
                ->chart($vuelosTrend)
                ->url(\App\Filament\Resources\Vuelos\VueloResource::getUrl('index')),

            Stat::make('Pasajeros (Pax)', number_format($totalPax) . ' PAX')
                ->description("Comercial: " . number_format($paxComercial))
                ->descriptionIcon('heroicon-m-users')
                ->color('info')
                ->chart($paxTrend)
                ->url(\App\Filament\Pages\MovimientoPasajeros::getUrl()),

            Stat::make('Factor Ocupacional', $totalOccupancy . '%')
                ->description('Promedio en vuelos comerciales')
                ->descriptionIcon('heroicon-m-chart-bar')
                ->color($occupancyColor)
                ->chart($occupancyTrend)
                ->url(\App\Filament\Pages\ReporteOcupacion::getUrl()),

            Stat::make('Ingresos Comerciales', 'Bs. ' . number_format($totalPassengerIncome, 2))
                ->description('Ingresos por pasajes')
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('success')
                ->chart($revenueTrend)
                ->url(\App\Filament\Pages\Kpis::getUrl()),

            Stat::make('Consumo Combustible', 'Bs. ' . number_format($totalCombustibleCosto, 2))
                ->description('Cantidad: ' . number_format($totalCombustibleLitros, 2) . ' Lts')
                ->descriptionIcon('heroicon-m-funnel')
                ->color('warning')
                ->chart($fuelTrend)
                ->url(\App\Filament\Pages\ReporteCombustible::getUrl()),

            Stat::make('Rentabilidad (Estimada)', 'Bs. ' . number_format($netProfit, 2))
                ->description("Margen general: {$profitMargin}%")
                ->descriptionIcon($netProfit >= 0 ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-arrow-trending-down')
                ->color($netProfit >= 0 ? 'success' : 'danger')
                ->chart($profitTrend)
                ->url(\App\Filament\Pages\Kpis::getUrl()),
        ];
    }
}
