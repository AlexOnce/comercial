<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;
use App\Models\Vuelo;
use App\Models\Ruta;
use Carbon\Carbon;
use Livewire\Attributes\Url;

class ReporteEspecial extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-presentation-chart-bar';
    protected string $view = 'filament.pages.reporte-especial';
    protected static ?string $title = 'Vuelos Especiales';
    protected static ?string $navigationLabel = 'Vuelos Especiales';
    protected static \UnitEnum|string|null $navigationGroup = 'Análisis y KPIs';
    protected static ?int $navigationSort = 2;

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

    public function mount()
    {
        // Obtener la fecha del último vuelo especial como referencia, o hoy
        $latestFlight = Vuelo::where('tipo_vuelo', 'especial')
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
        $latestFlight = Vuelo::where('tipo_vuelo', 'especial')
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
            ->where('tipo_vuelo', 'especial')
            ->whereBetween('fecha_operacion', [$startDate, $endDate]);

        $vuelos = $query->orderBy('fecha_operacion', 'desc')->get();
        $vueloIds = $vuelos->pluck('id');

        // Totales globales
        $totalFlights = $vuelos->count();
        $totalPax = $vuelos->sum('total_pax');
        $totalIncome = floatval($vuelos->sum('ingreso_total'));
        $totalFuelCost = floatval($vuelos->sum('costo_combustible'));
        $totalServiceCost = 0; // Independizado a nivel regional
        $totalExpenses = $totalFuelCost + $totalServiceCost;
        $totalNetProfit = $totalIncome - $totalExpenses;
        $globalMargin = $totalIncome > 0 ? ($totalNetProfit / $totalIncome) * 100 : 0;

        $avgRevenuePerFlight = $totalFlights > 0 ? round($totalIncome / $totalFlights, 2) : 0;

        // Desglose detallado de los vuelos especiales para la tabla
        $flightsData = $vuelos->map(function ($flight) {
            $serviciosCosto = 0; // Independizado a nivel regional
            $gastos = floatval($flight->costo_combustible ?? 0) + $serviciosCosto;
            $utilidad = floatval($flight->ingreso_total) - $gastos;

            return [
                'id' => $flight->id,
                'numero_vuelo' => $flight->numero_vuelo,
                'tipo_vuelo' => $flight->tipo_vuelo,
                'fecha_operacion' => $flight->fecha_operacion?->format('d/m/Y') ?? '—',
                'ruta_label' => $flight->ruta ? "{$flight->ruta->origen} ➔ {$flight->ruta->destino}" : '—',
                'pax' => $flight->total_pax,
                'revenue' => floatval($flight->ingreso_total),
                'fuel_cost' => floatval($flight->costo_combustible ?? 0),
                'service_cost' => $serviciosCosto,
                'total_expense' => $gastos,
                'net_profit' => $utilidad,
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
            'avgRevenuePerFlight' => $avgRevenuePerFlight,
            'flightsData' => $flightsData,
        ];
    }
}
