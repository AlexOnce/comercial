<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;
use App\Models\Vuelo;
use App\Models\Ruta;
use Carbon\Carbon;
use Livewire\Attributes\Url;

class ReporteCharter extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-presentation-chart-bar';
    protected string $view = 'filament.pages.reporte-charter';
    protected static ?string $title = 'Vuelos Chárter';
    protected static ?string $navigationLabel = 'Vuelos Chárter';
    protected static \UnitEnum|string|null $navigationGroup = 'Análisis y KPIs';
    protected static ?int $navigationSort = 3;

    public static function canAccess(): bool
    {
        return auth()->user()?->isAdmin() || auth()->user()?->isCharter() || auth()->user()?->isConsulta() || auth()->user()?->isRevisor();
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

    public function mount()
    {
        // Obtener la fecha del último vuelo chárter como referencia, o hoy
        $latestFlight = Vuelo::where('tipo_vuelo', 'charter')
            ->orderBy('fecha_operacion', 'desc')
            ->first();
        $refDate = $latestFlight && $latestFlight->fecha_operacion ? $latestFlight->fecha_operacion : Carbon::today();

        if (empty($this->selectedDay)) {
            $this->selectedDay = $refDate->format('Y-m-d');
        }
        if (empty($this->selectedWeek)) {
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
        $latestFlight = Vuelo::where('tipo_vuelo', 'charter')
            ->orderBy('fecha_operacion', 'desc')
            ->first();
        $refDate = $latestFlight && $latestFlight->fecha_operacion ? $latestFlight->fecha_operacion : Carbon::today();

        $this->filterMode = 'month';
        $this->selectedDay = $refDate->format('Y-m-d');
        $this->selectedWeek = $refDate->copy()->startOfWeek()->format('Y-m-d');
        $this->selectedMonth = $refDate->format('Y-m');
        $this->dateFrom = $refDate->copy()->startOfMonth()->format('Y-m-d');
        $this->dateTo = $refDate->format('Y-m-d');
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
        $date = Carbon::today()->addWeeks(2);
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

        $query = Vuelo::with('ruta')
            ->where('tipo_vuelo', 'charter')
            ->whereBetween('fecha_operacion', [$startDate, $endDate]);

        $vuelos = $query->orderBy('fecha_operacion', 'desc')->get();
        $vueloIds = $vuelos->pluck('id');

        // Contratos del período
        $contracts = \App\Models\ContratoCharter::whereBetween('fecha_contrato', [$startDate, $endDate])
            ->orderBy('fecha_contrato', 'desc')
            ->get();
        $totalContracts = $contracts->count();

        // Totales globales
        $totalFlights = $vuelos->count();
        $totalPax = $vuelos->sum('total_pax');
        $totalIncome = floatval($contracts->sum('monto_total'));
        $totalFuelCost = floatval($vuelos->sum('costo_combustible'));
        $totalServiceCost = 0; // Independizado a nivel regional
        $totalExpenses = $totalFuelCost + $totalServiceCost;
        $totalNetProfit = $totalIncome - $totalExpenses;
        $globalMargin = $totalIncome > 0 ? ($totalNetProfit / $totalIncome) * 100 : 0;

        $avgRevenuePerContract = $totalContracts > 0 ? round($totalIncome / $totalContracts, 2) : 0;

        // Desglose de contratos para la tabla
        $contractsData = $contracts->map(function ($contract) {
            return [
                'id' => $contract->id,
                'numero_contrato' => $contract->numero_contrato,
                'cliente' => $contract->cliente,
                'fecha_contrato' => $contract->fecha_contrato?->format('d/m/Y') ?? '—',
                'monto_total' => floatval($contract->monto_total),
            ];
        })->toArray();

        // Desglose detallado de los vuelos chárter para la tabla (Egresos)
        $flightsData = $vuelos->map(function ($flight) {
            $serviciosCosto = floatval($flight->services->sum('pivot.total_amount'));
            $gastos = floatval($flight->costo_combustible ?? 0) + $serviciosCosto;

            return [
                'id' => $flight->id,
                'numero_vuelo' => $flight->numero_vuelo,
                'tipo_vuelo' => $flight->tipo_vuelo,
                'fecha_operacion' => $flight->fecha_operacion?->format('d/m/Y') ?? '—',
                'ruta_label' => $flight->ruta ? "{$flight->ruta->origen} ➔ {$flight->ruta->destino}" : '—',
                'pax' => $flight->total_pax,
                'fuel_cost' => floatval($flight->costo_combustible ?? 0),
                'service_cost' => $serviciosCosto,
                'total_expense' => $gastos,
            ];
        })->toArray();

        return [
            'startDate' => $startDate,
            'endDate' => $endDate,
            'totalFlights' => $totalFlights,
            'totalPax' => $totalPax,
            'totalIncome' => $totalIncome,
            'totalFuelCost' => $totalFuelCost,
            'totalServiceCost' => $totalServiceCost,
            'totalExpenses' => $totalExpenses,
            'totalNetProfit' => $totalNetProfit,
            'globalMargin' => $globalMargin,
            'totalContracts' => $totalContracts,
            'avgRevenuePerContract' => $avgRevenuePerContract,
            'contractsData' => $contractsData,
            'flightsData' => $flightsData,
        ];
    }
}
