<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\RegistroCombustible;
use App\Models\Ruta;
use App\Models\TarifaCombustible;
use App\Models\Vuelo;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class CombustibleController extends Controller
{
    private const MESES_CORTO = [
        1 => 'Ene', 2 => 'Feb', 3 => 'Mar', 4 => 'Abr',
        5 => 'May', 6 => 'Jun', 7 => 'Jul', 8 => 'Ago',
        9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Dic',
    ];

    private function authorizeView(Request $request): void
    {
        $u = $request->user();
        abort_unless($u && ($u->isAdmin() || $u->isCombustible() || $u->isConsulta()), 403);
    }

    private function authorizeEdit(Request $request): void
    {
        $u = $request->user();
        abort_unless($u && ($u->isAdmin() || $u->isCombustible()), 403);
    }

    private function airportsList(): array
    {
        $list = [];
        foreach (TarifaCombustible::$airportCatalog as $icao => $info) {
            $list[] = [
                'icao' => $icao,
                'iata' => $info['iata'],
                'city' => $info['city'],
                'name' => $info['name'],
                'es_nacional' => str_starts_with($icao, 'SL'),
                'label' => "{$icao} · {$info['city']} ({$info['iata']})",
            ];
        }
        return $list;
    }

    private function tarifasLookup(): array
    {
        $map = [];
        foreach (TarifaCombustible::all() as $t) {
            $ori = strtoupper(trim((string) $t->origen));
            $dst = strtoupper(trim((string) $t->destino));
            $map["{$ori}|{$dst}"] = round((float) $t->precio_por_litro, 2);
        }
        return $map;
    }

    private function rutasList(): array
    {
        return Ruta::orderBy('origen')->orderBy('destino')->get(['id', 'origen', 'destino', 'via'])
            ->map(fn (Ruta $r) => [
                'id' => (int) $r->id,
                'origen' => strtoupper((string) $r->origen),
                'destino' => strtoupper((string) $r->destino),
                'via' => (string) ($r->via ?? 'DIRECTO'),
                'label' => $r->ruta_completa,
            ])->values()->all();
    }

    // =========================================================================
    // 1. REGISTRO DE COMBUSTIBLE (LISTADO + CARGA RÁPIDA + CRUD INDIVIDUAL)
    // =========================================================================
    public function registro(Request $request): Response
    {
        $this->authorizeView($request);

        $desde = trim((string) $request->query('desde', ''));
        $hasta = trim((string) $request->query('hasta', ''));
        $rutaId = trim((string) $request->query('ruta', ''));
        $vueloSearch = trim((string) $request->query('vuelo', ''));
        $tipo = trim((string) $request->query('tipo', 'all'));
        $perPage = (int) $request->query('per_page', '25');
        if (!in_array($perPage, [15, 25, 50, 100], true)) {
            $perPage = 25;
        }

        $baseQuery = RegistroCombustible::query()
            ->join('vuelos', 'registros_combustible.vuelo_id', '=', 'vuelos.id')
            ->leftJoin('rutas', 'vuelos.ruta_id', '=', 'rutas.id');

        if ($desde !== '') {
            $baseQuery->whereDate('vuelos.fecha_operacion', '>=', $desde);
        }
        if ($hasta !== '') {
            $baseQuery->whereDate('vuelos.fecha_operacion', '<=', $hasta);
        }
        if ($rutaId !== '' && ctype_digit($rutaId)) {
            $baseQuery->where('vuelos.ruta_id', (int) $rutaId);
        }
        if ($vueloSearch !== '') {
            $baseQuery->where(function ($q) use ($vueloSearch) {
                $q->where('vuelos.numero_vuelo', 'like', "%{$vueloSearch}%")
                    ->orWhere('registros_combustible.combustible_origen', 'like', "%{$vueloSearch}%")
                    ->orWhere('registros_combustible.combustible_destino', 'like', "%{$vueloSearch}%");
            });
        }
        if (in_array($tipo, ['comercial', 'charter', 'especial'], true)) {
            $baseQuery->where('vuelos.tipo_vuelo', $tipo);
        }

        // Exact SQL summary over ALL matching rows
        $agg = (clone $baseQuery)
            ->selectRaw('COUNT(*) as cnt, COALESCE(SUM(registros_combustible.cantidad_suministrada_gls), 0) as sum_lts, COALESCE(SUM(registros_combustible.total_combustible), 0) as sum_bs')
            ->first();

        $totalCount = (int) ($agg->cnt ?? 0);
        $totalLitros = round((float) ($agg->sum_lts ?? 0), 2);
        $totalCosto = round((float) ($agg->sum_bs ?? 0), 2);

        $paginated = (clone $baseQuery)
            ->select([
                'registros_combustible.id',
                'registros_combustible.vuelo_id',
                'registros_combustible.combustible_origen',
                'registros_combustible.combustible_destino',
                'registros_combustible.cantidad_suministrada_gls',
                'registros_combustible.precio_por_litro',
                'registros_combustible.total_combustible',
                'vuelos.numero_vuelo',
                'vuelos.fecha_operacion',
                'vuelos.hora_despegue',
                'vuelos.tipo_vuelo',
                'vuelos.total_pax',
                'vuelos.ruta_id',
                'rutas.origen as ruta_origen',
                'rutas.destino as ruta_destino',
                'rutas.via as ruta_via',
            ])
            ->orderByDesc('vuelos.fecha_operacion')
            ->orderByDesc('registros_combustible.id')
            ->paginate($perPage)
            ->withQueryString();

        $rows = collect($paginated->items())->map(function ($r) {
            $ori = strtoupper((string) ($r->ruta_origen ?? ''));
            $dst = strtoupper((string) ($r->ruta_destino ?? ''));
            return [
                'id' => (int) $r->id,
                'vuelo_id' => (int) $r->vuelo_id,
                'numero_vuelo' => (string) ($r->numero_vuelo ?? ''),
                'fecha_operacion' => $r->fecha_operacion ? Carbon::parse($r->fecha_operacion)->format('Y-m-d') : '',
                'fecha_fmt' => $r->fecha_operacion ? Carbon::parse($r->fecha_operacion)->format('d/m/Y') : '—',
                'hora_despegue' => $r->hora_despegue ? Carbon::parse($r->hora_despegue)->format('H:i') : '',
                'tipo_vuelo' => (string) ($r->tipo_vuelo ?? 'comercial'),
                'total_pax' => (int) ($r->total_pax ?? 0),
                'ruta_id' => $r->ruta_id ? (int) $r->ruta_id : null,
                'ruta_label' => ($ori && $dst) ? "{$ori} → {$dst}" : 'Sin ruta',
                'combustible_origen' => (string) ($r->combustible_origen ?? ''),
                'combustible_destino' => (string) ($r->combustible_destino ?? ''),
                'litros' => round((float) $r->cantidad_suministrada_gls, 2),
                'precio_por_litro' => round((float) $r->precio_por_litro, 2),
                'total_combustible' => round((float) $r->total_combustible, 2),
            ];
        })->values()->all();

        $pendingCount = Vuelo::fisicos()->whereDoesntHave('registroCombustible')->count();
        $latestPendingDate = Vuelo::fisicos()
            ->whereDoesntHave('registroCombustible')
            ->orderByDesc('fecha_operacion')
            ->value('fecha_operacion');
        $latestLoadedDate = DB::table('registros_combustible as rc')
            ->join('vuelos as v', 'v.id', '=', 'rc.vuelo_id')
            ->max('v.fecha_operacion');

        $user = $request->user();

        return Inertia::render('Combustible/Registro', [
            'canEdit' => $user->isAdmin() || $user->isCombustible(),
            'filters' => [
                'desde' => $desde,
                'hasta' => $hasta,
                'ruta' => $rutaId,
                'vuelo' => $vueloSearch,
                'tipo' => $tipo,
                'per_page' => $perPage,
            ],
            'summary' => [
                'count' => $totalCount,
                'total_litros' => $totalLitros,
                'total_costo' => $totalCosto,
                'avg_litros' => $totalCount > 0 ? round($totalLitros / $totalCount, 2) : 0.0,
                'avg_precio' => $totalLitros > 0 ? round($totalCosto / $totalLitros, 2) : 0.0,
            ],
            'pendingInfo' => [
                'count' => $pendingCount,
                'latest_pending_date' => $latestPendingDate ? Carbon::parse($latestPendingDate)->format('Y-m-d') : date('Y-m-d'),
                'latest_loaded_date' => $latestLoadedDate ? Carbon::parse($latestLoadedDate)->format('d/m/Y') : 'Sin datos',
            ],
            'registros' => [
                'data' => $rows,
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'per_page' => $paginated->perPage(),
                'total' => $paginated->total(),
                'from' => $paginated->firstItem() ?? 0,
                'to' => $paginated->lastItem() ?? 0,
            ],
            'rutas' => $this->rutasList(),
            'airports' => $this->airportsList(),
            'tarifasLookup' => $this->tarifasLookup(),
        ]);
    }

    /**
     * JSON auxiliar para Carga Rápida por Fecha y buscador de vuelos en creación individual.
     */
    public function flightsForDate(Request $request): JsonResponse
    {
        $this->authorizeView($request);

        $fecha = trim((string) $request->query('fecha', ''));
        $onlyPending = filter_var($request->query('only_pending', 'true'), FILTER_VALIDATE_BOOLEAN);
        $search = trim((string) $request->query('q', ''));
        $rutaId = trim((string) $request->query('ruta', ''));

        $q = Vuelo::with(['ruta', 'registroCombustible'])
            ->fisicos()
            ->orderByDesc('fecha_operacion')
            ->orderBy('hora_despegue', 'asc')
            ->orderBy('id', 'asc');

        if ($fecha !== '') {
            $q->whereDate('fecha_operacion', $fecha);
        }
        if ($onlyPending) {
            $q->whereDoesntHave('registroCombustible');
        }
        if ($rutaId !== '' && ctype_digit($rutaId)) {
            $q->where('ruta_id', (int) $rutaId);
        }
        if ($search !== '') {
            $q->where('numero_vuelo', 'like', "%{$search}%");
        }

        $vuelos = $q->limit($fecha !== '' ? 100 : 40)->get();

        $items = $vuelos->map(function (Vuelo $v) {
            $oriIcao = TarifaCombustible::iataToIcao($v->ruta?->origen);
            $dstIcao = TarifaCombustible::iataToIcao($v->ruta?->destino);
            $precio = ($oriIcao && $dstIcao)
                ? TarifaCombustible::getPrecioParaTramo($oriIcao, $dstIcao)
                : 10.74;

            return [
                'vuelo_id' => (int) $v->id,
                'numero_vuelo' => (string) $v->numero_vuelo,
                'fecha_operacion' => $v->fecha_operacion?->format('Y-m-d') ?? '',
                'fecha_fmt' => $v->fecha_operacion?->format('d/m/Y') ?? '—',
                'hora_despegue' => $v->hora_despegue ? Carbon::parse($v->hora_despegue)->format('H:i') : '',
                'tipo_vuelo' => (string) ($v->tipo_vuelo ?? 'comercial'),
                'total_pax' => (int) ($v->total_pax ?? 0),
                'ruta_label' => $v->ruta ? "{$v->ruta->origen} → {$v->ruta->destino}" : 'Sin ruta',
                'has_fuel' => (bool) $v->registroCombustible,
                'combustible_origen' => $oriIcao ?? '',
                'combustible_destino' => $dstIcao ?? '',
                'precio_por_litro' => round((float) $precio, 2),
            ];
        })->values()->all();

        return response()->json(['vuelos' => $items]);
    }

    public function saveBatch(Request $request): RedirectResponse
    {
        $this->authorizeEdit($request);

        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.vuelo_id' => ['required', 'integer', 'exists:vuelos,id'],
            'items.*.combustible_origen' => ['nullable', 'string', 'max:10'],
            'items.*.combustible_destino' => ['nullable', 'string', 'max:10'],
            'items.*.cantidad_suministrada_gls' => ['nullable', 'numeric', 'min:0'],
            'items.*.precio_por_litro' => ['nullable', 'numeric', 'gt:0'],
        ]);

        $saved = 0;
        $totalLtsCents = 0;
        $totalBsCents = 0;
        $skippedAirports = 0;

        DB::transaction(function () use ($validated, &$saved, &$totalLtsCents, &$totalBsCents, &$skippedAirports) {
            foreach ($validated['items'] as $item) {
                $litros = round((float) ($item['cantidad_suministrada_gls'] ?? 0), 2);
                $vueloId = (int) $item['vuelo_id'];
                if ($litros <= 0) {
                    continue;
                }
                if (RegistroCombustible::where('vuelo_id', $vueloId)->exists()) {
                    continue;
                }

                $ori = strtoupper(trim((string) ($item['combustible_origen'] ?? '')));
                $dst = strtoupper(trim((string) ($item['combustible_destino'] ?? '')));
                if ($ori === '' || $dst === '') {
                    $skippedAirports++;
                    continue;
                }

                $precio = round((float) ($item['precio_por_litro'] ?? 10.74), 2);
                if ($precio <= 0) {
                    $precio = 10.74;
                }

                $reg = RegistroCombustible::create([
                    'vuelo_id' => $vueloId,
                    'combustible_origen' => $ori,
                    'combustible_destino' => $dst,
                    'cantidad_suministrada_gls' => $litros,
                    'precio_por_litro' => $precio,
                ]);

                $saved++;
                $totalLtsCents += (int) round((float) $reg->cantidad_suministrada_gls * 100);
                $totalBsCents += (int) round((float) $reg->total_combustible * 100);
            }
        });

        if ($saved === 0) {
            $msg = $skippedAirports > 0
                ? "Se omitieron {$skippedAirports} filas por faltar aeropuerto Origen/Destino (ICAO)."
                : 'No se ingresaron litros mayores a 0 (o los vuelos ya tenían registro).';
            return back()->with('error', $msg);
        }

        $extra = $skippedAirports > 0 ? " ({$skippedAirports} omitidos por faltar ICAO)" : '';
        return back()->with(
            'success',
            "Carga rápida completada: {$saved} registros · "
            . number_format($totalLtsCents / 100, 2) . ' Lts · Bs. '
            . number_format($totalBsCents / 100, 2) . $extra . '.'
        );
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeEdit($request);

        $validated = $request->validate([
            'vuelo_id' => ['required', 'integer', 'exists:vuelos,id'],
            'combustible_origen' => ['required', 'string', 'max:10'],
            'combustible_destino' => ['required', 'string', 'max:10'],
            'cantidad_suministrada_gls' => ['required', 'numeric', 'gt:0'],
            'precio_por_litro' => ['required', 'numeric', 'gt:0'],
        ]);

        $reg = RegistroCombustible::create([
            'vuelo_id' => (int) $validated['vuelo_id'],
            'combustible_origen' => strtoupper(trim($validated['combustible_origen'])),
            'combustible_destino' => strtoupper(trim($validated['combustible_destino'])),
            'cantidad_suministrada_gls' => round((float) $validated['cantidad_suministrada_gls'], 2),
            'precio_por_litro' => round((float) $validated['precio_por_litro'], 2),
        ]);

        return back()->with(
            'success',
            'Registro de combustible creado: ' . number_format((float) $reg->cantidad_suministrada_gls, 2)
            . ' Lts · Bs. ' . number_format((float) $reg->total_combustible, 2) . '.'
        );
    }

    public function update(Request $request, RegistroCombustible $registro): RedirectResponse
    {
        $this->authorizeEdit($request);

        $validated = $request->validate([
            'combustible_origen' => ['required', 'string', 'max:10'],
            'combustible_destino' => ['required', 'string', 'max:10'],
            'cantidad_suministrada_gls' => ['required', 'numeric', 'gt:0'],
            'precio_por_litro' => ['required', 'numeric', 'gt:0'],
        ]);

        $registro->update([
            'combustible_origen' => strtoupper(trim($validated['combustible_origen'])),
            'combustible_destino' => strtoupper(trim($validated['combustible_destino'])),
            'cantidad_suministrada_gls' => round((float) $validated['cantidad_suministrada_gls'], 2),
            'precio_por_litro' => round((float) $validated['precio_por_litro'], 2),
        ]);

        return back()->with(
            'success',
            'Registro actualizado: ' . number_format((float) $registro->cantidad_suministrada_gls, 2)
            . ' Lts · Bs. ' . number_format((float) $registro->total_combustible, 2) . '.'
        );
    }

    public function destroy(Request $request, RegistroCombustible $registro): RedirectResponse
    {
        $this->authorizeEdit($request);
        $registro->delete();

        return back()->with('success', 'Registro de combustible eliminado y vuelo sincronizado.');
    }

    // =========================================================================
    // 2. TARIFAS DE COMBUSTIBLE (AGRUPADAS IDA ⇄ VUELTA)
    // =========================================================================
    public function tarifas(Request $request): Response
    {
        $this->authorizeView($request);

        $all = TarifaCombustible::orderBy('origen')->orderBy('destino')->get();
        $grouped = [];

        foreach ($all as $t) {
            $key = $t->ruta_comercial;
            if (!isset($grouped[$key])) {
                $grouped[$key] = [
                    'ruta' => $key,
                    'iata' => $t->ruta_iata,
                    'es_nacional' => $t->es_nacional,
                    'ida' => null,
                    'vuelta' => null,
                ];
            }

            $leg = [
                'id' => (int) $t->id,
                'origen' => strtoupper((string) $t->origen),
                'destino' => strtoupper((string) $t->destino),
                'origen_city' => $t->origen_info['city'],
                'destino_city' => $t->destino_info['city'],
                'origen_iata' => $t->origen_info['iata'],
                'destino_iata' => $t->destino_info['iata'],
                'precio_por_litro' => round((float) $t->precio_por_litro, 2),
            ];

            if (!$grouped[$key]['ida']) {
                $grouped[$key]['ida'] = $leg;
            } elseif (
                !$grouped[$key]['vuelta']
                && $leg['origen'] === $grouped[$key]['ida']['destino']
                && $leg['destino'] === $grouped[$key]['ida']['origen']
            ) {
                $grouped[$key]['vuelta'] = $leg;
            } else {
                $grouped[$key]['vuelta'] = $leg;
            }
        }

        $grupos = array_values(array_map(function ($g) {
            $idaP = $g['ida']['precio_por_litro'] ?? null;
            $vueP = $g['vuelta']['precio_por_litro'] ?? null;
            $g['has_mismatch'] = ($idaP !== null && $vueP !== null && abs($idaP - $vueP) > 0.001);
            $g['missing_return'] = ($g['ida'] !== null && $g['vuelta'] === null);
            return $g;
        }, $grouped));

        $user = $request->user();

        return Inertia::render('Combustible/Tarifas', [
            'canEdit' => $user->isAdmin() || $user->isCombustible(),
            'grupos' => $grupos,
            'stats' => [
                'rutas_count' => count($grupos),
                'tramos_count' => $all->count(),
                'nacionales' => count(array_filter($grupos, fn ($g) => $g['es_nacional'])),
                'internacionales' => count(array_filter($grupos, fn ($g) => !$g['es_nacional'])),
                'avg_precio' => $all->count() > 0 ? round((float) $all->avg('precio_por_litro'), 2) : 10.74,
            ],
            'airports' => $this->airportsList(),
        ]);
    }

    public function storeTarifa(Request $request): RedirectResponse
    {
        $this->authorizeEdit($request);

        $validated = $request->validate([
            'origen' => ['required', 'string', 'max:10'],
            'destino' => ['required', 'string', 'max:10', 'different:origen'],
            'precio_por_litro' => ['required', 'numeric', 'gt:0'],
            'crear_retorno' => ['boolean'],
        ]);

        $ori = strtoupper(trim($validated['origen']));
        $dst = strtoupper(trim($validated['destino']));
        $precio = round((float) $validated['precio_por_litro'], 2);

        TarifaCombustible::updateOrCreate(
            ['origen' => $ori, 'destino' => $dst],
            ['precio_por_litro' => $precio]
        );

        if (!empty($validated['crear_retorno'])) {
            TarifaCombustible::updateOrCreate(
                ['origen' => $dst, 'destino' => $ori],
                ['precio_por_litro' => $precio]
            );
        }

        return back()->with('success', "Tarifa {$ori} → {$dst} guardada en Bs. " . number_format($precio, 2) . '/lt.');
    }

    public function updateTarifa(Request $request, TarifaCombustible $tarifa): RedirectResponse
    {
        $this->authorizeEdit($request);

        $validated = $request->validate([
            'precio_por_litro' => ['required', 'numeric', 'gt:0'],
        ]);

        $precio = round((float) $validated['precio_por_litro'], 2);
        $tarifa->update(['precio_por_litro' => $precio]);

        return back()->with(
            'success',
            "Tarifa {$tarifa->origen} → {$tarifa->destino} actualizada a Bs. " . number_format($precio, 2) . '/lt (los registros históricos no fueron alterados).'
        );
    }

    public function equalizeTarifa(Request $request, TarifaCombustible $tarifa): RedirectResponse
    {
        $this->authorizeEdit($request);

        $precio = round((float) $tarifa->precio_por_litro, 2);
        TarifaCombustible::updateOrCreate(
            ['origen' => $tarifa->destino, 'destino' => $tarifa->origen],
            ['precio_por_litro' => $precio]
        );

        return back()->with(
            'success',
            "Retorno {$tarifa->destino} → {$tarifa->origen} igualado a Bs. " . number_format($precio, 2) . '/lt.'
        );
    }

    public function deleteTarifa(Request $request, TarifaCombustible $tarifa): RedirectResponse
    {
        $this->authorizeEdit($request);
        $label = "{$tarifa->origen} → {$tarifa->destino}";
        $tarifa->delete();

        return back()->with('success', "Tramo {$label} eliminado del tarifario.");
    }

    // =========================================================================
    // 3. REPORTE DE COMBUSTIBLE (CON RECHARTS INTERACTIVOS)
    // =========================================================================
    public function reporte(Request $request): Response
    {
        $this->authorizeView($request);

        $latestDateRaw = DB::table('registros_combustible as rc')
            ->join('vuelos as v', 'v.id', '=', 'rc.vuelo_id')
            ->max('v.fecha_operacion');
        $refDate = $latestDateRaw ? Carbon::parse($latestDateRaw) : Carbon::today();

        $mode = (string) $request->query('modo', 'month');
        if (!in_array($mode, ['day', 'week', 'month', 'year', 'range'], true)) {
            $mode = 'month';
        }

        $selectedDay = (string) $request->query('dia', $refDate->format('Y-m-d'));
        $selectedWeek = (string) $request->query('semana', $refDate->copy()->startOfWeek()->format('Y-m-d'));
        $selectedMonth = (string) $request->query('mes', $refDate->format('Y-m'));
        $selectedYear = (int) $request->query('anio', $refDate->format('Y'));
        $dateFrom = (string) $request->query('desde', $refDate->copy()->startOfMonth()->format('Y-m-d'));
        $dateTo = (string) $request->query('hasta', $refDate->format('Y-m-d'));
        $flightNumber = trim((string) $request->query('vuelo', ''));
        $rutaId = trim((string) $request->query('ruta', ''));
        $tipo = trim((string) $request->query('tipo', 'all'));
        $perPage = (int) $request->query('per_page', '25');
        if (!in_array($perPage, [15, 25, 50, 100], true)) {
            $perPage = 25;
        }

        // Compute date range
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

        $baseQuery = RegistroCombustible::query()
            ->join('vuelos', 'registros_combustible.vuelo_id', '=', 'vuelos.id')
            ->leftJoin('rutas', 'vuelos.ruta_id', '=', 'rutas.id')
            ->whereBetween('vuelos.fecha_operacion', [$startDate, $endDate]);

        if ($flightNumber !== '') {
            $baseQuery->where('vuelos.numero_vuelo', 'like', "%{$flightNumber}%");
        }
        if ($rutaId !== '' && ctype_digit($rutaId)) {
            $baseQuery->where('vuelos.ruta_id', (int) $rutaId);
        }
        if (in_array($tipo, ['comercial', 'charter', 'especial'], true)) {
            $baseQuery->where('vuelos.tipo_vuelo', $tipo);
        }

        // Pull all matching rows lightweight for exact cent-integer aggregations & charts
        $all = (clone $baseQuery)
            ->select([
                'registros_combustible.cantidad_suministrada_gls',
                'registros_combustible.total_combustible',
                'vuelos.fecha_operacion',
                'vuelos.tipo_vuelo',
                'rutas.origen as ruta_origen',
                'rutas.destino as ruta_destino',
                'rutas.via as ruta_via',
            ])
            ->get();

        $totLtsCents = 0;
        $totBsCents = 0;
        $totalVuelos = $all->count();

        $byRoute = [];
        $byTime = [];
        $byTipo = [
            'comercial' => ['cnt' => 0, 'lts_cents' => 0, 'bs_cents' => 0],
            'charter' => ['cnt' => 0, 'lts_cents' => 0, 'bs_cents' => 0],
            'especial' => ['cnt' => 0, 'lts_cents' => 0, 'bs_cents' => 0],
        ];

        $groupMonthly = ($mode === 'year') || (Carbon::parse($startDate)->diffInDays(Carbon::parse($endDate)) > 62);

        foreach ($all as $row) {
            $ltsC = (int) round((float) $row->cantidad_suministrada_gls * 100);
            $bsC = (int) round((float) $row->total_combustible * 100);
            $totLtsCents += $ltsC;
            $totBsCents += $bsC;

            // Route label
            $ori = strtoupper((string) ($row->ruta_origen ?? ''));
            $dst = strtoupper((string) ($row->ruta_destino ?? ''));
            $via = strtoupper(trim((string) ($row->ruta_via ?? 'DIRECTO')));
            $rLabel = ($ori && $dst) ? ($via === 'DIRECTO' ? "{$ori} → {$dst}" : "{$ori}-{$via}-{$dst}") : 'Sin Ruta';

            if (!isset($byRoute[$rLabel])) {
                $byRoute[$rLabel] = ['vuelos' => 0, 'lts_cents' => 0, 'bs_cents' => 0];
            }
            $byRoute[$rLabel]['vuelos']++;
            $byRoute[$rLabel]['lts_cents'] += $ltsC;
            $byRoute[$rLabel]['bs_cents'] += $bsC;

            // Time series bucket
            $dt = Carbon::parse($row->fecha_operacion);
            $tKey = $groupMonthly ? $dt->format('Y-m') : $dt->format('Y-m-d');
            if (!isset($byTime[$tKey])) {
                $byTime[$tKey] = [
                    'key' => $tKey,
                    'label' => $groupMonthly ? ((self::MESES_CORTO[$dt->month] ?? $dt->month) . ' ' . $dt->format('y')) : $dt->format('d/m'),
                    'vuelos' => 0,
                    'lts_cents' => 0,
                    'bs_cents' => 0,
                ];
            }
            $byTime[$tKey]['vuelos']++;
            $byTime[$tKey]['lts_cents'] += $ltsC;
            $byTime[$tKey]['bs_cents'] += $bsC;

            // By tipo_vuelo
            $tp = strtolower((string) ($row->tipo_vuelo ?? 'comercial'));
            if (!isset($byTipo[$tp])) {
                $tp = 'comercial';
            }
            $byTipo[$tp]['cnt']++;
            $byTipo[$tp]['lts_cents'] += $ltsC;
            $byTipo[$tp]['bs_cents'] += $bsC;
        }

        ksort($byTime);
        $timeChart = array_values(array_map(function ($t) {
            $lts = round($t['lts_cents'] / 100, 2);
            $bs = round($t['bs_cents'] / 100, 2);
            return [
                'key' => $t['key'],
                'label' => $t['label'],
                'vuelos' => $t['vuelos'],
                'litros' => $lts,
                'costo' => $bs,
            ];
        }, $byTime));

        $totalLitros = round($totLtsCents / 100, 2);
        $totalCosto = round($totBsCents / 100, 2);

        $routeChart = [];
        foreach ($byRoute as $label => $agg) {
            $lts = round($agg['lts_cents'] / 100, 2);
            $bs = round($agg['bs_cents'] / 100, 2);
            $routeChart[] = [
                'ruta' => $label,
                'vuelos' => $agg['vuelos'],
                'litros' => $lts,
                'costo' => $bs,
                'avg_litros' => $agg['vuelos'] > 0 ? round($lts / $agg['vuelos'], 1) : 0.0,
                'share_costo' => $totalCosto > 0 ? round(($bs / $totalCosto) * 100, 1) : 0.0,
            ];
        }
        usort($routeChart, fn ($a, $b) => $b['costo'] <=> $a['costo']);

        $tipoBreakdown = [];
        foreach (['comercial' => 'Comercial', 'charter' => 'Chárter', 'especial' => 'Especial'] as $k => $lbl) {
            $bs = round($byTipo[$k]['bs_cents'] / 100, 2);
            $lts = round($byTipo[$k]['lts_cents'] / 100, 2);
            $tipoBreakdown[] = [
                'tipo' => $k,
                'label' => $lbl,
                'vuelos' => $byTipo[$k]['cnt'],
                'litros' => $lts,
                'costo' => $bs,
                'share' => $totalCosto > 0 ? round(($bs / $totalCosto) * 100, 1) : 0.0,
            ];
        }

        // Paginated detail table
        $paginated = (clone $baseQuery)
            ->select([
                'registros_combustible.id',
                'registros_combustible.vuelo_id',
                'registros_combustible.combustible_origen',
                'registros_combustible.combustible_destino',
                'registros_combustible.cantidad_suministrada_gls',
                'registros_combustible.precio_por_litro',
                'registros_combustible.total_combustible',
                'vuelos.numero_vuelo',
                'vuelos.fecha_operacion',
                'vuelos.hora_despegue',
                'vuelos.tipo_vuelo',
                'rutas.origen as ruta_origen',
                'rutas.destino as ruta_destino',
                'rutas.via as ruta_via',
            ])
            ->orderByDesc('vuelos.fecha_operacion')
            ->orderByDesc('registros_combustible.id')
            ->paginate($perPage)
            ->withQueryString();

        $rows = collect($paginated->items())->map(function ($r) {
            $ori = strtoupper((string) ($r->ruta_origen ?? ''));
            $dst = strtoupper((string) ($r->ruta_destino ?? ''));
            $via = strtoupper(trim((string) ($r->ruta_via ?? 'DIRECTO')));
            return [
                'id' => (int) $r->id,
                'numero_vuelo' => (string) ($r->numero_vuelo ?? ''),
                'fecha_fmt' => $r->fecha_operacion ? Carbon::parse($r->fecha_operacion)->format('d/m/Y') : '—',
                'hora_despegue' => $r->hora_despegue ? Carbon::parse($r->hora_despegue)->format('H:i') : '',
                'tipo_vuelo' => (string) ($r->tipo_vuelo ?? 'comercial'),
                'ruta_label' => ($ori && $dst) ? ($via === 'DIRECTO' ? "{$ori} → {$dst}" : "{$ori}-{$via}-{$dst}") : 'Sin ruta',
                'recarga_icao' => "{$r->combustible_origen} → {$r->combustible_destino}",
                'litros' => round((float) $r->cantidad_suministrada_gls, 2),
                'precio_por_litro' => round((float) $r->precio_por_litro, 2),
                'total_combustible' => round((float) $r->total_combustible, 2),
            ];
        })->values()->all();

        $years = DB::table('registros_combustible as rc')
            ->join('vuelos as v', 'v.id', '=', 'rc.vuelo_id')
            ->selectRaw('DISTINCT YEAR(v.fecha_operacion) as yr')
            ->orderByDesc('yr')
            ->pluck('yr')
            ->map(fn ($y) => (int) $y)
            ->all();
        if (!in_array((int) date('Y'), $years, true)) {
            array_unshift($years, (int) date('Y'));
        }

        return Inertia::render('Combustible/Reporte', [
            'filters' => [
                'modo' => $mode,
                'dia' => $selectedDay,
                'semana' => $selectedWeek,
                'mes' => $selectedMonth,
                'anio' => $selectedYear,
                'desde' => $dateFrom,
                'hasta' => $dateTo,
                'vuelo' => $flightNumber,
                'ruta' => $rutaId,
                'tipo' => $tipo,
                'per_page' => $perPage,
                'years' => $years,
            ],
            'rangeLabel' => [
                'start' => Carbon::parse($startDate)->format('d/m/Y'),
                'end' => Carbon::parse($endDate)->format('d/m/Y'),
                'group_monthly' => $groupMonthly,
            ],
            'kpis' => [
                'total_litros' => $totalLitros,
                'total_costo' => $totalCosto,
                'total_vuelos' => $totalVuelos,
                'promedio_litros' => $totalVuelos > 0 ? round($totalLitros / $totalVuelos, 2) : 0.0,
                'promedio_costo_vuelo' => $totalVuelos > 0 ? round($totalCosto / $totalVuelos, 2) : 0.0,
                'promedio_precio_litro' => $totalLitros > 0 ? round($totalCosto / $totalLitros, 2) : 0.0,
            ],
            'timeChart' => $timeChart,
            'routeChart' => array_slice($routeChart, 0, 12),
            'tipoBreakdown' => $tipoBreakdown,
            'registros' => [
                'data' => $rows,
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'per_page' => $paginated->perPage(),
                'total' => $paginated->total(),
                'from' => $paginated->firstItem() ?? 0,
                'to' => $paginated->lastItem() ?? 0,
            ],
            'rutas' => $this->rutasList(),
        ]);
    }
}
