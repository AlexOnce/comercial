<?php

namespace App\Http\Controllers\App;

use App\Filament\Resources\Cargas\Pages\ListCargas;
use App\Http\Controllers\Controller;
use App\Models\Carga;
use App\Models\Ruta;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class CargaController extends Controller
{
    private const MESES = [
        1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
        5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
        9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre',
    ];

    private const MESES_CORTO = [
        1 => 'Ene', 2 => 'Feb', 3 => 'Mar', 4 => 'Abr',
        5 => 'May', 6 => 'Jun', 7 => 'Jul', 8 => 'Ago',
        9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Dic',
    ];

    private function authorizeView(Request $request): void
    {
        $u = $request->user();
        abort_unless($u && ($u->isAdmin() || $u->isCarga() || $u->isComercial() || $u->isConsulta()), 403);
    }

    private function authorizeEdit(Request $request): void
    {
        $u = $request->user();
        abort_unless($u && ($u->isAdmin() || $u->isCarga() || $u->isComercial()), 403);
    }

    private function availableYears(int $selectedYear): array
    {
        $years = Carga::selectRaw('DISTINCT anio')
            ->orderByDesc('anio')
            ->pluck('anio')
            ->map(fn ($y) => (int) $y)
            ->all();

        $curYear = (int) date('Y');
        foreach ([$curYear, $curYear + 1, $selectedYear] as $y) {
            if (!in_array($y, $years, true)) {
                $years[] = $y;
            }
        }
        rsort($years);
        return $years;
    }

    // =========================================================================
    // 1. REGISTRO DE CARGA (VISTA MENSUAL + EDICIÓN EN LOTE)
    // =========================================================================
    public function registro(Request $request): Response
    {
        $this->authorizeView($request);

        $latest = Carga::orderBy('anio', 'desc')->orderBy('mes', 'desc')->first();
        $defaultYear = $latest ? (int) $latest->anio : (int) date('Y');
        $defaultMonth = $latest ? (int) $latest->mes : (int) date('n');

        $year = (int) $request->query('anio', (string) $defaultYear);
        $month = (int) $request->query('mes', (string) $defaultMonth);
        if ($month < 1 || $month > 12) {
            $month = $defaultMonth;
        }

        // Next unregistered period for "+ Nuevo Registro Mensual"
        if ($latest) {
            $nextMonth = (int) $latest->mes + 1;
            $nextYear = (int) $latest->anio;
            if ($nextMonth > 12) {
                $nextMonth = 1;
                $nextYear++;
            }
        } else {
            $nextYear = (int) date('Y');
            $nextMonth = (int) date('n');
        }

        // 12-month status bar for selected year (pure cent summation)
        $yearSummary = Carga::where('anio', $year)
            ->select(
                'mes',
                DB::raw('COUNT(*) as rutas_count'),
                DB::raw('ROUND(SUM(peso_kg), 2) as total_kg'),
                DB::raw('ROUND(SUM(ingresos_bs), 2) as total_bs')
            )
            ->groupBy('mes')
            ->get()
            ->keyBy('mes');

        $monthsStatus = [];
        for ($m = 1; $m <= 12; $m++) {
            $r = $yearSummary->get($m);
            $kg = $r ? round((float) $r->total_kg, 2) : 0.0;
            $bs = $r ? round((float) $r->total_bs, 2) : 0.0;
            $monthsStatus[] = [
                'mes' => $m,
                'short' => self::MESES_CORTO[$m],
                'name' => self::MESES[$m],
                'has_data' => $r !== null && ($kg > 0 || $bs > 0),
                'rutas_count' => $r ? (int) $r->rutas_count : 0,
                'total_kg' => $kg,
                'total_bs' => $bs,
            ];
        }

        // Unique Origin -> Destination routes (no transbordos / via)
        $uniqueRutas = ListCargas::getUniqueCargoRutas();
        $uniqueById = $uniqueRutas->keyBy('id');

        $existing = Carga::where('anio', $year)
            ->where('mes', $month)
            ->get()
            ->keyBy('ruta_id');

        // Include any historical route_id not in canonical set
        $extraIds = array_diff($existing->keys()->all(), $uniqueById->keys()->all());
        if (!empty($extraIds)) {
            foreach (Ruta::whereIn('id', $extraIds)->get() as $extra) {
                $uniqueRutas->push($extra);
            }
        }

        $activeRows = [];
        $availableRoutes = [];
        $totalKgCents = 0;
        $totalBsCents = 0;

        foreach ($uniqueRutas as $ruta) {
            $ori = strtoupper((string) $ruta->origen);
            $dst = strtoupper((string) $ruta->destino);
            $oriCity = ListCargas::$cityNames[$ori] ?? $ori;
            $dstCity = ListCargas::$cityNames[$dst] ?? $dst;
            $label = "{$ori} → {$dst}";

            $rec = $existing->get($ruta->id);
            $kg = $rec ? round((float) $rec->peso_kg, 2) : 0.0;
            $bs = $rec ? round((float) $rec->ingresos_bs, 2) : 0.0;

            $routePayload = [
                'ruta_id' => (int) $ruta->id,
                'origen' => $ori,
                'destino' => $dst,
                'ori_city' => $oriCity,
                'dst_city' => $dstCity,
                'label' => $label,
                'full_label' => "{$label} · {$oriCity} → {$dstCity}",
                'peso_kg' => $kg,
                'ingresos_bs' => $bs,
            ];

            if ($kg > 0 || $bs > 0) {
                $totalKgCents += (int) round($kg * 100);
                $totalBsCents += (int) round($bs * 100);
                $activeRows[] = $routePayload;
            } else {
                $availableRoutes[] = $routePayload;
            }
        }

        usort($activeRows, fn ($a, $b) => $b['ingresos_bs'] <=> $a['ingresos_bs']);

        $totalKg = round($totalKgCents / 100, 2);
        $totalBs = round($totalBsCents / 100, 2);

        // Previous month comparison
        $prevMonth = $month - 1;
        $prevYear = $year;
        if ($prevMonth < 1) {
            $prevMonth = 12;
            $prevYear--;
        }
        $prevKg = round((float) Carga::where('anio', $prevYear)->where('mes', $prevMonth)->sum('peso_kg'), 2);
        $prevBs = round((float) Carga::where('anio', $prevYear)->where('mes', $prevMonth)->sum('ingresos_bs'), 2);

        $kgDeltaPct = $prevKg > 0 ? round((($totalKg - $prevKg) / $prevKg) * 100, 1) : null;
        $bsDeltaPct = $prevBs > 0 ? round((($totalBs - $prevBs) / $prevBs) * 100, 1) : null;

        $user = $request->user();

        return Inertia::render('Carga/Registro', [
            'canEdit' => $user->isAdmin() || $user->isCarga() || $user->isComercial(),
            'filters' => [
                'year' => $year,
                'month' => $month,
                'monthName' => self::MESES[$month] ?? (string) $month,
                'years' => $this->availableYears($year),
            ],
            'latestPeriod' => $latest ? [
                'year' => (int) $latest->anio,
                'month' => (int) $latest->mes,
                'label' => (self::MESES[(int) $latest->mes] ?? $latest->mes) . ' ' . $latest->anio,
            ] : null,
            'nextPeriod' => [
                'year' => $nextYear,
                'month' => $nextMonth,
            ],
            'monthsStatus' => $monthsStatus,
            'rows' => $activeRows,
            'availableRoutes' => $availableRoutes,
            'allUniqueRoutes' => $uniqueRutas->map(function (Ruta $r) {
                $ori = strtoupper((string) $r->origen);
                $dst = strtoupper((string) $r->destino);
                $oriCity = ListCargas::$cityNames[$ori] ?? $ori;
                $dstCity = ListCargas::$cityNames[$dst] ?? $dst;
                return [
                    'ruta_id' => (int) $r->id,
                    'origen' => $ori,
                    'destino' => $dst,
                    'ori_city' => $oriCity,
                    'dst_city' => $dstCity,
                    'label' => "{$ori} → {$dst}",
                    'full_label' => "{$ori} → {$dst} · {$oriCity} → {$dstCity}",
                ];
            })->values()->all(),
            'summary' => [
                'active_count' => count($activeRows),
                'total_kg' => $totalKg,
                'total_bs' => $totalBs,
                'avg_bs_per_kg' => $totalKg > 0 ? round($totalBs / $totalKg, 2) : 0.0,
                'prev_month_label' => (self::MESES_CORTO[$prevMonth] ?? $prevMonth) . ' ' . $prevYear,
                'prev_kg' => $prevKg,
                'prev_bs' => $prevBs,
                'kg_delta_pct' => $kgDeltaPct,
                'bs_delta_pct' => $bsDeltaPct,
                'leader_route' => $activeRows[0]['label'] ?? null,
                'leader_bs' => $activeRows[0]['ingresos_bs'] ?? 0.0,
            ],
        ]);
    }

    /**
     * Endpoint JSON auxiliar para precargar el modal "+ Nuevo Registro Mensual" al cambiar año/mes.
     */
    public function monthData(Request $request): JsonResponse
    {
        $this->authorizeView($request);

        $year = (int) $request->query('anio', date('Y'));
        $month = (int) $request->query('mes', date('n'));

        $existing = Carga::where('anio', $year)
            ->where('mes', $month)
            ->get(['ruta_id', 'peso_kg', 'ingresos_bs'])
            ->mapWithKeys(fn ($c) => [
                (int) $c->ruta_id => [
                    'peso_kg' => round((float) $c->peso_kg, 2),
                    'ingresos_bs' => round((float) $c->ingresos_bs, 2),
                ],
            ]);

        return response()->json([
            'anio' => $year,
            'mes' => $month,
            'existing' => $existing,
        ]);
    }

    public function saveMonth(Request $request): RedirectResponse
    {
        $this->authorizeEdit($request);

        $validated = $request->validate([
            'anio' => ['required', 'integer', 'min:2020', 'max:2040'],
            'mes' => ['required', 'integer', 'min:1', 'max:12'],
            'mode' => ['nullable', 'in:replace,merge'],
            'items' => ['present', 'array'],
            'items.*.ruta_id' => ['required', 'integer', 'exists:rutas,id'],
            'items.*.peso_kg' => ['nullable', 'numeric', 'min:0'],
            'items.*.ingresos_bs' => ['nullable', 'numeric', 'min:0'],
        ]);

        $year = (int) $validated['anio'];
        $month = (int) $validated['mes'];
        $mode = $validated['mode'] ?? 'replace';

        $saved = 0;
        $deleted = 0;
        $totalKgCents = 0;
        $totalBsCents = 0;

        DB::transaction(function () use ($validated, $year, $month, $mode, &$saved, &$deleted, &$totalKgCents, &$totalBsCents) {
            $touchedIds = [];

            foreach ($validated['items'] as $item) {
                $rutaId = (int) $item['ruta_id'];
                $peso = round(max(0, (float) ($item['peso_kg'] ?? 0)), 2);
                $ingresos = round(max(0, (float) ($item['ingresos_bs'] ?? 0)), 2);
                $touchedIds[] = $rutaId;

                if ($peso > 0 || $ingresos > 0) {
                    Carga::updateOrCreate(
                        [
                            'ruta_id' => $rutaId,
                            'anio' => $year,
                            'mes' => $month,
                        ],
                        [
                            'peso_kg' => $peso,
                            'ingresos_bs' => $ingresos,
                        ]
                    );
                    $saved++;
                    $totalKgCents += (int) round($peso * 100);
                    $totalBsCents += (int) round($ingresos * 100);
                } elseif ($mode === 'replace') {
                    $deleted += Carga::where('ruta_id', $rutaId)
                        ->where('anio', $year)
                        ->where('mes', $month)
                        ->delete();
                }
            }

            if ($mode === 'replace') {
                $q = Carga::where('anio', $year)->where('mes', $month);
                if (!empty($touchedIds)) {
                    $q->whereNotIn('ruta_id', $touchedIds);
                }
                $deleted += $q->delete();
            }
        });

        $monthName = self::MESES[$month] ?? (string) $month;
        $msg = "Carga de {$monthName} {$year} guardada: {$saved} rutas · "
            . number_format($totalKgCents / 100, 2) . ' Kg · Bs. '
            . number_format($totalBsCents / 100, 2)
            . ($deleted > 0 ? " ({$deleted} eliminadas)" : '') . '.';

        return redirect()
            ->route('app.carga.registro', ['anio' => $year, 'mes' => $month])
            ->with('success', $msg);
    }

    // =========================================================================
    // 2. REPORTE DE CARGA (MATRIZ ORIGEN → DESTINO + RECHARTS)
    // =========================================================================
    public function reporte(Request $request): Response
    {
        $this->authorizeView($request);

        $latest = Carga::orderBy('anio', 'desc')->orderBy('mes', 'desc')->first();
        $defaultYear = $latest ? (int) $latest->anio : (int) date('Y');

        $year = (int) $request->query('anio', (string) $defaultYear);
        $mesParam = (string) $request->query('mes', 'all');
        $selectedMonth = ($mesParam !== 'all' && ctype_digit($mesParam) && (int) $mesParam >= 1 && (int) $mesParam <= 12)
            ? (int) $mesParam
            : null;

        $cargas = Carga::with('ruta')->where('anio', $year)->get();

        // Monthly chart ALWAYS shows full-year active months (for trend context even if a single month is filtered)
        $monthlyChartMap = [];
        foreach ($cargas as $c) {
            if (!$c->ruta) {
                continue;
            }
            $m = (int) $c->mes;
            if (!isset($monthlyChartMap[$m])) {
                $monthlyChartMap[$m] = ['kg_cents' => 0, 'bs_cents' => 0, 'rutas' => []];
            }
            $kgC = (int) round((float) $c->peso_kg * 100);
            $bsC = (int) round((float) $c->ingresos_bs * 100);
            if ($kgC > 0 || $bsC > 0) {
                $monthlyChartMap[$m]['kg_cents'] += $kgC;
                $monthlyChartMap[$m]['bs_cents'] += $bsC;
                $pair = strtoupper((string) $c->ruta->origen) . '→' . strtoupper((string) $c->ruta->destino);
                $monthlyChartMap[$m]['rutas'][$pair] = true;
            }
        }
        ksort($monthlyChartMap);

        $monthlyChart = [];
        foreach ($monthlyChartMap as $m => $agg) {
            $kg = round($agg['kg_cents'] / 100, 2);
            $bs = round($agg['bs_cents'] / 100, 2);
            $monthlyChart[] = [
                'mes' => $m,
                'label' => self::MESES_CORTO[$m],
                'name' => self::MESES[$m],
                'peso_kg' => $kg,
                'ingresos_bs' => $bs,
                'rutas' => count($agg['rutas']),
                'bs_per_kg' => $kg > 0 ? round($bs / $kg, 2) : 0.0,
            ];
        }

        // Months included in the matrix table
        if ($selectedMonth !== null) {
            $activeMonthNums = [$selectedMonth];
        } else {
            $activeMonthNums = array_keys($monthlyChartMap);
            if (empty($activeMonthNums)) {
                $activeMonthNums = range(1, 12);
            }
        }

        $monthsMeta = array_map(fn ($m) => [
            'mes' => $m,
            'short' => self::MESES_CORTO[$m],
            'name' => self::MESES[$m],
        ], $activeMonthNums);

        $activeMonthLookup = array_flip($activeMonthNums);

        // Group strictly by unique Origin -> Destination pair (NO transbordos / via) and hide empty routes
        $byPair = [];
        foreach ($cargas as $cargo) {
            if (!$cargo->ruta) {
                continue;
            }
            $m = (int) $cargo->mes;
            if (!isset($activeMonthLookup[$m])) {
                continue;
            }

            $ori = strtoupper((string) $cargo->ruta->origen);
            $dst = strtoupper((string) $cargo->ruta->destino);
            $pairKey = "{$ori} → {$dst}";

            if (!isset($byPair[$pairKey])) {
                $byPair[$pairKey] = [
                    'origen' => $ori,
                    'destino' => $dst,
                    'ori_city' => ListCargas::$cityNames[$ori] ?? $ori,
                    'dst_city' => ListCargas::$cityNames[$dst] ?? $dst,
                    'label' => $pairKey,
                    'months' => [],
                    'total_kg_cents' => 0,
                    'total_bs_cents' => 0,
                ];
                foreach ($activeMonthNums as $mn) {
                    $byPair[$pairKey]['months'][$mn] = ['kg_cents' => 0, 'bs_cents' => 0];
                }
            }

            $kgC = (int) round((float) $cargo->peso_kg * 100);
            $bsC = (int) round((float) $cargo->ingresos_bs * 100);

            $byPair[$pairKey]['months'][$m]['kg_cents'] += $kgC;
            $byPair[$pairKey]['months'][$m]['bs_cents'] += $bsC;
            $byPair[$pairKey]['total_kg_cents'] += $kgC;
            $byPair[$pairKey]['total_bs_cents'] += $bsC;
        }

        $totalsByMonthCents = [];
        foreach ($activeMonthNums as $mn) {
            $totalsByMonthCents[$mn] = ['kg_cents' => 0, 'bs_cents' => 0];
        }
        $grandKgCents = 0;
        $grandBsCents = 0;

        $matrix = [];
        foreach ($byPair as $row) {
            if ($row['total_kg_cents'] <= 0 && $row['total_bs_cents'] <= 0) {
                continue;
            }

            $monthsFormatted = [];
            foreach ($activeMonthNums as $mn) {
                $kgC = $row['months'][$mn]['kg_cents'];
                $bsC = $row['months'][$mn]['bs_cents'];
                $totalsByMonthCents[$mn]['kg_cents'] += $kgC;
                $totalsByMonthCents[$mn]['bs_cents'] += $bsC;
                $monthsFormatted[(string) $mn] = [
                    'peso' => round($kgC / 100, 2),
                    'ingresos' => round($bsC / 100, 2),
                ];
            }

            $grandKgCents += $row['total_kg_cents'];
            $grandBsCents += $row['total_bs_cents'];

            $totKg = round($row['total_kg_cents'] / 100, 2);
            $totBs = round($row['total_bs_cents'] / 100, 2);

            $matrix[] = [
                'origen' => $row['origen'],
                'destino' => $row['destino'],
                'ori_city' => $row['ori_city'],
                'dst_city' => $row['dst_city'],
                'label' => $row['label'],
                'months' => $monthsFormatted,
                'total_peso' => $totKg,
                'total_ingresos' => $totBs,
                'bs_per_kg' => $totKg > 0 ? round($totBs / $totKg, 2) : 0.0,
            ];
        }

        usort($matrix, fn ($a, $b) => $b['total_ingresos'] <=> $a['total_ingresos']);

        $grandKg = round($grandKgCents / 100, 2);
        $grandBs = round($grandBsCents / 100, 2);

        $totalsByMonth = [];
        foreach ($activeMonthNums as $mn) {
            $totalsByMonth[(string) $mn] = [
                'peso' => round($totalsByMonthCents[$mn]['kg_cents'] / 100, 2),
                'ingresos' => round($totalsByMonthCents[$mn]['bs_cents'] / 100, 2),
            ];
        }

        // Top routes chart (enriched with share %)
        $topRoutesChart = array_map(function ($r) use ($grandBs, $grandKg) {
            return [
                'label' => $r['label'],
                'cities' => "{$r['ori_city']} → {$r['dst_city']}",
                'peso_kg' => $r['total_peso'],
                'ingresos_bs' => $r['total_ingresos'],
                'bs_per_kg' => $r['bs_per_kg'],
                'share_bs' => $grandBs > 0 ? round(($r['total_ingresos'] / $grandBs) * 100, 1) : 0.0,
                'share_kg' => $grandKg > 0 ? round(($r['total_peso'] / $grandKg) * 100, 1) : 0.0,
            ];
        }, array_slice($matrix, 0, 10));

        $best = $matrix[0] ?? null;

        return Inertia::render('Carga/Reporte', [
            'filters' => [
                'year' => $year,
                'month' => $selectedMonth ? (string) $selectedMonth : 'all',
                'years' => $this->availableYears($year),
            ],
            'months' => $monthsMeta,
            'matrix' => $matrix,
            'totalsByMonth' => $totalsByMonth,
            'grandTotal' => [
                'peso' => $grandKg,
                'ingresos' => $grandBs,
                'bs_per_kg' => $grandKg > 0 ? round($grandBs / $grandKg, 2) : 0.0,
                'rutas_count' => count($matrix),
            ],
            'bestRoute' => $best ? [
                'label' => $best['label'],
                'cities' => "{$best['ori_city']} → {$best['dst_city']}",
                'ingresos' => $best['total_ingresos'],
                'peso' => $best['total_peso'],
                'share_bs' => $grandBs > 0 ? round(($best['total_ingresos'] / $grandBs) * 100, 1) : 0.0,
            ] : null,
            'monthlyChart' => $monthlyChart,
            'topRoutesChart' => $topRoutesChart,
        ]);
    }
}
