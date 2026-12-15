<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;
use App\Models\Vuelo;
use App\Models\Ruta;
use Carbon\Carbon;
use Livewire\Attributes\Url;

class Kpis extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-presentation-chart-line';
    protected string $view = 'filament.pages.kpis';
    protected static ?string $title = 'Indicadores Clave de Rendimiento (KPIs)';
    protected static ?string $navigationLabel = 'KPIs';
    protected static \UnitEnum|string|null $navigationGroup = 'Análisis y KPIs';
    protected static ?int $navigationSort = 1;

    public static function canAccess(): bool
    {
        return auth()->user()?->isAdmin() || auth()->user()?->isComercial() || auth()->user()?->isConsulta() || auth()->user()?->isRevisor();
    }

    #[Url(as: 'modo')]
    public $filterMode = 'month'; // 'day', 'week', 'month', 'range'

    #[Url(as: 'dia')]
    public $selectedDay = '';

    #[Url(as: 'semana')]
    public $selectedWeek = '';

    #[Url(as: 'mes')]
    public $selectedMonth = '';

    #[Url(as: 'desde')]
    public $dateFrom = '';

    #[Url(as: 'hasta')]
    public $dateTo = '';

    #[Url(as: 'ruta')]
    public $selectedRouteId = '';

    #[Url(as: 'horario')]
    public $selectedSchedule = ''; // '', 'morning', 'afternoon', 'evening', 'night'

    #[Url(as: 'tipo')]
    public $selectedFlightType = 'all'; // 'all', 'comercial', 'especial'

    public function mount()
    {
        // Obtener la fecha del último vuelo como referencia para no iniciar vacío
        $latestFlight = Vuelo::orderBy('fecha_operacion', 'desc')->first();
        $refDate = $latestFlight && $latestFlight->fecha_operacion ? $latestFlight->fecha_operacion : Carbon::today();

        if (empty($this->selectedDay)) {
            $this->selectedDay = $refDate->format('Y-m-d');
        }
        if (empty($this->selectedWeek)) {
            // Guardamos la fecha del lunes de esa semana
            $this->selectedWeek = $refDate->copy()->startOfWeek()->format('Y-m-d');
        }
        if (empty($this->selectedMonth)) {
            $this->selectedMonth = $refDate->format('Y-m');
        }
        if (empty($this->dateFrom)) {
            $this->dateFrom = $refDate->copy()->startOfMonth()->format('Y-m-d');
        }
        if (empty($this->dateTo)) {
            $this->dateTo = $refDate->format('Y-m-d');
        }
    }

    public function resetFilters()
    {
        $latestFlight = Vuelo::orderBy('fecha_operacion', 'desc')->first();
        $refDate = $latestFlight && $latestFlight->fecha_operacion ? $latestFlight->fecha_operacion : Carbon::today();

        $this->filterMode = 'month';
        $this->selectedDay = $refDate->format('Y-m-d');
        $this->selectedWeek = $refDate->copy()->startOfWeek()->format('Y-m-d');
        $this->selectedMonth = $refDate->format('Y-m');
        $this->dateFrom = $refDate->copy()->startOfMonth()->format('Y-m-d');
        $this->dateTo = $refDate->format('Y-m-d');
        $this->selectedRouteId = '';
        $this->selectedSchedule = '';
        $this->selectedFlightType = 'all';
    }

    public function getDateRange(): array
    {
        $startDate = Carbon::today()->startOfMonth()->format('Y-m-d');
        $endDate = Carbon::today()->endOfMonth()->format('Y-m-d');

        switch ($this->filterMode) {
            case 'day':
                if ($this->selectedDay) {
                    $startDate = $this->selectedDay;
                    $endDate = $this->selectedDay;
                }
                break;

            case 'week':
                if ($this->selectedWeek) {
                    try {
                        $start = Carbon::createFromFormat('Y-m-d', $this->selectedWeek)->startOfWeek();
                        $startDate = $start->format('Y-m-d');
                        $endDate = $start->copy()->endOfWeek()->format('Y-m-d');
                    } catch (\Exception $e) {
                        // Ignorar formato inválido
                    }
                }
                break;

            case 'month':
                if ($this->selectedMonth && preg_match('/^(\d+)-(\d+)$/', $this->selectedMonth, $matches)) {
                    $year = intval($matches[1]);
                    $month = intval($matches[2]);
                    $startDate = Carbon::createFromDate($year, $month, 1)->startOfMonth()->format('Y-m-d');
                    $endDate = Carbon::createFromDate($year, $month, 1)->endOfMonth()->format('Y-m-d');
                }
                break;

            case 'range':
                if ($this->dateFrom) {
                    $startDate = $this->dateFrom;
                }
                if ($this->dateTo) {
                    $endDate = $this->dateTo;
                }
                break;
        }

        return [$startDate, $endDate];
    }

    public function getWeeksList(): array
    {
        $weeks = [];
        $date = Carbon::today()->addWeeks(2); // Permitir un par de semanas a futuro
        for ($i = 0; $i < 20; $i++) {
            $value = $date->copy()->startOfWeek()->format('Y-m-d');
            $startOfWeek = $date->copy()->startOfWeek()->format('d/m/Y');
            $endOfWeek = $date->copy()->endOfWeek()->format('d/m/Y');
            $weeks[$value] = "Semana " . $date->format('W') . " ($startOfWeek al $endOfWeek)";
            $date->subWeek();
        }
        return $weeks;
    }

    public function getViewData(): array
    {
        list($startDate, $endDate) = $this->getDateRange();

        // Consulta de vuelos dentro del rango (agrupados comercial y especial, o individuales)
        $vuelosQuery = Vuelo::with('ruta')
            ->whereBetween('fecha_operacion', [$startDate, $endDate]);

        if ($this->selectedFlightType === 'all') {
            $vuelosQuery->whereIn('tipo_vuelo', ['comercial', 'especial']);
        } else {
            $vuelosQuery->where('tipo_vuelo', $this->selectedFlightType);
        }

        if (!empty($this->selectedRouteId)) {
            $vuelosQuery->where('ruta_id', $this->selectedRouteId);
        }

        if (!empty($this->selectedSchedule)) {
            switch ($this->selectedSchedule) {
                case 'morning':
                    $vuelosQuery->whereBetween('hora_despegue', ['06:00:00', '11:59:59']);
                    break;
                case 'afternoon':
                    $vuelosQuery->whereBetween('hora_despegue', ['12:00:00', '17:59:59']);
                    break;
                case 'evening':
                    $vuelosQuery->whereBetween('hora_despegue', ['18:00:00', '23:59:59']);
                    break;
                case 'night':
                    $vuelosQuery->whereBetween('hora_despegue', ['00:00:00', '05:59:59']);
                    break;
            }
        }

        $vuelos = $vuelosQuery->get();

        // IDs de vuelos para consultar servicios
        $vueloIds = $vuelos->pluck('id');

        // Totales globales de vuelos y pax
        $totalPax = $vuelos->sum('total_pax');
        $totalFlights = $vuelos->count();

        // Datos de carga prorrateados para el periodo (solo si no se filtra por horario ni si el tipo es sólo especial)
        $isScheduleFiltered = !empty($this->selectedSchedule);
        $isCargoExcluded = $isScheduleFiltered || ($this->selectedFlightType === 'especial');

        if ($isCargoExcluded) {
            $totalCargoIncome = 0;
            $totalCargoPeso = 0;
        } else {
            $cargoData = \App\Models\Carga::getCargoDataForRange($startDate, $endDate, $this->selectedRouteId ?: null);
            $totalCargoIncome = floatval($cargoData['ingresos']);
            $totalCargoPeso = floatval($cargoData['peso']);
        }

        $totalPassengerIncome = floatval($vuelos->sum('ingreso_total'));
        $totalIncome = $totalPassengerIncome + $totalCargoIncome; // Suma ingresos pasajes + ingresos carga

        $totalFuelCost = floatval($vuelos->sum('costo_combustible'));
        $totalServiceCost = 0; // Servicios SAT independizados a nivel regional (módulo SAT)
        $totalExpenses = $totalFuelCost + $totalServiceCost;
        $totalNetProfit = $totalIncome - $totalExpenses;
        $globalMargin = $totalIncome > 0 ? ($totalNetProfit / $totalIncome) * 100 : 0;
        
        $avgPaxPerFlight = $totalFlights > 0 ? round($totalPax / $totalFlights, 1) : 0;
        $avgRevenuePerFlight = $totalFlights > 0 ? round($totalIncome / $totalFlights, 2) : 0;

        // Nuevas métricas de eficiencia operativa
        $yield = $totalPax > 0 ? round($totalPassengerIncome / $totalPax, 2) : 0;
        $fuelCostPerPax = $totalPax > 0 ? round($totalFuelCost / $totalPax, 2) : 0;

        // Desglose por ruta
        $rutasQuery = Ruta::orderBy('sort_order');
        if (!empty($this->selectedRouteId)) {
            $rutasQuery->where('id', $this->selectedRouteId);
        }
        $rutas = $rutasQuery->get();
        
        $routesData = collect();

        foreach ($rutas as $ruta) {
            $rutaVuelos = $vuelos->where('ruta_id', $ruta->id);
            $flightsCount = $rutaVuelos->count();

            // Fetch cargo data prorated for this range and route
            if ($isCargoExcluded) {
                $cargoPeso = 0;
                $cargoRevenue = 0;
            } else {
                $cargoRouteData = \App\Models\Carga::getCargoDataForRange($startDate, $endDate, $ruta->id);
                $cargoPeso = floatval($cargoRouteData['peso']);
                $cargoRevenue = floatval($cargoRouteData['ingresos']);
            }

            if ($flightsCount > 0 || $cargoRevenue > 0) {
                $pax = $rutaVuelos->sum('total_pax');
                $asientosRuta = $rutaVuelos->sum(fn ($v) => $v->asientos_ocupados);
                $passengerRevenue = floatval($rutaVuelos->sum('ingreso_total'));
                $fuelCost = floatval($rutaVuelos->sum('costo_combustible'));

                $serviceCost = 0; // Independizado a nivel regional

                $totalExpense = $fuelCost + $serviceCost;
                $totalRevenue = $passengerRevenue + $cargoRevenue;
                $netProfit = $totalRevenue - $totalExpense;

                $routesData->push([
                    'ruta_id' => $ruta->id,
                    'ruta_label' => $ruta->ruta_completa,
                    'flights_count' => $flightsCount,
                    'total_pax' => $pax,
                    'cargo_peso' => $cargoPeso,
                    'cargo_revenue' => $cargoRevenue,
                    'revenue' => $passengerRevenue, // passenger revenue
                    'total_revenue' => $totalRevenue,
                    'fuel_cost' => $fuelCost,
                    'service_cost' => $serviceCost,
                    'total_expense' => $totalExpense,
                    'net_profit' => $netProfit,
                    'margin' => $totalRevenue > 0 ? ($netProfit / $totalRevenue) * 100 : 0,
                    'avg_pax' => $flightsCount > 0 ? round($pax / $flightsCount, 1) : 0,
                    'factor_ocupacion' => $flightsCount > 0 ? round(($asientosRuta / ($flightsCount * 70)) * 100, 1) : 0,
                    'revenue_per_pax' => $pax > 0 ? round($totalRevenue / $pax, 2) : 0,
                ]);
            }
        }

        $routesData = $routesData->sortByDesc('net_profit')->values()->toArray();

        // Formatear datos para Chart.js
        $chartLabels = [];
        $chartRevenues = [];
        $chartFuelCosts = [];
        $chartServiceCosts = [];
        $chartProfits = [];
        $chartCargoWeights = [];
        $chartOccupancies = [];

        foreach ($routesData as $rData) {
            $chartLabels[] = $rData['ruta_label'];
            $chartRevenues[] = round($rData['total_revenue'], 2);
            $chartFuelCosts[] = round($rData['fuel_cost'], 2);
            $chartServiceCosts[] = round($rData['service_cost'], 2);
            $chartProfits[] = round($rData['net_profit'], 2);
            $chartCargoWeights[] = round($rData['cargo_peso'], 2);
            $chartOccupancies[] = round($rData['factor_ocupacion'], 1);
        }

        // Encontrar la ruta más rentable y la de mayor ingreso
        $bestRoute = !empty($routesData) ? $routesData[0]['ruta_label'] : 'N/A';
        $bestRouteProfit = !empty($routesData) ? $routesData[0]['net_profit'] : 0;

        $maxRevenueRoute = collect($routesData)->sortByDesc('total_revenue')->first();
        $topRevenueRoute = $maxRevenueRoute ? $maxRevenueRoute['ruta_label'] : 'N/A';
        $topRevenueAmount = $maxRevenueRoute ? $maxRevenueRoute['total_revenue'] : 0;

        $this->dispatch('update-kpi-charts', 
            labels: $chartLabels,
            revenues: $chartRevenues,
            fuelCosts: $chartFuelCosts,
            serviceCosts: $chartServiceCosts,
            profits: $chartProfits,
            cargoWeights: $chartCargoWeights,
            occupancies: $chartOccupancies
        );

        $excludedRouteIds = Ruta::getExcludedOccupancyRouteIds();
        $occupancyVuelos = $vuelos->reject(fn($v) => $v->es_conexion_virtual || in_array($v->ruta_id, $excludedRouteIds));
        $occupancyPax = $occupancyVuelos->sum(fn($v) => $v->asientos_ocupados);
        $occupancyFlightsCount = $occupancyVuelos->count();
        $totalOccupancy = $occupancyFlightsCount > 0 ? round(($occupancyPax / ($occupancyFlightsCount * 70)) * 100, 1) : 0;

        return [
            'startDate' => $startDate,
            'endDate' => $endDate,
            'yield' => $yield,
            'fuelCostPerPax' => $fuelCostPerPax,
            'totalPax' => $totalPax,
            'totalCargoPeso' => $totalCargoPeso,
            'totalCargoIncome' => $totalCargoIncome,
            'totalPassengerIncome' => $totalPassengerIncome,
            'totalIncome' => $totalIncome,
            'totalFuelCost' => $totalFuelCost,
            'totalServiceCost' => $totalServiceCost,
            'totalExpenses' => $totalExpenses,
            'totalNetProfit' => $totalNetProfit,
            'globalMargin' => $globalMargin,
            'totalFlights' => $totalFlights,
            'totalOccupancy' => $totalOccupancy,
            'avgPaxPerFlight' => $avgPaxPerFlight,
            'avgRevenuePerFlight' => $avgRevenuePerFlight,
            'routesData' => $routesData,
            'chartLabels' => $chartLabels,
            'chartRevenues' => $chartRevenues,
            'chartFuelCosts' => $chartFuelCosts,
            'chartServiceCosts' => $chartServiceCosts,
            'chartProfits' => $chartProfits,
            'chartCargoWeights' => $chartCargoWeights,
            'chartOccupancies' => $chartOccupancies,
            'bestRoute' => $bestRoute,
            'bestRouteProfit' => $bestRouteProfit,
            'topRevenueRoute' => $topRevenueRoute,
            'topRevenueAmount' => $topRevenueAmount,
        ];
    }
}
