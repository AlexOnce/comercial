<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;
use App\Models\Regional;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\RegistroServicioSat;
use App\Models\RegistroServicioSatDetalle;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;

class ReporteServicios extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-table-cells';
    protected string $view = 'filament.pages.reporte-servicios';
    protected static ?string $title = 'Reporte de Servicios SAT';
    protected static ?string $navigationLabel = 'Reporte Servicios';
    protected static \UnitEnum|string|null $navigationGroup = 'Servicios SAT';
    protected static ?int $navigationSort = 3;

    public static function canAccess(): bool
    {
        return auth()->user()?->isAdmin() || auth()->user()?->isSat() || auth()->user()?->isConsulta();
    }

    #[Url(as: 'ano')]
    public $year = '';

    #[Url(as: 'mes')]
    public $month = '';

    #[Url(as: 'regional')]
    public $regionalId = '';

    public function mount()
    {
        $this->year = date('Y');
        $this->month = date('m');

        $firstRegional = Regional::first();
        if ($firstRegional) {
            $this->regionalId = $firstRegional->id;
        }
    }

    public function resetFilters()
    {
        $this->year = date('Y');
        $this->month = date('m');
        $firstRegional = Regional::first();
        if ($firstRegional) {
            $this->regionalId = $firstRegional->id;
        }
    }

    public function getViewData(): array
    {
        $year = $this->year ?: date('Y');
        $month = $this->month ?: date('m');
        $regionalId = $this->regionalId;

        // 1. DETALLADO (DIARIO) MATRIX
        $diasConDatos = [];
        $matrizConsumosDiarios = [];
        $matrizUSDDiarios = [];
        $matrizBOBDiarios = [];
        $totalesDetalladosPorServicio = [];

        if ($regionalId) {
            $registrosDiarios = RegistroServicioSat::where('tipo', 'detallado')
                ->where('regional_id', $regionalId)
                ->whereYear('fecha', $year)
                ->whereMonth('fecha', $month)
                ->get();

            $registroDiarioIds = $registrosDiarios->pluck('id')->toArray();

            $diasConDatos = $registrosDiarios->map(fn($r) => intval($r->fecha->format('d')))
                ->unique()
                ->sort()
                ->values()
                ->toArray();

            if (!empty($registroDiarioIds)) {
                $detallesDiarios = RegistroServicioSatDetalle::whereIn('registro_servicios_sat_id', $registroDiarioIds)->get();

                foreach ($detallesDiarios as $det) {
                    $fechaReg = $det->registro->fecha;
                    $dia = intval($fechaReg->format('d'));

                    if (!isset($matrizConsumosDiarios[$det->service_id])) {
                        $matrizConsumosDiarios[$det->service_id] = [];
                        $matrizUSDDiarios[$det->service_id] = [];
                        $matrizBOBDiarios[$det->service_id] = [];
                    }

                    $matrizConsumosDiarios[$det->service_id][$dia] = ($matrizConsumosDiarios[$det->service_id][$dia] ?? 0) + $det->quantity;
                    $matrizUSDDiarios[$det->service_id][$dia] = ($matrizUSDDiarios[$det->service_id][$dia] ?? 0) + ($det->amount_usd ?? 0);
                    $matrizBOBDiarios[$det->service_id][$dia] = ($matrizBOBDiarios[$det->service_id][$dia] ?? 0) + ($det->amount_bob ?? 0);
                    $totalesDetalladosPorServicio[$det->service_id] = ($totalesDetalladosPorServicio[$det->service_id] ?? 0) + $det->total_amount;
                }
            }
        }

        $tcDiarioPorDia = [];
        if ($regionalId && isset($registrosDiarios)) {
            foreach ($registrosDiarios as $reg) {
                $dia = intval($reg->fecha->format('d'));
                $tcDiarioPorDia[$dia] = floatval($reg->tipo_cambio ?? ($reg->fecha->lt(\Carbon\Carbon::parse('2026-06-29')) ? 6.96 : \App\Models\Configuracion::getVal('tipo_cambio_dolar', 9.73)));
            }
        }

        // 2. Catalogs
        $categorias = ServiceCategory::with(['services' => function ($q) {
            $q->orderBy('name', 'asc');
        }])->get();

        $regionals = Regional::all();

        // 3. Years list
        $yearsList = RegistroServicioSat::select(DB::raw('YEAR(fecha) as yr'))
            ->distinct()
            ->orderBy('yr', 'desc')
            ->pluck('yr')
            ->toArray();

        if (empty($yearsList)) {
            $yearsList = [date('Y')];
        }

        return [
            'categorias' => $categorias,
            'regionals' => $regionals,
            'diasConDatos' => $diasConDatos,
            'matrizConsumosDiarios' => $matrizConsumosDiarios,
            'matrizUSDDiarios' => $matrizUSDDiarios,
            'matrizBOBDiarios' => $matrizBOBDiarios,
            'totalesDetalladosPorServicio' => $totalesDetalladosPorServicio,
            'tcDiarioPorDia' => $tcDiarioPorDia,
            'yearsList' => $yearsList,
        ];
    }
}
