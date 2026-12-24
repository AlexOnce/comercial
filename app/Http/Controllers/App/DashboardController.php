<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\ArrendamientoAeropuerto;
use App\Models\ArrendamientoRegistro;
use App\Models\Carga;
use App\Models\ContratoCharter;
use App\Models\Regional;
use App\Models\Ruta;
use App\Models\Vuelo;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    private const MESES_CORTO = [
        1 => 'Ene', 2 => 'Feb', 3 => 'Mar', 4 => 'Abr',
        5 => 'May', 6 => 'Jun', 7 => 'Jul', 8 => 'Ago',
        9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Dic',
    ];

    public function __invoke(Request $request): Response
    {
        $availableYears = collect([
            ...DB::table('vuelos')->selectRaw('DISTINCT YEAR(fecha_operacion) as yr')->pluck('yr')->all(),
            ...DB::table('registro_servicios_sat')->selectRaw('DISTINCT YEAR(fecha) as yr')->pluck('yr')->all(),
            ...DB::table('arrendamiento_registros')->selectRaw('DISTINCT anio as yr')->pluck('yr')->all(),
        ])
            ->filter()
            ->map(fn ($y) => (int) $y)
            ->unique()
            ->sortDesc()
            ->values()
            ->all();

        if (empty($availableYears)) {
            $availableYears = [(int) date('Y')];
        }

        $anioParam = $request->query('anio', (string) $availableYears[0]);
        $anio = ($anioParam === 'todos') ? null : (int) $anioParam;
        if ($anio !== null && !in_array($anio, $availableYears, true)) {
            $anio = $availableYears[0];
        }

        $mesParam = $request->query('mes', '');
        $mes = (is_numeric($mesParam) && (int) $mesParam >= 1 && (int) $mesParam <= 12) ? (int) $mesParam : null;

        // ============================================================
        // 1. FECHAS DE CORTE
        // ============================================================
        $maxVuelo = Vuelo::whereIn('tipo_vuelo', ['comercial', 'especial'])->max('fecha_operacion');
        $maxCharter = Vuelo::where('tipo_vuelo', 'charter')->max('fecha_operacion');
        $maxCarga = Carga::orderByDesc('anio')->orderByDesc('mes')->first(['anio', 'mes']);
        $maxSat = DB::table('registro_servicios_sat as r')
            ->join('registro_servicios_sat_detalles as d', 'd.registro_servicios_sat_id', '=', 'r.id')
            ->where('d.amount_bob', '>', 0)
            ->max('r.fecha');
        $maxArr = DB::table('arrendamiento_registros')
            ->where('monto_bs', '>', 0)
            ->orderByDesc('anio')
            ->orderByDesc('mes')
            ->first(['anio', 'mes']);

        $lastDates = [
            'vuelos' => $maxVuelo ? Carbon::parse($maxVuelo)->format('d/m/Y') : 'N/A',
            'charter' => $maxCharter ? Carbon::parse($maxCharter)->format('d/m/Y') : 'N/A',
            'carga' => $maxCarga ? (self::MESES_CORTO[(int) $maxCarga->mes] . ' ' . $maxCarga->anio) : 'N/A',
            'sat' => $maxSat ? Carbon::parse($maxSat)->format('d/m/Y') : 'N/A',
            'arrendamientos' => $maxArr ? (self::MESES_CORTO[(int) $maxArr->mes] . ' ' . $maxArr->anio) : 'N/A',
        ];

        // Helpers de filtro por año/mes
        $filterVuelo = function ($q) use ($anio, $mes) {
            if ($anio !== null) {
                $q->whereYear('fecha_operacion', $anio);
            }
            if ($mes !== null) {
                $q->whereMonth('fecha_operacion', $mes);
            }
            return $q;
        };

        // ============================================================
        // 2. KPIs COMERCIALES Y ESPECIALES
        // ============================================================
        $comercialStats = $filterVuelo(
            Vuelo::query()->whereIn('tipo_vuelo', ['comercial', 'especial'])
        )->selectRaw("
            COUNT(*) as vuelos_total,
            SUM(CASE WHEN tipo_vuelo = 'comercial' THEN 1 ELSE 0 END) as vuelos_comerciales,
            SUM(CASE WHEN tipo_vuelo = 'especial' THEN 1 ELSE 0 END) as vuelos_especiales,
            COALESCE(SUM(total_pax), 0) as pax_total,
            COALESCE(SUM(CASE WHEN tipo_vuelo = 'comercial' THEN total_pax ELSE 0 END), 0) as pax_comercial,
            COALESCE(SUM(ingreso_total), 0) as ingreso_pasajes,
            COALESCE(SUM(cantidad_suministrada_gls), 0) as combustible_litros,
            COALESCE(SUM(costo_combustible), 0) as combustible_costo
        ")->first();

        $excludedRouteIds = Ruta::getExcludedOccupancyRouteIds();
        $occRow = $filterVuelo(
            Vuelo::fisicos()
                ->where('tipo_vuelo', 'comercial')
                ->whereNotIn('ruta_id', $excludedRouteIds)
        )->toBase()->selectRaw('
            COUNT(*) as vuelos_fisicos,
            COALESCE(SUM(GREATEST(0, total_pax - COALESCE(pax_infantes, 0)) + COALESCE(pax_transito, 0)), 0) as total_asientos
        ')->first();

        $vuelosFisicosOcc = (int) ($occRow->vuelos_fisicos ?? 0);
        $asientosOcc = (int) ($occRow->total_asientos ?? 0);
        $factorOcupacional = $vuelosFisicosOcc > 0
            ? round(($asientosOcc / ($vuelosFisicosOcc * 70)) * 100, 1)
            : 0.0;

        $ingresoPasajes = round((float) ($comercialStats->ingreso_pasajes ?? 0), 2);
        $combComercial = round((float) ($comercialStats->combustible_costo ?? 0), 2);
        $rentComercial = round($ingresoPasajes - $combComercial, 2);
        $margenComercial = $ingresoPasajes > 0 ? round(($rentComercial / $ingresoPasajes) * 100, 1) : 0.0;

        // ============================================================
        // 3. KPIs CHÁRTER Y CARGA
        // ============================================================
        $charterContractsQ = ContratoCharter::query();
        if ($anio !== null) {
            $charterContractsQ->whereYear('fecha_contrato', $anio);
        }
        if ($mes !== null) {
            $charterContractsQ->whereMonth('fecha_contrato', $mes);
        }
        $contratosCharter = (int) (clone $charterContractsQ)->count();
        $ingresoCharter = round((float) $charterContractsQ->sum('monto_total'), 2);

        $charterVueloRow = $filterVuelo(Vuelo::query()->where('tipo_vuelo', 'charter'))
            ->selectRaw('COUNT(*) as vuelos, COALESCE(SUM(costo_combustible), 0) as combustible')
            ->first();
        $vuelosCharter = (int) ($charterVueloRow->vuelos ?? 0);
        $combCharter = round((float) ($charterVueloRow->combustible ?? 0), 2);
        $rentCharter = round($ingresoCharter - $combCharter, 2);
        $margenCharter = $ingresoCharter > 0 ? round(($rentCharter / $ingresoCharter) * 100, 1) : 0.0;

        $cargaQ = Carga::query();
        if ($anio !== null) {
            $cargaQ->where('anio', $anio);
        }
        if ($mes !== null) {
            $cargaQ->where('mes', $mes);
        }
        $cargaRow = $cargaQ->selectRaw('COALESCE(SUM(peso_kg), 0) as peso_kg, COALESCE(SUM(ingresos_bs), 0) as ingresos_bs')->first();
        $pesoCarga = round((float) ($cargaRow->peso_kg ?? 0), 2);
        $ingresoCarga = round((float) ($cargaRow->ingresos_bs ?? 0), 2);

        // Combustible total (todos los tipos de vuelo)
        $combGeneral = round((float) $filterVuelo(Vuelo::query())->sum('costo_combustible'), 2);

        // ============================================================
        // 4. KPIs Y BLOQUES SAT (POR REGIONAL Y CATEGORÍA NAABOL)
        // ============================================================
        $satRows = DB::table('registro_servicios_sat_detalles as d')
            ->join('registro_servicios_sat as r', 'r.id', '=', 'd.registro_servicios_sat_id')
            ->join('services as s', 's.id', '=', 'd.service_id')
            ->join('service_categories as c', 'c.id', '=', 's.service_category_id')
            ->when($anio !== null, fn ($q) => $q->whereYear('r.fecha', $anio))
            ->when($mes !== null, fn ($q) => $q->whereMonth('r.fecha', $mes))
            ->selectRaw('
                r.regional_id,
                MONTH(r.fecha) as mes,
                UPPER(c.name) as cat_name,
                COUNT(DISTINCT r.id) as dias,
                SUM(d.amount_bob) as total_bob
            ')
            ->groupBy('r.regional_id', DB::raw('MONTH(r.fecha)'), DB::raw('UPPER(c.name)'))
            ->get();

        $regionals = Regional::orderBy('id')->get();
        $satByReg = [];
        foreach ($regionals as $reg) {
            $satByReg[$reg->id] = [
                'id' => (int) $reg->id,
                'name' => $reg->name,
                'plataforma' => 0.0,
                'ruta' => 0.0,
                'carga' => 0.0,
                'total' => 0.0,
            ];
        }

        $satMonthlyBlocks = [];
        for ($m = 1; $m <= 12; $m++) {
            $satMonthlyBlocks[$m] = [
                'mes' => $m,
                'label' => self::MESES_CORTO[$m],
                'plataforma' => 0.0,
                'ruta' => 0.0,
                'carga' => 0.0,
                'total' => 0.0,
            ];
        }

        $totalSatBob = 0.0;
        foreach ($satRows as $sr) {
            $rid = (int) $sr->regional_id;
            $m = (int) $sr->mes;
            $val = round((float) $sr->total_bob, 2);
            $catUpper = (string) $sr->cat_name;

            $block = str_contains($catUpper, 'RUTA')
                ? 'ruta'
                : (str_contains($catUpper, 'CARGA') ? 'carga' : 'plataforma');

            if (isset($satByReg[$rid])) {
                $satByReg[$rid][$block] = round($satByReg[$rid][$block] + $val, 2);
                $satByReg[$rid]['total'] = round($satByReg[$rid]['total'] + $val, 2);
            }
            if (isset($satMonthlyBlocks[$m])) {
                $satMonthlyBlocks[$m][$block] = round($satMonthlyBlocks[$m][$block] + $val, 2);
                $satMonthlyBlocks[$m]['total'] = round($satMonthlyBlocks[$m]['total'] + $val, 2);
            }
            $totalSatBob = round($totalSatBob + $val, 2);
        }

        $satDias = (int) DB::table('registro_servicios_sat as r')
            ->join('registro_servicios_sat_detalles as d', 'd.registro_servicios_sat_id', '=', 'r.id')
            ->when($anio !== null, fn ($q) => $q->whereYear('r.fecha', $anio))
            ->when($mes !== null, fn ($q) => $q->whereMonth('r.fecha', $mes))
            ->where('d.amount_bob', '>', 0)
            ->distinct('r.id')
            ->count('r.id');

        $satRegionalesVisibles = array_values(array_filter(
            $satByReg,
            fn ($item) => $item['total'] > 0 || $item['id'] <= 4
        ));

        // ============================================================
        // 5. ARRENDAMIENTOS NAABOL (INDEPENDIENTE)
        // ============================================================
        $arrAnio = $anio ?? (int) (ArrendamientoRegistro::max('anio') ?? date('Y'));
        $aeropuertos = ArrendamientoAeropuerto::where('activo', true)->orderBy('orden')->orderBy('id')->get();
        $arrRows = DB::table('arrendamiento_registros as r')
            ->join('arrendamiento_espacios as e', 'e.id', '=', 'r.arrendamiento_espacio_id')
            ->when($anio !== null, fn ($q) => $q->where('r.anio', $anio), fn ($q) => $q->where('r.anio', $arrAnio))
            ->when($mes !== null, fn ($q) => $q->where('r.mes', $mes))
            ->selectRaw('e.arrendamiento_aeropuerto_id as aero_id, r.mes, r.estado, SUM(r.monto_bs) as total_bs')
            ->groupBy('e.arrendamiento_aeropuerto_id', 'r.mes', 'r.estado')
            ->get();

        $arrByAero = [];
        foreach ($aeropuertos as $a) {
            $arrByAero[$a->id] = [
                'id' => (int) $a->id,
                'codigo' => $a->codigo,
                'nombre' => $a->nombre,
                'pagado' => 0.0,
                'pendiente' => 0.0,
                'total' => 0.0,
            ];
        }

        $arrMonthly = [];
        for ($m = 1; $m <= 12; $m++) {
            $arrMonthly[$m] = [
                'mes' => $m,
                'label' => self::MESES_CORTO[$m],
                'pagado' => 0.0,
                'pendiente' => 0.0,
                'total' => 0.0,
            ];
        }

        $arrTotal = 0.0;
        $arrPagado = 0.0;
        $arrPendiente = 0.0;
        foreach ($arrRows as $ar) {
            $aid = (int) $ar->aero_id;
            $m = (int) $ar->mes;
            $val = round((float) $ar->total_bs, 2);
            $est = $ar->estado === 'pagado' ? 'pagado' : 'pendiente';

            if (isset($arrByAero[$aid])) {
                $arrByAero[$aid][$est] = round($arrByAero[$aid][$est] + $val, 2);
                $arrByAero[$aid]['total'] = round($arrByAero[$aid]['total'] + $val, 2);
            }
            if (isset($arrMonthly[$m])) {
                $arrMonthly[$m][$est] = round($arrMonthly[$m][$est] + $val, 2);
                $arrMonthly[$m]['total'] = round($arrMonthly[$m]['total'] + $val, 2);
            }
            $arrTotal = round($arrTotal + $val, 2);
            if ($est === 'pagado') {
                $arrPagado = round($arrPagado + $val, 2);
            } else {
                $arrPendiente = round($arrPendiente + $val, 2);
            }
        }

        $arrAeropuertosVisibles = array_values(array_filter($arrByAero, fn ($a) => $a['total'] > 0));

        // ============================================================
        // 6. BALANCE GLOBAL (MISMA FÓRMULA QUE GlobalStatsOverview)
        // ============================================================
        $totalIngresos = round($ingresoPasajes + $ingresoCarga + $ingresoCharter, 2);
        $totalEgresos = round($combGeneral + $totalSatBob, 2);
        $utilidadParcial = round($totalIngresos - $totalEgresos, 2);
        $margenGlobal = $totalIngresos > 0 ? round(($utilidadParcial / $totalIngresos) * 100, 1) : 0.0;

        // ============================================================
        // 7. SERIES MENSUALES PARA RECHARTS (FINANZAS + OCUPACIÓN)
        // ============================================================
        $monthlyFinance = [];
        for ($m = 1; $m <= 12; $m++) {
            $monthlyFinance[$m] = [
                'mes' => $m,
                'label' => self::MESES_CORTO[$m],
                'ingresos_pasajes' => 0.0,
                'ingresos_carga' => 0.0,
                'ingresos_charter' => 0.0,
                'ingresos_total' => 0.0,
                'egreso_combustible' => 0.0,
                'egreso_sat' => $satMonthlyBlocks[$m]['total'],
                'egresos_total' => $satMonthlyBlocks[$m]['total'],
                'utilidad' => 0.0,
            ];
        }

        $vuelosMensuales = Vuelo::query()
            ->when($anio !== null, fn ($q) => $q->whereYear('fecha_operacion', $anio))
            ->selectRaw("
                MONTH(fecha_operacion) as mes,
                COALESCE(SUM(CASE WHEN tipo_vuelo IN ('comercial','especial') THEN ingreso_total ELSE 0 END), 0) as ing_pax,
                COALESCE(SUM(costo_combustible), 0) as comb_total
            ")
            ->groupBy(DB::raw('MONTH(fecha_operacion)'))
            ->get();

        foreach ($vuelosMensuales as $vm) {
            $m = (int) $vm->mes;
            if (!isset($monthlyFinance[$m])) {
                continue;
            }
            $monthlyFinance[$m]['ingresos_pasajes'] = round((float) $vm->ing_pax, 2);
            $monthlyFinance[$m]['egreso_combustible'] = round((float) $vm->comb_total, 2);
        }

        $cargaMensual = Carga::query()
            ->when($anio !== null, fn ($q) => $q->where('anio', $anio))
            ->selectRaw('mes, COALESCE(SUM(ingresos_bs), 0) as ing_carga')
            ->groupBy('mes')
            ->get();
        foreach ($cargaMensual as $cm) {
            $m = (int) $cm->mes;
            if (isset($monthlyFinance[$m])) {
                $monthlyFinance[$m]['ingresos_carga'] = round((float) $cm->ing_carga, 2);
            }
        }

        $charterMensual = ContratoCharter::query()
            ->when($anio !== null, fn ($q) => $q->whereYear('fecha_contrato', $anio))
            ->selectRaw('MONTH(fecha_contrato) as mes, COALESCE(SUM(monto_total), 0) as ing_charter')
            ->groupBy(DB::raw('MONTH(fecha_contrato)'))
            ->get();
        foreach ($charterMensual as $chm) {
            $m = (int) $chm->mes;
            if (isset($monthlyFinance[$m])) {
                $monthlyFinance[$m]['ingresos_charter'] = round((float) $chm->ing_charter, 2);
            }
        }

        foreach ($monthlyFinance as $m => $row) {
            $ing = round($row['ingresos_pasajes'] + $row['ingresos_carga'] + $row['ingresos_charter'], 2);
            $egr = round($row['egreso_combustible'] + $row['egreso_sat'], 2);
            $monthlyFinance[$m]['ingresos_total'] = $ing;
            $monthlyFinance[$m]['egresos_total'] = $egr;
            $monthlyFinance[$m]['utilidad'] = round($ing - $egr, 2);
        }

        // Factor ocupacional mensual
        $occMensualRows = Vuelo::fisicos()
            ->where('tipo_vuelo', 'comercial')
            ->whereNotIn('ruta_id', $excludedRouteIds)
            ->when($anio !== null, fn ($q) => $q->whereYear('fecha_operacion', $anio))
            ->toBase()
            ->selectRaw('
                MONTH(fecha_operacion) as mes,
                COUNT(*) as vuelos_fisicos,
                COALESCE(SUM(GREATEST(0, total_pax - COALESCE(pax_infantes, 0)) + COALESCE(pax_transito, 0)), 0) as total_asientos
            ')
            ->groupBy(DB::raw('MONTH(fecha_operacion)'))
            ->orderBy(DB::raw('MONTH(fecha_operacion)'))
            ->get();

        $monthlyOccupancy = $occMensualRows->map(function ($r) {
            $vf = (int) $r->vuelos_fisicos;
            $occ = (int) $r->total_asientos;
            $cap = $vf * 70;
            return [
                'mes' => (int) $r->mes,
                'label' => self::MESES_CORTO[(int) $r->mes] ?? (string) $r->mes,
                'vuelos_fisicos' => $vf,
                'asientos_ocupados' => $occ,
                'capacidad' => $cap,
                'ocupacion_pct' => $cap > 0 ? round(($occ / $cap) * 100, 1) : 0.0,
            ];
        })->values()->all();

        // ============================================================
        // 8. RENTABILIDAD POR RUTA (TOP RUTAS + TABLA COMPLETA)
        // ============================================================
        $vuelosPorRuta = DB::table('vuelos')
            ->whereIn('tipo_vuelo', ['comercial', 'especial'])
            ->when($anio !== null, fn ($q) => $q->whereYear('fecha_operacion', $anio))
            ->when($mes !== null, fn ($q) => $q->whereMonth('fecha_operacion', $mes))
            ->selectRaw('
                ruta_id,
                COUNT(*) as vuelos,
                COALESCE(SUM(total_pax), 0) as pax,
                COALESCE(SUM(ingreso_total), 0) as ingresos_pasajes,
                COALESCE(SUM(costo_combustible), 0) as combustible
            ')
            ->groupBy('ruta_id')
            ->get()
            ->keyBy('ruta_id');

        $cargaPorRuta = DB::table('cargas')
            ->when($anio !== null, fn ($q) => $q->where('anio', $anio))
            ->when($mes !== null, fn ($q) => $q->where('mes', $mes))
            ->selectRaw('ruta_id, COALESCE(SUM(peso_kg), 0) as peso_kg, COALESCE(SUM(ingresos_bs), 0) as ingresos_carga')
            ->groupBy('ruta_id')
            ->get()
            ->keyBy('ruta_id');

        $rutas = Ruta::orderBy('sort_order')->orderBy('id')->get();
        $routeProfitability = [];
        foreach ($rutas as $ruta) {
            $vr = $vuelosPorRuta->get($ruta->id);
            $cr = $cargaPorRuta->get($ruta->id);
            $vuelosCnt = (int) ($vr->vuelos ?? 0);
            $ingPax = round((float) ($vr->ingresos_pasajes ?? 0), 2);
            $ingCar = round((float) ($cr->ingresos_carga ?? 0), 2);
            $comb = round((float) ($vr->combustible ?? 0), 2);
            $peso = round((float) ($cr->peso_kg ?? 0), 2);
            if ($vuelosCnt === 0 && $ingCar <= 0 && $comb <= 0) {
                continue;
            }
            $ingTot = round($ingPax + $ingCar, 2);
            $labelCorto = strtoupper(trim((string) $ruta->via)) === 'DIRECTO'
                ? "{$ruta->origen} → {$ruta->destino}"
                : "{$ruta->origen} → {$ruta->destino} (vía {$ruta->via})";

            $routeProfitability[] = [
                'id' => (int) $ruta->id,
                'ruta' => $labelCorto,
                'es_directa' => $ruta->es_directa,
                'vuelos' => $vuelosCnt,
                'pax' => (int) ($vr->pax ?? 0),
                'peso_carga' => $peso,
                'ingresos_pasajes' => $ingPax,
                'ingresos_carga' => $ingCar,
                'ingresos_total' => $ingTot,
                'combustible' => $comb,
                'rentabilidad' => round($ingTot - $comb, 2),
            ];
        }

        usort($routeProfitability, fn ($a, $b) => $b['ingresos_total'] <=> $a['ingresos_total']);

        return Inertia::render('Dashboard/Index', [
            'filters' => [
                'anio' => $anio === null ? 'todos' : (string) $anio,
                'mes' => $mes === null ? '' : (string) $mes,
                'availableYears' => $availableYears,
            ],
            'lastDates' => $lastDates,
            'kpis' => [
                'comercial' => [
                    'vuelos_total' => (int) ($comercialStats->vuelos_total ?? 0),
                    'vuelos_comerciales' => (int) ($comercialStats->vuelos_comerciales ?? 0),
                    'vuelos_especiales' => (int) ($comercialStats->vuelos_especiales ?? 0),
                    'pax_total' => (int) ($comercialStats->pax_total ?? 0),
                    'pax_comercial' => (int) ($comercialStats->pax_comercial ?? 0),
                    'factor_ocupacional' => $factorOcupacional,
                    'ingreso_pasajes' => $ingresoPasajes,
                    'combustible_litros' => round((float) ($comercialStats->combustible_litros ?? 0), 2),
                    'combustible_costo' => $combComercial,
                    'rentabilidad' => $rentComercial,
                    'margen' => $margenComercial,
                ],
                'charter' => [
                    'contratos' => $contratosCharter,
                    'vuelos' => $vuelosCharter,
                    'ingreso' => $ingresoCharter,
                    'combustible' => $combCharter,
                    'rentabilidad' => $rentCharter,
                    'margen' => $margenCharter,
                ],
                'carga' => [
                    'peso_kg' => $pesoCarga,
                    'ingresos_bs' => $ingresoCarga,
                ],
                'sat' => [
                    'total_bob' => $totalSatBob,
                    'dias' => $satDias,
                    'regionales' => $satRegionalesVisibles,
                ],
                'arrendamientos' => [
                    'anio' => $arrAnio,
                    'total_bs' => $arrTotal,
                    'pagado_bs' => $arrPagado,
                    'pendiente_bs' => $arrPendiente,
                    'aeropuertos' => $arrAeropuertosVisibles,
                ],
                'global' => [
                    'total_ingresos' => $totalIngresos,
                    'total_egresos' => $totalEgresos,
                    'combustible_general' => $combGeneral,
                    'sat_total' => $totalSatBob,
                    'utilidad_parcial' => $utilidadParcial,
                    'margen' => $margenGlobal,
                ],
            ],
            'charts' => [
                'monthlyFinance' => array_values(array_filter(
                    $monthlyFinance,
                    fn ($m) => $m['ingresos_total'] > 0 || $m['egresos_total'] > 0
                )),
                'monthlyOccupancy' => $monthlyOccupancy,
                'routeProfitability' => $routeProfitability,
                'satMonthlyBlocks' => array_values(array_filter(
                    $satMonthlyBlocks,
                    fn ($m) => $m['total'] > 0
                )),
                'satByRegional' => $satRegionalesVisibles,
                'arrendamientosByAirport' => $arrAeropuertosVisibles,
                'arrendamientosMonthly' => array_values(array_filter(
                    $arrMonthly,
                    fn ($m) => $m['total'] > 0
                )),
            ],
        ]);
    }
}
