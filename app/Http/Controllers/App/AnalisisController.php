<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Carga;
use App\Models\ContratoCharter;
use App\Models\DetalleVueloPasajero;
use App\Models\Ruta;
use App\Models\Vuelo;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AnalisisController extends Controller
{
    private const MESES_CORTO = [
        1 => 'Ene', 2 => 'Feb', 3 => 'Mar', 4 => 'Abr',
        5 => 'May', 6 => 'Jun', 7 => 'Jul', 8 => 'Ago',
        9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Dic',
    ];

    private function authorizeComercial(Request $request): void
    {
        $u = $request->user();
        abort_unless($u && ($u->isAdmin() || $u->isComercial() || $u->isConsulta() || $u->isRevisor()), 403);
    }

    private function authorizeCharter(Request $request): void
    {
        $u = $request->user();
        abort_unless($u && ($u->isAdmin() || $u->isCharter() || $u->isConsulta() || $u->isRevisor()), 403);
    }

    /**
     * Resuelve el rango de fechas estándar (day | week | month | year | range)
     * para cualquiera de las 5 pantallas de Análisis y KPIs.
     */
    private function resolvePeriod(Request $request, Carbon $refDate, string $defaultMode = 'month'): array
    {
        $mode = (string) $request->query('modo', $defaultMode);
        if (!in_array($mode, ['day', 'week', 'month', 'year', 'range'], true)) {
            $mode = $defaultMode;
        }

        $selectedDay = (string) $request->query('dia', $refDate->format('Y-m-d'));
        $selectedWeek = (string) $request->query('semana', $refDate->copy()->startOfWeek()->format('Y-m-d'));
        $selectedMonth = (string) $request->query('mes', $refDate->format('Y-m'));
        $selectedYear = (int) $request->query('anio', $refDate->format('Y'));
        $dateFrom = (string) $request->query('desde', $refDate->copy()->startOfMonth()->format('Y-m-d'));
        $dateTo = (string) $request->query('hasta', $refDate->format('Y-m-d'));

        switch ($mode) {
            case 'day':
                $startDate = $selectedDay ?: $refDate->format('Y-m-d');
                $endDate = $startDate;
                break;
            case 'week':
                $wk = Carbon::parse($selectedWeek ?: $refDate->format('Y-m-d'))->startOfWeek();
                $startDate = $wk->format('Y-m-d');
                $endDate = $wk->copy()->endOfWeek()->format('Y-m-d');
                break;
            case 'year':
                $startDate = Carbon::createFromDate($selectedYear, 1, 1)->format('Y-m-d');
                $endDate = Carbon::createFromDate($selectedYear, 12, 31)->format('Y-m-d');
                break;
            case 'range':
                $startDate = $dateFrom ?: $refDate->copy()->startOfMonth()->format('Y-m-d');
                $endDate = $dateTo ?: $refDate->format('Y-m-d');
                break;
            case 'month':
            default:
                if (preg_match('/^(\d{4})-(\d{2})$/', $selectedMonth, $m)) {
                    $c = Carbon::createFromDate((int) $m[1], (int) $m[2], 1);
                } else {
                    $c = $refDate->copy()->startOfMonth();
                    $selectedMonth = $c->format('Y-m');
                }
                $startDate = $c->copy()->startOfMonth()->format('Y-m-d');
                $endDate = $c->copy()->endOfMonth()->format('Y-m-d');
                break;
        }

        $years = Vuelo::selectRaw('DISTINCT YEAR(fecha_operacion) as yr')
            ->orderByDesc('yr')
            ->pluck('yr')
            ->filter()
            ->map(fn ($y) => (int) $y)
            ->values()
            ->all();
        if (!in_array((int) date('Y'), $years, true)) {
            array_unshift($years, (int) date('Y'));
        }

        return [
            'startDate' => $startDate,
            'endDate' => $endDate,
            'filters' => [
                'modo' => $mode,
                'dia' => $selectedDay,
                'semana' => $selectedWeek,
                'mes' => $selectedMonth,
                'anio' => $selectedYear,
                'desde' => $dateFrom,
                'hasta' => $dateTo,
                'years' => $years,
            ],
            'rangeLabel' => [
                'start' => Carbon::parse($startDate)->format('d/m/Y'),
                'end' => Carbon::parse($endDate)->format('d/m/Y'),
            ],
        ];
    }

    // =========================================================================
    // 1. KPIs (INDICADORES CLAVE DE RENDIMIENTO)
    // =========================================================================
    public function kpis(Request $request): Response
    {
        $this->authorizeComercial($request);

        $latest = Vuelo::orderByDesc('fecha_operacion')->value('fecha_operacion');
        $refDate = $latest ? Carbon::parse($latest) : Carbon::today();
        $period = $this->resolvePeriod($request, $refDate, 'month');
        $startDate = $period['startDate'];
        $endDate = $period['endDate'];

        $rutaId = trim((string) $request->query('ruta', ''));
        $horario = trim((string) $request->query('horario', ''));
        $tipo = trim((string) $request->query('tipo', 'all'));
        if (!in_array($tipo, ['all', 'comercial', 'especial'], true)) {
            $tipo = 'all';
        }

        $vuelosQuery = Vuelo::with('ruta')->whereBetween('fecha_operacion', [$startDate, $endDate]);
        if ($tipo === 'all') {
            $vuelosQuery->whereIn('tipo_vuelo', ['comercial', 'especial']);
        } else {
            $vuelosQuery->where('tipo_vuelo', $tipo);
        }
        if ($rutaId !== '' && ctype_digit($rutaId)) {
            $vuelosQuery->where('ruta_id', (int) $rutaId);
        }
        match ($horario) {
            'morning' => $vuelosQuery->whereBetween('hora_despegue', ['06:00:00', '11:59:59']),
            'afternoon' => $vuelosQuery->whereBetween('hora_despegue', ['12:00:00', '17:59:59']),
            'evening' => $vuelosQuery->whereBetween('hora_despegue', ['18:00:00', '23:59:59']),
            'night' => $vuelosQuery->whereBetween('hora_despegue', ['00:00:00', '05:59:59']),
            default => null,
        };

        $vuelos = $vuelosQuery->get();

        $totalPax = (int) $vuelos->sum('total_pax');
        $totalFlights = $vuelos->count();

        $isCargoExcluded = ($horario !== '') || ($tipo === 'especial');
        if ($isCargoExcluded) {
            $totalCargoIncome = 0.0;
            $totalCargoPeso = 0.0;
        } else {
            $cargoData = Carga::getCargoDataForRange($startDate, $endDate, ($rutaId !== '' && ctype_digit($rutaId)) ? (int) $rutaId : null);
            $totalCargoIncome = round((float) $cargoData['ingresos'], 2);
            $totalCargoPeso = round((float) $cargoData['peso'], 2);
        }

        $totalPassengerIncome = round((float) $vuelos->sum('ingreso_total'), 2);
        $totalIncome = round($totalPassengerIncome + $totalCargoIncome, 2);
        $totalFuelCost = round((float) $vuelos->sum('costo_combustible'), 2);
        $totalNetProfit = round($totalIncome - $totalFuelCost, 2);
        $globalMargin = $totalIncome > 0 ? round(($totalNetProfit / $totalIncome) * 100, 1) : 0.0;

        $excludedRouteIds = Ruta::getExcludedOccupancyRouteIds();
        $occVuelos = $vuelos->reject(fn ($v) => $v->es_conexion_virtual || in_array($v->ruta_id, $excludedRouteIds));
        $occAsientos = $occVuelos->sum(fn ($v) => $v->asientos_ocupados);
        $occCount = $occVuelos->count();
        $totalOccupancy = $occCount > 0 ? round(($occAsientos / ($occCount * 70)) * 100, 1) : 0.0;

        // Route breakdown
        $rutasQuery = Ruta::orderBy('sort_order')->orderBy('origen')->orderBy('destino');
        if ($rutaId !== '' && ctype_digit($rutaId)) {
            $rutasQuery->where('id', (int) $rutaId);
        }
        $rutas = $rutasQuery->get();

        $routesData = [];
        foreach ($rutas as $ruta) {
            $rVuelos = $vuelos->where('ruta_id', $ruta->id);
            $fCnt = $rVuelos->count();

            if ($isCargoExcluded) {
                $cPeso = 0.0;
                $cRev = 0.0;
            } else {
                $cData = Carga::getCargoDataForRange($startDate, $endDate, $ruta->id);
                $cPeso = round((float) $cData['peso'], 2);
                $cRev = round((float) $cData['ingresos'], 2);
            }

            if ($fCnt > 0 || $cRev > 0) {
                $pax = (int) $rVuelos->sum('total_pax');
                $asientos = $rVuelos->sum(fn ($v) => $v->asientos_ocupados);
                $pRev = round((float) $rVuelos->sum('ingreso_total'), 2);
                $fuel = round((float) $rVuelos->sum('costo_combustible'), 2);
                $totRev = round($pRev + $cRev, 2);
                $net = round($totRev - $fuel, 2);

                $routesData[] = [
                    'ruta_id' => (int) $ruta->id,
                    'ruta_label' => $ruta->ruta_completa,
                    'flights_count' => $fCnt,
                    'total_pax' => $pax,
                    'cargo_peso' => $cPeso,
                    'cargo_revenue' => $cRev,
                    'revenue' => $pRev,
                    'total_revenue' => $totRev,
                    'fuel_cost' => $fuel,
                    'net_profit' => $net,
                    'margin' => $totRev > 0 ? round(($net / $totRev) * 100, 1) : 0.0,
                    'avg_pax' => $fCnt > 0 ? round($pax / $fCnt, 1) : 0.0,
                    'factor_ocupacion' => $fCnt > 0 ? round(($asientos / ($fCnt * 70)) * 100, 1) : 0.0,
                    'revenue_per_pax' => $pax > 0 ? round($totRev / $pax, 2) : 0.0,
                ];
            }
        }

        usort($routesData, fn ($a, $b) => $b['net_profit'] <=> $a['net_profit']);

        $allRutas = Ruta::orderBy('origen')->orderBy('destino')->get(['id', 'origen', 'destino', 'via'])
            ->map(fn (Ruta $r) => ['id' => (int) $r->id, 'label' => $r->ruta_completa])
            ->values()->all();

        return Inertia::render('Analisis/Kpis', [
            'filters' => [
                ...$period['filters'],
                'ruta' => $rutaId,
                'horario' => $horario,
                'tipo' => $tipo,
            ],
            'rangeLabel' => $period['rangeLabel'],
            'kpis' => [
                'total_pax' => $totalPax,
                'total_flights' => $totalFlights,
                'total_occupancy' => $totalOccupancy,
                'passenger_income' => $totalPassengerIncome,
                'cargo_income' => $totalCargoIncome,
                'cargo_peso' => $totalCargoPeso,
                'total_income' => $totalIncome,
                'total_fuel' => $totalFuelCost,
                'net_profit' => $totalNetProfit,
                'global_margin' => $globalMargin,
                'avg_pax_flight' => $totalFlights > 0 ? round($totalPax / $totalFlights, 1) : 0.0,
                'avg_rev_flight' => $totalFlights > 0 ? round($totalIncome / $totalFlights, 2) : 0.0,
                'yield' => $totalPax > 0 ? round($totalPassengerIncome / $totalPax, 2) : 0.0,
                'fuel_per_pax' => $totalPax > 0 ? round($totalFuelCost / $totalPax, 2) : 0.0,
                'best_route' => $routesData[0]['ruta_label'] ?? 'N/A',
                'best_route_profit' => $routesData[0]['net_profit'] ?? 0.0,
                'cargo_excluded' => $isCargoExcluded,
            ],
            'routesData' => $routesData,
            'rutas' => $allRutas,
        ]);
    }

    // =========================================================================
    // 2. FACTOR OCUPACIONAL
    // =========================================================================
    public function ocupacion(Request $request): Response
    {
        $this->authorizeComercial($request);

        $latest = Vuelo::where('tipo_vuelo', 'comercial')->orderByDesc('fecha_operacion')->value('fecha_operacion');
        $refDate = $latest ? Carbon::parse($latest) : Carbon::today();
        $period = $this->resolvePeriod($request, $refDate, 'month');
        $startDate = $period['startDate'];
        $endDate = $period['endDate'];
        $rutaId = trim((string) $request->query('ruta', ''));

        $excludedRouteIds = Ruta::getExcludedOccupancyRouteIds();

        $vuelosQuery = Vuelo::with(['ruta', 'detalleVueloPasajeros.rutaComercial'])
            ->fisicos()
            ->where('tipo_vuelo', 'comercial')
            ->whereBetween('fecha_operacion', [$startDate, $endDate]);

        if ($rutaId !== '' && ctype_digit($rutaId)) {
            $vuelosQuery->where('ruta_id', (int) $rutaId);
        } else {
            $vuelosQuery->whereNotIn('ruta_id', $excludedRouteIds);
        }

        $vuelos = $vuelosQuery->orderBy('fecha_operacion', 'asc')->orderBy('hora_despegue', 'asc')->get();

        $totalFlights = $vuelos->count();
        $totalPropios = (int) $vuelos->sum('total_pax');
        $totalInfantes = (int) $vuelos->sum('pax_infantes');
        $totalTransito = (int) $vuelos->sum('pax_transito');
        $totalAsientos = (int) $vuelos->sum(fn ($v) => $v->asientos_ocupados);
        $totalCapacity = $totalFlights * 70;
        $globalOccupancy = $totalCapacity > 0 ? round(($totalAsientos / $totalCapacity) * 100, 1) : 0.0;

        $groupMonthly = ($period['filters']['modo'] === 'year')
            || (Carbon::parse($startDate)->diffInDays(Carbon::parse($endDate)) > 62);

        $trendMap = [];
        foreach ($vuelos as $v) {
            $dt = Carbon::parse($v->fecha_operacion);
            $k = $groupMonthly ? $dt->format('Y-m') : $dt->format('Y-m-d');
            if (!isset($trendMap[$k])) {
                $trendMap[$k] = [
                    'key' => $k,
                    'label' => $groupMonthly ? ((self::MESES_CORTO[$dt->month] ?? $dt->month) . ' ' . $dt->format('y')) : $dt->format('d/m'),
                    'flights' => 0,
                    'asientos' => 0,
                ];
            }
            $trendMap[$k]['flights']++;
            $trendMap[$k]['asientos'] += $v->asientos_ocupados;
        }
        ksort($trendMap);
        $trendChart = array_values(array_map(function ($t) {
            $cap = $t['flights'] * 70;
            return [
                'key' => $t['key'],
                'label' => $t['label'],
                'flights' => $t['flights'],
                'asientos' => $t['asientos'],
                'capacidad' => $cap,
                'ocupacion_pct' => $cap > 0 ? round(($t['asientos'] / $cap) * 100, 1) : 0.0,
            ];
        }, $trendMap));

        // By route
        $rutasQuery = Ruta::orderBy('sort_order')->orderBy('origen')->orderBy('destino');
        if ($rutaId === '') {
            $rutasQuery->whereNotIn('id', $excludedRouteIds);
        }
        $routesData = [];
        foreach ($rutasQuery->get() as $ruta) {
            $rv = $vuelos->where('ruta_id', $ruta->id);
            $cnt = $rv->count();
            if ($cnt > 0) {
                $as = (int) $rv->sum(fn ($v) => $v->asientos_ocupados);
                $cap = $cnt * 70;
                $routesData[] = [
                    'ruta_id' => (int) $ruta->id,
                    'ruta_label' => strtoupper($ruta->origen) . ' → ' . strtoupper($ruta->destino),
                    'flights_count' => $cnt,
                    'asientos' => $as,
                    'capacity' => $cap,
                    'factor_ocupacion' => round(($as / $cap) * 100, 1),
                ];
            }
        }
        usort($routesData, fn ($a, $b) => $b['factor_ocupacion'] <=> $a['factor_ocupacion']);

        // By departure hour block
        $hourlyMap = [];
        foreach ($vuelos as $v) {
            if (empty($v->hora_despegue)) {
                continue;
            }
            $hk = substr((string) $v->hora_despegue, 0, 2) . ':00';
            if (!isset($hourlyMap[$hk])) {
                $hourlyMap[$hk] = ['hora' => $hk, 'flights_count' => 0, 'asientos' => 0];
            }
            $hourlyMap[$hk]['flights_count']++;
            $hourlyMap[$hk]['asientos'] += $v->asientos_ocupados;
        }
        ksort($hourlyMap);
        $hourlyChart = array_values(array_map(function ($h) {
            $cap = $h['flights_count'] * 70;
            return [
                'hora' => $h['hora'],
                'flights_count' => $h['flights_count'],
                'asientos' => $h['asientos'],
                'capacity' => $cap,
                'factor_ocupacion' => $cap > 0 ? round(($h['asientos'] / $cap) * 100, 1) : 0.0,
            ];
        }, $hourlyMap));

        // Flight rows (newest first for readability)
        $vuelosDetalle = $vuelos->sortByDesc('fecha_operacion')->values()->map(function (Vuelo $v) {
            $as = $v->asientos_ocupados;
            $desglose = $v->getDesglosePropioPorRuta();
            $desgloseTxt = !empty($desglose)
                ? collect($desglose)->map(fn ($d) => "{$d['pax']} {$d['label']}")->implode(' · ')
                : '';

            return [
                'id' => (int) $v->id,
                'numero_vuelo' => (string) $v->numero_vuelo,
                'fecha' => $v->fecha_operacion->format('Y-m-d'),
                'fecha_fmt' => $v->fecha_operacion->format('d/m/Y'),
                'hora' => $v->hora_despegue ? Carbon::parse($v->hora_despegue)->format('H:i') : '—',
                'ruta_label' => $v->ruta ? (strtoupper($v->ruta->origen) . ' → ' . strtoupper($v->ruta->destino)) : '—',
                'propios' => (int) ($v->total_pax ?? 0),
                'infantes' => (int) ($v->pax_infantes ?? 0),
                'desglose_txt' => $desgloseTxt,
                'transito' => (int) ($v->pax_transito ?? 0),
                'detalle_transito' => (string) ($v->detalle_transito ?? ''),
                'asientos' => $as,
                'factor_ocupacion' => round(($as / 70) * 100, 1),
            ];
        })->all();

        $rutasOpt = Ruta::directas()->orderBy('origen')->orderBy('destino')->get(['id', 'origen', 'destino'])
            ->map(fn (Ruta $r) => ['id' => (int) $r->id, 'label' => strtoupper($r->origen) . ' → ' . strtoupper($r->destino)])
            ->values()->all();

        return Inertia::render('Analisis/Ocupacion', [
            'filters' => [
                ...$period['filters'],
                'ruta' => $rutaId,
            ],
            'rangeLabel' => [
                ...$period['rangeLabel'],
                'group_monthly' => $groupMonthly,
            ],
            'kpis' => [
                'global_occupancy' => $globalOccupancy,
                'total_flights' => $totalFlights,
                'total_asientos' => $totalAsientos,
                'total_capacity' => $totalCapacity,
                'total_propios' => $totalPropios,
                'total_infantes' => $totalInfantes,
                'total_transito' => $totalTransito,
            ],
            'trendChart' => $trendChart,
            'routesData' => $routesData,
            'hourlyChart' => $hourlyChart,
            'vuelosDetalle' => $vuelosDetalle,
            'rutas' => $rutasOpt,
        ]);
    }

    // =========================================================================
    // 3. TRÁFICO Y TARIFAS
    // =========================================================================
    public function traficoTarifas(Request $request): Response
    {
        $this->authorizeComercial($request);

        $latest = Vuelo::orderByDesc('fecha_operacion')->value('fecha_operacion');
        $refDate = $latest ? Carbon::parse($latest) : Carbon::today();
        $period = $this->resolvePeriod($request, $refDate, 'month');
        $startDate = $period['startDate'];
        $endDate = $period['endDate'];

        $tipo = trim((string) $request->query('tipo', 'all'));
        if (!in_array($tipo, ['all', 'comercial', 'especial'], true)) {
            $tipo = 'all';
        }

        $vuelosQuery = Vuelo::with('ruta')->whereBetween('fecha_operacion', [$startDate, $endDate]);
        if ($tipo === 'all') {
            $vuelosQuery->whereIn('tipo_vuelo', ['comercial', 'especial']);
        } else {
            $vuelosQuery->where('tipo_vuelo', $tipo);
        }
        $vuelos = $vuelosQuery->get();

        $totalPax = (int) $vuelos->sum('total_pax');
        $totalVuelos = $vuelos->count();

        $excludedRouteIds = Ruta::getExcludedOccupancyRouteIds();
        $occVuelos = $vuelos->reject(fn ($v) => $v->es_conexion_virtual || in_array($v->ruta_id, $excludedRouteIds));
        $occAsientos = $occVuelos->sum(fn ($v) => $v->asientos_ocupados);
        $occCnt = $occVuelos->count();
        $totalOccupancy = $occCnt > 0 ? round(($occAsientos / ($occCnt * 70)) * 100, 1) : 0.0;

        $routesData = $vuelos->groupBy('ruta_id')->map(function ($items) {
            $first = $items->first();
            $label = $first && $first->ruta ? $first->ruta->ruta_completa : 'Sin Ruta';
            $cnt = $items->count();
            $pax = (int) $items->sum('total_pax');
            $as = $items->sum(fn ($v) => $v->asientos_ocupados);
            return [
                'ruta_label' => $label,
                'flights_count' => $cnt,
                'total_pax' => $pax,
                'avg_pax' => $cnt > 0 ? round($pax / $cnt, 1) : 0.0,
                'factor_ocupacion' => $cnt > 0 ? round(($as / ($cnt * 70)) * 100, 1) : 0.0,
            ];
        })->sortByDesc('total_pax')->values()->all();

        $vueloIds = $vuelos->pluck('id')->all();
        $gruposDist = [];
        $tiposDist = [];

        if (!empty($vueloIds)) {
            $detalles = DetalleVueloPasajero::with(['claseTarifaria.grupoTarifario', 'tipoPasajero'])
                ->whereIn('vuelo_id', $vueloIds)
                ->get();
            $totSold = (int) $detalles->sum('cantidad');

            $gruposDist = $detalles->groupBy(fn ($d) => $d->claseTarifaria?->grupoTarifario?->nombre ?? 'Sin Grupo')
                ->map(function ($items, $name) use ($totSold) {
                    $qty = (int) $items->sum('cantidad');
                    return [
                        'nombre' => (string) $name,
                        'cantidad' => $qty,
                        'porcentaje' => $totSold > 0 ? round(($qty / $totSold) * 100, 1) : 0.0,
                    ];
                })->sortByDesc('cantidad')->values()->all();

            $tiposDist = $detalles->groupBy(fn ($d) => $d->tipoPasajero?->descripcion ?? 'Sin Categoría')
                ->map(function ($items, $name) use ($totSold) {
                    $qty = (int) $items->sum('cantidad');
                    return [
                        'nombre' => (string) $name,
                        'cantidad' => $qty,
                        'porcentaje' => $totSold > 0 ? round(($qty / $totSold) * 100, 1) : 0.0,
                    ];
                })->sortByDesc('cantidad')->values()->all();
        }

        return Inertia::render('Analisis/TraficoTarifas', [
            'filters' => [
                ...$period['filters'],
                'tipo' => $tipo,
            ],
            'rangeLabel' => $period['rangeLabel'],
            'kpis' => [
                'total_pax' => $totalPax,
                'total_vuelos' => $totalVuelos,
                'total_occupancy' => $totalOccupancy,
                'avg_pax' => $totalVuelos > 0 ? round($totalPax / $totalVuelos, 1) : 0.0,
                'top_route' => $routesData[0]['ruta_label'] ?? 'N/A',
                'top_group' => $gruposDist[0]['nombre'] ?? 'N/A',
            ],
            'routesData' => $routesData,
            'gruposDist' => $gruposDist,
            'tiposDist' => $tiposDist,
        ]);
    }

    // =========================================================================
    // 4. VUELOS ESPECIALES
    // =========================================================================
    public function especiales(Request $request): Response
    {
        $this->authorizeComercial($request);

        $latest = Vuelo::where('tipo_vuelo', 'especial')->orderByDesc('fecha_operacion')->value('fecha_operacion');
        $refDate = $latest ? Carbon::parse($latest) : Carbon::today();
        $period = $this->resolvePeriod($request, $refDate, 'year');
        $startDate = $period['startDate'];
        $endDate = $period['endDate'];

        $vuelos = Vuelo::with('ruta')
            ->where('tipo_vuelo', 'especial')
            ->whereBetween('fecha_operacion', [$startDate, $endDate])
            ->orderByDesc('fecha_operacion')
            ->get();

        $totalFlights = $vuelos->count();
        $totalPax = (int) $vuelos->sum('total_pax');
        $totalIncome = round((float) $vuelos->sum('ingreso_total'), 2);
        $totalFuel = round((float) $vuelos->sum('costo_combustible'), 2);
        $netProfit = round($totalIncome - $totalFuel, 2);
        $margin = $totalIncome > 0 ? round(($netProfit / $totalIncome) * 100, 1) : 0.0;

        $flightsData = $vuelos->map(function (Vuelo $f) {
            $rev = round((float) $f->ingreso_total, 2);
            $fuel = round((float) ($f->costo_combustible ?? 0), 2);
            $net = round($rev - $fuel, 2);
            return [
                'id' => (int) $f->id,
                'numero_vuelo' => (string) $f->numero_vuelo,
                'fecha_fmt' => $f->fecha_operacion?->format('d/m/Y') ?? '—',
                'ruta_label' => $f->ruta ? (strtoupper($f->ruta->origen) . ' → ' . strtoupper($f->ruta->destino)) : '—',
                'pax' => (int) ($f->total_pax ?? 0),
                'revenue' => $rev,
                'fuel_cost' => $fuel,
                'net_profit' => $net,
                'margin' => $rev > 0 ? round(($net / $rev) * 100, 1) : 0.0,
            ];
        })->values()->all();

        return Inertia::render('Analisis/Especiales', [
            'filters' => $period['filters'],
            'rangeLabel' => $period['rangeLabel'],
            'kpis' => [
                'total_flights' => $totalFlights,
                'total_pax' => $totalPax,
                'total_income' => $totalIncome,
                'total_fuel' => $totalFuel,
                'net_profit' => $netProfit,
                'margin' => $margin,
                'avg_revenue' => $totalFlights > 0 ? round($totalIncome / $totalFlights, 2) : 0.0,
            ],
            'flightsData' => $flightsData,
        ]);
    }

    // =========================================================================
    // 5. VUELOS CHÁRTER (RENTABILIDAD CONTRATOS VS COMBUSTIBLE)
    // =========================================================================
    public function charter(Request $request): Response
    {
        $this->authorizeCharter($request);

        $latestV = Vuelo::where('tipo_vuelo', 'charter')->orderByDesc('fecha_operacion')->value('fecha_operacion');
        $latestC = ContratoCharter::orderByDesc('fecha_contrato')->value('fecha_contrato');
        $refRaw = max((string) $latestV, (string) $latestC);
        $refDate = $refRaw ? Carbon::parse($refRaw) : Carbon::today();
        $period = $this->resolvePeriod($request, $refDate, 'year');
        $startDate = $period['startDate'];
        $endDate = $period['endDate'];

        $vuelos = Vuelo::with('ruta')
            ->where('tipo_vuelo', 'charter')
            ->whereBetween('fecha_operacion', [$startDate, $endDate])
            ->orderByDesc('fecha_operacion')
            ->get();

        $contracts = ContratoCharter::whereBetween('fecha_contrato', [$startDate, $endDate])
            ->orderByDesc('fecha_contrato')
            ->get();

        $totalContracts = $contracts->count();
        $totalFlights = $vuelos->count();
        $totalPax = (int) $vuelos->sum('total_pax');
        $totalIncome = round((float) $contracts->sum('monto_total'), 2);
        $totalFuel = round((float) $vuelos->sum('costo_combustible'), 2);
        $netProfit = round($totalIncome - $totalFuel, 2);
        $margin = $totalIncome > 0 ? round(($netProfit / $totalIncome) * 100, 1) : 0.0;

        // Monthly chart combining contract revenue vs charter fuel
        $monthlyMap = [];
        foreach ($contracts as $c) {
            if (!$c->fecha_contrato) {
                continue;
            }
            $dt = Carbon::parse($c->fecha_contrato);
            $ym = $dt->format('Y-m');
            if (!isset($monthlyMap[$ym])) {
                $monthlyMap[$ym] = [
                    'key' => $ym,
                    'label' => (self::MESES_CORTO[$dt->month] ?? $dt->month) . ' ' . $dt->format('y'),
                    'ingresos_cents' => 0,
                    'combustible_cents' => 0,
                ];
            }
            $monthlyMap[$ym]['ingresos_cents'] += (int) round((float) $c->monto_total * 100);
        }
        foreach ($vuelos as $v) {
            if (!$v->fecha_operacion) {
                continue;
            }
            $dt = Carbon::parse($v->fecha_operacion);
            $ym = $dt->format('Y-m');
            if (!isset($monthlyMap[$ym])) {
                $monthlyMap[$ym] = [
                    'key' => $ym,
                    'label' => (self::MESES_CORTO[$dt->month] ?? $dt->month) . ' ' . $dt->format('y'),
                    'ingresos_cents' => 0,
                    'combustible_cents' => 0,
                ];
            }
            $monthlyMap[$ym]['combustible_cents'] += (int) round((float) ($v->costo_combustible ?? 0) * 100);
        }
        ksort($monthlyMap);
        $monthlyChart = array_values(array_map(function ($m) {
            $ing = round($m['ingresos_cents'] / 100, 2);
            $comb = round($m['combustible_cents'] / 100, 2);
            return [
                'label' => $m['label'],
                'ingresos' => $ing,
                'combustible' => $comb,
                'utilidad' => round($ing - $comb, 2),
            ];
        }, $monthlyMap));

        $contractsData = $contracts->map(fn (ContratoCharter $c) => [
            'id' => (int) $c->id,
            'numero_contrato' => (string) $c->numero_contrato,
            'cliente' => (string) $c->cliente,
            'fecha_fmt' => $c->fecha_contrato?->format('d/m/Y') ?? '—',
            'monto_total' => round((float) $c->monto_total, 2),
        ])->values()->all();

        $flightsData = $vuelos->map(fn (Vuelo $f) => [
            'id' => (int) $f->id,
            'numero_vuelo' => (string) $f->numero_vuelo,
            'fecha_fmt' => $f->fecha_operacion?->format('d/m/Y') ?? '—',
            'ruta_label' => $f->ruta ? (strtoupper($f->ruta->origen) . ' → ' . strtoupper($f->ruta->destino)) : '—',
            'pax' => (int) ($f->total_pax ?? 0),
            'litros' => round((float) ($f->cantidad_suministrada_gls ?? 0), 2),
            'fuel_cost' => round((float) ($f->costo_combustible ?? 0), 2),
        ])->values()->all();

        return Inertia::render('Analisis/Charter', [
            'filters' => $period['filters'],
            'rangeLabel' => $period['rangeLabel'],
            'kpis' => [
                'total_contracts' => $totalContracts,
                'total_flights' => $totalFlights,
                'total_pax' => $totalPax,
                'total_income' => $totalIncome,
                'total_fuel' => $totalFuel,
                'net_profit' => $netProfit,
                'margin' => $margin,
                'avg_contract' => $totalContracts > 0 ? round($totalIncome / $totalContracts, 2) : 0.0,
            ],
            'monthlyChart' => $monthlyChart,
            'contractsData' => $contractsData,
            'flightsData' => $flightsData,
        ]);
    }
}
