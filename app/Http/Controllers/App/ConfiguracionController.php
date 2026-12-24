<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Carga;
use App\Models\ClaseTarifaria;
use App\Models\DetalleVueloPasajero;
use App\Models\GrupoTarifario;
use App\Models\ItinerarioVuelo;
use App\Models\Ruta;
use App\Models\Tarifa;
use App\Models\TarifaCombustible;
use App\Models\TipoPasajero;
use App\Models\Vuelo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ConfiguracionController extends Controller
{
    /**
     * Orden preferido de bases / orígenes (idéntico a EstructuraTarifaria).
     */
    private const ORIGEN_ORDER = [
        'CBB' => 1,
        'LPB' => 2,
        'VVI' => 3,
        'CIJ' => 4,
        'TDD' => 5,
        'GYA' => 6,
    ];

    private const TIPO_ORDER = [
        'ADT' => 1,
        'CHD' => 2,
        'INF' => 3,
        'SENIOR' => 4,
        'DISC' => 5,
    ];

    private function canView(): bool
    {
        $user = Auth::user();
        return (bool) ($user && ($user->isAdmin() || $user->isComercial() || $user->isConsulta()));
    }

    private function canEdit(): bool
    {
        $user = Auth::user();
        return (bool) ($user && ($user->isAdmin() || $user->isComercial()));
    }

    private function authorizeView(): void
    {
        abort_unless($this->canView(), 403, 'No tienes permisos para acceder a Configuración Comercial.');
    }

    private function authorizeEdit(): void
    {
        abort_unless($this->canEdit(), 403, 'No tienes permisos para modificar Configuración Comercial.');
    }

    private function logManualAudit(string $action, object $model, ?array $old, ?array $new): void
    {
        try {
            AuditLog::create([
                'user_id' => Auth::id(),
                'action' => $action,
                'auditable_type' => get_class($model),
                'auditable_id' => $model->getKey(),
                'old_values' => $old,
                'new_values' => $new,
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);
        } catch (\Throwable $e) {
            \Log::error('Error registrando auditoría manual en Configuración: ' . $e->getMessage());
        }
    }

    // =========================================================================
    // 1. RUTAS COMERCIALES (/app/configuracion/rutas)
    // =========================================================================

    public function rutas(): Response
    {
        $this->authorizeView();

        $excludedIds = Ruta::getExcludedOccupancyRouteIds();

        // Contadores referenciales en consultas agregadas (O(1) queries, sin N+1)
        $vuelosCounts = Vuelo::selectRaw('ruta_id, COUNT(*) as cnt')->groupBy('ruta_id')->pluck('cnt', 'ruta_id');
        $tarifasCounts = Tarifa::without(['ruta', 'claseTarifaria', 'tipoPasajero'])
            ->selectRaw('ruta_id, COUNT(*) as cnt')->groupBy('ruta_id')->pluck('cnt', 'ruta_id');
        $cargasCounts = Carga::selectRaw('ruta_id, COUNT(*) as cnt')->groupBy('ruta_id')->pluck('cnt', 'ruta_id');
        $itinerariosCounts = ItinerarioVuelo::selectRaw('ruta_id, COUNT(*) as cnt')->groupBy('ruta_id')->pluck('cnt', 'ruta_id');
        $transbordosCounts = DetalleVueloPasajero::whereNotNull('ruta_comercial_id')
            ->selectRaw('ruta_comercial_id, COUNT(*) as cnt')
            ->groupBy('ruta_comercial_id')
            ->pluck('cnt', 'ruta_comercial_id');

        $cityByIata = [];
        $iataOptions = [];
        foreach (TarifaCombustible::$airportCatalog as $info) {
            $iata = strtoupper($info['iata']);
            $cityByIata[$iata] = $info['city'];
            $iataOptions[] = [
                'code' => $iata,
                'city' => $info['city'],
                'name' => $info['name'],
                'label' => "{$iata} · {$info['city']} ({$info['name']})",
            ];
        }

        $rutas = Ruta::orderBy('sort_order')
            ->orderBy('origen')
            ->orderBy('destino')
            ->orderBy('via')
            ->get()
            ->map(function (Ruta $r) use ($excludedIds, $vuelosCounts, $tarifasCounts, $cargasCounts, $itinerariosCounts, $transbordosCounts, $cityByIata) {
                $vCnt = (int) ($vuelosCounts[$r->id] ?? 0);
                $tCnt = (int) ($tarifasCounts[$r->id] ?? 0);
                $cCnt = (int) ($cargasCounts[$r->id] ?? 0);
                $iCnt = (int) ($itinerariosCounts[$r->id] ?? 0);
                $trCnt = (int) ($transbordosCounts[$r->id] ?? 0);

                return [
                    'id' => (int) $r->id,
                    'origen' => strtoupper((string) $r->origen),
                    'origen_ciudad' => $cityByIata[strtoupper((string) $r->origen)] ?? strtoupper((string) $r->origen),
                    'destino' => strtoupper((string) $r->destino),
                    'destino_ciudad' => $cityByIata[strtoupper((string) $r->destino)] ?? strtoupper((string) $r->destino),
                    'via' => strtoupper(trim((string) $r->via)),
                    'es_directa' => $r->es_directa,
                    'ruta_completa' => $r->ruta_completa,
                    'sort_order' => (int) ($r->sort_order ?? 0),
                    'excluded_occupancy' => in_array((int) $r->id, $excludedIds, true),
                    'vuelos_count' => $vCnt,
                    'tarifas_count' => $tCnt,
                    'cargas_count' => $cCnt,
                    'itinerarios_count' => $iCnt,
                    'transbordos_count' => $trCnt,
                    'can_delete' => ($vCnt + $tCnt + $cCnt + $iCnt + $trCnt) === 0,
                ];
            })
            ->values();

        $total = $rutas->count();
        $directas = $rutas->where('es_directa', true)->count();
        $conTarifas = $rutas->where('tarifas_count', '>', 0)->count();

        return Inertia::render('Configuracion/Rutas', [
            'rutas' => $rutas,
            'iataOptions' => $iataOptions,
            'kpis' => [
                'total' => $total,
                'directas' => $directas,
                'con_escala' => $total - $directas,
                'con_tarifas' => $conTarifas,
                'sin_tarifas' => $total - $conTarifas,
                'excluidas_ocupacion' => $rutas->where('excluded_occupancy', true)->count(),
            ],
            'canEdit' => $this->canEdit(),
        ]);
    }

    public function storeRuta(Request $request): RedirectResponse
    {
        $this->authorizeEdit();

        $validated = $request->validate([
            'origen' => ['required', 'string', 'max:10'],
            'destino' => ['required', 'string', 'max:10', 'different:origen'],
            'tipo_ruta' => ['required', Rule::in(['directo', 'escala'])],
            'via' => ['nullable', 'string', 'max:50'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:99999'],
        ], [
            'destino.different' => 'El aeropuerto de destino debe ser distinto al de origen.',
        ]);

        $origen = strtoupper(trim($validated['origen']));
        $destino = strtoupper(trim($validated['destino']));
        $via = $validated['tipo_ruta'] === 'directo'
            ? 'DIRECTO'
            : strtoupper(trim((string) ($validated['via'] ?? '')));

        if ($validated['tipo_ruta'] === 'escala') {
            if ($via === '' || $via === 'DIRECTO') {
                return back()->withErrors([
                    'via' => 'Debes indicar al menos una escala intermedia (ej. LPB o VVI-TDD).',
                ]);
            }
        }

        $exists = Ruta::whereRaw('UPPER(TRIM(origen)) = ?', [$origen])
            ->whereRaw('UPPER(TRIM(destino)) = ?', [$destino])
            ->whereRaw('UPPER(TRIM(via)) = ?', [$via])
            ->exists();

        if ($exists) {
            return back()->withErrors([
                'via' => "Ya existe una ruta registrada con {$origen} → {$destino} (" . ($via === 'DIRECTO' ? 'Directo' : "Vía {$via}") . ').',
            ]);
        }

        $sortOrder = isset($validated['sort_order'])
            ? (int) $validated['sort_order']
            : ((int) Ruta::max('sort_order') + 1);

        $ruta = Ruta::create([
            'origen' => $origen,
            'destino' => $destino,
            'via' => $via,
            'sort_order' => $sortOrder,
        ]);

        $this->logManualAudit('create', $ruta, null, $ruta->getAttributes());

        return back()->with('success', "Ruta {$ruta->ruta_completa} creada correctamente.");
    }

    public function updateRuta(Request $request, Ruta $ruta): RedirectResponse
    {
        $this->authorizeEdit();

        $validated = $request->validate([
            'origen' => ['required', 'string', 'max:10'],
            'destino' => ['required', 'string', 'max:10', 'different:origen'],
            'tipo_ruta' => ['required', Rule::in(['directo', 'escala'])],
            'via' => ['nullable', 'string', 'max:50'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:99999'],
        ], [
            'destino.different' => 'El aeropuerto de destino debe ser distinto al de origen.',
        ]);

        $origen = strtoupper(trim($validated['origen']));
        $destino = strtoupper(trim($validated['destino']));
        $via = $validated['tipo_ruta'] === 'directo'
            ? 'DIRECTO'
            : strtoupper(trim((string) ($validated['via'] ?? '')));

        if ($validated['tipo_ruta'] === 'escala' && ($via === '' || $via === 'DIRECTO')) {
            return back()->withErrors([
                'via' => 'Debes indicar al menos una escala intermedia (ej. LPB o VVI-TDD).',
            ]);
        }

        $exists = Ruta::where('id', '!=', $ruta->id)
            ->whereRaw('UPPER(TRIM(origen)) = ?', [$origen])
            ->whereRaw('UPPER(TRIM(destino)) = ?', [$destino])
            ->whereRaw('UPPER(TRIM(via)) = ?', [$via])
            ->exists();

        if ($exists) {
            return back()->withErrors([
                'via' => "Ya existe otra ruta registrada con {$origen} → {$destino} (" . ($via === 'DIRECTO' ? 'Directo' : "Vía {$via}") . ').',
            ]);
        }

        $old = $ruta->only(['origen', 'destino', 'via', 'sort_order']);

        $ruta->update([
            'origen' => $origen,
            'destino' => $destino,
            'via' => $via,
            'sort_order' => isset($validated['sort_order']) ? (int) $validated['sort_order'] : (int) $ruta->sort_order,
        ]);

        $new = $ruta->only(['origen', 'destino', 'via', 'sort_order']);
        if ($old !== $new) {
            $this->logManualAudit('update', $ruta, $old, $new);
        }

        return back()->with('success', "Ruta {$ruta->ruta_completa} actualizada.");
    }

    public function reorderRutas(Request $request): RedirectResponse
    {
        $this->authorizeEdit();

        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:rutas,id'],
        ]);

        DB::transaction(function () use ($validated) {
            foreach (array_values($validated['ids']) as $index => $id) {
                Ruta::where('id', $id)->update(['sort_order' => $index + 1]);
            }
        });

        return back()->with('success', 'Orden de visualización de rutas actualizado.');
    }

    public function destroyRuta(Ruta $ruta): RedirectResponse
    {
        $this->authorizeEdit();

        $vuelosCnt = Vuelo::where('ruta_id', $ruta->id)->count();
        $tarifasCnt = Tarifa::without(['ruta', 'claseTarifaria', 'tipoPasajero'])->where('ruta_id', $ruta->id)->count();
        $cargasCnt = Carga::where('ruta_id', $ruta->id)->count();
        $itinerariosCnt = ItinerarioVuelo::where('ruta_id', $ruta->id)->count();
        $transbordosCnt = DetalleVueloPasajero::where('ruta_comercial_id', $ruta->id)->count();

        $refs = [];
        if ($vuelosCnt > 0) $refs[] = "{$vuelosCnt} vuelo(s)";
        if ($tarifasCnt > 0) $refs[] = "{$tarifasCnt} tarifa(s)";
        if ($cargasCnt > 0) $refs[] = "{$cargasCnt} registro(s) de carga";
        if ($itinerariosCnt > 0) $refs[] = "{$itinerariosCnt} tramo(s) de itinerario";
        if ($transbordosCnt > 0) $refs[] = "{$transbordosCnt} transbordo(s) de pasajeros";

        if (!empty($refs)) {
            return back()->with(
                'error',
                "No se puede eliminar la ruta {$ruta->ruta_completa} porque tiene registros vinculados: " . implode(', ', $refs) . '.'
            );
        }

        $old = $ruta->getAttributes();
        $label = $ruta->ruta_completa;
        $ruta->delete();

        $this->logManualAudit('delete', $ruta, $old, null);

        return back()->with('success', "Ruta {$label} eliminada correctamente.");
    }

    // =========================================================================
    // 2. MATRIZ TARIFARIA + CATÁLOGOS TARIFARIOS (/app/configuracion/matriz-tarifaria)
    // =========================================================================

    public function matrizTarifaria(Request $request): Response
    {
        $this->authorizeView();

        $tab = (string) $request->query('tab', 'matriz');
        if (!in_array($tab, ['matriz', 'grupos', 'clases', 'tipos'], true)) {
            $tab = 'matriz';
        }

        $todasLasRutas = Ruta::all();
        $totalRutas = $todasLasRutas->count();
        $totalDirectas = $todasLasRutas->filter(fn (Ruta $r) => $r->es_directa)->count();
        $totalConEscala = $totalRutas - $totalDirectas;

        $cityByIata = [];
        foreach (TarifaCombustible::$airportCatalog as $info) {
            $cityByIata[strtoupper($info['iata'])] = $info['city'];
        }

        $sortIata = fn (string $iata) => [self::ORIGEN_ORDER[$iata] ?? 99, $iata];

        $origenOptions = $todasLasRutas->pluck('origen')
            ->map(fn ($v) => strtoupper((string) $v))
            ->filter()
            ->unique()
            ->sortBy($sortIata)
            ->map(fn (string $iata) => [
                'code' => $iata,
                'label' => isset($cityByIata[$iata]) ? "{$iata} · {$cityByIata[$iata]}" : $iata,
            ])
            ->values()
            ->all();

        $destinoOptions = $todasLasRutas->pluck('destino')
            ->map(fn ($v) => strtoupper((string) $v))
            ->filter()
            ->unique()
            ->sortBy($sortIata)
            ->map(fn (string $iata) => [
                'code' => $iata,
                'label' => isset($cityByIata[$iata]) ? "{$iata} · {$cityByIata[$iata]}" : $iata,
            ])
            ->values()
            ->all();

        // Ordenar todas las rutas por Origen preferido -> Directas primero -> Destino -> Vía (idéntico a EstructuraTarifaria)
        $rutasOrdenadas = $todasLasRutas
            ->groupBy(fn (Ruta $r) => strtoupper((string) $r->origen))
            ->sortKeysUsing(function (string $a, string $b) {
                $ordA = self::ORIGEN_ORDER[$a] ?? 99;
                $ordB = self::ORIGEN_ORDER[$b] ?? 99;
                return $ordA !== $ordB ? ($ordA <=> $ordB) : strcmp($a, $b);
            })
            ->flatMap(function ($grupoRutas) {
                return $grupoRutas->sort(function (Ruta $a, Ruta $b) {
                    if ($a->es_directa !== $b->es_directa) {
                        return $a->es_directa ? -1 : 1;
                    }
                    $cmpDest = strcmp(strtoupper((string) $a->destino), strtoupper((string) $b->destino));
                    if ($cmpDest !== 0) {
                        return $cmpDest;
                    }
                    return strcmp(strtoupper((string) $a->via), strtoupper((string) $b->via));
                })->values();
            })
            ->values()
            ->map(fn (Ruta $r) => [
                'id' => (int) $r->id,
                'origen' => strtoupper((string) $r->origen),
                'destino' => strtoupper((string) $r->destino),
                'via' => strtoupper(trim((string) $r->via)),
                'es_directa' => $r->es_directa,
                'ruta_completa' => $r->ruta_completa,
            ])
            ->all();

        // Tipos de pasajero ordenados
        $tiposCollection = TipoPasajero::all()
            ->sortBy(fn (TipoPasajero $t) => [self::TIPO_ORDER[strtoupper((string) $t->codigo)] ?? 99, $t->codigo])
            ->values();
        $tiposById = $tiposCollection->keyBy('id');

        // Contadores de referencia para catálogos
        $tarifasAll = Tarifa::without(['ruta', 'claseTarifaria', 'tipoPasajero'])->get();
        $tarifasByClase = $tarifasAll->groupBy('clase_tarifaria_id')->map->count();
        $tarifasByTipo = $tarifasAll->groupBy('tipo_pasajero_id')->map->count();

        $detallesByClase = DetalleVueloPasajero::selectRaw('clase_tarifaria_id, COUNT(*) as cnt')
            ->groupBy('clase_tarifaria_id')->pluck('cnt', 'clase_tarifaria_id');
        $detallesByTipo = DetalleVueloPasajero::selectRaw('tipo_pasajero_id, COUNT(*) as cnt')
            ->groupBy('tipo_pasajero_id')->pluck('cnt', 'tipo_pasajero_id');

        $pivotByTipo = DB::table('clase_tarifaria_tipo_pasajero')
            ->selectRaw('tipo_pasajero_id, COUNT(*) as cnt')
            ->groupBy('tipo_pasajero_id')->pluck('cnt', 'tipo_pasajero_id');

        // Grupos y clases con sus tipos habilitados
        $gruposModels = GrupoTarifario::with(['clasesTarifarias.tiposPasajeros'])
            ->orderBy('sort')
            ->orderBy('id')
            ->get();

        $gruposMatrix = [];
        $gruposCatalog = [];
        $clasesCatalog = [];

        foreach ($gruposModels as $grupo) {
            $clasesCols = [];
            foreach ($grupo->clasesTarifarias as $clase) {
                $tipoIds = $clase->tiposPasajeros->pluck('id')->all();
                $tiposOrdenados = $tiposCollection->whereIn('id', $tipoIds)->values();

                // Agrupado por código igual que EstructuraTarifaria
                $tiposCols = $tiposOrdenados->groupBy('codigo')->map(function ($items, $codigo) {
                    return [
                        'codigo' => (string) $codigo,
                        'tipo_id' => (int) $items->first()->id,
                        'tipo_ids' => $items->pluck('id')->map(fn ($id) => (int) $id)->values()->all(),
                        'descripcion' => (string) $items->first()->descripcion,
                    ];
                })->values()->all();

                $clasesCols[] = [
                    'id' => (int) $clase->id,
                    'letra' => (string) $clase->letra,
                    'nombre_militar' => (string) ($clase->nombre_militar ?? ''),
                    'tipos' => $tiposCols,
                ];

                $tCnt = (int) ($tarifasByClase[$clase->id] ?? 0);
                $dCnt = (int) ($detallesByClase[$clase->id] ?? 0);
                $clasesCatalog[] = [
                    'id' => (int) $clase->id,
                    'grupo_tarifario_id' => (int) $grupo->id,
                    'grupo_nombre' => (string) $grupo->nombre,
                    'letra' => (string) $clase->letra,
                    'nombre_militar' => (string) ($clase->nombre_militar ?? ''),
                    'tipo_ids' => array_map('intval', $tipoIds),
                    'tipos_codigos' => $tiposOrdenados->pluck('codigo')->values()->all(),
                    'tarifas_count' => $tCnt,
                    'detalles_count' => $dCnt,
                    'can_delete' => ($tCnt + $dCnt) === 0,
                ];
            }

            $gruposMatrix[] = [
                'id' => (int) $grupo->id,
                'nombre' => (string) $grupo->nombre,
                'sort' => (int) ($grupo->sort ?? 0),
                'clases' => $clasesCols,
            ];

            $clasesCnt = $grupo->clasesTarifarias->count();
            $gruposCatalog[] = [
                'id' => (int) $grupo->id,
                'nombre' => (string) $grupo->nombre,
                'sort' => (int) ($grupo->sort ?? 0),
                'clases_count' => $clasesCnt,
                'can_delete' => $clasesCnt === 0,
            ];
        }

        $tiposCatalog = $tiposCollection->map(function (TipoPasajero $t) use ($tarifasByTipo, $detallesByTipo, $pivotByTipo) {
            $tCnt = (int) ($tarifasByTipo[$t->id] ?? 0);
            $dCnt = (int) ($detallesByTipo[$t->id] ?? 0);
            $cCnt = (int) ($pivotByTipo[$t->id] ?? 0);
            return [
                'id' => (int) $t->id,
                'codigo' => (string) $t->codigo,
                'descripcion' => (string) $t->descripcion,
                'clases_count' => $cCnt,
                'tarifas_count' => $tCnt,
                'detalles_count' => $dCnt,
                'can_delete' => ($tCnt + $dCnt + $cCnt) === 0,
            ];
        })->values()->all();

        // Mapa compacto "rutaId-claseId-tipoId" => precio_boleto (sin decimales innecesarios, exacto en BD)
        $tarifasMap = [];
        foreach ($tarifasAll as $tarifa) {
            $key = "{$tarifa->ruta_id}-{$tarifa->clase_tarifaria_id}-{$tarifa->tipo_pasajero_id}";
            $tarifasMap[$key] = (float) $tarifa->precio_boleto;
        }

        return Inertia::render('Configuracion/MatrizTarifaria', [
            'initialTab' => $tab,
            'rutas' => $rutasOrdenadas,
            'origenOptions' => $origenOptions,
            'destinoOptions' => $destinoOptions,
            'gruposMatrix' => $gruposMatrix,
            'tarifasMap' => (object) $tarifasMap,
            'gruposCatalog' => $gruposCatalog,
            'clasesCatalog' => $clasesCatalog,
            'tiposCatalog' => $tiposCatalog,
            'kpis' => [
                'total_rutas' => $totalRutas,
                'total_directas' => $totalDirectas,
                'total_con_escala' => $totalConEscala,
                'total_tarifas' => $tarifasAll->count(),
                'total_grupos' => count($gruposCatalog),
                'total_clases' => count($clasesCatalog),
                'total_tipos' => count($tiposCatalog),
            ],
            'canEdit' => $this->canEdit(),
        ]);
    }

    public function saveTarifaCell(Request $request): RedirectResponse
    {
        $this->authorizeEdit();

        $validated = $request->validate([
            'ruta_id' => ['required', 'integer', 'exists:rutas,id'],
            'clase_tarifaria_id' => ['required', 'integer', 'exists:clases_tarifarias,id'],
            'tipo_pasajero_id' => ['required', 'integer', 'exists:tipos_pasajeros,id'],
            'precio_boleto' => ['nullable', 'numeric', 'min:0', 'max:999999'],
        ]);

        $ruta = Ruta::findOrFail($validated['ruta_id']);
        $clase = ClaseTarifaria::findOrFail($validated['clase_tarifaria_id']);
        $tipo = TipoPasajero::findOrFail($validated['tipo_pasajero_id']);

        $etiqueta = "{$ruta->origen}→{$ruta->destino}" . ($ruta->es_directa ? ' (Directo)' : " (Vía {$ruta->via})");
        $detalle = "Clase {$clase->letra} · {$tipo->codigo}";

        $precioRaw = $validated['precio_boleto'] ?? null;

        if ($precioRaw === null || $precioRaw === '') {
            $existing = Tarifa::without(['ruta', 'claseTarifaria', 'tipoPasajero'])
                ->where('ruta_id', $ruta->id)
                ->where('clase_tarifaria_id', $clase->id)
                ->where('tipo_pasajero_id', $tipo->id)
                ->first();

            if ($existing) {
                // Instancia ->delete() dispara LogsActivity automáticamente
                $existing->delete();
            }

            return back()->with('success', "Tarifa eliminada: {$etiqueta} — {$detalle}.");
        }

        $precio = round((float) $precioRaw, 2);

        Tarifa::updateOrCreate(
            [
                'ruta_id' => $ruta->id,
                'clase_tarifaria_id' => $clase->id,
                'tipo_pasajero_id' => $tipo->id,
            ],
            [
                'precio_boleto' => $precio,
            ]
        );

        return back()->with('success', "Tarifa actualizada: {$etiqueta} — {$detalle}: Bs. " . number_format($precio, 0) . '.');
    }

    // --- Catálogo: Grupos Tarifarios ---

    public function storeGrupo(Request $request): RedirectResponse
    {
        $this->authorizeEdit();

        $validated = $request->validate([
            'nombre' => ['required', 'string', 'max:100', 'unique:grupos_tarifarios,nombre'],
            'sort' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);

        $grupo = GrupoTarifario::create([
            'nombre' => trim($validated['nombre']),
            'sort' => (int) ($validated['sort'] ?? 0),
        ]);

        $this->logManualAudit('create', $grupo, null, $grupo->getAttributes());

        return back()->with('success', "Grupo tarifario «{$grupo->nombre}» creado.");
    }

    public function updateGrupo(Request $request, GrupoTarifario $grupo): RedirectResponse
    {
        $this->authorizeEdit();

        $validated = $request->validate([
            'nombre' => ['required', 'string', 'max:100', Rule::unique('grupos_tarifarios', 'nombre')->ignore($grupo->id)],
            'sort' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);

        $old = $grupo->only(['nombre', 'sort']);
        $grupo->update([
            'nombre' => trim($validated['nombre']),
            'sort' => (int) ($validated['sort'] ?? 0),
        ]);
        $new = $grupo->only(['nombre', 'sort']);

        if ($old !== $new) {
            $this->logManualAudit('update', $grupo, $old, $new);
        }

        return back()->with('success', "Grupo tarifario «{$grupo->nombre}» actualizado.");
    }

    public function destroyGrupo(GrupoTarifario $grupo): RedirectResponse
    {
        $this->authorizeEdit();

        $clasesCnt = $grupo->clasesTarifarias()->count();
        if ($clasesCnt > 0) {
            return back()->with('error', "No se puede eliminar el grupo «{$grupo->nombre}» porque tiene {$clasesCnt} clase(s) tarifaria(s) asignadas.");
        }

        $old = $grupo->getAttributes();
        $nombre = $grupo->nombre;
        $grupo->delete();
        $this->logManualAudit('delete', $grupo, $old, null);

        return back()->with('success', "Grupo tarifario «{$nombre}» eliminado.");
    }

    // --- Catálogo: Clases Tarifarias ---

    public function storeClase(Request $request): RedirectResponse
    {
        $this->authorizeEdit();

        $validated = $request->validate([
            'grupo_tarifario_id' => ['required', 'integer', 'exists:grupos_tarifarios,id'],
            'letra' => ['required', 'string', 'max:20'],
            'nombre_militar' => ['required', 'string', 'max:120'],
            'tipo_ids' => ['required', 'array', 'min:1'],
            'tipo_ids.*' => ['integer', 'exists:tipos_pasajeros,id'],
        ], [
            'tipo_ids.required' => 'Debes habilitar al menos un tipo de pasajero para la clase.',
        ]);

        $clase = DB::transaction(function () use ($validated) {
            $c = ClaseTarifaria::create([
                'grupo_tarifario_id' => (int) $validated['grupo_tarifario_id'],
                'letra' => strtoupper(trim($validated['letra'])),
                'nombre_militar' => trim($validated['nombre_militar']),
            ]);
            $c->tiposPasajeros()->sync($validated['tipo_ids']);
            return $c;
        });

        $this->logManualAudit('create', $clase, null, [
            ...$clase->only(['grupo_tarifario_id', 'letra', 'nombre_militar']),
            'tipo_ids' => array_map('intval', $validated['tipo_ids']),
        ]);

        return back()->with('success', "Clase tarifaria «{$clase->letra}» creada.");
    }

    public function updateClase(Request $request, ClaseTarifaria $clase): RedirectResponse
    {
        $this->authorizeEdit();

        $validated = $request->validate([
            'grupo_tarifario_id' => ['required', 'integer', 'exists:grupos_tarifarios,id'],
            'letra' => ['required', 'string', 'max:20'],
            'nombre_militar' => ['required', 'string', 'max:120'],
            'tipo_ids' => ['required', 'array', 'min:1'],
            'tipo_ids.*' => ['integer', 'exists:tipos_pasajeros,id'],
        ]);

        $oldTipos = $clase->tiposPasajeros()->pluck('tipos_pasajeros.id')->map(fn ($id) => (int) $id)->sort()->values()->all();
        $old = [
            ...$clase->only(['grupo_tarifario_id', 'letra', 'nombre_militar']),
            'tipo_ids' => $oldTipos,
        ];

        DB::transaction(function () use ($clase, $validated) {
            $clase->update([
                'grupo_tarifario_id' => (int) $validated['grupo_tarifario_id'],
                'letra' => strtoupper(trim($validated['letra'])),
                'nombre_militar' => trim($validated['nombre_militar']),
            ]);
            $clase->tiposPasajeros()->sync($validated['tipo_ids']);
        });

        $newTipos = collect($validated['tipo_ids'])->map(fn ($id) => (int) $id)->sort()->values()->all();
        $new = [
            ...$clase->only(['grupo_tarifario_id', 'letra', 'nombre_militar']),
            'tipo_ids' => $newTipos,
        ];

        if ($old !== $new) {
            $this->logManualAudit('update', $clase, $old, $new);
        }

        return back()->with('success', "Clase tarifaria «{$clase->letra}» actualizada.");
    }

    public function destroyClase(ClaseTarifaria $clase): RedirectResponse
    {
        $this->authorizeEdit();

        $tarifasCnt = Tarifa::without(['ruta', 'claseTarifaria', 'tipoPasajero'])->where('clase_tarifaria_id', $clase->id)->count();
        $detallesCnt = DetalleVueloPasajero::where('clase_tarifaria_id', $clase->id)->count();

        if ($tarifasCnt > 0 || $detallesCnt > 0) {
            $parts = [];
            if ($tarifasCnt > 0) $parts[] = "{$tarifasCnt} tarifa(s)";
            if ($detallesCnt > 0) $parts[] = "{$detallesCnt} registro(s) histórico(s) de pasajeros";
            return back()->with('error', "No se puede eliminar la clase «{$clase->letra}» porque tiene " . implode(' y ', $parts) . '.');
        }

        $old = $clase->getAttributes();
        $letra = $clase->letra;

        DB::transaction(function () use ($clase) {
            $clase->tiposPasajeros()->detach();
            $clase->delete();
        });

        $this->logManualAudit('delete', $clase, $old, null);

        return back()->with('success', "Clase tarifaria «{$letra}» eliminada.");
    }

    // --- Catálogo: Tipos de Pasajero ---

    public function storeTipo(Request $request): RedirectResponse
    {
        $this->authorizeEdit();

        $validated = $request->validate([
            'codigo' => ['required', 'string', 'max:25', 'unique:tipos_pasajeros,codigo'],
            'descripcion' => ['required', 'string', 'max:120'],
        ]);

        $tipo = TipoPasajero::create([
            'codigo' => strtoupper(trim($validated['codigo'])),
            'descripcion' => trim($validated['descripcion']),
        ]);

        $this->logManualAudit('create', $tipo, null, $tipo->getAttributes());

        return back()->with('success', "Tipo de pasajero «{$tipo->codigo}» creado.");
    }

    public function updateTipo(Request $request, TipoPasajero $tipo): RedirectResponse
    {
        $this->authorizeEdit();

        $validated = $request->validate([
            'codigo' => ['required', 'string', 'max:25', Rule::unique('tipos_pasajeros', 'codigo')->ignore($tipo->id)],
            'descripcion' => ['required', 'string', 'max:120'],
        ]);

        $old = $tipo->only(['codigo', 'descripcion']);
        $tipo->update([
            'codigo' => strtoupper(trim($validated['codigo'])),
            'descripcion' => trim($validated['descripcion']),
        ]);
        $new = $tipo->only(['codigo', 'descripcion']);

        if ($old !== $new) {
            $this->logManualAudit('update', $tipo, $old, $new);
        }

        return back()->with('success', "Tipo de pasajero «{$tipo->codigo}» actualizado.");
    }

    public function destroyTipo(TipoPasajero $tipo): RedirectResponse
    {
        $this->authorizeEdit();

        $tarifasCnt = Tarifa::without(['ruta', 'claseTarifaria', 'tipoPasajero'])->where('tipo_pasajero_id', $tipo->id)->count();
        $detallesCnt = DetalleVueloPasajero::where('tipo_pasajero_id', $tipo->id)->count();
        $clasesCnt = $tipo->clasesTarifarias()->count();

        if ($tarifasCnt > 0 || $detallesCnt > 0 || $clasesCnt > 0) {
            $parts = [];
            if ($clasesCnt > 0) $parts[] = "{$clasesCnt} clase(s) tarifaria(s)";
            if ($tarifasCnt > 0) $parts[] = "{$tarifasCnt} tarifa(s)";
            if ($detallesCnt > 0) $parts[] = "{$detallesCnt} registro(s) histórico(s) de pasajeros";
            return back()->with('error', "No se puede eliminar el tipo «{$tipo->codigo}» porque está vinculado a " . implode(', ', $parts) . '.');
        }

        $old = $tipo->getAttributes();
        $codigo = $tipo->codigo;
        $tipo->delete();
        $this->logManualAudit('delete', $tipo, $old, null);

        return back()->with('success', "Tipo de pasajero «{$codigo}» eliminado.");
    }
}
