<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\ArrendamientoAeropuerto;
use App\Models\ArrendamientoRegistro;
use App\Models\Carga;
use App\Models\ContratoCharter;
use App\Models\Regional;
use App\Models\RegistroServicioSat;
use App\Models\Ruta;
use App\Models\Vuelo;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class PublicPortalController extends Controller
{
    private const MESES_ES = [
        1 => 'Enero',
        2 => 'Febrero',
        3 => 'Marzo',
        4 => 'Abril',
        5 => 'Mayo',
        6 => 'Junio',
        7 => 'Julio',
        8 => 'Agosto',
        9 => 'Septiembre',
        10 => 'Octubre',
        11 => 'Noviembre',
        12 => 'Diciembre',
    ];

    private const MESES_CORTO = [
        1 => 'Ene',
        2 => 'Feb',
        3 => 'Mar',
        4 => 'Abr',
        5 => 'May',
        6 => 'Jun',
        7 => 'Jul',
        8 => 'Ago',
        9 => 'Sep',
        10 => 'Oct',
        11 => 'Nov',
        12 => 'Dic',
    ];

    private const REGIONAL_CODES = [
        1 => 'LPB',
        2 => 'CIJ',
        3 => 'CBB',
        4 => 'VVI',
        5 => 'TDD',
        6 => 'GYA',
    ];

    public function __invoke(Request $request): Response
    {
        $availableYears = collect([
            ...DB::table('vuelos')->selectRaw('DISTINCT YEAR(fecha_operacion) as yr')->pluck('yr')->all(),
            ...DB::table('registro_servicios_sat')->selectRaw('DISTINCT YEAR(fecha) as yr')->pluck('yr')->all(),
            ...DB::table('arrendamiento_registros')->selectRaw('DISTINCT anio as yr')->pluck('yr')->all(),
        ])
            ->filter()
            ->map(fn($y) => (int) $y)
            ->unique()
            ->sortDesc()
            ->values()
            ->all();

        if (empty($availableYears)) {
            $availableYears = [(int) date('Y')];
        }

        $anioParam = trim((string) $request->query('anio', 'todos'));
        $anio = ($anioParam !== '' && $anioParam !== 'todos' && ctype_digit($anioParam) && in_array((int) $anioParam, $availableYears, true))
            ? (int) $anioParam
            : null;

        $search = trim((string) $request->query('search', ''));
        $routeFilter = trim((string) $request->query('route', ''));
        $dateFrom = trim((string) $request->query('dateFrom', ''));
        $dateTo = trim((string) $request->query('dateTo', ''));

        if ($dateFrom !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
            $dateFrom = '';
        }
        if ($dateTo !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
            $dateTo = '';
        }
        if ($routeFilter !== '' && !ctype_digit($routeFilter)) {
            $routeFilter = '';
        }

        // Effective date bounds when anio is chosen (without overriding explicit dates)
        $effectiveFrom = $dateFrom !== '' ? $dateFrom : ($anio !== null ? "{$anio}-01-01" : '');
        $effectiveTo = $dateTo !== '' ? $dateTo : ($anio !== null ? "{$anio}-12-31" : '');

        $query = Vuelo::query()
            ->orderBy('fecha_operacion', 'desc')
            ->orderBy('numero_vuelo', 'desc');

        if ($search !== '') {
            $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $search) . '%';
            $query->where('numero_vuelo', 'like', $like);
        }

        if ($routeFilter !== '') {
            $query->where('ruta_id', (int) $routeFilter);
        }

        if ($effectiveFrom !== '') {
            $query->whereDate('fecha_operacion', '>=', $effectiveFrom);
        }

        if ($effectiveTo !== '') {
            $query->whereDate('fecha_operacion', '<=', $effectiveTo);
        }

        // Estadísticas sobre toda la consulta filtrada (exact parity con PublicFlights)
        $allFiltered = (clone $query)->get([
            'id',
            'ruta_id',
            'tipo_vuelo',
            'es_conexion_virtual',
            'total_pax',
            'pax_infantes',
            'pax_transito',
            'ingreso_total',
            'cantidad_suministrada_gls',
            'costo_combustible',
        ]);

        // 1. Vuelos Operados (Comercial y Especial)
        $comercialAndEspecial = $allFiltered->whereIn('tipo_vuelo', ['comercial', 'especial']);
        $totalFlights = $comercialAndEspecial->count();
        $vuelosComerciales = $comercialAndEspecial->where('tipo_vuelo', 'comercial')->count();
        $vuelosEspeciales = $comercialAndEspecial->where('tipo_vuelo', 'especial')->count();

        // 2. Pasajeros Transportados
        $totalPax = (int) $comercialAndEspecial->sum('total_pax');
        $paxComercial = (int) $comercialAndEspecial->where('tipo_vuelo', 'comercial')->sum('total_pax');
        $paxEspecial = (int) $comercialAndEspecial->where('tipo_vuelo', 'especial')->sum('total_pax');

        // 3. Factor Ocupacional Promedio (solo físicos comerciales, excluyendo CIJ↔VVI y LPB↔CBB)
        $excludedRouteIds = Ruta::getExcludedOccupancyRouteIds();
        $comercialFlights = $comercialAndEspecial
            ->where('tipo_vuelo', 'comercial')
            ->reject(fn(Vuelo $v) => $v->es_conexion_virtual || in_array((int) $v->ruta_id, $excludedRouteIds, true));
        $countComercial = $comercialFlights->count();
        $paxComercialSum = $comercialFlights->sum(fn(Vuelo $v) => $v->asientos_ocupados);
        $avgOccupancy = $countComercial > 0 ? round(($paxComercialSum / ($countComercial * 70)) * 100, 1) : 0.0;

        // 4. Carga Transportada (prorrateada por rango si hay fechas o gestión)
        if ($effectiveFrom === '' && $effectiveTo === '') {
            if ($routeFilter !== '') {
                $totalCargoWeight = round((float) Carga::where('ruta_id', (int) $routeFilter)->sum('peso_kg'), 2);
                $totalCargoIncome = round((float) Carga::where('ruta_id', (int) $routeFilter)->sum('ingresos_bs'), 2);
            } else {
                $totalCargoWeight = round((float) Carga::sum('peso_kg'), 2);
                $totalCargoIncome = round((float) Carga::sum('ingresos_bs'), 2);
            }
        } else {
            $minDate = $effectiveFrom !== '' ? $effectiveFrom : '1970-01-01';
            $maxDate = $effectiveTo !== '' ? $effectiveTo : '2099-12-31';
            $cargoData = Carga::getCargoDataForRange($minDate, $maxDate, $routeFilter !== '' ? (int) $routeFilter : null);
            $totalCargoWeight = round((float) $cargoData['peso'], 2);
            $totalCargoIncome = round((float) $cargoData['ingresos'], 2);
        }

        // 5. Ingresos Totales (Pasajes Comercial/Especial + Carga)
        $passengerIncome = round((float) $comercialAndEspecial->sum('ingreso_total'), 2);
        $totalIncome = round($passengerIncome + $totalCargoIncome, 2);
        $yieldPerPax = $totalPax > 0 ? round($passengerIncome / $totalPax, 2) : 0.0;

        // 6. Combustible (Comercial y Especial)
        $totalFuelLitros = round((float) $comercialAndEspecial->sum('cantidad_suministrada_gls'), 2);
        $totalFuelCosto = round((float) $comercialAndEspecial->sum('costo_combustible'), 2);

        // 7. Servicios SAT (global + por regional + bloques NAABOL)
        $satTotalsByRegional = DB::table('registro_servicios_sat_detalles as d')
            ->join('registro_servicios_sat as r', 'd.registro_servicios_sat_id', '=', 'r.id')
            ->when($effectiveFrom !== '', fn($q) => $q->whereDate('r.fecha', '>=', $effectiveFrom))
            ->when($effectiveTo !== '', fn($q) => $q->whereDate('r.fecha', '<=', $effectiveTo))
            ->selectRaw('r.regional_id, SUM(d.amount_bob) as total_bob, SUM(d.amount_usd) as total_usd')
            ->groupBy('r.regional_id')
            ->get()
            ->keyBy('regional_id');

        $regionalsStats = [];
        $totalSatBob = 0.0;
        $totalSatUsd = 0.0;

        foreach (Regional::orderBy('id')->get() as $reg) {
            $rId = (int) $reg->id;
            $satRow = $satTotalsByRegional->get($rId);
            $satCost = round((float) ($satRow->total_bob ?? 0), 2);
            $satUsd = round((float) ($satRow->total_usd ?? 0), 2);

            if ($satCost <= 0 && $rId > 4) {
                continue;
            }

            $totalSatBob = round($totalSatBob + $satCost, 2);
            $totalSatUsd = round($totalSatUsd + $satUsd, 2);

            $regionalsStats[] = [
                'id' => $rId,
                'name' => (string) $reg->name,
                'code' => self::REGIONAL_CODES[$rId] ?? null,
                'bob' => $satCost,
                'usd' => $satUsd,
            ];
        }

        $totalServices = round((float) DB::table('registro_servicios_sat_detalles as d')
            ->join('registro_servicios_sat as r', 'd.registro_servicios_sat_id', '=', 'r.id')
            ->when($effectiveFrom !== '', fn($q) => $q->whereDate('r.fecha', '>=', $effectiveFrom))
            ->when($effectiveTo !== '', fn($q) => $q->whereDate('r.fecha', '<=', $effectiveTo))
            ->sum('d.amount_bob'), 2);

        // 8. Rentabilidad Comercial (Ingresos - Combustible - SAT)
        $netProfit = round($totalIncome - ($totalFuelCosto + $totalServices), 2);
        $profitMargin = $totalIncome > 0 ? round(($netProfit / $totalIncome) * 100, 1) : 0.0;

        // 9. Vuelos Chárter (Independiente)
        $charterFlights = $allFiltered->where('tipo_vuelo', 'charter');
        $totalCharterFlights = $charterFlights->count();
        $totalCharterPax = (int) $charterFlights->sum('total_pax');
        $totalCharterFuel = round((float) $charterFlights->sum('costo_combustible'), 2);

        $charterContractsQ = ContratoCharter::query()
            ->when($effectiveFrom !== '', fn($q) => $q->whereDate('fecha_contrato', '>=', $effectiveFrom))
            ->when($effectiveTo !== '', fn($q) => $q->whereDate('fecha_contrato', '<=', $effectiveTo));
        $totalCharterContracts = (int) (clone $charterContractsQ)->count();
        $totalCharterIncome = round((float) $charterContractsQ->sum('monto_total'), 2);

        $netProfitCharter = round($totalCharterIncome - $totalCharterFuel, 2);
        $charterMargin = $totalCharterIncome > 0 ? round(($netProfitCharter / $totalCharterIncome) * 100, 1) : 0.0;

        // Balance Global consolidado (Comercial + Carga + Chárter vs. Combustible Total + SAT)
        $globalIncome = round($totalIncome + $totalCharterIncome, 2);
        $globalFuel = round($totalFuelCosto + $totalCharterFuel, 2);
        $globalExpenses = round($globalFuel + $totalServices, 2);
        $globalBalance = round($globalIncome - $globalExpenses, 2);
        $globalMargin = $globalIncome > 0 ? round(($globalBalance / $globalIncome) * 100, 1) : 0.0;

        // ============================================================
        // 10. ARRENDAMIENTOS NAABOL (INDEPENDIENTE)
        // ============================================================
        $chartYear = $anio ?? $availableYears[0];
        $arrAnio = $anio ?? (int) (ArrendamientoRegistro::max('anio') ?? $chartYear);
        $aeropuertos = ArrendamientoAeropuerto::where('activo', true)->orderBy('orden')->orderBy('id')->get();

        $arrQuery = DB::table('arrendamiento_registros as r')
            ->join('arrendamiento_espacios as e', 'e.id', '=', 'r.arrendamiento_espacio_id');

        if ($dateFrom !== '' || $dateTo !== '') {
            if ($dateFrom !== '') {
                $fromC = Carbon::parse($dateFrom);
                $arrQuery->whereRaw('(r.anio * 100 + r.mes) >= ?', [$fromC->year * 100 + $fromC->month]);
            }
            if ($dateTo !== '') {
                $toC = Carbon::parse($dateTo);
                $arrQuery->whereRaw('(r.anio * 100 + r.mes) <= ?', [$toC->year * 100 + $toC->month]);
            }
        } else {
            $arrQuery->where('r.anio', $arrAnio);
        }

        $arrRows = $arrQuery
            ->selectRaw('e.arrendamiento_aeropuerto_id as aero_id, r.mes, r.estado, SUM(r.monto_bs) as total_bs')
            ->groupBy('e.arrendamiento_aeropuerto_id', 'r.mes', 'r.estado')
            ->get();

        $arrByAero = [];
        foreach ($aeropuertos as $a) {
            $arrByAero[$a->id] = [
                'id' => (int) $a->id,
                'codigo' => (string) $a->codigo,
                'nombre' => (string) $a->nombre,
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

        $arrAeropuertosVisibles = array_values(array_filter($arrByAero, fn($a) => $a['total'] > 0));

        // ============================================================
        // 11. SERIES MENSUALES RECHARTS (GESTIÓN ACTIVA = $chartYear)
        // ============================================================
        $monthlyFinance = [];
        $satMonthlyBlocks = [];
        for ($m = 1; $m <= 12; $m++) {
            $monthlyFinance[$m] = [
                'mes' => $m,
                'label' => self::MESES_CORTO[$m],
                'ingresos_pasajes' => 0.0,
                'ingresos_carga' => 0.0,
                'ingresos_charter' => 0.0,
                'ingresos_total' => 0.0,
                'egreso_combustible' => 0.0,
                'egreso_sat' => 0.0,
                'egresos_total' => 0.0,
                'utilidad' => 0.0,
            ];
            $satMonthlyBlocks[$m] = [
                'mes' => $m,
                'label' => self::MESES_CORTO[$m],
                'plataforma' => 0.0,
                'ruta' => 0.0,
                'carga' => 0.0,
                'total' => 0.0,
            ];
        }

        // SAT mensual por bloque NAABOL
        $satBlockRows = DB::table('registro_servicios_sat_detalles as d')
            ->join('registro_servicios_sat as r', 'r.id', '=', 'd.registro_servicios_sat_id')
            ->join('services as s', 's.id', '=', 'd.service_id')
            ->join('service_categories as c', 'c.id', '=', 's.service_category_id')
            ->whereYear('r.fecha', $chartYear)
            ->when($dateFrom !== '', fn($q) => $q->whereDate('r.fecha', '>=', $dateFrom))
            ->when($dateTo !== '', fn($q) => $q->whereDate('r.fecha', '<=', $dateTo))
            ->selectRaw('MONTH(r.fecha) as mes, UPPER(c.name) as cat_name, SUM(d.amount_bob) as total_bob')
            ->groupBy(DB::raw('MONTH(r.fecha)'), DB::raw('UPPER(c.name)'))
            ->get();

        foreach ($satBlockRows as $sb) {
            $m = (int) $sb->mes;
            $val = round((float) $sb->total_bob, 2);
            $catUpper = (string) $sb->cat_name;
            $block = str_contains($catUpper, 'RUTA')
                ? 'ruta'
                : (str_contains($catUpper, 'CARGA') ? 'carga' : 'plataforma');

            if (isset($satMonthlyBlocks[$m])) {
                $satMonthlyBlocks[$m][$block] = round($satMonthlyBlocks[$m][$block] + $val, 2);
                $satMonthlyBlocks[$m]['total'] = round($satMonthlyBlocks[$m]['total'] + $val, 2);
                $monthlyFinance[$m]['egreso_sat'] = $satMonthlyBlocks[$m]['total'];
            }
        }

        // Vuelos mensuales (Pasajes + Combustible)
        $vuelosMensuales = Vuelo::query()
            ->whereYear('fecha_operacion', $chartYear)
            ->when($routeFilter !== '', fn($q) => $q->where('ruta_id', (int) $routeFilter))
            ->when($dateFrom !== '', fn($q) => $q->whereDate('fecha_operacion', '>=', $dateFrom))
            ->when($dateTo !== '', fn($q) => $q->whereDate('fecha_operacion', '<=', $dateTo))
            ->selectRaw("
                MONTH(fecha_operacion) as mes,
                COALESCE(SUM(CASE WHEN tipo_vuelo IN ('comercial','especial') THEN ingreso_total ELSE 0 END), 0) as ing_pax,
                COALESCE(SUM(costo_combustible), 0) as comb_total
            ")
            ->groupBy(DB::raw('MONTH(fecha_operacion)'))
            ->get();

        foreach ($vuelosMensuales as $vm) {
            $m = (int) $vm->mes;
            if (isset($monthlyFinance[$m])) {
                $monthlyFinance[$m]['ingresos_pasajes'] = round((float) $vm->ing_pax, 2);
                $monthlyFinance[$m]['egreso_combustible'] = round((float) $vm->comb_total, 2);
            }
        }

        // Carga mensual
        $cargaMensual = Carga::query()
            ->where('anio', $chartYear)
            ->when($routeFilter !== '', fn($q) => $q->where('ruta_id', (int) $routeFilter))
            ->selectRaw('mes, COALESCE(SUM(ingresos_bs), 0) as ing_carga')
            ->groupBy('mes')
            ->get();
        foreach ($cargaMensual as $cm) {
            $m = (int) $cm->mes;
            if (isset($monthlyFinance[$m])) {
                $monthlyFinance[$m]['ingresos_carga'] = round((float) $cm->ing_carga, 2);
            }
        }

        // Chárter mensual
        $charterMensual = ContratoCharter::query()
            ->whereYear('fecha_contrato', $chartYear)
            ->when($dateFrom !== '', fn($q) => $q->whereDate('fecha_contrato', '>=', $dateFrom))
            ->when($dateTo !== '', fn($q) => $q->whereDate('fecha_contrato', '<=', $dateTo))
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

        // Ocupación mensual
        $occMensualRows = Vuelo::fisicos()
            ->where('tipo_vuelo', 'comercial')
            ->whereNotIn('ruta_id', $excludedRouteIds)
            ->whereYear('fecha_operacion', $chartYear)
            ->when($routeFilter !== '', fn($q) => $q->where('ruta_id', (int) $routeFilter))
            ->when($dateFrom !== '', fn($q) => $q->whereDate('fecha_operacion', '>=', $dateFrom))
            ->when($dateTo !== '', fn($q) => $q->whereDate('fecha_operacion', '<=', $dateTo))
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

        // Paginación de tabla (15 por página, igual que PublicFlights)
        $paginated = (clone $query)
            ->with(['ruta', 'services'])
            ->paginate(15)
            ->withQueryString();

        $vuelosRows = $paginated->getCollection()->map(function (Vuelo $v) {
            $ingreso = round((float) ($v->ingreso_total ?? 0), 2);
            $combustible = round((float) ($v->costo_combustible ?? 0), 2);
            $servicesAmt = round((float) $v->services->sum('pivot.total_amount'), 2);
            $rentabilidad = round($ingreso - $combustible - $servicesAmt, 2);

            return [
                'id' => (int) $v->id,
                'fecha_fmt' => Carbon::parse($v->fecha_operacion)->format('d/m/Y'),
                'numero_vuelo' => (string) $v->numero_vuelo,
                'tipo_vuelo' => (string) $v->tipo_vuelo,
                'ruta_label' => $v->ruta ? $v->ruta->ruta_completa : 'N/A',
                'total_pax' => $v->tipo_vuelo === 'charter' ? null : (int) $v->total_pax,
                'ingreso_total' => $ingreso,
                'costo_combustible' => $combustible,
                'rentabilidad' => $rentabilidad,
            ];
        })->values();

        // Fechas de corte ("Datos hasta")
        $maxVueloFecha = Vuelo::whereIn('tipo_vuelo', ['comercial', 'especial'])->max('fecha_operacion');
        $lastUpdateVuelo = $maxVueloFecha ? Carbon::parse($maxVueloFecha)->format('d/m/Y') : 'Sin datos';

        $maxCargaAnio = Carga::max('anio');
        if ($maxCargaAnio) {
            $maxCargaMes = (int) Carga::where('anio', $maxCargaAnio)->max('mes');
            $lastUpdateCarga = isset(self::MESES_ES[$maxCargaMes])
                ? (self::MESES_ES[$maxCargaMes] . ' de ' . $maxCargaAnio)
                : ($maxCargaMes . '/' . $maxCargaAnio);
        } else {
            $lastUpdateCarga = 'Sin datos';
        }

        $maxCharterFecha = Vuelo::where('tipo_vuelo', 'charter')->max('fecha_operacion');
        $lastUpdateCharter = $maxCharterFecha ? Carbon::parse($maxCharterFecha)->format('d/m/Y') : 'Sin datos';

        $newestSat = RegistroServicioSat::whereHas('detalles', fn($q) => $q->where('amount_bob', '>', 0))
            ->orderBy('fecha', 'desc')
            ->first();
        if ($newestSat) {
            $satDate = Carbon::parse($newestSat->fecha);
            $lastUpdateSat = $newestSat->tipo === 'general'
                ? ((self::MESES_ES[$satDate->month] ?? $satDate->format('m')) . ' de ' . $satDate->year)
                : $satDate->format('d/m/Y');
        } else {
            $lastUpdateSat = 'Sin datos';
        }

        $maxArrRow = DB::table('arrendamiento_registros')
            ->where('monto_bs', '>', 0)
            ->orderByDesc('anio')
            ->orderByDesc('mes')
            ->first(['anio', 'mes']);
        $lastUpdateArr = $maxArrRow
            ? ((self::MESES_ES[(int) $maxArrRow->mes] ?? $maxArrRow->mes) . ' de ' . $maxArrRow->anio)
            : 'Sin datos';

        $availableRoutes = Ruta::orderBy('origen')->orderBy('destino')
            ->get(['id', 'origen', 'destino', 'via'])
            ->map(fn(Ruta $r) => [
                'id' => (int) $r->id,
                'label' => $r->ruta_completa,
            ])
            ->values()
            ->all();

        return Inertia::render('Public/Portal', [
            'filters' => [
                'anio' => $anio === null ? 'todos' : (string) $anio,
                'search' => $search,
                'route' => $routeFilter,
                'dateFrom' => $dateFrom,
                'dateTo' => $dateTo,
                'availableYears' => $availableYears,
                'chartYear' => $chartYear,
            ],
            'availableRoutes' => $availableRoutes,
            'lastUpdates' => [
                'vuelo' => $lastUpdateVuelo,
                'carga' => $lastUpdateCarga,
                'charter' => $lastUpdateCharter,
                'sat' => $lastUpdateSat,
                'arrendamientos' => $lastUpdateArr,
            ],
            'stats' => [
                'totalFlights' => $totalFlights,
                'vuelosComerciales' => $vuelosComerciales,
                'vuelosEspeciales' => $vuelosEspeciales,
                'totalPax' => $totalPax,
                'paxComercial' => $paxComercial,
                'paxEspecial' => $paxEspecial,
                'avgOccupancy' => $avgOccupancy,
                'yieldPerPax' => $yieldPerPax,
                'totalCargoWeight' => $totalCargoWeight,
                'totalCargoIncome' => $totalCargoIncome,
                'passengerIncome' => $passengerIncome,
                'totalIncome' => $totalIncome,
                'totalFuelLitros' => $totalFuelLitros,
                'totalFuelCosto' => $totalFuelCosto,
                'totalServices' => $totalServices,
                'netProfit' => $netProfit,
                'profitMargin' => $profitMargin,
                'totalCharterContracts' => $totalCharterContracts,
                'totalCharterFlights' => $totalCharterFlights,
                'totalCharterPax' => $totalCharterPax,
                'totalCharterIncome' => $totalCharterIncome,
                'totalCharterFuel' => $totalCharterFuel,
                'netProfitCharter' => $netProfitCharter,
                'charterMargin' => $charterMargin,
                'totalSatBob' => $totalSatBob,
                'totalSatUsd' => $totalSatUsd,
                'globalIncome' => $globalIncome,
                'globalFuel' => $globalFuel,
                'globalExpenses' => $globalExpenses,
                'globalBalance' => $globalBalance,
                'globalMargin' => $globalMargin,
            ],
            'regionalsStats' => $regionalsStats,
            'arrendamientos' => [
                'anio' => $arrAnio,
                'total_bs' => $arrTotal,
                'pagado_bs' => $arrPagado,
                'pendiente_bs' => $arrPendiente,
                'aeropuertos' => $arrAeropuertosVisibles,
            ],
            'charts' => [
                'monthlyFinance' => array_values(array_filter(
                    $monthlyFinance,
                    fn($m) => $m['ingresos_total'] > 0 || $m['egresos_total'] > 0
                )),
                'monthlyOccupancy' => $monthlyOccupancy,
                'satMonthlyBlocks' => array_values(array_filter(
                    $satMonthlyBlocks,
                    fn($m) => $m['total'] > 0
                )),
                'arrendamientosMonthly' => array_values(array_filter(
                    $arrMonthly,
                    fn($m) => $m['total'] > 0
                )),
            ],
            'vuelos' => [
                'data' => $vuelosRows,
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'per_page' => $paginated->perPage(),
                'total' => $paginated->total(),
                'from' => $paginated->firstItem() ?? 0,
                'to' => $paginated->lastItem() ?? 0,
            ],
        ]);
    }
}
