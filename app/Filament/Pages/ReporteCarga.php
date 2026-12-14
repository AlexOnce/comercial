<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;
use App\Models\Ruta;
use App\Models\Carga;
use Carbon\Carbon;
use Livewire\Attributes\Url;

class ReporteCarga extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-presentation-chart-bar';
    protected string $view = 'filament.pages.reporte-carga';
    protected static ?string $title = 'Reporte de Carga';
    protected static ?string $navigationLabel = 'Reporte Carga';
    protected static \UnitEnum|string|null $navigationGroup = 'Control de Carga';
    protected static ?int $navigationSort = 2;

    public static function canAccess(): bool
    {
        return auth()->user()?->isAdmin() || auth()->user()?->isCarga() || auth()->user()?->isConsulta();
    }

    #[Url(as: 'anio')]
    public $selectedYear = '2026';

    #[Url(as: 'mes')]
    public $selectedMonth = 'all';

    public function mount()
    {
        $latest = Carga::orderBy('anio', 'desc')->orderBy('mes', 'desc')->first();
        if ($latest) {
            $this->selectedYear = (string) $latest->anio;
        } else {
            $this->selectedYear = date('Y');
        }
        if (empty($this->selectedMonth)) {
            $this->selectedMonth = 'all';
        }
    }

    public function resetFilters()
    {
        $latest = Carga::orderBy('anio', 'desc')->orderBy('mes', 'desc')->first();
        $this->selectedYear = $latest ? (string) $latest->anio : date('Y');
        $this->selectedMonth = 'all';
    }

    public function getViewData(): array
    {
        $year = intval($this->selectedYear ?: date('Y'));

        $allMonths = [
            1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
            5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
            9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre'
        ];

        $rutas = Ruta::orderBy('sort_order')->get();
        $cargas = Carga::where('anio', $year)->get();

        if ($this->selectedMonth !== 'all' && is_numeric($this->selectedMonth)) {
            $monthNum = intval($this->selectedMonth);
            $months = isset($allMonths[$monthNum]) ? [$monthNum => $allMonths[$monthNum]] : $allMonths;
            $startDate = Carbon::createFromDate($year, $monthNum, 1)->startOfMonth()->format('Y-m-d');
            $endDate = Carbon::createFromDate($year, $monthNum, 1)->endOfMonth()->format('Y-m-d');
        } else {
            $activeMonthNumbers = $cargas->pluck('mes')->unique()->sort()->toArray();
            if (empty($activeMonthNumbers)) {
                $months = $allMonths;
            } else {
                $months = array_intersect_key($allMonths, array_flip($activeMonthNumbers));
            }
            $startDate = Carbon::createFromDate($year, 1, 1)->startOfYear()->format('Y-m-d');
            $endDate = Carbon::createFromDate($year, 12, 31)->endOfYear()->format('Y-m-d');
        }

        $cargasGrouped = $cargas->groupBy(fn($item) => "{$item->ruta_id}-{$item->mes}");

        $matrix = [];
        $totalsByMonth = [];
        foreach ($months as $num => $name) {
            $totalsByMonth[$num] = ['peso' => 0, 'ingresos' => 0];
        }
        $grandTotal = ['peso' => 0, 'ingresos' => 0];

        foreach ($rutas as $ruta) {
            $routeRow = [
                'ruta' => $ruta,
                'months' => [],
                'total_peso' => 0,
                'total_ingresos' => 0,
            ];

            foreach ($months as $num => $name) {
                $key = "{$ruta->id}-{$num}";
                $cargoRecord = $cargasGrouped->get($key)?->first();

                $peso = $cargoRecord ? floatval($cargoRecord->peso_kg) : 0;
                $ingresos = $cargoRecord ? floatval($cargoRecord->ingresos_bs) : 0;

                $routeRow['months'][$num] = [
                    'peso' => $peso,
                    'ingresos' => $ingresos,
                ];

                $routeRow['total_peso'] += $peso;
                $routeRow['total_ingresos'] += $ingresos;

                $totalsByMonth[$num]['peso'] += $peso;
                $totalsByMonth[$num]['ingresos'] += $ingresos;
            }

            $grandTotal['peso'] += $routeRow['total_peso'];
            $grandTotal['ingresos'] += $routeRow['total_ingresos'];

            $matrix[] = $routeRow;
        }

        $bestRoute = 'N/A';
        $bestRouteIncome = 0;
        foreach ($matrix as $row) {
            if ($row['total_ingresos'] > $bestRouteIncome) {
                $bestRouteIncome = $row['total_ingresos'];
                $bestRoute = $row['ruta']->ruta_completa;
            }
        }

        return [
            'matrix' => $matrix,
            'months' => $months,
            'selectedYear' => $year,
            'selectedMonth' => $this->selectedMonth,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'totalsByMonth' => $totalsByMonth,
            'grandTotal' => $grandTotal,
            'bestRoute' => $bestRoute,
            'bestRouteIncome' => $bestRouteIncome,
        ];
    }
}
