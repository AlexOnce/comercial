<?php

namespace App\Filament\Widgets;

use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;

class SatStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 4;

    public function getHeading(): ?string
    {
        $lastDate = \Illuminate\Support\Facades\DB::table('registro_servicios_sat')->max('fecha');
        $dateStr = $lastDate ? \Carbon\Carbon::parse($lastDate)->format('d/m/Y') : 'N/A';
        return 'Servicios SAT - Datos consolidados hasta el ' . $dateStr;
    }

    protected function getColumns(): int
    {
        return 3;
    }

    protected function getStats(): array
    {
        $regionalsList = [
            1 => ['name' => 'EL ALTO'],
            2 => ['name' => 'COBIJA'],
            3 => ['name' => 'COCHABAMBA'],
            4 => ['name' => 'SANTA CRUZ'],
        ];

        $satRegionalStats = [];
        $totalSatCostBOB = 0;
        $totalSatCostUSD = 0;

        foreach ($regionalsList as $rId => $rData) {
            $satCostBOB = floatval(
                DB::table('registro_servicios_sat_detalles')
                    ->join('registro_servicios_sat', 'registro_servicios_sat_detalles.registro_servicios_sat_id', '=', 'registro_servicios_sat.id')
                    ->where('registro_servicios_sat.regional_id', $rId)
                    ->sum('registro_servicios_sat_detalles.amount_bob')
            );
            $satCostUSD = floatval(
                DB::table('registro_servicios_sat_detalles')
                    ->join('registro_servicios_sat', 'registro_servicios_sat_detalles.registro_servicios_sat_id', '=', 'registro_servicios_sat.id')
                    ->where('registro_servicios_sat.regional_id', $rId)
                    ->sum('registro_servicios_sat_detalles.amount_usd')
            );

            $totalSatCostBOB += $satCostBOB;
            $totalSatCostUSD += $satCostUSD;

            $regTrend = DB::table('registro_servicios_sat_detalles')
                ->join('registro_servicios_sat', 'registro_servicios_sat_detalles.registro_servicios_sat_id', '=', 'registro_servicios_sat.id')
                ->where('registro_servicios_sat.regional_id', $rId)
                ->selectRaw('registro_servicios_sat.fecha, sum(registro_servicios_sat_detalles.amount_bob) as total')
                ->groupBy('registro_servicios_sat.fecha')
                ->orderBy('registro_servicios_sat.fecha', 'desc')
                ->take(7)
                ->pluck('total')
                ->reverse()
                ->toArray();

            if (empty($regTrend)) $regTrend = [0, 0, 0, 0, 0, 0, 0];

            $satRegionalStats[] = Stat::make($rData['name'], 'Bs. ' . number_format($satCostBOB, 2))
                ->description('Servicios acumulados')
                ->descriptionIcon('heroicon-m-wrench-screwdriver')
                ->color('danger')
                ->chart($regTrend)
                ->url(\App\Filament\Pages\ReporteServicios::getUrl());
        }

        // Add Total Stat
        $totalTrend = DB::table('registro_servicios_sat_detalles')
            ->join('registro_servicios_sat', 'registro_servicios_sat_detalles.registro_servicios_sat_id', '=', 'registro_servicios_sat.id')
            ->selectRaw('registro_servicios_sat.fecha, sum(registro_servicios_sat_detalles.amount_bob) as total')
            ->groupBy('registro_servicios_sat.fecha')
            ->orderBy('registro_servicios_sat.fecha', 'desc')
            ->take(7)
            ->pluck('total')
            ->reverse()
            ->toArray();
            
        if (empty($totalTrend)) $totalTrend = [0, 0, 0, 0, 0, 0, 0];

        $satRegionalStats[] = Stat::make('TOTAL', 'Bs. ' . number_format($totalSatCostBOB, 2))
            ->description('Total servicios consolidados')
            ->descriptionIcon('heroicon-m-wrench-screwdriver')
            ->color('gray')
            ->chart($totalTrend)
            ->url(\App\Filament\Pages\ReporteServicios::getUrl());

        return $satRegionalStats;
    }
}
