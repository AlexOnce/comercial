<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\ArrendamientosNaabol;
use App\Models\ArrendamientoAeropuerto;
use App\Models\ArrendamientoRegistro;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;

class ArrendamientosStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 5;

    public function getHeading(): ?string
    {
        $latest = DB::table('arrendamiento_registros')
            ->where('monto_bs', '>', 0)
            ->orderByDesc('anio')
            ->orderByDesc('mes')
            ->first(['anio', 'mes']);

        if (!$latest) {
            return 'Arrendamientos NAABOL - Sin registros';
        }

        $mesNombre = ArrendamientoRegistro::MESES[(int) $latest->mes] ?? str_pad((string) $latest->mes, 2, '0', STR_PAD_LEFT);
        return "Arrendamientos NAABOL - Datos consolidados hasta {$mesNombre} {$latest->anio}";
    }

    protected function getColumns(): int
    {
        return 4;
    }

    protected function getStats(): array
    {
        $anio = (int) (DB::table('arrendamiento_registros')->max('anio') ?? date('Y'));
        $aeropuertos = ArrendamientoAeropuerto::where('activo', true)
            ->orderBy('orden')
            ->orderBy('id')
            ->get();

        $rows = DB::table('arrendamiento_registros as r')
            ->join('arrendamiento_espacios as e', 'e.id', '=', 'r.arrendamiento_espacio_id')
            ->where('r.anio', $anio)
            ->select(
                'e.arrendamiento_aeropuerto_id as aero_id',
                'r.mes',
                'r.estado',
                DB::raw('SUM(r.monto_bs) as total_bs')
            )
            ->groupBy('e.arrendamiento_aeropuerto_id', 'r.mes', 'r.estado')
            ->get();

        $byAero = [];
        $globalMensual = [];
        $grandTotal = 0.0;
        $grandPagado = 0.0;
        $grandPendiente = 0.0;

        foreach ($rows as $row) {
            $aid = (int) $row->aero_id;
            $mes = (int) $row->mes;
            $val = round((float) $row->total_bs, 2);

            if (!isset($byAero[$aid])) {
                $byAero[$aid] = ['total' => 0.0, 'pagado' => 0.0, 'pendiente' => 0.0, 'mensual' => []];
            }
            $byAero[$aid]['total'] += $val;
            if ($row->estado === 'pagado') {
                $byAero[$aid]['pagado'] += $val;
                $grandPagado += $val;
            } else {
                $byAero[$aid]['pendiente'] += $val;
                $grandPendiente += $val;
            }
            $byAero[$aid]['mensual'][$mes] = ($byAero[$aid]['mensual'][$mes] ?? 0.0) + $val;
            $globalMensual[$mes] = ($globalMensual[$mes] ?? 0.0) + $val;
            $grandTotal += $val;
        }

        $stats = [];
        foreach ($aeropuertos as $aero) {
            $data = $byAero[$aero->id] ?? ['total' => 0.0, 'pagado' => 0.0, 'pendiente' => 0.0, 'mensual' => []];
            if ($data['total'] <= 0) {
                continue;
            }

            ksort($data['mensual']);
            $trend = array_values(array_map(fn ($v) => round((float) $v, 2), $data['mensual']));
            if (count($trend) < 2) {
                $trend = [0.0, $trend[0] ?? 0.0];
            }

            $stats[] = Stat::make("{$aero->nombre} ({$aero->codigo})", 'Bs. ' . number_format($data['total'], 2))
                ->description('Pag: Bs. ' . number_format($data['pagado'], 2) . ' · Pend: Bs. ' . number_format($data['pendiente'], 2))
                ->descriptionIcon('heroicon-m-building-office-2')
                ->color('info')
                ->chart($trend)
                ->url(ArrendamientosNaabol::getUrl() . '?aeropuerto=' . $aero->id . '&anio=' . $anio);
        }

        ksort($globalMensual);
        $globalTrend = array_values(array_map(fn ($v) => round((float) $v, 2), $globalMensual));
        if (count($globalTrend) < 2) {
            $globalTrend = [0.0, $globalTrend[0] ?? 0.0];
        }

        $stats[] = Stat::make('TOTAL ARRENDAMIENTOS', 'Bs. ' . number_format($grandTotal, 2))
            ->description('Pag: Bs. ' . number_format($grandPagado, 2) . ' · Pend: Bs. ' . number_format($grandPendiente, 2))
            ->descriptionIcon('heroicon-m-building-office-2')
            ->color('gray')
            ->chart($globalTrend)
            ->url(ArrendamientosNaabol::getUrl() . '?anio=' . $anio);

        return $stats;
    }
}
