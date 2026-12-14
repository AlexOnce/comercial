<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;
use App\Models\Vuelo;
use App\Models\Ruta;
use App\Models\RegistroCombustible;
use Carbon\Carbon;
use Livewire\Attributes\Url;
use Livewire\WithPagination;

class ReporteCombustible extends Page
{
    use WithPagination;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-presentation-chart-bar';
    protected string $view = 'filament.pages.reporte-combustible';
    protected static ?string $title = 'Reporte de Combustible';
    protected static ?string $navigationLabel = 'Reporte Combustible';
    protected static \UnitEnum|string|null $navigationGroup = 'Control de Combustible';
    protected static ?int $navigationSort = 3;

    public static function canAccess(): bool
    {
        return auth()->user()?->isAdmin() || auth()->user()?->isCombustible() || auth()->user()?->isConsulta();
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

    #[Url(as: 'vuelo')]
    public $flightNumber = '';

    #[Url(as: 'ruta')]
    public $rutaId = '';

    #[Url(as: 'por_pagina')]
    public int $perPage = 25;

    public function updatedFilterMode(): void { $this->resetPage(); }
    public function updatedSelectedDay(): void { $this->resetPage(); }
    public function updatedSelectedWeek(): void { $this->resetPage(); }
    public function updatedSelectedMonth(): void { $this->resetPage(); }
    public function updatedDateFrom(): void { $this->resetPage(); }
    public function updatedDateTo(): void { $this->resetPage(); }
    public function updatedFlightNumber(): void { $this->resetPage(); }
    public function updatedRutaId(): void { $this->resetPage(); }
    public function updatedPerPage(): void { $this->resetPage(); }

    public function mount()
    {
        $latestFlight = Vuelo::orderBy('fecha_operacion', 'desc')->first();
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
        $latestFlight = Vuelo::orderBy('fecha_operacion', 'desc')->first();
        $refDate = $latestFlight && $latestFlight->fecha_operacion ? $latestFlight->fecha_operacion : Carbon::today();

        $this->filterMode = 'month';
        $this->selectedDay = $refDate->format('Y-m-d');
        $this->selectedWeek = $refDate->copy()->startOfWeek()->format('Y-m-d');
        $this->selectedMonth = $refDate->format('Y-m');
        $this->dateFrom = $refDate->copy()->startOfMonth()->format('Y-m-d');
        $this->dateTo = $refDate->format('Y-m-d');
        $this->flightNumber = '';
        $this->rutaId = '';
        $this->resetPage();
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

        $query = RegistroCombustible::with(['vuelo', 'vuelo.ruta'])
            ->join('vuelos', 'registros_combustible.vuelo_id', '=', 'vuelos.id')
            ->select('registros_combustible.*')
            ->orderBy('vuelos.fecha_operacion', 'desc')
            ->whereHas('vuelo', function ($q) use ($startDate, $endDate) {
                $q->whereBetween('fecha_operacion', [$startDate, $endDate]);
                if ($this->flightNumber) {
                    $q->where('numero_vuelo', 'like', "%{$this->flightNumber}%");
                }
                if ($this->rutaId) {
                    $q->where('ruta_id', $this->rutaId);
                }
            });

        // Obtener todos los registros sin paginar para los cálculos globales y gráficos
        $todosLosRegistros = (clone $query)->get();

        $totalLitros = $todosLosRegistros->sum('cantidad_suministrada_gls');
        $totalCosto = $todosLosRegistros->sum('total_combustible');
        $totalVuelos = $todosLosRegistros->count();
        $promedioLitrosVuelo = $totalVuelos > 0 ? ($totalLitros / $totalVuelos) : 0;

        // Agrupación para gráficos por Ruta Comercial
        $chartData = $todosLosRegistros->groupBy(function ($r) {
            return $r->vuelo?->ruta?->ruta_completa ?? 'Sin Ruta';
        })->map(function ($group) {
            return [
                'litros' => floatval($group->sum('cantidad_suministrada_gls')),
                'costo' => floatval($group->sum('total_combustible')),
            ];
        });

        $chartLabels = $chartData->keys()->toArray();
        $chartLitros = $chartData->pluck('litros')->toArray();
        $chartCostos = $chartData->pluck('costo')->toArray();

        $this->dispatch('update-combustible-charts', 
            labels: $chartLabels,
            litros: $chartLitros,
            costos: $chartCostos
        );

        $rutas = Ruta::all();
        
        // Paginación limpia e independiente para el listado detallado
        $registrosPaginados = (clone $query)->paginate($this->perPage);

        return [
            'registros' => $registrosPaginados,
            'rutas' => $rutas,
            'totalLitros' => $totalLitros,
            'totalCosto' => $totalCosto,
            'totalVuelos' => $totalVuelos,
            'promedioLitrosVuelo' => $promedioLitrosVuelo,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'chartLabels' => $chartLabels,
            'chartLitros' => $chartLitros,
            'chartCostos' => $chartCostos,
        ];
    }
}
