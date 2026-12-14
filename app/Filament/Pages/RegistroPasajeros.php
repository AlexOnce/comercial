<?php

namespace App\Filament\Pages;

use App\Models\DetalleVueloPasajero;
use App\Models\GrupoTarifario;
use App\Models\Ruta;
use App\Models\Tarifa;
use App\Models\TipoPasajero;
use App\Models\Vuelo;
use Carbon\Carbon;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;

class RegistroPasajeros extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-users';
    protected string $view = 'filament.pages.registro-pasajeros';
    protected static ?string $slug = 'registro-pasajeros';
    protected static ?string $title = 'Registro de Pasajeros de Vuelo';
    protected static ?string $navigationLabel = 'Registro Pasajeros';
    protected static \UnitEnum|string|null $navigationGroup = 'Control de Pasajeros';
    protected static ?int $navigationSort = 1;

    public static function canAccess(): bool
    {
        return auth()->user()?->isAdmin() || auth()->user()?->isComercial() || auth()->user()?->isConsulta();
    }

    #[Url(as: 'fecha')]
    public string $selectedDate = '';

    public string $searchFlight = '';

    // Nivel 2: vuelo físico abierto para cargar/editar categorías
    public ?int $selectedVueloId = null;
    public ?int $activeRutaId = null;

    /** @var array<int, array<string, int>> [rutaComercialId => ["claseId-tipoId" => cantidad]] */
    public array $cantidadesPorRuta = [];

    /** @var array<int, array<string, float>> [rutaComercialId => ["claseId-tipoId" => precio]] */
    public array $tarifasPorRuta = [];

    /** @var array<int, array{id:int, label:string, via:?string, es_directo:bool}> */
    public array $rutasDisponibles = [];

    public int $paxTransito = 0;
    public string $detalleTransito = '';

    public function mount(): void
    {
        if (empty($this->selectedDate)) {
            $latest = Vuelo::fisicos()
                ->where('tipo_vuelo', 'comercial')
                ->orderBy('fecha_operacion', 'desc')
                ->first();

            $this->selectedDate = $latest && $latest->fecha_operacion
                ? $latest->fecha_operacion->format('Y-m-d')
                : Carbon::today()->format('Y-m-d');
        }
    }

    public function canEditPasajeros(): bool
    {
        $user = auth()->user();
        return (bool) ($user?->isAdmin() || $user?->isComercial());
    }

    public function prevDay(): void
    {
        $current = Carbon::parse($this->selectedDate ?: Carbon::today());
        $prevFlightDate = Vuelo::fisicos()
            ->where('tipo_vuelo', 'comercial')
            ->whereDate('fecha_operacion', '<', $current->format('Y-m-d'))
            ->orderBy('fecha_operacion', 'desc')
            ->value('fecha_operacion');

        $this->selectedDate = $prevFlightDate
            ? Carbon::parse($prevFlightDate)->format('Y-m-d')
            : $current->subDay()->format('Y-m-d');
        $this->closeFlight();
    }

    public function nextDay(): void
    {
        $current = Carbon::parse($this->selectedDate ?: Carbon::today());
        $nextFlightDate = Vuelo::fisicos()
            ->where('tipo_vuelo', 'comercial')
            ->whereDate('fecha_operacion', '>', $current->format('Y-m-d'))
            ->orderBy('fecha_operacion', 'asc')
            ->value('fecha_operacion');

        $this->selectedDate = $nextFlightDate
            ? Carbon::parse($nextFlightDate)->format('Y-m-d')
            : $current->addDay()->format('Y-m-d');
        $this->closeFlight();
    }

    public function updatedSelectedDate(): void
    {
        $this->closeFlight();
    }

    public function openFlight(int $vueloId): void
    {
        $vuelo = Vuelo::with(['ruta', 'detalleVueloPasajeros.rutaComercial'])->find($vueloId);
        if (!$vuelo) {
            return;
        }

        $this->selectedVueloId = $vuelo->id;
        $this->paxTransito = (int) ($vuelo->pax_transito ?? 0);
        $this->detalleTransito = (string) ($vuelo->detalle_transito ?? '');

        // Rutas comerciales disponibles que parten desde el mismo origen del vuelo físico
        $rutasQuery = Ruta::query();
        if ($vuelo->ruta) {
            $rutasQuery->where('origen', $vuelo->ruta->origen);
        } elseif ($vuelo->ruta_id) {
            $rutasQuery->where('id', $vuelo->ruta_id);
        }

        $rutas = $rutasQuery
            ->orderByRaw('CASE WHEN id = ? THEN 0 ELSE 1 END ASC', [(int) $vuelo->ruta_id])
            ->orderByRaw('CASE WHEN COALESCE(sort_order, 0) > 0 THEN 0 ELSE 1 END ASC')
            ->orderBy('sort_order', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        // Asegurar que cualquier ruta_comercial_id ya guardada en detalles esté presente en las pestañas
        $extraRutaIds = $vuelo->detalleVueloPasajeros
            ->pluck('ruta_comercial_id')
            ->filter()
            ->unique()
            ->diff($rutas->pluck('id'));
        if ($extraRutaIds->isNotEmpty()) {
            $rutas = $rutas->concat(Ruta::whereIn('id', $extraRutaIds)->get());
        }

        $this->rutasDisponibles = [];
        $this->cantidadesPorRuta = [];
        $this->tarifasPorRuta = [];

        $rutaIds = $rutas->pluck('id')->all();
        $tarifasAll = !empty($rutaIds)
            ? Tarifa::whereIn('ruta_id', $rutaIds)->get()->groupBy('ruta_id')
            : collect();

        foreach ($rutas as $r) {
            $esDirecto = ((int) $r->id === (int) $vuelo->ruta_id);
            $viaTxt = ($r->via && strtoupper($r->via) !== 'DIRECTO') ? "vía {$r->via}" : null;

            $this->rutasDisponibles[] = [
                'id' => (int) $r->id,
                'label' => "{$r->origen} → {$r->destino}",
                'via' => $viaTxt,
                'es_directo' => $esDirecto,
            ];

            $this->cantidadesPorRuta[(int) $r->id] = [];
            $this->tarifasPorRuta[(int) $r->id] = [];

            foreach ($tarifasAll->get($r->id, collect()) as $t) {
                $this->tarifasPorRuta[(int) $r->id]["{$t->clase_tarifaria_id}-{$t->tipo_pasajero_id}"] = floatval($t->precio_boleto);
            }
        }

        // Precargar cantidades existentes del vuelo agrupadas por ruta_comercial_id (o vuelo->ruta_id en histórico)
        foreach ($vuelo->detalleVueloPasajeros as $det) {
            $rId = (int) ($det->ruta_comercial_id ?? $vuelo->ruta_id);
            if (!isset($this->cantidadesPorRuta[$rId])) {
                $this->cantidadesPorRuta[$rId] = [];
            }
            $key = "{$det->clase_tarifaria_id}-{$det->tipo_pasajero_id}";
            $this->cantidadesPorRuta[$rId][$key] = (int) ($this->cantidadesPorRuta[$rId][$key] ?? 0) + (int) $det->cantidad;
        }

        $this->activeRutaId = $vuelo->ruta_id
            ? (int) $vuelo->ruta_id
            : ($this->rutasDisponibles[0]['id'] ?? null);
    }

    public function closeFlight(): void
    {
        $this->selectedVueloId = null;
        $this->activeRutaId = null;
        $this->cantidadesPorRuta = [];
        $this->tarifasPorRuta = [];
        $this->rutasDisponibles = [];
        $this->paxTransito = 0;
        $this->detalleTransito = '';
    }

    public function setActiveRuta(int $rutaId): void
    {
        $this->activeRutaId = $rutaId;
    }

    public function saveFlightPassengers(): void
    {
        if (!$this->canEditPasajeros()) {
            Notification::make()
                ->title('Sin permisos')
                ->body('Tu usuario tiene acceso de solo lectura.')
                ->danger()
                ->send();
            return;
        }

        if (!$this->selectedVueloId) {
            return;
        }

        $vuelo = Vuelo::find($this->selectedVueloId);
        if (!$vuelo) {
            return;
        }

        $paxTransito = max(0, (int) $this->paxTransito);
        $detalleTransito = trim($this->detalleTransito) !== '' ? trim($this->detalleTransito) : null;

        DB::transaction(function () use ($vuelo, $paxTransito, $detalleTransito) {
            DetalleVueloPasajero::where('vuelo_id', $vuelo->id)->delete();

            foreach ($this->cantidadesPorRuta as $rutaId => $items) {
                if (!is_array($items)) {
                    continue;
                }
                foreach ($items as $key => $qty) {
                    $qty = (int) $qty;
                    if ($qty <= 0) {
                        continue;
                    }
                    $parts = explode('-', (string) $key);
                    if (count($parts) !== 2) {
                        continue;
                    }
                    DetalleVueloPasajero::create([
                        'vuelo_id' => $vuelo->id,
                        'ruta_comercial_id' => (int) $rutaId,
                        'clase_tarifaria_id' => (int) $parts[0],
                        'tipo_pasajero_id' => (int) $parts[1],
                        'cantidad' => $qty,
                    ]);
                }
            }

            $vuelo->pax_transito = $paxTransito;
            $vuelo->detalle_transito = $detalleTransito;
            $vuelo->save();

            $vuelo->unsetRelation('detalleVueloPasajeros');
            $vuelo->load('detalleVueloPasajeros.tipoPasajero');
            $vuelo->calcularTotales();
        });

        $vuelo->refresh();
        $aBordo = $vuelo->pax_a_bordo;
        $ocup = round(($aBordo / 70) * 100, 1);

        Notification::make()
            ->title("Vuelo {$vuelo->numero_vuelo} guardado")
            ->body("Propios: {$vuelo->total_pax} PAX · Tránsito: {$vuelo->pax_transito} · Total a bordo: {$aBordo}/70 ({$ocup}%) · Ingreso: Bs. " . number_format(floatval($vuelo->ingreso_total), 2))
            ->success()
            ->send();

        $this->closeFlight();
    }

    public function getViewData(): array
    {
        $fecha = $this->selectedDate ?: Carbon::today()->format('Y-m-d');

        // Nivel 1: Vuelos físicos comerciales del día seleccionado
        $vuelosDia = Vuelo::with(['ruta', 'detalleVueloPasajeros.rutaComercial'])
            ->fisicos()
            ->where('tipo_vuelo', 'comercial')
            ->whereDate('fecha_operacion', $fecha)
            ->orderBy('hora_despegue', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        // Conteo informativo de registros virtuales históricos en esa fecha (si los hay)
        $virtualesHistoricos = Vuelo::with('ruta')
            ->where('es_conexion_virtual', true)
            ->where('tipo_vuelo', 'comercial')
            ->whereDate('fecha_operacion', $fecha)
            ->get();

        $search = mb_strtolower(trim($this->searchFlight));
        $filasDia = [];
        $totVuelos = 0;
        $totPropios = 0;
        $totTransito = 0;
        $totABordo = 0;
        $totIngreso = 0.0;

        foreach ($vuelosDia as $v) {
            $tramo = $v->ruta ? "{$v->ruta->origen} → {$v->ruta->destino}" : 'Sin ruta';
            if ($search !== '') {
                $hay = mb_strtolower("{$v->numero_vuelo} {$tramo}");
                if (!str_contains($hay, $search)) {
                    continue;
                }
            }

            $desglose = $v->getDesglosePropioPorRuta();
            $propios = (int) ($v->total_pax ?? 0);
            $transito = (int) ($v->pax_transito ?? 0);
            $aBordo = $propios + $transito;
            $ocupPct = round(($aBordo / 70) * 100, 1);

            $totVuelos++;
            $totPropios += $propios;
            $totTransito += $transito;
            $totABordo += $aBordo;
            $totIngreso += floatval($v->ingreso_total ?? 0);

            $filasDia[] = [
                'id' => $v->id,
                'numero_vuelo' => $v->numero_vuelo,
                'hora' => $v->hora_despegue ? Carbon::parse($v->hora_despegue)->format('H:i') : '—',
                'tramo' => $tramo,
                'propios' => $propios,
                'desglose' => $desglose,
                'transito' => $transito,
                'detalle_transito' => $v->detalle_transito,
                'a_bordo' => $aBordo,
                'ocupacion_pct' => $ocupPct,
                'ingreso_total' => floatval($v->ingreso_total ?? 0),
                'tiene_detalles' => $v->detalleVueloPasajeros->isNotEmpty(),
            ];
        }

        $capacidadDia = $totVuelos * 70;
        $ocupacionGlobal = $capacidadDia > 0 ? round(($totABordo / $capacidadDia) * 100, 1) : 0.0;

        // Datos del Nivel 2 si hay un vuelo abierto
        $vueloSeleccionado = null;
        $grupos = collect();
        $tipos = collect();
        if ($this->selectedVueloId) {
            $vueloSeleccionado = Vuelo::with('ruta')->find($this->selectedVueloId);
            $grupos = GrupoTarifario::with(['clasesTarifarias' => fn ($q) => $q->orderBy('letra', 'asc')])
                ->orderBy('sort', 'asc')
                ->get();
            $tipos = TipoPasajero::orderBy('id', 'asc')->get();
        }

        return [
            'fechaFormateada' => Carbon::parse($fecha)->format('d/m/Y'),
            'filasDia' => $filasDia,
            'totVuelos' => $totVuelos,
            'totPropios' => $totPropios,
            'totTransito' => $totTransito,
            'totABordo' => $totABordo,
            'capacidadDia' => $capacidadDia,
            'ocupacionGlobal' => $ocupacionGlobal,
            'totIngreso' => round($totIngreso, 2),
            'virtualesHistoricos' => $virtualesHistoricos,
            'vueloSeleccionado' => $vueloSeleccionado,
            'grupos' => $grupos,
            'tipos' => $tipos,
            'canEdit' => $this->canEditPasajeros(),
        ];
    }
}
