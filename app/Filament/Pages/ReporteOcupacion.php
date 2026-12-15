<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;
use App\Models\Vuelo;
use App\Models\Ruta;
use Carbon\Carbon;
use Livewire\Attributes\Url;

class ReporteOcupacion extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar';
    protected string $view = 'filament.pages.reporte-ocupacion';
    protected static ?string $title = 'Reporte de Factor Ocupacional';
    protected static ?string $navigationLabel = 'Factor Ocupacional';
    protected static \UnitEnum|string|null $navigationGroup = 'Análisis y KPIs';
    protected static ?int $navigationSort = 4;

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

    public function mount()
    {
        // Obtener la fecha del último vuelo comercial como referencia
        $latestFlight = Vuelo::where('tipo_vuelo', 'comercial')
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
        $latestFlight = Vuelo::where('tipo_vuelo', 'comercial')
            ->orderBy('fecha_operacion', 'desc')
            ->first();
        $refDate = $latestFlight && $latestFlight->fecha_operacion ? $latestFlight->fecha_operacion : Carbon::today();

        $this->filterMode = 'month';
        $this->selectedDay = $refDate->format('Y-m-d');
        $this->selectedWeek = $refDate->copy()->startOfWeek()->format('Y-m-d');
        $this->selectedMonth = $refDate->format('Y-m');
        $this->dateFrom = $refDate->copy()->startOfMonth()->format('Y-m-d');
        $this->dateTo = $refDate->format('Y-m-d');
        $this->selectedRouteId = '';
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

        $excludedRouteIds = Ruta::getExcludedOccupancyRouteIds();

        $vuelosQuery = Vuelo::with(['ruta', 'detalleVueloPasajeros.rutaComercial'])
            ->fisicos()
            ->where('tipo_vuelo', 'comercial')
            ->whereBetween('fecha_operacion', [$startDate, $endDate]);

        if (!empty($this->selectedRouteId)) {
            $vuelosQuery->where('ruta_id', $this->selectedRouteId);
        } else {
            $vuelosQuery->whereNotIn('ruta_id', $excludedRouteIds);
        }

        $vuelos = $vuelosQuery->orderBy('fecha_operacion', 'asc')
            ->orderBy('hora_despegue', 'asc')
            ->get();

        // Totales (Asientos ocupados = propios sin INF + tránsito sentado, base 70 asientos)
        $totalFlights = $vuelos->count();
        $totalPropios = (int) $vuelos->sum('total_pax');
        $totalInfantes = (int) $vuelos->sum('pax_infantes');
        $totalTransito = (int) $vuelos->sum('pax_transito');
        $totalPax = (int) $vuelos->sum(fn($v) => $v->asientos_ocupados);
        $totalCapacity = $totalFlights * 70;
        $globalOccupancy = $totalCapacity > 0 ? round(($totalPax / $totalCapacity) * 100, 1) : 0;

        // Tendencia temporal
        $trendData = [];
        $groupedByDate = $vuelos->groupBy(fn($v) => $v->fecha_operacion->format('Y-m-d'));
        foreach ($groupedByDate as $date => $dateFlights) {
            $datePax = $dateFlights->sum(fn($v) => $v->asientos_ocupados);
            $dateCapacity = $dateFlights->count() * 70;
            $dateOccupancy = $dateCapacity > 0 ? round(($datePax / $dateCapacity) * 100, 1) : 0;
            $trendData[$date] = $dateOccupancy;
        }

        ksort($trendData);
        $chartTrendLabels = array_keys($trendData);
        $chartTrendLabelsFormatted = array_map(fn($d) => Carbon::parse($d)->format('d/m/Y'), $chartTrendLabels);
        $chartTrendValues = array_values($trendData);

        // Desglose por ruta física
        $rutasQuery = Ruta::orderBy('sort_order');
        if (empty($this->selectedRouteId)) {
            $rutasQuery->whereNotIn('id', $excludedRouteIds);
        }
        $rutas = $rutasQuery->get();
        $routesData = [];
        foreach ($rutas as $ruta) {
            $rutaVuelos = $vuelos->where('ruta_id', $ruta->id);
            $flightsCount = $rutaVuelos->count();
            if ($flightsCount > 0 || !empty($this->selectedRouteId)) {
                if ($flightsCount > 0) {
                    $pax = $rutaVuelos->sum(fn($v) => $v->asientos_ocupados);
                    $capacity = $flightsCount * 70;
                    $occupancy = round(($pax / $capacity) * 100, 1);
                    $routesData[] = [
                        'ruta_label' => $ruta->ruta_completa,
                        'flights_count' => $flightsCount,
                        'total_pax' => $pax,
                        'capacity' => $capacity,
                        'factor_ocupacion' => $occupancy,
                    ];
                }
            }
        }

        // Formatear datos de ruta para gráfico
        $chartRouteLabels = array_column($routesData, 'ruta_label');
        $chartRouteValues = array_column($routesData, 'factor_ocupacion');

        // Detalles de vuelos cronológicos (con desglose Propios / Tránsito / Asientos Ocupados sin INF)
        $vuelosDetalle = $vuelos->map(function ($v) {
            $propios = (int) ($v->total_pax ?? 0);
            $infantes = (int) ($v->pax_infantes ?? 0);
            $transito = (int) ($v->pax_transito ?? 0);
            $asientos = $v->asientos_ocupados;
            $desglose = $v->getDesglosePropioPorRuta();
            $desgloseTxt = !empty($desglose)
                ? collect($desglose)->map(fn($d) => "{$d['pax']} {$d['label']}")->implode(' · ')
                : '';

            return [
                'numero_vuelo' => $v->numero_vuelo,
                'fecha_operacion' => $v->fecha_operacion->format('d/m/Y'),
                'hora_despegue' => $v->hora_despegue ? Carbon::parse($v->hora_despegue)->format('H:i') : '—',
                'ruta_label' => $v->ruta ? "{$v->ruta->origen} → {$v->ruta->destino}" : '—',
                'propios' => $propios,
                'infantes' => $infantes,
                'desglose_txt' => $desgloseTxt,
                'transito' => $transito,
                'detalle_transito' => $v->detalle_transito,
                'total_pax' => $asientos,
                'factor_ocupacion' => round(($asientos / 70) * 100, 1),
            ];
        })->toArray();

        // Agrupar por hora de despegue (bloques de hora: '08:00', '09:00', etc.)
        $hourlyData = [];
        foreach ($vuelos as $v) {
            if (empty($v->hora_despegue)) {
                continue;
            }
            $hourKey = substr($v->hora_despegue, 0, 2) . ':00';
            if (!isset($hourlyData[$hourKey])) {
                $hourlyData[$hourKey] = [
                    'hora' => $hourKey,
                    'flights_count' => 0,
                    'total_pax' => 0,
                ];
            }
            $hourlyData[$hourKey]['flights_count']++;
            $hourlyData[$hourKey]['total_pax'] += $v->asientos_ocupados;
        }

        foreach ($hourlyData as $key => $data) {
            $capacity = $data['flights_count'] * 70;
            $hourlyData[$key]['capacity'] = $capacity;
            $hourlyData[$key]['factor_ocupacion'] = $capacity > 0 ? round(($data['total_pax'] / $capacity) * 100, 1) : 0;
        }

        $hourlyLlenos = collect($hourlyData)->sortByDesc('factor_ocupacion')->values()->toArray();
        $hourlyVacios = collect($hourlyData)->sortBy('factor_ocupacion')->values()->toArray();

        // Despachar evento para actualizar gráficos Chart.js en la vista reactivamente
        $this->dispatch(
            'update-occupancy-charts',
            trendLabels: $chartTrendLabelsFormatted,
            trendValues: $chartTrendValues,
            routeLabels: $chartRouteLabels,
            routeValues: $chartRouteValues
        );

        return [
            'startDate' => $startDate,
            'endDate' => $endDate,
            'totalFlights' => $totalFlights,
            'totalPropios' => $totalPropios,
            'totalInfantes' => $totalInfantes,
            'totalTransito' => $totalTransito,
            'totalPax' => $totalPax,
            'totalCapacity' => $totalCapacity,
            'globalOccupancy' => $globalOccupancy,
            'routesData' => $routesData,
            'vuelosDetalle' => $vuelosDetalle,
            'chartTrendLabels' => $chartTrendLabelsFormatted,
            'chartTrendValues' => $chartTrendValues,
            'chartRouteLabels' => $chartRouteLabels,
            'chartRouteValues' => $chartRouteValues,
            'hourlyLlenos' => $hourlyLlenos,
            'hourlyVacios' => $hourlyVacios,
        ];
    }
}
