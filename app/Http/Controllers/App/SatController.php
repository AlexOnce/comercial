<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Configuracion;
use App\Models\Regional;
use App\Models\RegionalServiceTarifa;
use App\Models\RegistroServicioSat;
use App\Models\RegistroServicioSatDetalle;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\TipoCambioSat;
use App\Services\SatTarifaService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class SatController extends Controller
{
    private const MESES = [
        1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
        5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
        9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre',
    ];

    private function authorizeView(Request $request): void
    {
        $u = $request->user();
        abort_unless($u && ($u->isAdmin() || $u->isSat() || $u->isConsulta()), 403);
    }

    private function authorizeEdit(Request $request): void
    {
        $u = $request->user();
        abort_unless($u && ($u->isAdmin() || $u->isSat()), 403);
    }

    // =========================================================================
    // 1. REGISTRO DIARIO SAT
    // =========================================================================
    public function registroDiario(Request $request): Response
    {
        $this->authorizeView($request);

        $regionals = Regional::orderBy('id')->get(['id', 'name']);
        $latestFechaGlobal = RegistroServicioSat::where('tipo', 'detallado')->max('fecha');

        $regionalId = (int) $request->query('regional', (string) ($regionals->first()?->id ?? 1));
        if (!$regionals->contains('id', $regionalId)) {
            $regionalId = (int) ($regionals->first()?->id ?? 1);
        }

        $fechaParam = $request->query('fecha');
        $fecha = $fechaParam
            ? Carbon::parse($fechaParam)->format('Y-m-d')
            : ($latestFechaGlobal ? Carbon::parse($latestFechaGlobal)->format('Y-m-d') : date('Y-m-d'));

        $registro = RegistroServicioSat::with('detalles')
            ->where('tipo', 'detallado')
            ->where('regional_id', $regionalId)
            ->whereDate('fecha', $fecha)
            ->first();

        $fxExacto = TipoCambioSat::whereDate('fecha', $fecha)->first();

        $savedLines = [];
        $extraServiceIds = [];

        if ($registro) {
            $tipoCambio = (float) ($registro->tipo_cambio ?: SatTarifaService::getTipoCambioForDate($fecha));
            $tcOrigen = 'TC guardado en este día';
            $sincronizarTcDia = !$fxExacto;

            foreach ($registro->detalles as $det) {
                $sid = (int) $det->service_id;
                $extraServiceIds[] = $sid;
                $bobNac = ((float) $det->amount_bob_nacional > 0 || (float) $det->importe_internacional > 0)
                    ? (float) $det->amount_bob_nacional
                    : (float) $det->amount_bob;

                $savedLines[$sid] = [
                    'quantity' => round((float) $det->quantity, 2),
                    'unit_price' => round((float) $det->unit_price, 4),
                    'currency' => $det->currency ?: 'USD',
                    'amount_bob_nacional' => round($bobNac, 2),
                    'importe_internacional' => round((float) $det->importe_internacional, 2),
                    'observaciones' => (string) ($det->service_observations ?? ''),
                ];
            }
        } else {
            $tipoCambio = SatTarifaService::getTipoCambioForDate($fecha);
            if ($fxExacto) {
                $tcOrigen = 'TC oficial del día cargado';
                $sincronizarTcDia = false;
            } elseif ($fecha < '2026-06-29') {
                $tcOrigen = 'TC fijo histórico (6.96)';
                $sincronizarTcDia = false;
            } else {
                $tcOrigen = 'Heredado del último TC registrado — se guardará para hoy';
                $sincronizarTcDia = true;
            }
        }

        $categoriasRaw = SatTarifaService::getCategoriasForRegional($regionalId, $extraServiceIds);
        $categorias = [];
        foreach ($categoriasRaw as $cat) {
            $catUpper = mb_strtoupper((string) $cat->name);
            $bloque = str_contains($catUpper, 'RUTA')
                ? 'ruta'
                : (str_contains($catUpper, 'CARGA') ? 'carga' : 'plataforma');

            $services = [];
            foreach ($cat->services as $srv) {
                $sid = (int) $srv->id;
                $saved = $savedLines[$sid] ?? null;
                $services[] = [
                    'id' => $sid,
                    'name' => $srv->name,
                    'unit_price' => $saved ? $saved['unit_price'] : round((float) $srv->regional_unit_price, 4),
                    'currency' => $saved ? $saved['currency'] : ($srv->regional_currency ?: 'USD'),
                    'precio_variable' => (bool) $srv->regional_precio_variable,
                    'bloque' => $bloque,
                    'saved' => $saved,
                ];
            }

            $categorias[] = [
                'id' => (int) $cat->id,
                'name' => $cat->name,
                'bloque' => $bloque,
                'services' => $services,
            ];
        }

        // Tira de días del mes para esta regional
        $carbonFecha = Carbon::parse($fecha);
        $daysInMonth = $carbonFecha->daysInMonth;
        $mesLabel = (self::MESES[$carbonFecha->month] ?? $carbonFecha->month) . ' ' . $carbonFecha->year;

        $registrosMes = DB::table('registro_servicios_sat as r')
            ->leftJoin('registro_servicios_sat_detalles as d', 'd.registro_servicios_sat_id', '=', 'r.id')
            ->where('r.tipo', 'detallado')
            ->where('r.regional_id', $regionalId)
            ->whereYear('r.fecha', $carbonFecha->year)
            ->whereMonth('r.fecha', $carbonFecha->month)
            ->groupBy('r.id', 'r.fecha', 'r.tipo_cambio')
            ->selectRaw('r.fecha, r.tipo_cambio, COALESCE(SUM(d.amount_bob), 0) as total_bob')
            ->get()
            ->keyBy(fn ($row) => (int) Carbon::parse($row->fecha)->day);

        $diasMes = [];
        $totalMesBob = 0.0;
        $diasCargadosCount = 0;

        for ($d = 1; $d <= $daysInMonth; $d++) {
            $dateStr = $carbonFecha->copy()->day($d)->format('Y-m-d');
            $rec = $registrosMes->get($d);
            $bob = $rec ? round((float) $rec->total_bob, 2) : 0.0;
            if ($rec) {
                $diasCargadosCount++;
                $totalMesBob = round($totalMesBob + $bob, 2);
            }
            $diasMes[] = [
                'day' => $d,
                'date' => $dateStr,
                'has_data' => (bool) $rec,
                'total_bob' => $bob,
                'tc' => $rec ? round((float) $rec->tipo_cambio, 4) : null,
            ];
        }

        $user = $request->user();

        return Inertia::render('Sat/RegistroDiario', [
            'canEdit' => $user->isAdmin() || $user->isSat(),
            'regionals' => $regionals->map(fn ($r) => ['id' => (int) $r->id, 'name' => $r->name])->values()->all(),
            'selectedRegionalId' => $regionalId,
            'fecha' => $fecha,
            'latestFechaGlobal' => $latestFechaGlobal ? Carbon::parse($latestFechaGlobal)->format('Y-m-d') : null,
            'exists' => (bool) $registro,
            'observacionesGeneral' => (string) ($registro?->observaciones ?? ''),
            'tipoCambio' => round($tipoCambio, 4),
            'tcOrigen' => $tcOrigen,
            'sincronizarTcDia' => $sincronizarTcDia,
            'categorias' => $categorias,
            'diasMes' => $diasMes,
            'mesLabel' => $mesLabel,
            'totalMesBob' => $totalMesBob,
            'diasCargadosCount' => $diasCargadosCount,
        ]);
    }

    public function saveDia(Request $request): RedirectResponse
    {
        $this->authorizeEdit($request);

        $validated = $request->validate([
            'regional_id' => ['required', 'integer', 'exists:regionals,id'],
            'fecha' => ['required', 'date'],
            'tipo_cambio' => ['required', 'numeric', 'gt:0'],
            'sincronizar_tc_dia' => ['boolean'],
            'observaciones_general' => ['nullable', 'string', 'max:500'],
            'lines' => ['present', 'array'],
            'lines.*.service_id' => ['required', 'integer', 'exists:services,id'],
            'lines.*.quantity' => ['nullable', 'numeric', 'min:0'],
            'lines.*.unit_price' => ['nullable', 'numeric', 'min:0'],
            'lines.*.currency' => ['required', 'in:USD,BOB'],
            'lines.*.amount_bob_nacional' => ['nullable', 'numeric', 'min:0'],
            'lines.*.importe_internacional' => ['nullable', 'numeric', 'min:0'],
            'lines.*.observaciones' => ['nullable', 'string', 'max:255'],
        ]);

        $regionalId = (int) $validated['regional_id'];
        $fecha = Carbon::parse($validated['fecha'])->format('Y-m-d');
        $tc = round((float) $validated['tipo_cambio'], 4);
        $syncTc = (bool) ($validated['sincronizar_tc_dia'] ?? false);

        DB::transaction(function () use ($validated, $regionalId, $fecha, $tc, $syncTc, $request) {
            if ($syncTc) {
                SatTarifaService::saveTipoCambioForDate($fecha, $tc, 'Registrado desde Registro Diario SAT', $request->user()?->id);
            }

            $registro = RegistroServicioSat::updateOrCreate(
                [
                    'tipo' => 'detallado',
                    'regional_id' => $regionalId,
                    'fecha' => $fecha,
                ],
                [
                    'observaciones' => trim((string) ($validated['observaciones_general'] ?? '')) ?: null,
                    'user_id' => $request->user()?->id,
                    'tipo_cambio' => $tc,
                ]
            );

            $registro->detalles()->delete();

            foreach ($validated['lines'] as $line) {
                $qty = round((float) ($line['quantity'] ?? 0), 2);
                $impInt = round((float) ($line['importe_internacional'] ?? 0), 2);
                $bobNac = isset($line['amount_bob_nacional']) && $line['amount_bob_nacional'] !== ''
                    ? round((float) $line['amount_bob_nacional'], 2)
                    : null;

                if ($qty <= 0 && $impInt <= 0 && ($bobNac === null || $bobNac <= 0)) {
                    continue;
                }

                $tarifa = SatTarifaService::resolveTarifa($regionalId, (int) $line['service_id']);
                $unitPrice = isset($line['unit_price']) && $line['unit_price'] !== null
                    ? round((float) $line['unit_price'], 4)
                    : round((float) $tarifa['unit_price'], 4);

                $payload = [
                    'service_id' => (int) $line['service_id'],
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'currency' => $line['currency'] ?: $tarifa['currency'],
                    'tipo_cambio_aplicado' => $tc,
                    'importe_internacional' => $impInt,
                    'service_observations' => trim((string) ($line['observaciones'] ?? '')) ?: null,
                ];

                if ($bobNac !== null && $bobNac >= 0) {
                    $payload['amount_bob_nacional'] = $bobNac;
                }

                $registro->detalles()->create($payload);
            }
        });

        return redirect()
            ->route('app.sat.registro', ['regional' => $regionalId, 'fecha' => $fecha])
            ->with('success', 'Registro SAT del ' . Carbon::parse($fecha)->format('d/m/Y') . ' guardado (TC Bs. ' . number_format($tc, 4) . ').');
    }

    public function deleteDia(Request $request): RedirectResponse
    {
        $this->authorizeEdit($request);

        $validated = $request->validate([
            'regional_id' => ['required', 'integer'],
            'fecha' => ['required', 'date'],
        ]);

        $fecha = Carbon::parse($validated['fecha'])->format('Y-m-d');
        $reg = RegistroServicioSat::where('tipo', 'detallado')
            ->where('regional_id', (int) $validated['regional_id'])
            ->whereDate('fecha', $fecha)
            ->first();

        if ($reg) {
            $reg->delete();
        }

        return redirect()
            ->route('app.sat.registro', ['regional' => (int) $validated['regional_id'], 'fecha' => $fecha])
            ->with('success', 'Registro diario del ' . Carbon::parse($fecha)->format('d/m/Y') . ' eliminado.');
    }

    public function moveDia(Request $request): RedirectResponse
    {
        $this->authorizeEdit($request);

        $validated = $request->validate([
            'regional_id' => ['required', 'integer'],
            'fecha' => ['required', 'date'],
            'nueva_regional_id' => ['required', 'integer', 'exists:regionals,id'],
            'nueva_fecha' => ['required', 'date'],
        ]);

        $oldDate = Carbon::parse($validated['fecha'])->format('Y-m-d');
        $newDate = Carbon::parse($validated['nueva_fecha'])->format('Y-m-d');
        $newRegId = (int) $validated['nueva_regional_id'];

        $reg = RegistroServicioSat::where('tipo', 'detallado')
            ->where('regional_id', (int) $validated['regional_id'])
            ->whereDate('fecha', $oldDate)
            ->first();

        if (!$reg) {
            return back()->with('error', 'No se encontró el registro origen para mover.');
        }

        $collision = RegistroServicioSat::where('tipo', 'detallado')
            ->where('regional_id', $newRegId)
            ->whereDate('fecha', $newDate)
            ->where('id', '!=', $reg->id)
            ->exists();

        if ($collision) {
            return back()->with('error', 'Ya existe un registro SAT en la fecha y regional destino.');
        }

        $reg->update(['regional_id' => $newRegId, 'fecha' => $newDate]);

        return redirect()
            ->route('app.sat.registro', ['regional' => $newRegId, 'fecha' => $newDate])
            ->with('success', 'Registro movido correctamente.');
    }

    // =========================================================================
    // 2. REPORTE MENSUAL SAT
    // =========================================================================
    public function reporteMensual(Request $request): Response
    {
        $this->authorizeView($request);

        $latestFecha = RegistroServicioSat::where('tipo', 'detallado')->max('fecha')
            ?? RegistroServicioSat::max('fecha');
        $defaultDate = $latestFecha ? Carbon::parse($latestFecha) : now();

        $regionals = Regional::orderBy('id')->get(['id', 'name']);

        $year = (int) $request->query('ano', $defaultDate->format('Y'));
        $month = (int) $request->query('mes', $defaultDate->format('m'));
        $regionalId = (int) $request->query('regional', (string) ($regionals->first()?->id ?? 1));
        if (!$regionals->contains('id', $regionalId)) {
            $regionalId = (int) ($regionals->first()?->id ?? 1);
        }

        $registrosDiarios = RegistroServicioSat::where('tipo', 'detallado')
            ->where('regional_id', $regionalId)
            ->whereYear('fecha', $year)
            ->whereMonth('fecha', $month)
            ->orderBy('fecha', 'asc')
            ->get();

        $diasConDatos = [];
        $fechasPorDia = [];
        $tcPorDia = [];
        $totalesDiaCents = [];

        foreach ($registrosDiarios as $reg) {
            $d = (int) $reg->fecha->format('d');
            $diasConDatos[] = $d;
            $fechasPorDia[$d] = $reg->fecha->format('Y-m-d');
            $tcPorDia[$d] = round((float) ($reg->tipo_cambio ?: SatTarifaService::getTipoCambioForDate($reg->fecha->format('Y-m-d'))), 4);
            $totalesDiaCents[$d] = 0;
        }
        $diasConDatos = array_values(array_unique($diasConDatos));
        sort($diasConDatos);

        $matrizQty = [];
        $matrizBob = [];
        $totalesServicio = [];
        $precioUsado = [];
        $monedaUsada = [];
        $serviceIdsConMovimiento = [];
        $bloquesCents = ['plataforma' => 0, 'ruta' => 0, 'carga' => 0];
        $dailyBlocksCents = [];
        foreach ($diasConDatos as $d) {
            $dailyBlocksCents[$d] = ['plataforma' => 0, 'ruta' => 0, 'carga' => 0];
        }

        $registroIds = $registrosDiarios->pluck('id')->all();
        if (!empty($registroIds)) {
            $detalles = RegistroServicioSatDetalle::with(['registro', 'service.category'])
                ->whereIn('registro_servicios_sat_id', $registroIds)
                ->get();

            foreach ($detalles as $det) {
                if (!$det->registro) {
                    continue;
                }
                $d = (int) $det->registro->fecha->format('d');
                $sid = (int) $det->service_id;
                $serviceIdsConMovimiento[$sid] = true;

                $qty = (float) $det->quantity;
                $usd = (float) ($det->amount_usd ?? 0);
                $bob = (float) ($det->amount_bob ?? 0);
                $bobCents = (int) round($bob * 100);

                $matrizQty[$sid][$d] = round(($matrizQty[$sid][$d] ?? 0.0) + $qty, 2);
                $matrizBob[$sid][$d] = round(($matrizBob[$sid][$d] ?? 0.0) + $bob, 2);

                if (!isset($totalesServicio[$sid])) {
                    $totalesServicio[$sid] = ['cant' => 0.0, 'usd' => 0.0, 'bob_cents' => 0];
                }
                $totalesServicio[$sid]['cant'] = round($totalesServicio[$sid]['cant'] + $qty, 2);
                $totalesServicio[$sid]['usd'] = round($totalesServicio[$sid]['usd'] + $usd, 2);
                $totalesServicio[$sid]['bob_cents'] += $bobCents;

                $totalesDiaCents[$d] = ($totalesDiaCents[$d] ?? 0) + $bobCents;

                $catUpper = mb_strtoupper((string) ($det->service?->category?->name ?? ''));
                $blk = str_contains($catUpper, 'RUTA')
                    ? 'ruta'
                    : (str_contains($catUpper, 'CARGA') ? 'carga' : 'plataforma');
                $bloquesCents[$blk] += $bobCents;
                if (isset($dailyBlocksCents[$d])) {
                    $dailyBlocksCents[$d][$blk] += $bobCents;
                }

                if (!isset($precioUsado[$sid]) && (float) $det->unit_price > 0) {
                    $precioUsado[$sid] = round((float) $det->unit_price, 4);
                }
                if (!isset($monedaUsada[$sid]) && $det->currency) {
                    $monedaUsada[$sid] = $det->currency;
                }
            }
        }

        // Totales del mes por TODAS las regionales para las pills superiores
        $mesPorRegional = DB::table('registro_servicios_sat_detalles as d')
            ->join('registro_servicios_sat as r', 'r.id', '=', 'd.registro_servicios_sat_id')
            ->where('r.tipo', 'detallado')
            ->whereYear('r.fecha', $year)
            ->whereMonth('r.fecha', $month)
            ->groupBy('r.regional_id')
            ->selectRaw('r.regional_id, COUNT(DISTINCT r.id) as dias, ROUND(SUM(d.amount_bob), 2) as total_bob')
            ->get()
            ->keyBy('regional_id');

        $allCatRegional = SatTarifaService::getCategoriasForRegional($regionalId, array_keys($serviceIdsConMovimiento));
        $categorias = [];
        foreach ($allCatRegional as $cat) {
            $svcs = [];
            $catCents = 0;
            foreach ($cat->services as $s) {
                $sid = (int) $s->id;
                $tot = $totalesServicio[$sid] ?? ['cant' => 0.0, 'usd' => 0.0, 'bob_cents' => 0];
                $catCents += $tot['bob_cents'];
                $svcs[] = [
                    'id' => $sid,
                    'name' => $s->name,
                    'unit_price' => $precioUsado[$sid] ?? round((float) $s->regional_unit_price, 4),
                    'currency' => $monedaUsada[$sid] ?? ($s->regional_currency ?: 'USD'),
                    'has_movement' => isset($serviceIdsConMovimiento[$sid]),
                    'total_cant' => $tot['cant'],
                    'total_usd' => $tot['usd'],
                    'total_bob' => round($tot['bob_cents'] / 100, 2),
                    'by_day_qty' => $matrizQty[$sid] ?? [],
                    'by_day_bob' => $matrizBob[$sid] ?? [],
                ];
            }
            $categorias[] = [
                'id' => (int) $cat->id,
                'name' => $cat->name,
                'total_bob' => round($catCents / 100, 2),
                'services' => $svcs,
            ];
        }

        $dailyChart = [];
        $totalesDiaBob = [];
        foreach ($diasConDatos as $d) {
            $totBob = round(($totalesDiaCents[$d] ?? 0) / 100, 2);
            $totalesDiaBob[$d] = $totBob;
            $dailyChart[] = [
                'day' => $d,
                'label' => str_pad((string) $d, 2, '0', STR_PAD_LEFT),
                'fecha' => $fechasPorDia[$d],
                'plataforma' => round(($dailyBlocksCents[$d]['plataforma'] ?? 0) / 100, 2),
                'ruta' => round(($dailyBlocksCents[$d]['ruta'] ?? 0) / 100, 2),
                'carga' => round(($dailyBlocksCents[$d]['carga'] ?? 0) / 100, 2),
                'total' => $totBob,
                'tc' => $tcPorDia[$d] ?? 0,
            ];
        }

        $years = RegistroServicioSat::selectRaw('DISTINCT YEAR(fecha) as yr')
            ->orderByDesc('yr')
            ->pluck('yr')
            ->map(fn ($y) => (int) $y)
            ->all();
        if (!in_array((int) date('Y'), $years, true)) {
            array_unshift($years, (int) date('Y'));
        }

        $bloquesContables = [
            'plataforma' => round($bloquesCents['plataforma'] / 100, 2),
            'ruta' => round($bloquesCents['ruta'] / 100, 2),
            'carga' => round($bloquesCents['carga'] / 100, 2),
            'total' => round(($bloquesCents['plataforma'] + $bloquesCents['ruta'] + $bloquesCents['carga']) / 100, 2),
        ];

        $tcVals = array_values($tcPorDia);

        return Inertia::render('Sat/ReporteMensual', [
            'filters' => [
                'year' => $year,
                'month' => $month,
                'regionalId' => $regionalId,
                'years' => $years,
            ],
            'regionals' => $regionals->map(function ($r) use ($mesPorRegional) {
                $m = $mesPorRegional->get($r->id);
                return [
                    'id' => (int) $r->id,
                    'name' => $r->name,
                    'dias_mes' => (int) ($m->dias ?? 0),
                    'total_mes_bob' => round((float) ($m->total_bob ?? 0), 2),
                ];
            })->values()->all(),
            'diasConDatos' => $diasConDatos,
            'fechasPorDia' => $fechasPorDia,
            'tcPorDia' => $tcPorDia,
            'tcMin' => !empty($tcVals) ? min($tcVals) : null,
            'tcMax' => !empty($tcVals) ? max($tcVals) : null,
            'totalesDiaBob' => $totalesDiaBob,
            'bloquesContables' => $bloquesContables,
            'categorias' => $categorias,
            'dailyChart' => $dailyChart,
        ]);
    }

    // =========================================================================
    // 3. CONFIGURACIÓN SAT (TARIFARIO, TIPO DE CAMBIO DIARIO, CATÁLOGOS)
    // =========================================================================
    public function configuracion(Request $request): Response
    {
        $this->authorizeView($request);

        $regionals = Regional::orderBy('id')->get(['id', 'name']);
        $categories = ServiceCategory::orderBy('id')->get(['id', 'name', 'currency']);
        $services = Service::with('category:id,name')->orderBy('service_category_id')->orderBy('id')->get();

        $selectedRegionalId = (int) $request->query('regional', (string) ($regionals->first()?->id ?? 1));
        if (!$regionals->contains('id', $selectedRegionalId)) {
            $selectedRegionalId = (int) ($regionals->first()?->id ?? 1);
        }

        $tarifaMap = SatTarifaService::getTarifaMapForRegional($selectedRegionalId, false);
        $tarifas = $services->map(function (Service $srv) use ($tarifaMap) {
            $t = $tarifaMap->get($srv->id);
            return [
                'service_id' => (int) $srv->id,
                'service_name' => $srv->name,
                'category_id' => (int) $srv->service_category_id,
                'category_name' => $srv->category?->name ?? 'Sin categoría',
                'activo' => $t ? (bool) $t->activo : false,
                'unit_price' => $t ? round((float) $t->unit_price, 4) : round((float) $srv->unit_value, 4),
                'currency' => $t ? ($t->currency ?: 'USD') : ($srv->currency ?: 'USD'),
                'precio_variable' => $t ? (bool) $t->precio_variable : false,
                'orden' => $t ? (int) $t->orden : ((int) $srv->id * 10),
            ];
        })->values()->all();

        $activeCounts = DB::table('regional_service_tarifas')
            ->where('activo', true)
            ->groupBy('regional_id')
            ->selectRaw('regional_id, COUNT(*) as cnt')
            ->pluck('cnt', 'regional_id');

        $fxList = TipoCambioSat::orderBy('fecha', 'desc')
            ->limit(180)
            ->get(['id', 'fecha', 'tipo_cambio', 'observaciones'])
            ->map(fn ($fx) => [
                'id' => (int) $fx->id,
                'fecha' => $fx->fecha->format('Y-m-d'),
                'label' => $fx->fecha->format('d/m'),
                'tipo_cambio' => round((float) $fx->tipo_cambio, 4),
                'observaciones' => (string) ($fx->observaciones ?? ''),
            ])->values()->all();

        $user = $request->user();

        return Inertia::render('Sat/Configuracion', [
            'canEdit' => $user->isAdmin() || $user->isSat(),
            'initialTab' => in_array((string) $request->query('tab', 'tarifas'), ['tarifas', 'tipo_cambio', 'catalogos'], true)
                ? (string) $request->query('tab', 'tarifas')
                : 'tarifas',
            'selectedRegionalId' => $selectedRegionalId,
            'regionals' => $regionals->map(fn ($r) => [
                'id' => (int) $r->id,
                'name' => $r->name,
                'active_count' => (int) ($activeCounts[$r->id] ?? 0),
            ])->values()->all(),
            'categories' => $categories->map(fn ($c) => [
                'id' => (int) $c->id,
                'name' => $c->name,
                'currency' => $c->currency ?: 'USD',
            ])->values()->all(),
            'services' => $services->map(fn ($s) => [
                'id' => (int) $s->id,
                'name' => $s->name,
                'service_category_id' => (int) $s->service_category_id,
                'category_name' => $s->category?->name ?? '',
                'unit_value' => round((float) $s->unit_value, 4),
                'currency' => $s->currency ?: 'USD',
            ])->values()->all(),
            'tarifas' => $tarifas,
            'fxList' => $fxList,
            'tcFallback' => Configuracion::getVal('tipo_cambio_dolar', '11.9200'),
        ]);
    }

    public function saveTarifas(Request $request): RedirectResponse
    {
        $this->authorizeEdit($request);

        $validated = $request->validate([
            'regional_id' => ['required', 'integer', 'exists:regionals,id'],
            'rows' => ['required', 'array'],
            'rows.*.service_id' => ['required', 'integer', 'exists:services,id'],
            'rows.*.activo' => ['required', 'boolean'],
            'rows.*.unit_price' => ['required', 'numeric', 'min:0'],
            'rows.*.currency' => ['required', 'in:USD,BOB'],
            'rows.*.precio_variable' => ['required', 'boolean'],
            'rows.*.orden' => ['nullable', 'integer'],
        ]);

        $regionalId = (int) $validated['regional_id'];

        DB::transaction(function () use ($validated, $regionalId) {
            foreach ($validated['rows'] as $row) {
                $existing = RegionalServiceTarifa::where('regional_id', $regionalId)
                    ->where('service_id', (int) $row['service_id'])
                    ->first();

                if (!$row['activo'] && !$existing) {
                    continue;
                }

                RegionalServiceTarifa::updateOrCreate(
                    [
                        'regional_id' => $regionalId,
                        'service_id' => (int) $row['service_id'],
                    ],
                    [
                        'activo' => (bool) $row['activo'],
                        'unit_price' => round((float) $row['unit_price'], 4),
                        'currency' => $row['currency'],
                        'precio_variable' => (bool) $row['precio_variable'],
                        'orden' => (int) ($row['orden'] ?? ((int) $row['service_id'] * 10)),
                    ]
                );
            }
        });

        return redirect()
            ->route('app.sat.configuracion', ['regional' => $regionalId, 'tab' => 'tarifas'])
            ->with('success', 'Tarifario regional actualizado (los registros históricos no fueron alterados).');
    }

    public function quickNewService(Request $request): RedirectResponse
    {
        $this->authorizeEdit($request);

        $validated = $request->validate([
            'regional_id' => ['required', 'integer', 'exists:regionals,id'],
            'name' => ['required', 'string', 'max:200'],
            'service_category_id' => ['required', 'integer', 'exists:service_categories,id'],
            'unit_price' => ['required', 'numeric', 'min:0'],
            'currency' => ['required', 'in:USD,BOB'],
            'precio_variable' => ['boolean'],
        ]);

        DB::transaction(function () use ($validated) {
            $srv = Service::create([
                'name' => trim($validated['name']),
                'service_category_id' => (int) $validated['service_category_id'],
                'unit_value' => round((float) $validated['unit_price'], 4),
                'currency' => $validated['currency'],
            ]);

            RegionalServiceTarifa::updateOrCreate(
                ['regional_id' => (int) $validated['regional_id'], 'service_id' => $srv->id],
                [
                    'unit_price' => round((float) $validated['unit_price'], 4),
                    'currency' => $validated['currency'],
                    'precio_variable' => (bool) ($validated['precio_variable'] ?? false),
                    'activo' => true,
                    'orden' => ((int) RegionalServiceTarifa::where('regional_id', (int) $validated['regional_id'])->max('orden')) + 10,
                ]
            );
        });

        return redirect()
            ->route('app.sat.configuracion', ['regional' => (int) $validated['regional_id'], 'tab' => 'tarifas'])
            ->with('success', 'Servicio creado y activado para la regional.');
    }

    public function saveTipoCambio(Request $request): RedirectResponse
    {
        $this->authorizeEdit($request);

        $validated = $request->validate([
            'fecha' => ['required', 'date'],
            'tipo_cambio' => ['required', 'numeric', 'gt:0'],
            'observaciones' => ['nullable', 'string', 'max:255'],
        ]);

        SatTarifaService::saveTipoCambioForDate(
            $validated['fecha'],
            (float) $validated['tipo_cambio'],
            trim((string) ($validated['observaciones'] ?? '')) ?: null,
            $request->user()?->id
        );

        return redirect()
            ->route('app.sat.configuracion', ['tab' => 'tipo_cambio'])
            ->with('success', 'Tipo de cambio del ' . Carbon::parse($validated['fecha'])->format('d/m/Y') . ' guardado.');
    }

    public function deleteTipoCambio(Request $request, TipoCambioSat $tipoCambio): RedirectResponse
    {
        $this->authorizeEdit($request);
        $tipoCambio->delete();

        return redirect()
            ->route('app.sat.configuracion', ['tab' => 'tipo_cambio'])
            ->with('success', 'Tipo de cambio eliminado.');
    }

    public function saveFallbackTc(Request $request): RedirectResponse
    {
        $this->authorizeEdit($request);

        $validated = $request->validate([
            'tc_fallback' => ['required', 'numeric', 'gt:0'],
        ]);

        Configuracion::setVal('tipo_cambio_dolar', number_format((float) $validated['tc_fallback'], 4, '.', ''));

        return redirect()
            ->route('app.sat.configuracion', ['tab' => 'tipo_cambio'])
            ->with('success', 'Tipo de cambio de respaldo actualizado.');
    }

    public function saveRegional(Request $request): RedirectResponse
    {
        $this->authorizeEdit($request);

        $validated = $request->validate([
            'id' => ['nullable', 'integer', 'exists:regionals,id'],
            'name' => ['required', 'string', 'max:100'],
        ]);

        Regional::updateOrCreate(
            ['id' => $validated['id'] ?? null],
            ['name' => strtoupper(trim($validated['name']))]
        );

        return redirect()
            ->route('app.sat.configuracion', ['tab' => 'catalogos'])
            ->with('success', 'Regional guardada.');
    }

    public function saveCategory(Request $request): RedirectResponse
    {
        $this->authorizeEdit($request);

        $validated = $request->validate([
            'id' => ['nullable', 'integer', 'exists:service_categories,id'],
            'name' => ['required', 'string', 'max:150'],
            'currency' => ['required', 'in:USD,BOB'],
        ]);

        ServiceCategory::updateOrCreate(
            ['id' => $validated['id'] ?? null],
            ['name' => strtoupper(trim($validated['name'])), 'currency' => $validated['currency']]
        );

        return redirect()
            ->route('app.sat.configuracion', ['tab' => 'catalogos'])
            ->with('success', 'Categoría guardada.');
    }

    public function saveService(Request $request): RedirectResponse
    {
        $this->authorizeEdit($request);

        $validated = $request->validate([
            'id' => ['nullable', 'integer', 'exists:services,id'],
            'name' => ['required', 'string', 'max:200'],
            'service_category_id' => ['required', 'integer', 'exists:service_categories,id'],
            'unit_value' => ['required', 'numeric', 'min:0'],
            'currency' => ['required', 'in:USD,BOB'],
        ]);

        Service::updateOrCreate(
            ['id' => $validated['id'] ?? null],
            [
                'name' => trim($validated['name']),
                'service_category_id' => (int) $validated['service_category_id'],
                'unit_value' => round((float) $validated['unit_value'], 4),
                'currency' => $validated['currency'],
            ]
        );

        return redirect()
            ->route('app.sat.configuracion', ['tab' => 'catalogos'])
            ->with('success', 'Servicio guardado en catálogo.');
    }
}
