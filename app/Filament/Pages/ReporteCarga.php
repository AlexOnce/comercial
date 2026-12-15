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

        $cargas = Carga::with('ruta')->where('anio', $year)->get();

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

        // Agrupar por par único Origen → Destino (sin transbordos/vía) y omitir rutas sin registros
        $cargasPorPar = [];
        foreach ($cargas as $cargo) {
            if (!$cargo->ruta) {
                continue;
            }
            $m = (int) $cargo->mes;
            if (!isset($months[$m])) {
                continue;
            }
            $ori = strtoupper((string) $cargo->ruta->origen);
            $dst = strtoupper((string) $cargo->ruta->destino);
            $pairKey = "{$ori} → {$dst}";

            if (!isset($cargasPorPar[$pairKey])) {
                $cargasPorPar[$pairKey] = [
                    'origen' => $ori,
                    'destino' => $dst,
                    'label' => $pairKey,
                    'months' => [],
                    'total_peso' => 0.0,
                    'total_ingresos' => 0.0,
                ];
                foreach ($months as $num => $name) {
                    $cargasPorPar[$pairKey]['months'][$num] = ['peso' => 0.0, 'ingresos' => 0.0];
                }
            }

            $peso = floatval($cargo->peso_kg);
            $ingresos = floatval($cargo->ingresos_bs);

            $cargasPorPar[$pairKey]['months'][$m]['peso'] += $peso;
            $cargasPorPar[$pairKey]['months'][$m]['ingresos'] += $ingresos;
            $cargasPorPar[$pairKey]['total_peso'] += $peso;
            $cargasPorPar[$pairKey]['total_ingresos'] += $ingresos;
        }

        $totalsByMonth = [];
        foreach ($months as $num => $name) {
            $totalsByMonth[$num] = ['peso' => 0.0, 'ingresos' => 0.0];
        }
        $grandTotal = ['peso' => 0.0, 'ingresos' => 0.0];

        $matrix = [];
        foreach ($cargasPorPar as $row) {
            if ($row['total_peso'] <= 0 && $row['total_ingresos'] <= 0) {
                continue;
            }

            foreach ($months as $num => $name) {
                $totalsByMonth[$num]['peso'] += $row['months'][$num]['peso'];
                $totalsByMonth[$num]['ingresos'] += $row['months'][$num]['ingresos'];
            }
            $grandTotal['peso'] += $row['total_peso'];
            $grandTotal['ingresos'] += $row['total_ingresos'];

            $matrix[] = $row;
        }

        // Ordenar de mayor a menor ingreso acumulado
        usort($matrix, fn ($a, $b) => $b['total_ingresos'] <=> $a['total_ingresos']);

        $bestRoute = 'N/A';
        $bestRouteIncome = 0;
        if (!empty($matrix)) {
            $bestRoute = $matrix[0]['label'];
            $bestRouteIncome = $matrix[0]['total_ingresos'];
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
