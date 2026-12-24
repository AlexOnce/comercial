<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\ClaseTarifaria;
use App\Models\DetalleVueloPasajero;
use App\Models\GrupoTarifario;
use App\Models\Ruta;
use App\Models\Tarifa;
use App\Models\TipoPasajero;
use App\Models\Vuelo;
use App\Services\PasajerosPdfImporter;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class PasajerosController extends Controller
{
    private const MESES_CORTO = [
        1 => 'Ene', 2 => 'Feb', 3 => 'Mar', 4 => 'Abr',
        5 => 'May', 6 => 'Jun', 7 => 'Jul', 8 => 'Ago',
        9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Dic',
    ];

    private function authorizeView(Request $request): void
    {
        $u = $request->user();
        abort_unless($u && ($u->isAdmin() || $u->isComercial() || $u->isConsulta() || $u->isRevisor()), 403);
    }

    private function authorizeEdit(Request $request): void
    {
        $u = $request->user();
        abort_unless($u && ($u->isAdmin() || $u->isComercial()), 403);
    }

    // =========================================================================
    // 1. REGISTRO DE PASAJEROS DE VUELO (NIVEL 1: DÍA + NIVEL 2: MATRIZ VUELO + PDF)
    // =========================================================================
    public function registro(Request $request): Response
    {
        $this->authorizeView($request);

        $latestDateRaw = Vuelo::fisicos()
            ->where('tipo_vuelo', 'comercial')
            ->max('fecha_operacion');

        $fechaParam = trim((string) $request->query('fecha', ''));
        $fecha = $fechaParam !== ''
            ? Carbon::parse($fechaParam)->format('Y-m-d')
            : ($latestDateRaw ? Carbon::parse($latestDateRaw)->format('Y-m-d') : Carbon::today()->format('Y-m-d'));

        // Prev / Next dates with commercial physical flights
        $prevDate = Vuelo::fisicos()
            ->where('tipo_vuelo', 'comercial')
            ->whereDate('fecha_operacion', '<', $fecha)
            ->orderByDesc('fecha_operacion')
            ->value('fecha_operacion');
        $nextDate = Vuelo::fisicos()
            ->where('tipo_vuelo', 'comercial')
            ->whereDate('fecha_operacion', '>', $fecha)
            ->orderBy('fecha_operacion', 'asc')
            ->value('fecha_operacion');

        // Nivel 1: Vuelos físicos comerciales del día
        $vuelosDia = Vuelo::with(['ruta', 'detalleVueloPasajeros.rutaComercial'])
            ->fisicos()
            ->where('tipo_vuelo', 'comercial')
            ->whereDate('fecha_operacion', $fecha)
            ->orderBy('hora_despegue', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        // Virtuales históricos informativos
        $virtualesHistoricos = Vuelo::with('ruta')
            ->where('es_conexion_virtual', true)
            ->where('tipo_vuelo', 'comercial')
            ->whereDate('fecha_operacion', $fecha)
            ->get()
            ->map(fn (Vuelo $v) => [
                'id' => (int) $v->id,
                'numero_vuelo' => (string) $v->numero_vuelo,
                'ruta' => $v->ruta ? "{$v->ruta->origen} → {$v->ruta->destino}" : '—',
                'total_pax' => (int) ($v->total_pax ?? 0),
                'ingreso_total' => round((float) ($v->ingreso_total ?? 0), 2),
            ])->values()->all();

        $filasDia = [];
        $totPropios = 0;
        $totInfantes = 0;
        $totTransito = 0;
        $totAsientos = 0;
        $totIngresoCents = 0;

        foreach ($vuelosDia as $v) {
            $tramo = $v->ruta ? (strtoupper($v->ruta->origen) . ' → ' . strtoupper($v->ruta->destino)) : 'Sin ruta';
            $desglose = $v->getDesglosePropioPorRuta();
            $propios = (int) ($v->total_pax ?? 0);
            $infantes = (int) ($v->pax_infantes ?? 0);
            $transito = (int) ($v->pax_transito ?? 0);
            $asientos = $v->asientos_ocupados;
            $ocupPct = round(($asientos / 70) * 100, 1);
            $ing = round((float) ($v->ingreso_total ?? 0), 2);

            $totPropios += $propios;
            $totInfantes += $infantes;
            $totTransito += $transito;
            $totAsientos += $asientos;
            $totIngresoCents += (int) round($ing * 100);

            $filasDia[] = [
                'id' => (int) $v->id,
                'numero_vuelo' => (string) $v->numero_vuelo,
                'hora' => $v->hora_despegue ? Carbon::parse($v->hora_despegue)->format('H:i') : '—',
                'tramo' => $tramo,
                'origen' => strtoupper((string) ($v->ruta?->origen ?? '')),
                'destino' => strtoupper((string) ($v->ruta?->destino ?? '')),
                'propios' => $propios,
                'infantes' => $infantes,
                'desglose' => $desglose,
                'transito' => $transito,
                'detalle_transito' => (string) ($v->detalle_transito ?? ''),
                'asientos_ocupados' => $asientos,
                'ocupacion_pct' => $ocupPct,
                'ingreso_total' => $ing,
                'tiene_detalles' => $v->detalleVueloPasajeros->isNotEmpty(),
            ];
        }

        $totVuelos = count($filasDia);
        $capacidadDia = $totVuelos * 70;
        $ocupacionGlobal = $capacidadDia > 0 ? round(($totAsientos / $capacidadDia) * 100, 1) : 0.0;

        // Tira de días del mes con estado de carga comercial
        $carbonFecha = Carbon::parse($fecha);
        $mesStats = DB::table('vuelos')
            ->where('tipo_vuelo', 'comercial')
            ->where('es_conexion_virtual', false)
            ->whereYear('fecha_operacion', $carbonFecha->year)
            ->whereMonth('fecha_operacion', $carbonFecha->month)
            ->groupByRaw('DATE(fecha_operacion)')
            ->selectRaw('DATE(fecha_operacion) as f, COUNT(*) as vuelos, SUM(CASE WHEN total_pax > 0 THEN 1 ELSE 0 END) as cargados, SUM(total_pax) as pax')
            ->get()
            ->keyBy(fn ($r) => (int) Carbon::parse($r->f)->day);

        $diasMes = [];
        for ($d = 1; $d <= $carbonFecha->daysInMonth; $d++) {
            $row = $mesStats->get($d);
            $diasMes[] = [
                'day' => $d,
                'date' => $carbonFecha->copy()->day($d)->format('Y-m-d'),
                'vuelos' => (int) ($row->vuelos ?? 0),
                'cargados' => (int) ($row->cargados ?? 0),
                'pax' => (int) ($row->pax ?? 0),
            ];
        }

        // Catálogo estático de Grupos / Clases / Tipos para el editor Nivel 2
        $grupos = GrupoTarifario::with(['clasesTarifarias' => fn ($q) => $q->orderBy('letra', 'asc')])
            ->orderBy('sort', 'asc')
            ->get()
            ->map(fn (GrupoTarifario $g) => [
                'id' => (int) $g->id,
                'nombre' => (string) $g->nombre,
                'clases' => $g->clasesTarifarias->map(fn (ClaseTarifaria $c) => [
                    'id' => (int) $c->id,
                    'letra' => (string) $c->letra,
                    'nombre_militar' => (string) ($c->nombre_militar ?? ''),
                ])->values()->all(),
            ])->values()->all();

        $tipos = TipoPasajero::orderBy('id', 'asc')
            ->get(['id', 'codigo', 'descripcion'])
            ->map(fn (TipoPasajero $t) => [
                'id' => (int) $t->id,
                'codigo' => (string) $t->codigo,
                'descripcion' => (string) ($t->descripcion ?? ''),
                'is_inf' => strtoupper(trim((string) $t->codigo)) === 'INF',
            ])->values()->all();

        $user = $request->user();

        return Inertia::render('Pasajeros/Registro', [
            'canEdit' => $user->isAdmin() || $user->isComercial(),
            'fecha' => $fecha,
            'fechaFmt' => $carbonFecha->format('d/m/Y'),
            'prevDate' => $prevDate ? Carbon::parse($prevDate)->format('Y-m-d') : $carbonFecha->copy()->subDay()->format('Y-m-d'),
            'nextDate' => $nextDate ? Carbon::parse($nextDate)->format('Y-m-d') : $carbonFecha->copy()->addDay()->format('Y-m-d'),
            'latestDate' => $latestDateRaw ? Carbon::parse($latestDateRaw)->format('Y-m-d') : null,
            'diasMes' => $diasMes,
            'filasDia' => $filasDia,
            'virtualesHistoricos' => $virtualesHistoricos,
            'totalsDia' => [
                'vuelos' => $totVuelos,
                'propios' => $totPropios,
                'infantes' => $totInfantes,
                'transito' => $totTransito,
                'asientos' => $totAsientos,
                'capacidad' => $capacidadDia,
                'ocupacion_pct' => $ocupacionGlobal,
                'ingreso' => round($totIngresoCents / 100, 2),
            ],
            'grupos' => $grupos,
            'tipos' => $tipos,
            'openVueloId' => $request->query('vuelo') ? (int) $request->query('vuelo') : null,
        ]);
    }

    /**
     * JSON Nivel 2: carga rutas disponibles (directo + conexiones desde el mismo origen),
     * tarifas vigentes/congeladas y cantidades actuales de un vuelo físico.
     */
    public function flightDetail(Request $request, Vuelo $vuelo): JsonResponse
    {
        $this->authorizeView($request);
        $vuelo->load(['ruta', 'detalleVueloPasajeros.rutaComercial']);

        $rutasQuery = Ruta::query();
        if ($vuelo->ruta) {
            $rutasQuery->where('origen', $vuelo->ruta->origen);
        } elseif ($vuelo->ruta_id) {
            $rutasQuery->where('id', $vuelo->ruta_id);
        }

        $rutas = $rutasQuery
            ->orderByRaw('CASE WHEN id = ? THEN 0 ELSE 1 END ASC', [(int) $vuelo->ruta_id])
            ->orderByRaw('CASE WHEN COALESCE(sort_order, 0) > 0 THEN 0 ELSE 1 END ASC')
            ->orderBy('sort_order', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $extraRutaIds = $vuelo->detalleVueloPasajeros
            ->pluck('ruta_comercial_id')
            ->filter()
            ->unique()
            ->diff($rutas->pluck('id'));
        if ($extraRutaIds->isNotEmpty()) {
            $rutas = $rutas->concat(Ruta::whereIn('id', $extraRutaIds)->get());
        }

        $rutaIds = $rutas->pluck('id')->all();
        $tarifasAll = !empty($rutaIds)
            ? Tarifa::without(['ruta', 'claseTarifaria', 'tipoPasajero'])
                ->whereIn('ruta_id', $rutaIds)
                ->get()
                ->groupBy('ruta_id')
            : collect();

        $rutasDisponibles = [];
        $cantidadesPorRuta = [];
        $tarifasPorRuta = [];
        $frozenKeys = [];

        foreach ($rutas as $r) {
            $rId = (int) $r->id;
            $esDirecto = ($rId === (int) $vuelo->ruta_id);
            $viaTxt = ($r->via && strtoupper((string) $r->via) !== 'DIRECTO') ? "vía {$r->via}" : null;

            $rutasDisponibles[] = [
                'id' => $rId,
                'label' => strtoupper((string) $r->origen) . ' → ' . strtoupper((string) $r->destino),
                'via' => $viaTxt,
                'es_directo' => $esDirecto,
            ];

            $cantidadesPorRuta[(string) $rId] = [];
            $tarifasPorRuta[(string) $rId] = [];

            foreach ($tarifasAll->get($rId, collect()) as $t) {
                $tarifasPorRuta[(string) $rId]["{$t->clase_tarifaria_id}-{$t->tipo_pasajero_id}"] = round((float) $t->precio_boleto, 2);
            }
        }

        foreach ($vuelo->detalleVueloPasajeros as $det) {
            $rId = (int) ($det->ruta_comercial_id ?? $vuelo->ruta_id);
            $rStr = (string) $rId;
            if (!isset($cantidadesPorRuta[$rStr])) {
                $cantidadesPorRuta[$rStr] = [];
            }
            $key = "{$det->clase_tarifaria_id}-{$det->tipo_pasajero_id}";
            $cantidadesPorRuta[$rStr][$key] = (int) ($cantidadesPorRuta[$rStr][$key] ?? 0) + (int) $det->cantidad;

            if ($det->precio_unitario !== null) {
                if (!isset($tarifasPorRuta[$rStr])) {
                    $tarifasPorRuta[$rStr] = [];
                }
                $tarifasPorRuta[$rStr][$key] = round((float) $det->precio_unitario, 2);
                $frozenKeys["{$rStr}|{$key}"] = true;
            }
        }

        return response()->json([
            'vuelo' => [
                'id' => (int) $vuelo->id,
                'numero_vuelo' => (string) $vuelo->numero_vuelo,
                'fecha_operacion' => $vuelo->fecha_operacion?->format('Y-m-d') ?? '',
                'fecha_fmt' => $vuelo->fecha_operacion?->format('d/m/Y') ?? '—',
                'hora' => $vuelo->hora_despegue ? Carbon::parse($vuelo->hora_despegue)->format('H:i') : '—',
                'origen' => strtoupper((string) ($vuelo->ruta?->origen ?? '')),
                'destino' => strtoupper((string) ($vuelo->ruta?->destino ?? '')),
                'tramo' => $vuelo->ruta ? (strtoupper($vuelo->ruta->origen) . ' → ' . strtoupper($vuelo->ruta->destino)) : 'Sin ruta',
                'ruta_id' => $vuelo->ruta_id ? (int) $vuelo->ruta_id : null,
                'pax_transito' => (int) ($vuelo->pax_transito ?? 0),
                'detalle_transito' => (string) ($vuelo->detalle_transito ?? ''),
            ],
            'rutasDisponibles' => $rutasDisponibles,
            'cantidadesPorRuta' => $cantidadesPorRuta,
            'tarifasPorRuta' => $tarifasPorRuta,
            'frozenKeys' => $frozenKeys,
        ]);
    }

    /**
     * Guarda pasajeros por destino comercial + tránsito en un vuelo físico,
     * preservando precios unitarios históricos congelados.
     */
    public function saveFlight(Request $request, Vuelo $vuelo): RedirectResponse
    {
        $this->authorizeEdit($request);

        $validated = $request->validate([
            'pax_transito' => ['required', 'integer', 'min:0', 'max:70'],
            'detalle_transito' => ['nullable', 'string', 'max:255'],
            'cantidades' => ['present', 'array'],
        ]);

        $paxTransito = max(0, (int) $validated['pax_transito']);
        $detalleTransito = trim((string) ($validated['detalle_transito'] ?? '')) ?: null;
        $cantidadesPorRuta = $validated['cantidades'];

        DB::transaction(function () use ($vuelo, $paxTransito, $detalleTransito, $cantidadesPorRuta) {
            // Preservar precios unitarios congelados de filas ya existentes
            $frozenPrices = [];
            foreach (DetalleVueloPasajero::where('vuelo_id', $vuelo->id)->get() as $existingDet) {
                if ($existingDet->precio_unitario !== null) {
                    $rExisting = (int) ($existingDet->ruta_comercial_id ?? $vuelo->ruta_id);
                    $frozenPrices["{$rExisting}-{$existingDet->clase_tarifaria_id}-{$existingDet->tipo_pasajero_id}"] = (float) $existingDet->precio_unitario;
                }
            }

            DetalleVueloPasajero::where('vuelo_id', $vuelo->id)->delete();

            foreach ($cantidadesPorRuta as $rutaId => $items) {
                if (!is_array($items)) {
                    continue;
                }
                foreach ($items as $key => $qty) {
                    $qty = (int) $qty;
                    if ($qty <= 0) {
                        continue;
                    }
                    $parts = explode('-', (string) $key);
                    if (count($parts) !== 2) {
                        continue;
                    }
                    $rIdInt = (int) $rutaId;
                    $cIdInt = (int) $parts[0];
                    $tIdInt = (int) $parts[1];
                    $fKey = "{$rIdInt}-{$cIdInt}-{$tIdInt}";

                    DetalleVueloPasajero::create([
                        'vuelo_id' => $vuelo->id,
                        'ruta_comercial_id' => $rIdInt,
                        'clase_tarifaria_id' => $cIdInt,
                        'tipo_pasajero_id' => $tIdInt,
                        'cantidad' => $qty,
                        'precio_unitario' => $frozenPrices[$fKey] ?? null,
                    ]);
                }
            }

            $vuelo->pax_transito = $paxTransito;
            $vuelo->detalle_transito = $detalleTransito;
            $vuelo->save();

            $vuelo->unsetRelation('detalleVueloPasajeros');
            $vuelo->load('detalleVueloPasajeros.tipoPasajero');
            $vuelo->calcularTotales();
        });

        $vuelo->refresh();
        $asientos = $vuelo->asientos_ocupados;
        $infantes = (int) ($vuelo->pax_infantes ?? 0);
        $ocup = round(($asientos / 70) * 100, 1);

        $msg = "Vuelo {$vuelo->numero_vuelo} guardado · Propios: {$vuelo->total_pax} PAX"
            . ($infantes > 0 ? " ({$infantes} INF)" : '')
            . " · Tránsito: {$vuelo->pax_transito} · Asientos: {$asientos}/70 ({$ocup}%) · Ingreso: Bs. "
            . number_format((float) $vuelo->ingreso_total, 2) . '.';

        return redirect()
            ->route('app.pasajeros.registro', ['fecha' => $vuelo->fecha_operacion?->format('Y-m-d')])
            ->with('success', $msg);
    }

    /**
     * Analiza PDFs de pases de abordar usando PasajerosPdfImporter::previewDay sin tocar la BD.
     */
    public function previewPdfs(Request $request): JsonResponse
    {
        $this->authorizeEdit($request);

        $request->validate([
            'files' => ['required', 'array', 'min:1'],
            'files.*' => ['file', 'mimes:pdf', 'max:20480'],
            'expected_date' => ['nullable', 'date'],
        ]);

        $files = [];
        foreach ($request->file('files', []) as $uploaded) {
            if (!$uploaded || !$uploaded->isValid()) {
                continue;
            }
            $files[] = [
                'path' => (string) $uploaded->getRealPath(),
                'name' => (string) $uploaded->getClientOriginalName(),
            ];
        }

        if (empty($files)) {
            return response()->json(['message' => 'No se recibieron archivos PDF válidos.'], 422);
        }

        $preview = app(PasajerosPdfImporter::class)->previewDay(
            $files,
            $request->input('expected_date') ?: null
        );

        $previewId = (string) Str::uuid();
        $request->session()->put("pasajeros_pdf_preview.{$previewId}", $preview);

        return response()->json([
            'preview_id' => $previewId,
            'preview' => $preview,
        ]);
    }

    /**
     * Confirma e importa la vista previa almacenada en sesión.
     */
    public function confirmPdfs(Request $request): RedirectResponse
    {
        $this->authorizeEdit($request);

        $validated = $request->validate([
            'preview_id' => ['required', 'string'],
            'overwrite_existing' => ['boolean'],
        ]);

        $sessionKey = "pasajeros_pdf_preview.{$validated['preview_id']}";
        $preview = $request->session()->get($sessionKey);
        if (!is_array($preview)) {
            return back()->with('error', 'La vista previa expiró. Vuelve a subir los PDFs.');
        }

        $result = app(PasajerosPdfImporter::class)->importPreview(
            $preview,
            (bool) ($validated['overwrite_existing'] ?? false)
        );
        $request->session()->forget($sessionKey);

        $targetDate = $result['target_date'] ?? null;

        if ($result['created'] === 0 && $result['updated'] === 0) {
            return redirect()
                ->route('app.pasajeros.registro', $targetDate ? ['fecha' => $targetDate] : [])
                ->with('error', "Sin vuelos importados ({$result['skipped']} omitidos). Activa \"Reemplazar vuelos ya existentes\" si deseas sobreescribir.");
        }

        $parts = [];
        if ($result['created'] > 0) {
            $parts[] = "{$result['created']} creado(s)";
        }
        if ($result['updated'] > 0) {
            $parts[] = "{$result['updated']} actualizado(s)";
        }
        if ($result['skipped'] > 0) {
            $parts[] = "{$result['skipped']} omitido(s)";
        }

        $msg = 'PDFs importados: ' . implode(' · ', $parts)
            . " | Propios: {$result['total_propios']}"
            . ($result['total_infantes'] > 0 ? " ({$result['total_infantes']} INF)" : '')
            . " · Tránsito: {$result['total_transito']}"
            . ' · Ingreso: Bs. ' . number_format($result['total_ingreso'], 2) . '.';

        return redirect()
            ->route('app.pasajeros.registro', $targetDate ? ['fecha' => $targetDate] : [])
            ->with('success', $msg);
    }

    // =========================================================================
    // 2. REPORTE DE PASAJEROS (MOVIMIENTO PASAJEROS + RECHARTS + MATRIZ DUA)
    // =========================================================================
    public function reporte(Request $request): Response
    {
        $this->authorizeView($request);

        $latestDateRaw = Vuelo::where('tipo_vuelo', 'comercial')->max('fecha_operacion');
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
        $rutaFilter = trim((string) $request->query('ruta', ''));
        $vueloFilter = trim((string) $request->query('vuelo', ''));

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

        $vuelosQuery = Vuelo::with(['ruta', 'detalleVueloPasajeros.tipoPasajero', 'detalleVueloPasajeros.claseTarifaria'])
            ->where('tipo_vuelo', 'comercial')
            ->whereBetween('fecha_operacion', [$startDate, $endDate])
            ->orderByDesc('fecha_operacion')
            ->orderBy('hora_despegue', 'asc');

        if ($rutaFilter !== '' && ctype_digit($rutaFilter)) {
            $vuelosQuery->where('ruta_id', (int) $rutaFilter);
        }
        if ($vueloFilter !== '') {
            $vuelosQuery->where('numero_vuelo', 'like', "%{$vueloFilter}%");
        }

        $vuelos = $vuelosQuery->get();

        // Estructura de grupos/clases/tipos igual a MovimientoPasajeros.php
        $gruposModel = GrupoTarifario::with(['clasesTarifarias' => fn ($q) => $q->orderBy('letra', 'asc')])
            ->orderBy('sort', 'asc')
            ->get();
        $tiposById = TipoPasajero::all()->keyBy('id');

        $tarifasRaw = Tarifa::without(['ruta', 'claseTarifaria', 'tipoPasajero'])->get();
        $tarifasMap = [];
        $tiposPorClase = [];
        foreach ($tarifasRaw as $t) {
            $tarifasMap["{$t->ruta_id}-{$t->clase_tarifaria_id}-{$t->tipo_pasajero_id}"] = (float) $t->precio_boleto;
            $tiposPorClase[(int) $t->clase_tarifaria_id][(int) $t->tipo_pasajero_id] = true;
        }

        // Construir columnas de matriz (Grupo -> Clase -> Código Tipo)
        $matrixGroups = [];
        $claseToGroupName = [];
        foreach ($gruposModel as $g) {
            $clasesArr = [];
            foreach ($g->clasesTarifarias as $c) {
                $claseToGroupName[(int) $c->id] = (string) $g->nombre;
                $tIds = array_keys($tiposPorClase[(int) $c->id] ?? []);
                $tiposCol = $tiposById->only($tIds);
                if (strtoupper((string) $c->letra) === 'S') {
                    $tiposCol = $tiposCol->filter(fn ($t) => in_array($t->codigo, ['SENIOR', 'DISC'], true));
                }
                $codigos = [];
                foreach ($tiposCol->groupBy('codigo') as $codigo => $items) {
                    $codigos[] = [
                        'col_key' => "{$c->id}:{$codigo}",
                        'codigo' => (string) $codigo,
                        'tipo_ids' => $items->pluck('id')->map(fn ($id) => (int) $id)->values()->all(),
                    ];
                }
                if (empty($codigos)) {
                    $codigos[] = ['col_key' => "{$c->id}:-", 'codigo' => '-', 'tipo_ids' => []];
                }
                $clasesArr[] = [
                    'id' => (int) $c->id,
                    'letra' => (string) $c->letra,
                    'cols' => $codigos,
                ];
            }
            if (!empty($clasesArr)) {
                $matrixGroups[] = [
                    'id' => (int) $g->id,
                    'nombre' => (string) $g->nombre,
                    'clases' => $clasesArr,
                ];
            }
        }

        // Map (clase_id, tipo_id) -> col_key
        $cellKeyMap = [];
        foreach ($matrixGroups as $mg) {
            foreach ($mg['clases'] as $mc) {
                foreach ($mc['cols'] as $col) {
                    foreach ($col['tipo_ids'] as $tid) {
                        $cellKeyMap["{$mc['id']}-{$tid}"] = $col['col_key'];
                    }
                }
            }
        }

        $groupMonthly = ($mode === 'year') || (Carbon::parse($startDate)->diffInDays(Carbon::parse($endDate)) > 62);

        $totalPax = 0;
        $totalInf = 0;
        $totalConDuaCents = 0;
        $totalSinDuaCents = 0;
        $byTime = [];
        $byGroup = [];
        $flightRows = [];

        foreach ($vuelos as $v) {
            $vPax = 0;
            $vInf = 0;
            $vSinDuaCents = 0;
            $vConDuaCents = 0;
            $cells = [];

            foreach ($v->detalleVueloPasajeros as $det) {
                $qty = (int) $det->cantidad;
                if ($qty <= 0) {
                    continue;
                }
                $rutaTarifaId = $det->ruta_comercial_id ?? $v->ruta_id;
                $keyTarifa = "{$rutaTarifaId}-{$det->clase_tarifaria_id}-{$det->tipo_pasajero_id}";
                $precioBoleto = $det->precio_unitario !== null
                    ? (float) $det->precio_unitario
                    : ($tarifasMap[$keyTarifa] ?? 0.0);

                $codigoTipo = $det->tipoPasajero ? strtoupper(trim((string) $det->tipoPasajero->codigo)) : '';
                $esInfante = ($codigoTipo === 'INF');

                $sinC = (int) round($precioBoleto * 100) * $qty;
                $conC = (int) round(($esInfante ? $precioBoleto : ($precioBoleto + 15)) * 100) * $qty;

                $vPax += $qty;
                if ($esInfante) {
                    $vInf += $qty;
                }
                $vSinDuaCents += $sinC;
                $vConDuaCents += $conC;

                $ck = $cellKeyMap["{$det->clase_tarifaria_id}-{$det->tipo_pasajero_id}"] ?? null;
                if ($ck) {
                    $cells[$ck] = ($cells[$ck] ?? 0) + $qty;
                }

                $gName = $claseToGroupName[(int) $det->clase_tarifaria_id] ?? 'Otros';
                if (!isset($byGroup[$gName])) {
                    $byGroup[$gName] = ['nombre' => $gName, 'pax' => 0, 'sin_dua_cents' => 0, 'con_dua_cents' => 0];
                }
                $byGroup[$gName]['pax'] += $qty;
                $byGroup[$gName]['sin_dua_cents'] += $sinC;
                $byGroup[$gName]['con_dua_cents'] += $conC;
            }

            $totalPax += $vPax;
            $totalInf += $vInf;
            $totalSinDuaCents += $vSinDuaCents;
            $totalConDuaCents += $vConDuaCents;

            // Time series bucket
            $dt = $v->fecha_operacion ? Carbon::parse($v->fecha_operacion) : null;
            if ($dt) {
                $tKey = $groupMonthly ? $dt->format('Y-m') : $dt->format('Y-m-d');
                if (!isset($byTime[$tKey])) {
                    $byTime[$tKey] = [
                        'key' => $tKey,
                        'label' => $groupMonthly ? ((self::MESES_CORTO[$dt->month] ?? $dt->month) . ' ' . $dt->format('y')) : $dt->format('d/m'),
                        'vuelos' => 0,
                        'pax' => 0,
                        'sin_dua_cents' => 0,
                        'con_dua_cents' => 0,
                    ];
                }
                $byTime[$tKey]['vuelos']++;
                $byTime[$tKey]['pax'] += $vPax;
                $byTime[$tKey]['sin_dua_cents'] += $vSinDuaCents;
                $byTime[$tKey]['con_dua_cents'] += $vConDuaCents;
            }

            $rutaLabel = $v->ruta ? (strtoupper($v->ruta->origen) . ' → ' . strtoupper($v->ruta->destino)) : '—';

            $flightRows[] = [
                'id' => (int) $v->id,
                'numero_vuelo' => (string) $v->numero_vuelo,
                'fecha' => $dt?->format('Y-m-d') ?? '',
                'fecha_fmt' => $dt?->format('d/m/Y') ?? '—',
                'hora' => $v->hora_despegue ? Carbon::parse($v->hora_despegue)->format('H:i') : '',
                'ruta_label' => $rutaLabel,
                'es_virtual' => (bool) $v->es_conexion_virtual,
                'pax' => $vPax,
                'inf' => $vInf,
                'transito' => (int) ($v->pax_transito ?? 0),
                'sin_dua' => round($vSinDuaCents / 100, 2),
                'con_dua' => round($vConDuaCents / 100, 2),
                'cells' => $cells,
            ];
        }

        ksort($byTime);
        $timeChart = array_values(array_map(fn ($t) => [
            'key' => $t['key'],
            'label' => $t['label'],
            'vuelos' => $t['vuelos'],
            'pax' => $t['pax'],
            'sin_dua' => round($t['sin_dua_cents'] / 100, 2),
            'con_dua' => round($t['con_dua_cents'] / 100, 2),
        ], $byTime));

        $totalSinDua = round($totalSinDuaCents / 100, 2);
        $totalConDua = round($totalConDuaCents / 100, 2);

        $groupChart = array_values(array_map(fn ($g) => [
            'nombre' => $g['nombre'],
            'pax' => $g['pax'],
            'sin_dua' => round($g['sin_dua_cents'] / 100, 2),
            'con_dua' => round($g['con_dua_cents'] / 100, 2),
            'share_pax' => $totalPax > 0 ? round(($g['pax'] / $totalPax) * 100, 1) : 0.0,
            'share_bs' => $totalSinDua > 0 ? round((($g['sin_dua_cents'] / 100) / $totalSinDua) * 100, 1) : 0.0,
        ], $byGroup));
        usort($groupChart, fn ($a, $b) => $b['pax'] <=> $a['pax']);

        $years = Vuelo::where('tipo_vuelo', 'comercial')
            ->selectRaw('DISTINCT YEAR(fecha_operacion) as yr')
            ->orderByDesc('yr')
            ->pluck('yr')
            ->filter()
            ->map(fn ($y) => (int) $y)
            ->values()
            ->all();
        if (!in_array((int) date('Y'), $years, true)) {
            array_unshift($years, (int) date('Y'));
        }

        $rutasOpt = Ruta::orderBy('origen')->orderBy('destino')->get(['id', 'origen', 'destino', 'via'])
            ->map(fn (Ruta $r) => ['id' => (int) $r->id, 'label' => $r->ruta_completa])
            ->values()
            ->all();

        return Inertia::render('Pasajeros/Reporte', [
            'filters' => [
                'modo' => $mode,
                'dia' => $selectedDay,
                'semana' => $selectedWeek,
                'mes' => $selectedMonth,
                'anio' => $selectedYear,
                'desde' => $dateFrom,
                'hasta' => $dateTo,
                'ruta' => $rutaFilter,
                'vuelo' => $vueloFilter,
                'years' => $years,
            ],
            'rangeLabel' => [
                'start' => Carbon::parse($startDate)->format('d/m/Y'),
                'end' => Carbon::parse($endDate)->format('d/m/Y'),
                'group_monthly' => $groupMonthly,
            ],
            'kpis' => [
                'total_pax' => $totalPax,
                'total_inf' => $totalInf,
                'total_flights' => $vuelos->count(),
                'avg_pax_flight' => $vuelos->count() > 0 ? round($totalPax / $vuelos->count(), 1) : 0.0,
                'total_sin_dua' => $totalSinDua,
                'total_con_dua' => $totalConDua,
                'dua_diff' => round(($totalConDuaCents - $totalSinDuaCents) / 100, 2),
            ],
            'timeChart' => $timeChart,
            'groupChart' => $groupChart,
            'matrixGroups' => $matrixGroups,
            'flights' => $flightRows,
            'rutas' => $rutasOpt,
        ]);
    }
}
