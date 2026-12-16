<?php

namespace App\Livewire;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\Vuelo;
use App\Models\Ruta;
use App\Models\Carga;
use App\Models\Regional;

class PublicFlights extends Component
{
    use WithPagination;

    // Use Tailwind for Livewire pagination
    protected $paginationTheme = 'tailwind';

    // Filtros
    public $search = '';
    public $routeFilter = '';
    public $dateFrom = '';
    public $dateTo = '';

    // Rutas disponibles para el selector
    public $availableRoutes = [];

    // Resetear paginación cuando cambian los filtros
    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingRouteFilter()
    {
        $this->resetPage();
    }

    public function updatingDateFrom()
    {
        $this->resetPage();
    }

    public function updatingDateTo()
    {
        $this->resetPage();
    }

    public function mount()
    {
        $this->availableRoutes = Ruta::orderBy('origen')->orderBy('destino')->get();
    }

    public function clearFilters()
    {
        $this->reset(['search', 'routeFilter', 'dateFrom', 'dateTo']);
        $this->resetPage();
    }

    public function render()
    {
        $query = Vuelo::with(['ruta', 'services'])->orderBy('fecha_operacion', 'desc')->orderBy('numero_vuelo', 'desc');

        // Búsqueda por Nro de Vuelo
        if (!empty($this->search)) {
            $query->where('numero_vuelo', 'like', '%' . $this->search . '%');
        }

        // Filtro por Ruta
        if (!empty($this->routeFilter)) {
            $query->where('ruta_id', $this->routeFilter);
        }

        // Filtro por Fecha Desde
        if (!empty($this->dateFrom)) {
            $query->whereDate('fecha_operacion', '>=', $this->dateFrom);
        }

        // Filtro por Fecha Hasta
        if (!empty($this->dateTo)) {
            $query->whereDate('fecha_operacion', '<=', $this->dateTo);
        }

        // Calcular estadísticas sobre la consulta filtrada sin paginar
        $statsQuery = clone $query;
        $allFiltered = $statsQuery->get();
        $vueloIds = $allFiltered->pluck('id')->toArray();

        // 1. Vuelos Operados (Comercial y Especial)
        $comercialAndEspecial = $allFiltered->whereIn('tipo_vuelo', ['comercial', 'especial']);
        $totalFlights = $comercialAndEspecial->count();
        $vuelosComerciales = $comercialAndEspecial->where('tipo_vuelo', 'comercial')->count();
        $vuelosEspeciales = $comercialAndEspecial->where('tipo_vuelo', 'especial')->count();

        // 2. Pasajeros Transportados (Comercial y Especial)
        $totalPax = $comercialAndEspecial->sum('total_pax');
        $paxComercial = $comercialAndEspecial->where('tipo_vuelo', 'comercial')->sum('total_pax');
        $paxEspecial = $comercialAndEspecial->where('tipo_vuelo', 'especial')->sum('total_pax');

        // 3. Factor Ocupacional Promedio (Comercial) - Solo vuelos físicos y excluyendo rutas especificadas
        $excludedRouteIds = Ruta::getExcludedOccupancyRouteIds();
        $comercialFlights = $comercialAndEspecial->where('tipo_vuelo', 'comercial')
            ->reject(fn($v) => $v->es_conexion_virtual || in_array($v->ruta_id, $excludedRouteIds));
        $countComercial = $comercialFlights->count();
        $paxComercialSum = $comercialFlights->sum(fn($v) => $v->asientos_ocupados);
        $avgOccupancy = $countComercial > 0 ? round(($paxComercialSum / ($countComercial * 70)) * 100, 1) : 0;
        // 4. Carga Transportada (Prorrateada por rango si hay filtros)
        if (empty($this->dateFrom) && empty($this->dateTo)) {
            if (!empty($this->routeFilter)) {
                $totalCargoWeight = floatval(Carga::where('ruta_id', $this->routeFilter)->sum('peso_kg'));
                $totalCargoIncome = floatval(Carga::where('ruta_id', $this->routeFilter)->sum('ingresos_bs'));
            } else {
                $totalCargoWeight = floatval(Carga::sum('peso_kg'));
                $totalCargoIncome = floatval(Carga::sum('ingresos_bs'));
            }
        } else {
            $minDate = $this->dateFrom ?: '1970-01-01';
            $maxDate = $this->dateTo ?: '2099-12-31';
            $cargoData = Carga::getCargoDataForRange($minDate, $maxDate, $this->routeFilter ?: null);
            $totalCargoWeight = floatval($cargoData['peso']);
            $totalCargoIncome = floatval($cargoData['ingresos']);
        }

        // 5. Ingresos Totales (Pasajes Comercial/Especial + Carga)
        $passengerIncome = floatval($comercialAndEspecial->sum('ingreso_total'));
        $totalIncome = $passengerIncome + $totalCargoIncome;

        // 6. Consumo de Combustible (Comercial y Especial)
        $totalFuelLitros = floatval($comercialAndEspecial->sum('cantidad_suministrada_gls'));
        $totalFuelCosto = floatval($comercialAndEspecial->sum('costo_combustible'));

        // 7. Costos de Servicios (SAT)
        $totalServices = floatval(
            \DB::table('registro_servicios_sat_detalles')
                ->join('registro_servicios_sat', 'registro_servicios_sat_detalles.registro_servicios_sat_id', '=', 'registro_servicios_sat.id')
                ->when($this->dateFrom, fn($q) => $q->whereDate('registro_servicios_sat.fecha', '>=', $this->dateFrom))
                ->when($this->dateTo, fn($q) => $q->whereDate('registro_servicios_sat.fecha', '<=', $this->dateTo))
                ->sum('registro_servicios_sat_detalles.amount_bob')
        );

        // 8. Rentabilidad Neta (Comercial/Especial/Carga - Combustible - Servicios)
        $totalExpenses = $totalFuelCosto + $totalServices;
        $netProfit = $totalIncome - $totalExpenses;
        $profitMargin = $totalIncome > 0 ? round(($netProfit / $totalIncome) * 100, 1) : 0;

        // 9. Vuelos Chárter (Independiente)
        $charterFlights = $allFiltered->where('tipo_vuelo', 'charter');
        $totalCharterFlights = $charterFlights->count();
        $totalCharterPax = $charterFlights->sum('total_pax');
        $totalCharterFuel = floatval($charterFlights->sum('costo_combustible'));

        $totalCharterIncome = floatval(
            \App\Models\ContratoCharter::query()
                ->when($this->dateFrom, fn($q) => $q->whereDate('fecha_contrato', '>=', $this->dateFrom))
                ->when($this->dateTo, fn($q) => $q->whereDate('fecha_contrato', '<=', $this->dateTo))
                ->sum('monto_total')
        );
        $totalCharterServices = 0; // Independizado a nivel regional
        $netProfitCharter = $totalCharterIncome - ($totalCharterFuel + $totalCharterServices);
        $charterMargin = $totalCharterIncome > 0 ? round(($netProfitCharter / $totalCharterIncome) * 100, 1) : 0;

        $vuelos = $query->paginate(15);

        // Calcular estadísticas SAT dinámicamente desde la tabla regionals (4 históricas + cualquier nueva con movimiento)
        $regionalCodes = [
            1 => 'LPB',
            2 => 'CIJ',
            3 => 'CBB',
            4 => 'VVI',
            5 => 'TDD',
            6 => 'GYA',
        ];

        $satTotalsByRegional = \DB::table('registro_servicios_sat_detalles')
            ->join('registro_servicios_sat', 'registro_servicios_sat_detalles.registro_servicios_sat_id', '=', 'registro_servicios_sat.id')
            ->when($this->dateFrom, fn($q) => $q->whereDate('registro_servicios_sat.fecha', '>=', $this->dateFrom))
            ->when($this->dateTo, fn($q) => $q->whereDate('registro_servicios_sat.fecha', '<=', $this->dateTo))
            ->selectRaw('registro_servicios_sat.regional_id, SUM(registro_servicios_sat_detalles.amount_bob) as total_bob, SUM(registro_servicios_sat_detalles.amount_usd) as total_usd')
            ->groupBy('registro_servicios_sat.regional_id')
            ->get()
            ->keyBy('regional_id');

        $regionalsStats = [];
        $totalSatBob = 0.0;
        $totalSatUsd = 0.0;

        foreach (Regional::orderBy('id')->get() as $reg) {
            $rId = (int) $reg->id;
            $satRow = $satTotalsByRegional->get($rId);
            $satCost = floatval($satRow->total_bob ?? 0);
            $satUSD = floatval($satRow->total_usd ?? 0);

            // Mostrar siempre las 4 regionales históricas y cualquier regional nueva que ya tenga movimiento SAT
            if ($satCost <= 0 && $rId > 4) {
                continue;
            }

            $totalSatBob += $satCost;
            $totalSatUsd += $satUSD;

            $regionalsStats[$rId] = [
                'name' => $reg->name,
                'code' => $regionalCodes[$rId] ?? null,
                'sat' => [
                    'usd' => $satUSD,
                    'bob' => $satCost,
                ],
            ];
        }

        $mesesEspanol = [
            1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
            5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
            9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre'
        ];

        $maxVueloFecha = Vuelo::whereIn('tipo_vuelo', ['comercial', 'especial'])->max('fecha_operacion');
        $lastUpdateVuelo = $maxVueloFecha ? \Carbon\Carbon::parse($maxVueloFecha)->format('d/m/Y') : 'Sin datos';

        $maxCargaAnio = Carga::max('anio');
        if ($maxCargaAnio) {
            $maxCargaMes = Carga::where('anio', $maxCargaAnio)->max('mes');
            $lastUpdateCarga = isset($mesesEspanol[intval($maxCargaMes)]) ? ($mesesEspanol[intval($maxCargaMes)] . ' de ' . $maxCargaAnio) : ($maxCargaMes . '/' . $maxCargaAnio);
        } else {
            $lastUpdateCarga = 'Sin datos';
        }

        $maxCharterFecha = Vuelo::where('tipo_vuelo', 'charter')->max('fecha_operacion');
        $lastUpdateCharter = $maxCharterFecha ? \Carbon\Carbon::parse($maxCharterFecha)->format('d/m/Y') : 'Sin datos';

        // SAT: Última fecha con movimiento real (amount_bob > 0)
        $newestSat = \App\Models\RegistroServicioSat::whereHas('detalles', fn($q) => $q->where('amount_bob', '>', 0))
            ->orderBy('fecha', 'desc')
            ->first();
        if ($newestSat) {
            $satDate = \Carbon\Carbon::parse($newestSat->fecha);
            if ($newestSat->tipo === 'general') {
                $lastUpdateSat = isset($mesesEspanol[$satDate->month]) ? ($mesesEspanol[$satDate->month] . ' de ' . $satDate->year) : $satDate->format('m/Y');
            } else {
                $lastUpdateSat = $satDate->format('d/m/Y');
            }
        } else {
            $lastUpdateSat = 'Sin datos';
        }

        return view('livewire.public-flights', [
            'vuelos' => $vuelos,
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
            'regionalsStats' => $regionalsStats,
            'totalSatBob' => $totalSatBob,
            'totalSatUsd' => $totalSatUsd,
            'lastUpdateVuelo' => $lastUpdateVuelo,
            'lastUpdateCarga' => $lastUpdateCarga,
            'lastUpdateCharter' => $lastUpdateCharter,
            'lastUpdateSat' => $lastUpdateSat,
        ])->layout('components.layouts.app');
    }
}
