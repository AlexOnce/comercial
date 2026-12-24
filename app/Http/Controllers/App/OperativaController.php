<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\ContratoCharter;
use App\Models\ItinerarioVuelo;
use App\Models\Ruta;
use App\Models\Vuelo;
use App\Services\ItinerarioService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class OperativaController extends Controller
{
    private const MESES_CORTO = [
        1 => 'Ene', 2 => 'Feb', 3 => 'Mar', 4 => 'Abr',
        5 => 'May', 6 => 'Jun', 7 => 'Jul', 8 => 'Ago',
        9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Dic',
    ];

    private function authorizeVuelosView(Request $request): void
    {
        $u = $request->user();
        abort_unless($u && ($u->isAdmin() || $u->isComercial() || $u->isCharter() || $u->isConsulta()), 403);
    }

    private function authorizeVuelosEdit(Request $request): void
    {
        $u = $request->user();
        abort_unless($u && ($u->isAdmin() || $u->isComercial()), 403);
    }

    private function authorizeCharterView(Request $request): void
    {
        $u = $request->user();
        abort_unless($u && ($u->isAdmin() || $u->isCharter() || $u->isConsulta()), 403);
    }

    private function authorizeCharterEdit(Request $request): void
    {
        $u = $request->user();
        abort_unless($u && ($u->isAdmin() || $u->isCharter()), 403);
    }

    private function directRoutesList(): array
    {
        return Ruta::whereRaw("UPPER(TRIM(COALESCE(via, ''))) = 'DIRECTO'")
            ->orderBy('origen')
            ->orderBy('destino')
            ->get(['id', 'origen', 'destino', 'via'])
            ->map(fn (Ruta $r) => [
                'id' => (int) $r->id,
                'origen' => strtoupper((string) $r->origen),
                'destino' => strtoupper((string) $r->destino),
                'label' => strtoupper((string) $r->origen) . ' → ' . strtoupper((string) $r->destino),
            ])->values()->all();
    }

    // =========================================================================
    // 1. VUELOS (LISTADO + FILTROS + CRUD)
    // =========================================================================
    public function vuelos(Request $request): Response
    {
        $this->authorizeVuelosView($request);

        $desde = trim((string) $request->query('desde', ''));
        $hasta = trim((string) $request->query('hasta', ''));
        $tipo = trim((string) $request->query('tipo', 'all'));
        $rutaId = trim((string) $request->query('ruta', ''));
        $estado = trim((string) $request->query('estado', 'all'));
        $virtual = trim((string) $request->query('virtual', 'fisicos')); // fisicos | virtuales | todos
        $search = trim((string) $request->query('q', ''));
        $perPage = (int) $request->query('per_page', '25');
        if (!in_array($perPage, [15, 25, 50, 100], true)) {
            $perPage = 25;
        }

        $q = Vuelo::query();

        if ($virtual === 'fisicos') {
            $q->where('es_conexion_virtual', false);
        } elseif ($virtual === 'virtuales') {
            $q->where('es_conexion_virtual', true);
        }

        if ($desde !== '') {
            $q->whereDate('fecha_operacion', '>=', $desde);
        }
        if ($hasta !== '') {
            $q->whereDate('fecha_operacion', '<=', $hasta);
        }
        if (in_array($tipo, ['comercial', 'charter', 'especial'], true)) {
            $q->where('tipo_vuelo', $tipo);
        }
        if ($rutaId !== '' && ctype_digit($rutaId)) {
            $q->where('ruta_id', (int) $rutaId);
        }
        if ($search !== '') {
            $q->where(function ($sub) use ($search) {
                $sub->where('numero_vuelo', 'like', "%{$search}%")
                    ->orWhereHas('ruta', fn ($rq) => $rq->where('origen', 'like', "%{$search}%")->orWhere('destino', 'like', "%{$search}%"));
            });
        }

        match ($estado) {
            'sin_pax' => $q->where('total_pax', '<=', 0),
            'con_pax' => $q->where('total_pax', '>', 0),
            'sin_combustible' => $q->where(fn ($sub) => $sub->whereNull('costo_combustible')->orWhere('costo_combustible', '<=', 0)),
            'con_combustible' => $q->where('costo_combustible', '>', 0),
            default => null,
        };

        // Summary over all filtered flights (use toBase to avoid accessor collision)
        $agg = (clone $q)->toBase()
            ->selectRaw('
                COUNT(*) as cnt,
                SUM(CASE WHEN total_pax > 0 THEN 1 ELSE 0 END) as con_pax,
                SUM(CASE WHEN costo_combustible > 0 THEN 1 ELSE 0 END) as con_fuel,
                COALESCE(SUM(total_pax), 0) as sum_pax,
                COALESCE(SUM(ingreso_total), 0) as sum_ingresos,
                COALESCE(SUM(costo_combustible), 0) as sum_fuel
            ')
            ->first();

        $paginated = $q
            ->with('ruta')
            ->withCount('registrosCombustible')
            ->orderByDesc('fecha_operacion')
            ->orderBy('hora_despegue', 'asc')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        $rows = collect($paginated->items())->map(function (Vuelo $v) {
            $asientos = $v->asientos_ocupados;
            $occPct = (!$v->es_conexion_virtual && $v->tipo_vuelo === 'comercial' && ($asientos > 0 || (int) $v->total_pax > 0))
                ? round(($asientos / 70) * 100, 1)
                : null;

            $rutaLabel = '—';
            if ($v->ruta) {
                $base = strtoupper((string) $v->ruta->origen) . ' → ' . strtoupper((string) $v->ruta->destino);
                $rutaLabel = $v->es_conexion_virtual
                    ? "{$base} (Virtual)"
                    : ($v->ruta->es_directa ? $base : "{$base} (vía {$v->ruta->via})");
            }

            return [
                'id' => (int) $v->id,
                'fecha_operacion' => $v->fecha_operacion?->format('Y-m-d') ?? '',
                'fecha_fmt' => $v->fecha_operacion?->format('d/m/Y') ?? '—',
                'hora_despegue' => $v->hora_despegue ? Carbon::parse($v->hora_despegue)->format('H:i') : '',
                'numero_vuelo' => (string) $v->numero_vuelo,
                'tipo_vuelo' => (string) ($v->tipo_vuelo ?? 'comercial'),
                'es_conexion_virtual' => (bool) $v->es_conexion_virtual,
                'ruta_id' => $v->ruta_id ? (int) $v->ruta_id : null,
                'ruta_label' => $rutaLabel,
                'total_pax' => (int) ($v->total_pax ?? 0),
                'pax_infantes' => (int) ($v->pax_infantes ?? 0),
                'pax_transito' => (int) ($v->pax_transito ?? 0),
                'asientos_ocupados' => $asientos,
                'ocupacion_pct' => $occPct,
                'ingreso_total' => round((float) ($v->ingreso_total ?? 0), 2),
                'costo_combustible' => round((float) ($v->costo_combustible ?? 0), 2),
                'litros_combustible' => round((float) ($v->cantidad_suministrada_gls ?? 0), 2),
                'fuel_count' => (int) ($v->registros_combustible_count ?? 0),
            ];
        })->values()->all();

        $latestFecha = Vuelo::fisicos()->max('fecha_operacion');
        $user = $request->user();

        return Inertia::render('Operativa/Vuelos', [
            'canEdit' => $user->isAdmin() || $user->isComercial(),
            'filters' => [
                'desde' => $desde,
                'hasta' => $hasta,
                'tipo' => $tipo,
                'ruta' => $rutaId,
                'estado' => $estado,
                'virtual' => $virtual,
                'q' => $search,
                'per_page' => $perPage,
            ],
            'summary' => [
                'count' => (int) ($agg->cnt ?? 0),
                'con_pax' => (int) ($agg->con_pax ?? 0),
                'con_fuel' => (int) ($agg->con_fuel ?? 0),
                'sum_pax' => (int) ($agg->sum_pax ?? 0),
                'sum_ingresos' => round((float) ($agg->sum_ingresos ?? 0), 2),
                'sum_fuel' => round((float) ($agg->sum_fuel ?? 0), 2),
                'latest_fecha' => $latestFecha ? Carbon::parse($latestFecha)->format('d/m/Y') : 'Sin datos',
            ],
            'vuelos' => [
                'data' => $rows,
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'per_page' => $paginated->perPage(),
                'total' => $paginated->total(),
                'from' => $paginated->firstItem() ?? 0,
                'to' => $paginated->lastItem() ?? 0,
            ],
            'directRoutes' => $this->directRoutesList(),
        ]);
    }

    public function storeVuelo(Request $request): RedirectResponse
    {
        $this->authorizeVuelosEdit($request);

        $validated = $request->validate([
            'numero_vuelo' => ['required', 'string', 'max:40'],
            'tipo_vuelo' => ['required', 'in:comercial,charter,especial'],
            'fecha_operacion' => ['required', 'date'],
            'hora_despegue' => ['nullable', 'string', 'max:10'],
            'ruta_id' => ['nullable', 'integer', 'exists:rutas,id'],
            'total_pax' => ['nullable', 'integer', 'min:0'],
            'ingreso_total' => ['nullable', 'numeric', 'min:0'],
        ]);

        $num = trim($validated['numero_vuelo']);
        $tipo = $validated['tipo_vuelo'];
        $fecha = Carbon::parse($validated['fecha_operacion'])->format('Y-m-d');

        if ($tipo === 'comercial' && preg_match('/^\d+(-\d+)+$/', $num)) {
            return back()->with('error', 'No unas varios vuelos con guion. Registra cada tramo físico por separado.');
        }

        if ($tipo !== 'charter' && empty($validated['ruta_id'])) {
            return back()->with('error', 'Seleccione un tramo físico directo.');
        }
        if ($tipo !== 'charter' && empty($validated['hora_despegue'])) {
            return back()->with('error', 'Ingrese la hora de despegue.');
        }

        $dup = Vuelo::where('numero_vuelo', $num)->whereDate('fecha_operacion', $fecha)->exists();
        if ($dup) {
            return back()->with('error', "Ya existe el vuelo {$num} registrado para el " . Carbon::parse($fecha)->format('d/m/Y') . '.');
        }

        $hora = !empty($validated['hora_despegue'])
            ? (strlen($validated['hora_despegue']) === 5 ? $validated['hora_despegue'] . ':00' : $validated['hora_despegue'])
            : null;

        Vuelo::create([
            'numero_vuelo' => $num,
            'tipo_vuelo' => $tipo,
            'fecha_operacion' => $fecha,
            'hora_despegue' => $hora,
            'ruta_id' => $validated['ruta_id'] ?: null,
            'total_pax' => $tipo === 'especial' ? (int) ($validated['total_pax'] ?? 0) : 0,
            'pax_infantes' => 0,
            'pax_transito' => 0,
            'es_conexion_virtual' => false,
            'ingreso_total' => $tipo === 'especial' ? round((float) ($validated['ingreso_total'] ?? 0), 2) : 0.00,
        ]);

        return back()->with('success', "Vuelo {$num} del " . Carbon::parse($fecha)->format('d/m/Y') . ' creado.');
    }

    public function updateVuelo(Request $request, Vuelo $vuelo): RedirectResponse
    {
        $this->authorizeVuelosEdit($request);

        $validated = $request->validate([
            'numero_vuelo' => ['required', 'string', 'max:40'],
            'tipo_vuelo' => ['required', 'in:comercial,charter,especial'],
            'fecha_operacion' => ['required', 'date'],
            'hora_despegue' => ['nullable', 'string', 'max:10'],
            'ruta_id' => ['nullable', 'integer', 'exists:rutas,id'],
            'total_pax' => ['nullable', 'integer', 'min:0'],
            'ingreso_total' => ['nullable', 'numeric', 'min:0'],
        ]);

        $num = trim($validated['numero_vuelo']);
        $tipo = $validated['tipo_vuelo'];
        $fecha = Carbon::parse($validated['fecha_operacion'])->format('Y-m-d');

        $dup = Vuelo::where('numero_vuelo', $num)
            ->whereDate('fecha_operacion', $fecha)
            ->where('id', '!=', $vuelo->id)
            ->exists();
        if ($dup) {
            return back()->with('error', "Ya existe otro vuelo {$num} para esa fecha.");
        }

        $hora = !empty($validated['hora_despegue'])
            ? (strlen($validated['hora_despegue']) === 5 ? $validated['hora_despegue'] . ':00' : $validated['hora_despegue'])
            : null;

        $payload = [
            'numero_vuelo' => $num,
            'tipo_vuelo' => $tipo,
            'fecha_operacion' => $fecha,
            'hora_despegue' => $hora,
            'ruta_id' => $validated['ruta_id'] ?: null,
        ];

        if ($tipo === 'especial') {
            $payload['total_pax'] = (int) ($validated['total_pax'] ?? $vuelo->total_pax);
            $payload['ingreso_total'] = round((float) ($validated['ingreso_total'] ?? $vuelo->ingreso_total), 2);
        }

        $vuelo->update($payload);

        return back()->with('success', "Vuelo {$num} actualizado.");
    }

    public function destroyVuelo(Request $request, Vuelo $vuelo): RedirectResponse
    {
        $this->authorizeVuelosEdit($request);
        $label = "Vuelo {$vuelo->numero_vuelo} (" . ($vuelo->fecha_operacion?->format('d/m/Y') ?? '') . ')';
        $vuelo->delete();

        return back()->with('success', "{$label} eliminado.");
    }

    // =========================================================================
    // 2. ITINERARIOS Y PROGRAMACIÓN SEMANAL
    // =========================================================================
    public function itinerarios(Request $request): Response
    {
        $this->authorizeVuelosView($request);

        $lastFlightDate = Vuelo::where('tipo_vuelo', 'comercial')
            ->where('es_conexion_virtual', false)
            ->max('fecha_operacion');
        $defaultStart = $lastFlightDate ? Carbon::parse($lastFlightDate)->addDay() : now();

        $tab = (string) $request->query('tab', 'generar');
        if (!in_array($tab, ['generar', 'plantilla', 'dia'], true)) {
            $tab = 'generar';
        }

        $desde = (string) $request->query('desde', $defaultStart->format('Y-m-d'));
        $hasta = (string) $request->query('hasta', $defaultStart->copy()->addDays(6)->format('Y-m-d'));
        $selectedDay = max(1, min(7, (int) $request->query('dia', '1')));

        $preview = ItinerarioService::previewRange($desde, $hasta);

        // Weekly template for all 7 days (send all 50 legs at once for instant client-side day switching!)
        $allLegs = ItinerarioVuelo::with('ruta')
            ->orderBy('dia_semana')
            ->orderBy('hora_despegue')
            ->orderBy('orden')
            ->get();

        $legsByDay = [];
        $chainsByDay = [];
        for ($d = 1; $d <= 7; $d++) {
            $dayItems = $allLegs->where('dia_semana', $d)->values();
            $legsByDay[(string) $d] = $dayItems->map(fn (ItinerarioVuelo $l) => [
                'id' => (int) $l->id,
                'dia_semana' => (int) $l->dia_semana,
                'orden' => (int) $l->orden,
                'numero_vuelo' => (string) $l->numero_vuelo,
                'ruta_id' => (int) $l->ruta_id,
                'origen' => strtoupper((string) ($l->ruta?->origen ?? '')),
                'destino' => strtoupper((string) ($l->ruta?->destino ?? '')),
                'ruta_label' => $l->ruta ? (strtoupper($l->ruta->origen) . ' → ' . strtoupper($l->ruta->destino)) : '—',
                'hora_despegue' => substr((string) $l->hora_despegue, 0, 5),
                'tipo_vuelo' => (string) ($l->tipo_vuelo ?: 'comercial'),
                'activo' => (bool) $l->activo,
                'observaciones' => (string) ($l->observaciones ?? ''),
            ])->all();

            $chainsByDay[(string) $d] = ItinerarioService::validateChain(
                $dayItems->where('activo', true)->map(fn (ItinerarioVuelo $l) => [
                    'numero_vuelo' => (string) $l->numero_vuelo,
                    'origen' => $l->ruta?->origen ?? '',
                    'destino' => $l->ruta?->destino ?? '',
                    'hora_despegue' => substr((string) $l->hora_despegue, 0, 5),
                ])->values()->all()
            );
        }

        $user = $request->user();

        return Inertia::render('Operativa/Itinerarios', [
            'canEdit' => $user->isAdmin() || $user->isComercial(),
            'initialTab' => $tab,
            'initialDay' => $selectedDay,
            'genRange' => [
                'desde' => $desde,
                'hasta' => $hasta,
            ],
            'defaultBatchDate' => $defaultStart->format('Y-m-d'),
            'defaultCloneDate' => $lastFlightDate ? Carbon::parse($lastFlightDate)->format('Y-m-d') : now()->subDay()->format('Y-m-d'),
            'preview' => $preview,
            'legsByDay' => $legsByDay,
            'chainsByDay' => $chainsByDay,
            'directRoutes' => $this->directRoutesList(),
        ]);
    }

    public function generateSchedule(Request $request): RedirectResponse
    {
        $this->authorizeVuelosEdit($request);

        $validated = $request->validate([
            'desde' => ['required', 'date'],
            'hasta' => ['required', 'date', 'after_or_equal:desde'],
            'excluded_dates' => ['nullable', 'array'],
            'excluded_dates.*' => ['date'],
        ]);

        $res = ItinerarioService::generateRange(
            $validated['desde'],
            $validated['hasta'],
            $validated['excluded_dates'] ?? []
        );

        $msg = $res['creados'] > 0
            ? "Programación generada: {$res['creados']} vuelo(s) creados en {$res['dias_afectados']} día(s)."
                . ($res['omitidos'] > 0 ? " ({$res['omitidos']} omitidos por ya existir)" : '')
            : 'Sin vuelos nuevos: todos los vuelos del rango ya existían o fueron excluidos.';

        return redirect()
            ->route('app.operativa.itinerarios', [
                'tab' => 'generar',
                'desde' => $validated['desde'],
                'hasta' => $validated['hasta'],
            ])
            ->with('success', $msg);
    }

    public function saveLeg(Request $request): RedirectResponse
    {
        $this->authorizeVuelosEdit($request);

        $validated = $request->validate([
            'id' => ['nullable', 'integer', 'exists:itinerarios_vuelo,id'],
            'dia_semana' => ['required', 'integer', 'min:1', 'max:7'],
            'numero_vuelo' => ['required', 'string', 'max:30'],
            'ruta_id' => ['required', 'integer', 'exists:rutas,id'],
            'hora_despegue' => ['required', 'string', 'max:10'],
            'tipo_vuelo' => ['required', 'in:comercial,charter,especial'],
            'observaciones' => ['nullable', 'string', 'max:255'],
        ]);

        $num = trim($validated['numero_vuelo']);
        $dia = (int) $validated['dia_semana'];
        $id = $validated['id'] ?? null;

        if ($validated['tipo_vuelo'] === 'comercial' && preg_match('/^\d+(-\d+)+$/', $num)) {
            return back()->with('error', 'No unas varios vuelos con guion; registra cada tramo físico por separado.');
        }

        $dup = ItinerarioVuelo::where('dia_semana', $dia)
            ->where('numero_vuelo', $num)
            ->when($id, fn ($q) => $q->where('id', '!=', $id))
            ->exists();

        if ($dup) {
            return back()->with('error', "El vuelo {$num} ya existe en " . (ItinerarioVuelo::DIAS_SEMANA[$dia] ?? '') . '.');
        }

        $hora = strlen($validated['hora_despegue']) === 5
            ? $validated['hora_despegue'] . ':00'
            : $validated['hora_despegue'];

        if ($id) {
            ItinerarioVuelo::whereKey($id)->update([
                'numero_vuelo' => $num,
                'ruta_id' => (int) $validated['ruta_id'],
                'hora_despegue' => $hora,
                'tipo_vuelo' => $validated['tipo_vuelo'],
                'observaciones' => trim((string) ($validated['observaciones'] ?? '')) ?: null,
            ]);
            $msg = "Tramo {$num} actualizado en la plantilla.";
        } else {
            $maxOrden = (int) ItinerarioVuelo::where('dia_semana', $dia)->max('orden');
            ItinerarioVuelo::create([
                'dia_semana' => $dia,
                'orden' => $maxOrden + 10,
                'numero_vuelo' => $num,
                'ruta_id' => (int) $validated['ruta_id'],
                'hora_despegue' => $hora,
                'tipo_vuelo' => $validated['tipo_vuelo'],
                'activo' => true,
                'observaciones' => trim((string) ($validated['observaciones'] ?? '')) ?: null,
            ]);
            $msg = "Tramo {$num} agregado a " . (ItinerarioVuelo::DIAS_SEMANA[$dia] ?? '') . '.';
        }

        return redirect()
            ->route('app.operativa.itinerarios', ['tab' => 'plantilla', 'dia' => $dia])
            ->with('success', $msg);
    }

    public function toggleLeg(Request $request, ItinerarioVuelo $leg): RedirectResponse
    {
        $this->authorizeVuelosEdit($request);
        $leg->update(['activo' => !$leg->activo]);

        return redirect()
            ->route('app.operativa.itinerarios', ['tab' => 'plantilla', 'dia' => $leg->dia_semana])
            ->with('success', "Vuelo {$leg->numero_vuelo} " . ($leg->activo ? 'activado' : 'desactivado') . '.');
    }

    public function deleteLeg(Request $request, ItinerarioVuelo $leg): RedirectResponse
    {
        $this->authorizeVuelosEdit($request);
        $dia = $leg->dia_semana;
        $num = $leg->numero_vuelo;
        $leg->delete();

        return redirect()
            ->route('app.operativa.itinerarios', ['tab' => 'plantilla', 'dia' => $dia])
            ->with('success', "Tramo {$num} eliminado de la plantilla.");
    }

    public function cloneDateJson(Request $request): JsonResponse
    {
        $this->authorizeVuelosView($request);

        $fecha = trim((string) $request->query('fecha', ''));
        if ($fecha === '') {
            return response()->json(['rows' => [], 'existing_count' => 0]);
        }

        return response()->json([
            'rows' => ItinerarioService::getScheduleFromDate($fecha),
            'existing_count' => Vuelo::whereDate('fecha_operacion', $fecha)->where('es_conexion_virtual', false)->count(),
        ]);
    }

    public function saveBatchDay(Request $request): RedirectResponse
    {
        $this->authorizeVuelosEdit($request);

        $validated = $request->validate([
            'fecha' => ['required', 'date'],
            'rows' => ['required', 'array', 'min:1'],
            'rows.*.numero_vuelo' => ['nullable', 'string', 'max:30'],
            'rows.*.tipo_vuelo' => ['required', 'in:comercial,charter,especial'],
            'rows.*.ruta_id' => ['nullable', 'integer', 'exists:rutas,id'],
            'rows.*.hora_despegue' => ['nullable', 'string', 'max:10'],
        ]);

        $res = ItinerarioService::saveDailyBatch($validated['fecha'], $validated['rows']);

        if ($res['creados'] === 0 && !empty($res['errores'])) {
            return back()->with('error', implode(' | ', array_slice($res['errores'], 0, 3)));
        }

        $msg = "Carga del " . Carbon::parse($validated['fecha'])->format('d/m/Y')
            . ": {$res['creados']} vuelo(s) creados"
            . ($res['omitidos'] > 0 ? ", {$res['omitidos']} ya existentes" : '')
            . (!empty($res['errores']) ? ' · Obs: ' . implode(' | ', array_slice($res['errores'], 0, 2)) : '.');

        return redirect()
            ->route('app.operativa.itinerarios', ['tab' => 'dia'])
            ->with('success', $msg);
    }

    // =========================================================================
    // 3. CONTRATOS CHÁRTER (KPIs + RECHARTS + CRUD)
    // =========================================================================
    public function contratosCharter(Request $request): Response
    {
        $this->authorizeCharterView($request);

        $anio = (string) $request->query('anio', 'todos');
        $search = trim((string) $request->query('q', ''));

        $allForYears = ContratoCharter::selectRaw('DISTINCT YEAR(fecha_contrato) as yr')
            ->orderByDesc('yr')
            ->pluck('yr')
            ->filter()
            ->map(fn ($y) => (int) $y)
            ->values()
            ->all();
        if (!in_array((int) date('Y'), $allForYears, true)) {
            array_unshift($allForYears, (int) date('Y'));
        }

        $q = ContratoCharter::query()->orderByDesc('fecha_contrato')->orderByDesc('id');
        if ($anio !== 'todos' && ctype_digit($anio)) {
            $q->whereYear('fecha_contrato', (int) $anio);
        }
        if ($search !== '') {
            $q->where(function ($sub) use ($search) {
                $sub->where('numero_contrato', 'like', "%{$search}%")
                    ->orWhere('cliente', 'like', "%{$search}%");
            });
        }

        $contratos = $q->get();

        $totalCents = 0;
        $monthlyMap = [];
        $clientsMap = [];

        $rows = [];
        foreach ($contratos as $c) {
            $mCents = (int) round((float) $c->monto_total * 100);
            $totalCents += $mCents;

            $fecha = $c->fecha_contrato ? Carbon::parse($c->fecha_contrato) : null;
            if ($fecha) {
                $ym = $fecha->format('Y-m');
                if (!isset($monthlyMap[$ym])) {
                    $monthlyMap[$ym] = [
                        'key' => $ym,
                        'label' => (self::MESES_CORTO[$fecha->month] ?? $fecha->month) . ' ' . $fecha->format('y'),
                        'contratos' => 0,
                        'monto_cents' => 0,
                    ];
                }
                $monthlyMap[$ym]['contratos']++;
                $monthlyMap[$ym]['monto_cents'] += $mCents;
            }

            $cliKey = trim((string) $c->cliente) ?: 'Sin cliente';
            if (!isset($clientsMap[$cliKey])) {
                $clientsMap[$cliKey] = ['cliente' => $cliKey, 'contratos' => 0, 'monto_cents' => 0];
            }
            $clientsMap[$cliKey]['contratos']++;
            $clientsMap[$cliKey]['monto_cents'] += $mCents;

            $rows[] = [
                'id' => (int) $c->id,
                'numero_contrato' => (string) $c->numero_contrato,
                'cliente' => (string) $c->cliente,
                'monto_total' => round($mCents / 100, 2),
                'fecha_contrato' => $fecha?->format('Y-m-d') ?? '',
                'fecha_fmt' => $fecha?->format('d/m/Y') ?? '—',
            ];
        }

        ksort($monthlyMap);
        $monthlyChart = array_values(array_map(fn ($m) => [
            'name' => $m['label'],
            'contratos' => $m['contratos'],
            'monto' => round($m['monto_cents'] / 100, 2),
        ], $monthlyMap));

        $topClients = array_values(array_map(fn ($cl) => [
            'name' => $cl['cliente'],
            'contratos' => $cl['contratos'],
            'monto' => round($cl['monto_cents'] / 100, 2),
        ], $clientsMap));
        usort($topClients, fn ($a, $b) => $b['monto'] <=> $a['monto']);

        $totalMonto = round($totalCents / 100, 2);
        $count = count($rows);
        $user = $request->user();

        return Inertia::render('Operativa/ContratosCharter', [
            'canEdit' => $user->isAdmin() || $user->isCharter(),
            'filters' => [
                'anio' => $anio,
                'q' => $search,
                'years' => $allForYears,
            ],
            'kpis' => [
                'count' => $count,
                'total_monto' => $totalMonto,
                'ticket_promedio' => $count > 0 ? round($totalMonto / $count, 2) : 0.0,
                'clientes_unicos' => count($clientsMap),
            ],
            'monthlyChart' => $monthlyChart,
            'topClientsChart' => array_slice($topClients, 0, 8),
            'contratos' => $rows,
        ]);
    }

    public function storeCharter(Request $request): RedirectResponse
    {
        $this->authorizeCharterEdit($request);

        $validated = $request->validate([
            'numero_contrato' => ['required', 'string', 'max:100', 'unique:contratos_charter,numero_contrato'],
            'cliente' => ['required', 'string', 'max:200'],
            'monto_total' => ['required', 'numeric', 'min:0'],
            'fecha_contrato' => ['required', 'date'],
        ]);

        ContratoCharter::create([
            'numero_contrato' => trim($validated['numero_contrato']),
            'cliente' => trim($validated['cliente']),
            'monto_total' => round((float) $validated['monto_total'], 2),
            'fecha_contrato' => Carbon::parse($validated['fecha_contrato'])->format('Y-m-d'),
        ]);

        return back()->with('success', "Contrato Chárter {$validated['numero_contrato']} registrado.");
    }

    public function updateCharter(Request $request, ContratoCharter $contrato): RedirectResponse
    {
        $this->authorizeCharterEdit($request);

        $validated = $request->validate([
            'numero_contrato' => ['required', 'string', 'max:100', Rule::unique('contratos_charter', 'numero_contrato')->ignore($contrato->id)],
            'cliente' => ['required', 'string', 'max:200'],
            'monto_total' => ['required', 'numeric', 'min:0'],
            'fecha_contrato' => ['required', 'date'],
        ]);

        $contrato->update([
            'numero_contrato' => trim($validated['numero_contrato']),
            'cliente' => trim($validated['cliente']),
            'monto_total' => round((float) $validated['monto_total'], 2),
            'fecha_contrato' => Carbon::parse($validated['fecha_contrato'])->format('Y-m-d'),
        ]);

        return back()->with('success', "Contrato Chárter {$contrato->numero_contrato} actualizado.");
    }

    public function destroyCharter(Request $request, ContratoCharter $contrato): RedirectResponse
    {
        $this->authorizeCharterEdit($request);
        $num = $contrato->numero_contrato;
        $contrato->delete();

        return back()->with('success', "Contrato Chárter {$num} eliminado.");
    }
}
