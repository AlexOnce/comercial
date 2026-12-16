<?php

namespace App\Filament\Pages;

use App\Models\Regional;
use App\Models\RegistroServicioSat;
use App\Models\RegistroServicioSatDetalle;
use App\Services\SatTarifaService;
use Carbon\Carbon;
use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;

class ReporteServicios extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-table-cells';
    protected string $view = 'filament.pages.reporte-servicios';
    protected static ?string $title = 'Reporte Mensual de Servicios SAT';
    protected static ?string $navigationLabel = 'Reporte Mensual';
    protected static \UnitEnum|string|null $navigationGroup = 'Servicios SAT';
    protected static ?int $navigationSort = 2;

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

    public bool $soloConMovimiento = true;

    public function mount(): void
    {
        $latestFecha = RegistroServicioSat::where('tipo', 'detallado')->max('fecha')
            ?? RegistroServicioSat::max('fecha');
        $defaultDate = $latestFecha ? Carbon::parse($latestFecha) : now();

        if (empty($this->year)) {
            $this->year = $defaultDate->format('Y');
        }
        if (empty($this->month)) {
            $this->month = $defaultDate->format('m');
        }
        if (empty($this->regionalId)) {
            $firstRegional = Regional::orderBy('id')->first();
            if ($firstRegional) {
                $this->regionalId = $firstRegional->id;
            }
        }
    }

    public function resetFilters(): void
    {
        $this->year = date('Y');
        $this->month = date('m');
        $this->soloConMovimiento = true;
        $firstRegional = Regional::orderBy('id')->first();
        if ($firstRegional) {
            $this->regionalId = $firstRegional->id;
        }
    }

    public function getViewData(): array
    {
        $year = $this->year ?: date('Y');
        $month = $this->month ?: date('m');
        $regionalId = $this->regionalId ? intval($this->regionalId) : null;

        $diasConDatos = [];
        $fechasPorDia = [];
        $tcDiarioPorDia = [];
        $matrizConsumosDiarios = [];
        $matrizUSDDiarios = [];
        $matrizBOBDiarios = [];
        $totalesServicio = [];
        $totalesDiaBob = [];
        $precioUsadoServicio = [];
        $monedaUsadaServicio = [];
        $serviceIdsConMovimiento = [];

        $registroLegacyMensual = null;

        if ($regionalId) {
            $registrosDiarios = RegistroServicioSat::where('tipo', 'detallado')
                ->where('regional_id', $regionalId)
                ->whereYear('fecha', $year)
                ->whereMonth('fecha', $month)
                ->orderBy('fecha', 'asc')
                ->get();

            foreach ($registrosDiarios as $reg) {
                $dia = intval($reg->fecha->format('d'));
                $diasConDatos[] = $dia;
                $fechasPorDia[$dia] = $reg->fecha->format('Y-m-d');
                $tcDiarioPorDia[$dia] = floatval(
                    $reg->tipo_cambio ?: SatTarifaService::getTipoCambioForDate($reg->fecha->format('Y-m-d'))
                );
                $totalesDiaBob[$dia] = 0.0;
            }

            $diasConDatos = array_values(array_unique($diasConDatos));
            sort($diasConDatos);

            $registroDiarioIds = $registrosDiarios->pluck('id')->all();

            if (!empty($registroDiarioIds)) {
                $detallesDiarios = RegistroServicioSatDetalle::with(['registro', 'service.category'])
                    ->whereIn('registro_servicios_sat_id', $registroDiarioIds)
                    ->get();

                $bloquesCents = [
                    'plataforma' => 0,
                    'ruta' => 0,
                    'carga' => 0,
                ];

                foreach ($detallesDiarios as $det) {
                    if (!$det->registro) {
                        continue;
                    }
                    $dia = intval($det->registro->fecha->format('d'));
                    $sid = intval($det->service_id);
                    $serviceIdsConMovimiento[$sid] = true;

                    $qty = floatval($det->quantity);
                    $usd = floatval($det->amount_usd ?? 0);
                    $bob = floatval($det->amount_bob ?? 0);
                    $bobCents = (int) round($bob * 100);

                    $matrizConsumosDiarios[$sid][$dia] = ($matrizConsumosDiarios[$sid][$dia] ?? 0.0) + $qty;
                    $matrizUSDDiarios[$sid][$dia] = ($matrizUSDDiarios[$sid][$dia] ?? 0.0) + $usd;
                    $matrizBOBDiarios[$sid][$dia] = ($matrizBOBDiarios[$sid][$dia] ?? 0.0) + $bob;

                    if (!isset($totalesServicio[$sid])) {
                        $totalesServicio[$sid] = ['cant' => 0.0, 'usd' => 0.0, 'bob' => 0.0];
                    }
                    $totalesServicio[$sid]['cant'] += $qty;
                    $totalesServicio[$sid]['usd'] += $usd;
                    $totalesServicio[$sid]['bob'] += $bob;

                    $totalesDiaBob[$dia] = ($totalesDiaBob[$dia] ?? 0.0) + $bob;

                    $catNameUpper = mb_strtoupper((string) ($det->service?->category?->name ?? ''));
                    if (str_contains($catNameUpper, 'RUTA')) {
                        $bloquesCents['ruta'] += $bobCents;
                    } elseif (str_contains($catNameUpper, 'CARGA')) {
                        $bloquesCents['carga'] += $bobCents;
                    } else {
                        $bloquesCents['plataforma'] += $bobCents;
                    }

                    if (!isset($precioUsadoServicio[$sid]) && floatval($det->unit_price) > 0) {
                        $precioUsadoServicio[$sid] = floatval($det->unit_price);
                    }
                    if (!isset($monedaUsadaServicio[$sid]) && $det->currency) {
                        $monedaUsadaServicio[$sid] = $det->currency;
                    }
                }
            } else {
                // Fallback de lectura para meses históricos antiguos guardados como 'general'
                $registroLegacyMensual = RegistroServicioSat::with(['detalles.service.category'])
                    ->where('tipo', 'general')
                    ->where('regional_id', $regionalId)
                    ->whereYear('fecha', $year)
                    ->whereMonth('fecha', $month)
                    ->first();
            }
        }

        // Categorías filtradas a los servicios propios de la regional (+ cualquiera con movimiento ese mes)
        $categorias = collect();
        if ($regionalId) {
            $allCatRegional = SatTarifaService::getCategoriasForRegional($regionalId, array_keys($serviceIdsConMovimiento));
            foreach ($allCatRegional as $cat) {
                $svcs = $cat->services;
                if ($this->soloConMovimiento && !empty($diasConDatos)) {
                    $svcs = $svcs->filter(fn ($s) => isset($serviceIdsConMovimiento[$s->id]))->values();
                }
                if ($svcs->isNotEmpty()) {
                    $clone = clone $cat;
                    $clone->setRelation('services', $svcs);
                    $categorias->push($clone);
                }
            }
        }

        $regionals = Regional::orderBy('id')->get();
        $regionalSeleccionada = $regionals->firstWhere('id', $regionalId);

        $yearsList = RegistroServicioSat::select(DB::raw('YEAR(fecha) as yr'))
            ->distinct()
            ->orderBy('yr', 'desc')
            ->pluck('yr')
            ->map(fn ($y) => (string) $y)
            ->toArray();

        if (!in_array(date('Y'), $yearsList, true)) {
            array_unshift($yearsList, date('Y'));
        }

        $tcMin = !empty($tcDiarioPorDia) ? min($tcDiarioPorDia) : null;
        $tcMax = !empty($tcDiarioPorDia) ? max($tcDiarioPorDia) : null;

        $bloquesContables = [
            'plataforma' => ($bloquesCents['plataforma'] ?? 0) / 100,
            'ruta' => ($bloquesCents['ruta'] ?? 0) / 100,
            'carga' => ($bloquesCents['carga'] ?? 0) / 100,
            'total' => (($bloquesCents['plataforma'] ?? 0) + ($bloquesCents['ruta'] ?? 0) + ($bloquesCents['carga'] ?? 0)) / 100,
        ];

        return [
            'categorias' => $categorias,
            'regionals' => $regionals,
            'regionalSeleccionada' => $regionalSeleccionada,
            'diasConDatos' => $diasConDatos,
            'fechasPorDia' => $fechasPorDia,
            'tcDiarioPorDia' => $tcDiarioPorDia,
            'tcMin' => $tcMin,
            'tcMax' => $tcMax,
            'matrizConsumosDiarios' => $matrizConsumosDiarios,
            'totalesServicio' => $totalesServicio,
            'totalesDiaBob' => $totalesDiaBob,
            'bloquesContables' => $bloquesContables,
            'precioUsadoServicio' => $precioUsadoServicio,
            'monedaUsadaServicio' => $monedaUsadaServicio,
            'registroLegacyMensual' => $registroLegacyMensual,
            'yearsList' => $yearsList,
        ];
    }
}
