<?php

namespace App\Filament\Pages;

use App\Models\DetalleVueloPasajero;
use App\Models\GrupoTarifario;
use App\Models\Ruta;
use App\Models\Tarifa;
use App\Models\TipoPasajero;
use App\Models\Vuelo;
use App\Services\PasajerosPdfImporter;
use Carbon\Carbon;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\WithFileUploads;

class RegistroPasajeros extends Page
{
    use WithFileUploads;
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

    // Importador diario de PDFs de pases de abordar
    public bool $showPdfImporter = false;
    public array $pdfFiles = [];
    public ?array $pdfPreview = null;
    public bool $overwriteExisting = false;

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

            // Si el detalle ya tiene precio_unitario congelado, mostrar ese precio histórico en la vista previa
            if ($det->precio_unitario !== null) {
                if (!isset($this->tarifasPorRuta[$rId])) {
                    $this->tarifasPorRuta[$rId] = [];
                }
                $this->tarifasPorRuta[$rId][$key] = floatval($det->precio_unitario);
            }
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

    public function openPdfImporter(): void
    {
        if (!$this->canEditPasajeros()) {
            return;
        }
        $this->closeFlight();
        $this->showPdfImporter = true;
        $this->pdfFiles = [];
        $this->pdfPreview = null;
        $this->overwriteExisting = false;
    }

    public function closePdfImporter(): void
    {
        $this->showPdfImporter = false;
        $this->pdfFiles = [];
        $this->pdfPreview = null;
        $this->overwriteExisting = false;
    }

    public function resetPdfSelection(): void
    {
        $this->pdfFiles = [];
        $this->pdfPreview = null;
        $this->overwriteExisting = false;
    }

    public function updatedPdfFiles(): void
    {
        $this->analyzeUploadedPdfs();
    }

    public function analyzeUploadedPdfs(): void
    {
        if (!$this->canEditPasajeros()) {
            return;
        }

        if (empty($this->pdfFiles)) {
            $this->pdfPreview = null;
            return;
        }

        $files = [];
        foreach ($this->pdfFiles as $uploaded) {
            if (!is_object($uploaded) || !method_exists($uploaded, 'getRealPath')) {
                continue;
            }
            $origName = method_exists($uploaded, 'getClientOriginalName')
                ? (string) $uploaded->getClientOriginalName()
                : basename((string) $uploaded->getRealPath());

            if (strtolower((string) pathinfo($origName, PATHINFO_EXTENSION)) !== 'pdf') {
                Notification::make()
                    ->title('Archivo ignorado')
                    ->body("\"{$origName}\" no es un archivo PDF.")
                    ->warning()
                    ->send();
                continue;
            }

            $files[] = [
                'path' => (string) $uploaded->getRealPath(),
                'name' => $origName,
            ];
        }

        if (empty($files)) {
            $this->pdfPreview = null;
            return;
        }

        $this->pdfPreview = app(PasajerosPdfImporter::class)->previewDay(
            $files,
            $this->selectedDate ?: null
        );
    }

    public function confirmPdfImport(): void
    {
        if (!$this->canEditPasajeros()) {
            Notification::make()
                ->title('Sin permisos')
                ->body('Tu usuario tiene acceso de solo lectura.')
                ->danger()
                ->send();
            return;
        }

        if (empty($this->pdfPreview)) {
            return;
        }

        $result = app(PasajerosPdfImporter::class)->importPreview(
            $this->pdfPreview,
            $this->overwriteExisting
        );

        if (!empty($result['target_date'])) {
            $this->selectedDate = $result['target_date'];
        }

        $this->closePdfImporter();

        if ($result['created'] === 0 && $result['updated'] === 0) {
            Notification::make()
                ->title('Sin vuelos importados')
                ->body("Se omitieron {$result['skipped']} archivo(s). Activa \"Reemplazar vuelos ya existentes\" si deseas sobreescribir vuelos cargados.")
                ->warning()
                ->send();
            return;
        }

        $parts = [];
        if ($result['created'] > 0) {
            $parts[] = "{$result['created']} creado(s)";
        }
        if ($result['updated'] > 0) {
            $parts[] = "{$result['updated']} actualizado(s)";
        }
        if ($result['skipped'] > 0) {
            $parts[] = "{$result['skipped']} omitido(s)";
        }

        Notification::make()
            ->title('Importación de PDFs completada')
            ->body(implode(' · ', $parts)
                . " | Propios: {$result['total_propios']}"
                . ($result['total_infantes'] > 0 ? " ({$result['total_infantes']} INF)" : '')
                . " · Tránsito: {$result['total_transito']}"
                . ' · Ingreso: Bs. ' . number_format($result['total_ingreso'], 2))
            ->success()
            ->send();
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
            // Preservar precios unitarios congelados de filas ya existentes al editar un vuelo histórico
            $frozenPrices = [];
            foreach (DetalleVueloPasajero::where('vuelo_id', $vuelo->id)->get() as $existingDet) {
                if ($existingDet->precio_unitario !== null) {
                    $rExisting = (int) ($existingDet->ruta_comercial_id ?? $vuelo->ruta_id);
                    $frozenPrices["{$rExisting}-{$existingDet->clase_tarifaria_id}-{$existingDet->tipo_pasajero_id}"] = floatval($existingDet->precio_unitario);
                }
            }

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
                    $rIdInt = (int) $rutaId;
                    $cIdInt = (int) $parts[0];
                    $tIdInt = (int) $parts[1];
                    $fKey = "{$rIdInt}-{$cIdInt}-{$tIdInt}";

                    DetalleVueloPasajero::create([
                        'vuelo_id' => $vuelo->id,
                        'ruta_comercial_id' => $rIdInt,
                        'clase_tarifaria_id' => $cIdInt,
                        'tipo_pasajero_id' => $tIdInt,
                        'cantidad' => $qty,
                        'precio_unitario' => $frozenPrices[$fKey] ?? null,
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
        $asientos = $vuelo->asientos_ocupados;
        $infantes = (int) ($vuelo->pax_infantes ?? 0);
        $ocup = round(($asientos / 70) * 100, 1);

        Notification::make()
            ->title("Vuelo {$vuelo->numero_vuelo} guardado")
            ->body("Propios: {$vuelo->total_pax} PAX" . ($infantes > 0 ? " ({$infantes} INF)" : '') . " · Tránsito: {$vuelo->pax_transito} · Asientos: {$asientos}/70 ({$ocup}%) · Ingreso: Bs. " . number_format(floatval($vuelo->ingreso_total), 2))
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
        $totInfantes = 0;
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
            $infantes = (int) ($v->pax_infantes ?? 0);
            $transito = (int) ($v->pax_transito ?? 0);
            $asientos = $v->asientos_ocupados;
            $ocupPct = round(($asientos / 70) * 100, 1);

            $totVuelos++;
            $totPropios += $propios;
            $totInfantes += $infantes;
            $totTransito += $transito;
            $totABordo += $asientos;
            $totIngreso += floatval($v->ingreso_total ?? 0);

            $filasDia[] = [
                'id' => $v->id,
                'numero_vuelo' => $v->numero_vuelo,
                'hora' => $v->hora_despegue ? Carbon::parse($v->hora_despegue)->format('H:i') : '—',
                'tramo' => $tramo,
                'propios' => $propios,
                'infantes' => $infantes,
                'desglose' => $desglose,
                'transito' => $transito,
                'detalle_transito' => $v->detalle_transito,
                'a_bordo' => $asientos,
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
            'totInfantes' => $totInfantes,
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
