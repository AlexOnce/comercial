<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;
use App\Models\Vuelo;
use App\Models\Ruta;
use Carbon\Carbon;
use Livewire\Attributes\Url;

class TraficoTarifas extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-chart-pie';
    protected string $view = 'filament.pages.trafico-tarifas';
    protected static ?string $title = 'Tráfico de Pasajeros y Preferencias Tarifarias';
    protected static ?string $navigationLabel = 'Tráfico y Tarifas';
    protected static \UnitEnum|string|null $navigationGroup = 'Análisis y KPIs';
    protected static ?int $navigationSort = 5;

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

        // Consulta de vuelos dentro del rango (agrupados comercial y especial, o individuales; excluye chárter)
        $vuelosQuery = Vuelo::with('ruta')
            ->whereBetween('fecha_operacion', [$startDate, $endDate]);

        if ($this->selectedFlightType === 'all') {
            $vuelosQuery->whereIn('tipo_vuelo', ['comercial', 'especial']);
        } else {
            $vuelosQuery->where('tipo_vuelo', $this->selectedFlightType);
        }

        $vuelos = $vuelosQuery->get();

        $totalPax = $vuelos->sum('total_pax');
        $totalVuelos = $vuelos->count();

        // Agrupación y desglose de afluencia por ruta
        $routesData = $vuelos->groupBy('ruta_id')
            ->map(function ($items) {
                $first = $items->first();
                $rutaLabel = $first && $first->ruta ? $first->ruta->ruta_completa : 'Sin Ruta';
                $flightsCount = $items->count();
                $totalPaxRoute = $items->sum('total_pax');
                $asientosRoute = $items->sum(fn ($v) => $v->asientos_ocupados);

                return [
                    'ruta_label' => $rutaLabel,
                    'flights_count' => $flightsCount,
                    'total_pax' => $totalPaxRoute,
                    'avg_pax' => $flightsCount > 0 ? round($totalPaxRoute / $flightsCount, 1) : 0,
                    'factor_ocupacion' => $flightsCount > 0 ? round(($asientosRoute / ($flightsCount * 70)) * 100, 1) : 0,
                ];
            })
            ->sortByDesc('total_pax')
            ->values()
            ->toArray();

        // Preferencias por Grupo Tarifario y Categoría de Pasajero
        $vuelosIds = $vuelos->pluck('id')->toArray();
        $grupoTarifarioDistribucion = [];
        $tipoPasajeroDistribucion = [];
        $chartPaxCatLabels = [];
        $chartPaxCatQuantities = [];

        if (!empty($vuelosIds)) {
            $detalles = \App\Models\DetalleVueloPasajero::with(['claseTarifaria.grupoTarifario', 'tipoPasajero'])
                ->whereIn('vuelo_id', $vuelosIds)
                ->get();

            $groupedDetalles = $detalles->groupBy(function ($detalle) {
                return $detalle->claseTarifaria && $detalle->claseTarifaria->grupoTarifario
                    ? $detalle->claseTarifaria->grupoTarifario->nombre
                    : 'Sin Grupo';
            });

            $totalPasajesVendidos = $detalles->sum('cantidad');

            $grupoTarifarioDistribucion = $groupedDetalles->map(function ($items) use ($totalPasajesVendidos) {
                $cantidad = $items->sum('cantidad');
                $porcentaje = $totalPasajesVendidos > 0 ? ($cantidad / $totalPasajesVendidos) * 100 : 0;
                return [
                    'nombre' => $items->first()->claseTarifaria->grupoTarifario->nombre ?? 'Sin Grupo',
                    'cantidad' => $cantidad,
                    'porcentaje' => round($porcentaje, 1),
                ];
            })->sortByDesc('cantidad')->values()->toArray();

            // Distribución por Tipo de Pasajero (Adulto, Niño, Infante)
            $groupedPasajeros = $detalles->groupBy(function ($detalle) {
                return $detalle->tipoPasajero ? $detalle->tipoPasajero->descripcion : 'Sin Categoría';
            });

            $tipoPasajeroDistribucion = $groupedPasajeros->map(function ($items) use ($totalPasajesVendidos) {
                $cantidad = $items->sum('cantidad');
                $porcentaje = $totalPasajesVendidos > 0 ? ($cantidad / $totalPasajesVendidos) * 100 : 0;
                return [
                    'nombre' => $items->first()->tipoPasajero->descripcion ?? 'Sin Categoría',
                    'cantidad' => $cantidad,
                    'porcentaje' => round($porcentaje, 1),
                ];
            })->sortByDesc('cantidad')->values()->toArray();

            foreach ($tipoPasajeroDistribucion as $tp) {
                $chartPaxCatLabels[] = $tp['nombre'];
                $chartPaxCatQuantities[] = $tp['cantidad'];
            }
        }

        // Formatear datos de Rutas para Gráfico de Afluencia (Chart.js)
        $chartLabels = [];
        $chartAvgPax = [];
        $chartTotalPax = [];
        $chartFactorOcupacion = [];

        foreach ($routesData as $rData) {
            $chartLabels[] = $rData['ruta_label'];
            $chartAvgPax[] = $rData['avg_pax'];
            $chartTotalPax[] = $rData['total_pax'];
            $chartFactorOcupacion[] = $rData['factor_ocupacion'];
        }

        // Formatear datos de Grupos para Gráfico de Torta (Chart.js)
        $chartGtLabels = [];
        $chartGtQuantities = [];

        foreach ($grupoTarifarioDistribucion as $gt) {
            $chartGtLabels[] = $gt['nombre'];
            $chartGtQuantities[] = $gt['cantidad'];
        }

        $this->dispatch('update-trafico-charts', 
            labels: $chartLabels,
            avgPax: $chartAvgPax,
            totalPax: $chartTotalPax,
            factorOcupacion: $chartFactorOcupacion,
            gtLabels: $chartGtLabels,
            gtQuantities: $chartGtQuantities,
            paxCatLabels: $chartPaxCatLabels,
            paxCatQuantities: $chartPaxCatQuantities
        );

        $excludedRouteIds = Ruta::getExcludedOccupancyRouteIds();
        $occupancyVuelos = $vuelos->reject(fn($v) => $v->es_conexion_virtual || in_array($v->ruta_id, $excludedRouteIds));
        $occupancyPax = $occupancyVuelos->sum(fn($v) => $v->asientos_ocupados);
        $occupancyFlightsCount = $occupancyVuelos->count();
        $totalOccupancy = $occupancyFlightsCount > 0 ? round(($occupancyPax / ($occupancyFlightsCount * 70)) * 100, 1) : 0;

        return [
            'startDate' => $startDate,
            'endDate' => $endDate,
            'totalPax' => $totalPax,
            'totalVuelos' => $totalVuelos,
            'totalOccupancy' => $totalOccupancy,
            'routesData' => $routesData,
            'grupoTarifarioDistribucion' => $grupoTarifarioDistribucion,
            'tipoPasajeroDistribucion' => $tipoPasajeroDistribucion,
            'chartLabels' => $chartLabels,
            'chartAvgPax' => $chartAvgPax,
            'chartTotalPax' => $chartTotalPax,
            'chartFactorOcupacion' => $chartFactorOcupacion,
            'chartGtLabels' => $chartGtLabels,
            'chartGtQuantities' => $chartGtQuantities,
            'chartPaxCatLabels' => $chartPaxCatLabels,
            'chartPaxCatQuantities' => $chartPaxCatQuantities,
        ];
    }
}
