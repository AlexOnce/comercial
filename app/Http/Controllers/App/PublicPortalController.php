<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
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
        1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
        5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
        9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre',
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

        $query = Vuelo::query()
            ->orderBy('fecha_operacion', 'desc')
            ->orderBy('numero_vuelo', 'desc');

        if ($search !== '') {
            $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $search) . '%';
            $query->where('numero_vuelo', 'like', $like);
        }

        if ($routeFilter !== '' && ctype_digit($routeFilter)) {
            $query->where('ruta_id', (int) $routeFilter);
        } else {
            $routeFilter = '';
        }

        if ($dateFrom !== '') {
            $query->whereDate('fecha_operacion', '>=', $dateFrom);
        }

        if ($dateTo !== '') {
            $query->whereDate('fecha_operacion', '<=', $dateTo);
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
            ->reject(fn (Vuelo $v) => $v->es_conexion_virtual || in_array((int) $v->ruta_id, $excludedRouteIds, true));
        $countComercial = $comercialFlights->count();
        $paxComercialSum = $comercialFlights->sum(fn (Vuelo $v) => $v->asientos_ocupados);
        $avgOccupancy = $countComercial > 0 ? round(($paxComercialSum / ($countComercial * 70)) * 100, 1) : 0.0;

        // 4. Carga Transportada (prorrateada por rango si hay fechas)
        if ($dateFrom === '' && $dateTo === '') {
            if ($routeFilter !== '') {
                $totalCargoWeight = round((float) Carga::where('ruta_id', (int) $routeFilter)->sum('peso_kg'), 2);
                $totalCargoIncome = round((float) Carga::where('ruta_id', (int) $routeFilter)->sum('ingresos_bs'), 2);
            } else {
                $totalCargoWeight = round((float) Carga::sum('peso_kg'), 2);
                $totalCargoIncome = round((float) Carga::sum('ingresos_bs'), 2);
            }
        } else {
            $minDate = $dateFrom !== '' ? $dateFrom : '1970-01-01';
            $maxDate = $dateTo !== '' ? $dateTo : '2099-12-31';
            $cargoData = Carga::getCargoDataForRange($minDate, $maxDate, $routeFilter !== '' ? (int) $routeFilter : null);
            $totalCargoWeight = round((float) $cargoData['peso'], 2);
            $totalCargoIncome = round((float) $cargoData['ingresos'], 2);
        }

        // 5. Ingresos Totales (Pasajes Comercial/Especial + Carga)
        $passengerIncome = round((float) $comercialAndEspecial->sum('ingreso_total'), 2);
        $totalIncome = round($passengerIncome + $totalCargoIncome, 2);

        // 6. Combustible (Comercial y Especial)
        $totalFuelLitros = round((float) $comercialAndEspecial->sum('cantidad_suministrada_gls'), 2);
        $totalFuelCosto = round((float) $comercialAndEspecial->sum('costo_combustible'), 2);

        // 7. Servicios SAT (global + por regional)
        $satTotalsByRegional = DB::table('registro_servicios_sat_detalles as d')
            ->join('registro_servicios_sat as r', 'd.registro_servicios_sat_id', '=', 'r.id')
            ->when($dateFrom !== '', fn ($q) => $q->whereDate('r.fecha', '>=', $dateFrom))
            ->when($dateTo !== '', fn ($q) => $q->whereDate('r.fecha', '<=', $dateTo))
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

        // Total SAT exacto desde BD (misma suma que PublicFlights)
        $totalServices = round((float) DB::table('registro_servicios_sat_detalles as d')
            ->join('registro_servicios_sat as r', 'd.registro_servicios_sat_id', '=', 'r.id')
            ->when($dateFrom !== '', fn ($q) => $q->whereDate('r.fecha', '>=', $dateFrom))
            ->when($dateTo !== '', fn ($q) => $q->whereDate('r.fecha', '<=', $dateTo))
            ->sum('d.amount_bob'), 2);

        // 8. Rentabilidad Comercial (Ingresos - Combustible - SAT)
        $netProfit = round($totalIncome - ($totalFuelCosto + $totalServices), 2);
        $profitMargin = $totalIncome > 0 ? round(($netProfit / $totalIncome) * 100, 1) : 0.0;

        // 9. Vuelos Chárter (Independiente)
        $charterFlights = $allFiltered->where('tipo_vuelo', 'charter');
        $totalCharterFlights = $charterFlights->count();
        $totalCharterPax = (int) $charterFlights->sum('total_pax');
        $totalCharterFuel = round((float) $charterFlights->sum('costo_combustible'), 2);

        $totalCharterIncome = round((float) ContratoCharter::query()
            ->when($dateFrom !== '', fn ($q) => $q->whereDate('fecha_contrato', '>=', $dateFrom))
            ->when($dateTo !== '', fn ($q) => $q->whereDate('fecha_contrato', '<=', $dateTo))
            ->sum('monto_total'), 2);

        $netProfitCharter = round($totalCharterIncome - $totalCharterFuel, 2);
        $charterMargin = $totalCharterIncome > 0 ? round(($netProfitCharter / $totalCharterIncome) * 100, 1) : 0.0;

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

        $newestSat = RegistroServicioSat::whereHas('detalles', fn ($q) => $q->where('amount_bob', '>', 0))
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

        $availableRoutes = Ruta::orderBy('origen')->orderBy('destino')
            ->get(['id', 'origen', 'destino', 'via'])
            ->map(fn (Ruta $r) => [
                'id' => (int) $r->id,
                'label' => $r->ruta_completa,
            ])
            ->values()
            ->all();

        return Inertia::render('Public/Portal', [
            'filters' => [
                'search' => $search,
                'route' => $routeFilter,
                'dateFrom' => $dateFrom,
                'dateTo' => $dateTo,
            ],
            'availableRoutes' => $availableRoutes,
            'lastUpdates' => [
                'vuelo' => $lastUpdateVuelo,
                'carga' => $lastUpdateCarga,
                'charter' => $lastUpdateCharter,
                'sat' => $lastUpdateSat,
            ],
            'stats' => [
                'totalFlights' => $totalFlights,
                'vuelosComerciales' => $vuelosComerciales,
                'vuelosEspeciales' => $vuelosEspeciales,
                'totalPax' => $totalPax,
                'paxComercial' => $paxComercial,
                'paxEspecial' => $paxEspecial,
                'avgOccupancy' => $avgOccupancy,
                'totalCargoWeight' => $totalCargoWeight,
                'totalCargoIncome' => $totalCargoIncome,
                'passengerIncome' => $passengerIncome,
                'totalIncome' => $totalIncome,
                'totalFuelLitros' => $totalFuelLitros,
                'totalFuelCosto' => $totalFuelCosto,
                'totalServices' => $totalServices,
                'netProfit' => $netProfit,
                'profitMargin' => $profitMargin,
                'totalCharterFlights' => $totalCharterFlights,
                'totalCharterPax' => $totalCharterPax,
                'totalCharterIncome' => $totalCharterIncome,
                'totalCharterFuel' => $totalCharterFuel,
                'netProfitCharter' => $netProfitCharter,
                'charterMargin' => $charterMargin,
                'totalSatBob' => $totalSatBob,
                'totalSatUsd' => $totalSatUsd,
            ],
            'regionalsStats' => $regionalsStats,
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
