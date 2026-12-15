<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;

class MovimientoPasajeros extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-table-cells';
    protected string $view = 'filament.pages.movimiento-pasajeros';
    protected static ?string $title = 'Reporte de Pasajeros';
    protected static ?string $navigationLabel = 'Reporte Pasajeros';
    protected static \UnitEnum|string|null $navigationGroup = 'Control de Pasajeros';
    protected static ?int $navigationSort = 2;

    public static function canAccess(): bool
    {
        return auth()->user()?->isAdmin() || auth()->user()?->isComercial() || auth()->user()?->isConsulta();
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
        $latestFlight = \App\Models\Vuelo::orderBy('fecha_operacion', 'desc')->first();
        $refDate = $latestFlight && $latestFlight->fecha_operacion ? $latestFlight->fecha_operacion : \Carbon\Carbon::today();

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
        $latestFlight = \App\Models\Vuelo::orderBy('fecha_operacion', 'desc')->first();
        $refDate = $latestFlight && $latestFlight->fecha_operacion ? $latestFlight->fecha_operacion : \Carbon\Carbon::today();

        $this->filterMode = 'month';
        $this->selectedDay = $refDate->format('Y-m-d');
        $this->selectedWeek = $refDate->copy()->startOfWeek()->format('Y-m-d');
        $this->selectedMonth = $refDate->format('Y-m');
        $this->dateFrom = $refDate->copy()->startOfMonth()->format('Y-m-d');
        $this->dateTo = $refDate->format('Y-m-d');
    }

    public function getDateRange(): array
    {
        $startDate = \Carbon\Carbon::today()->startOfMonth()->format('Y-m-d');
        $endDate = \Carbon\Carbon::today()->endOfMonth()->format('Y-m-d');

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
                        $start = \Carbon\Carbon::createFromFormat('Y-m-d', $this->selectedWeek)->startOfWeek();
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
                    $startDate = \Carbon\Carbon::createFromDate($year, $month, 1)->startOfMonth()->format('Y-m-d');
                    $endDate = \Carbon\Carbon::createFromDate($year, $month, 1)->endOfMonth()->format('Y-m-d');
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
        $date = \Carbon\Carbon::today()->addWeeks(2);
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

        $vuelos = \App\Models\Vuelo::with(['ruta', 'detalleVueloPasajeros.tipoPasajero'])
            ->where('tipo_vuelo', 'comercial')
            ->whereBetween('fecha_operacion', [$startDate, $endDate])
            ->orderBy('fecha_operacion', 'desc')
            ->get();

        $vuelosIds = $vuelos->pluck('id')->toArray();
        $grupos = \App\Models\GrupoTarifario::with('clasesTarifarias')->orderBy('sort')->get();
        $tipos = \App\Models\TipoPasajero::all()->keyBy('id');
        
        // Optimización: traer solo los detalles de los vuelos del período seleccionado
        $detalles = \App\Models\DetalleVueloPasajero::whereIn('vuelo_id', $vuelosIds)->get();
        $detallesAgrupados = $detalles->groupBy(fn($item) => "{$item->vuelo_id}-{$item->clase_tarifaria_id}-{$item->tipo_pasajero_id}");
        
        $clasesConfig = [];
        foreach (\App\Models\ClaseTarifaria::all() as $clase) {
            $tiposIds = \App\Models\Tarifa::where('clase_tarifaria_id', $clase->id)->pluck('tipo_pasajero_id')->unique()->toArray();
            $tiposFiltrados = $tipos->only($tiposIds);
            // DESCUENTO (clase S): solo SENIOR y DISC, excluir ADT
            if ($clase->letra === 'S') {
                $tiposFiltrados = $tiposFiltrados->filter(fn($t) => in_array($t->codigo, ['SENIOR','DISC']));
            }
            $clasesConfig[$clase->id] = $tiposFiltrados->groupBy('codigo');
        }

        $tarifasRaw = \App\Models\Tarifa::all();
        $tarifasMap = [];
        foreach ($tarifasRaw as $t) {
            $tarifasMap["{$t->ruta_id}-{$t->clase_tarifaria_id}-{$t->tipo_pasajero_id}"] = floatval($t->precio_boleto);
        }

        // Cálculos para KPIs globales
        $totalPax = 0;
        $totalConDua = 0;
        $totalSinDua = 0;
        $totalFlights = $vuelos->count();

        foreach ($vuelos as $vuelo) {
            foreach ($vuelo->detalleVueloPasajeros as $det) {
                $rutaTarifaId = $det->ruta_comercial_id ?? $vuelo->ruta_id;
                $keyTarifa = "{$rutaTarifaId}-{$det->clase_tarifaria_id}-{$det->tipo_pasajero_id}";
                $precioBoleto = $det->precio_unitario !== null
                    ? floatval($det->precio_unitario)
                    : ($tarifasMap[$keyTarifa] ?? 0);
                $codigoTipo = $det->tipoPasajero ? trim(strtoupper($det->tipoPasajero->codigo)) : '';
                $esInfante = ($codigoTipo === 'INF');
                $precioSinDua = $precioBoleto;
                $precioConDua = $esInfante ? $precioBoleto : ($precioBoleto + 15);
                
                $totalPax += $det->cantidad;
                $totalConDua += $precioConDua * $det->cantidad;
                $totalSinDua += $precioSinDua * $det->cantidad;
            }
        }

        return [
            'vuelos' => $vuelos,
            'grupos' => $grupos,
            'clasesConfig' => $clasesConfig,
            'detalles' => $detallesAgrupados,
            'tarifasMap' => $tarifasMap,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'kpiTotalPax' => $totalPax,
            'kpiTotalFlights' => $totalFlights,
            'kpiTotalConDua' => $totalConDua,
            'kpiTotalSinDua' => $totalSinDua,
        ];
    }
}
