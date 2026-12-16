<?php

namespace App\Filament\Pages;

use App\Models\ItinerarioVuelo;
use App\Models\Ruta;
use App\Models\Vuelo;
use App\Services\ItinerarioService;
use Carbon\Carbon;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class ProgramacionItinerarios extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-calendar-days';
    protected string $view = 'filament.pages.programacion-itinerarios';
    protected static ?string $slug = 'programacion-itinerarios';
    protected static ?string $title = 'Itinerarios y Programación';
    protected static ?string $navigationLabel = 'Itinerarios y Programación';
    protected static \UnitEnum|string|null $navigationGroup = 'Gestión Operativa';
    protected static ?int $navigationSort = 2;

    public static function canAccess(): bool
    {
        return auth()->user()?->isAdmin() || auth()->user()?->isComercial() || auth()->user()?->isConsulta();
    }

    public function canEdit(): bool
    {
        return auth()->user()?->isAdmin() || auth()->user()?->isComercial();
    }

    public string $activeTab = 'generar'; // generar | plantilla | dia

    // ---- TAB 1: GENERAR PROGRAMACIÓN ----
    public string $genDesde = '';
    public string $genHasta = '';
    public array $excludedDates = [];

    // ---- TAB 2: ITINERARIO MAESTRO SEMANAL ----
    public int $selectedDay = 1; // 1=Lun .. 7=Dom
    public ?int $editingLegId = null;
    public string $legNumero = '';
    public ?int $legRutaId = null;
    public string $legHora = '08:00';
    public string $legTipo = 'comercial';
    public string $legObs = '';

    // ---- TAB 3: CARGA RÁPIDA DE UN DÍA ----
    public string $batchFecha = '';
    public string $cloneFecha = '';
    public array $batchRows = [];

    public function mount(): void
    {
        $lastFlightDate = Vuelo::where('tipo_vuelo', 'comercial')
            ->where('es_conexion_virtual', false)
            ->max('fecha_operacion');

        $start = $lastFlightDate
            ? Carbon::parse($lastFlightDate)->addDay()
            : now();

        $this->genDesde = $start->format('Y-m-d');
        $this->genHasta = $start->copy()->addDays(6)->format('Y-m-d');

        $this->batchFecha = $start->format('Y-m-d');
        $this->cloneFecha = $lastFlightDate ? Carbon::parse($lastFlightDate)->format('Y-m-d') : now()->subDay()->format('Y-m-d');

        $this->suggestNextLegDefaults();
        $this->batchRows = [
            ['numero_vuelo' => '', 'tipo_vuelo' => 'comercial', 'ruta_id' => $this->legRutaId, 'hora_despegue' => '06:00'],
        ];
    }

    // ---- PRESETS TAB 1 ----

    public function applyPreset(string $preset): void
    {
        $this->excludedDates = [];
        $base = $this->genDesde ? Carbon::parse($this->genDesde) : now();

        if ($preset === 'semana') {
            $nextMon = now()->next(Carbon::MONDAY);
            $this->genDesde = $nextMon->format('Y-m-d');
            $this->genHasta = $nextMon->copy()->addDays(6)->format('Y-m-d');
        } elseif ($preset === 'resto_mes') {
            $from = $base->copy();
            $this->genDesde = $from->format('Y-m-d');
            $this->genHasta = $from->copy()->endOfMonth()->format('Y-m-d');
        } elseif ($preset === 'proximo_mes') {
            $nextMonth = now()->addMonthNoOverflow();
            $this->genDesde = $nextMonth->copy()->startOfMonth()->format('Y-m-d');
            $this->genHasta = $nextMonth->copy()->endOfMonth()->format('Y-m-d');
        }
    }

    public function toggleExcludeDate(string $fecha): void
    {
        if (in_array($fecha, $this->excludedDates, true)) {
            $this->excludedDates = array_values(array_diff($this->excludedDates, [$fecha]));
        } else {
            $this->excludedDates[] = $fecha;
        }
    }

    public function generateSchedule(): void
    {
        if (!$this->canEdit()) {
            Notification::make()->title('Solo lectura')->warning()->send();
            return;
        }

        if (empty($this->genDesde) || empty($this->genHasta)) {
            Notification::make()->title('Seleccione el rango de fechas')->warning()->send();
            return;
        }

        $res = ItinerarioService::generateRange($this->genDesde, $this->genHasta, $this->excludedDates);

        if ($res['creados'] > 0) {
            Notification::make()
                ->title('Programación generada')
                ->body("Se crearon {$res['creados']} vuelos en {$res['dias_afectados']} día(s)." . ($res['omitidos'] > 0 ? " Se omitieron {$res['omitidos']} ya existentes." : ''))
                ->success()
                ->send();
        } else {
            Notification::make()
                ->title('Sin vuelos nuevos')
                ->body('Todos los vuelos del rango seleccionado ya existían o no había días activos marcados.')
                ->info()
                ->send();
        }
    }

    // ---- ACCIONES TAB 2: ITINERARIO MAESTRO SEMANAL ----

    public function selectDay(int $day): void
    {
        $this->selectedDay = max(1, min(7, $day));
        $this->cancelEditLeg();
        $this->suggestNextLegDefaults();
    }

    private function suggestNextLegDefaults(): void
    {
        $lastLeg = ItinerarioVuelo::with('ruta')
            ->where('dia_semana', $this->selectedDay)
            ->orderByDesc('hora_despegue')
            ->orderByDesc('orden')
            ->first();

        if ($lastLeg && $lastLeg->ruta) {
            $nextRoute = Ruta::whereRaw("UPPER(TRIM(COALESCE(via, ''))) = 'DIRECTO'")
                ->where('origen', $lastLeg->ruta->destino)
                ->orderBy('destino')
                ->first();
            $this->legRutaId = $nextRoute?->id ?? $lastLeg->ruta_id;
            $this->legHora = Carbon::createFromFormat('H:i:s', strlen((string) $lastLeg->hora_despegue) === 5 ? $lastLeg->hora_despegue . ':00' : (string) $lastLeg->hora_despegue)
                ->addMinutes(80)
                ->format('H:i');
        } else {
            $firstRoute = Ruta::whereRaw("UPPER(TRIM(COALESCE(via, ''))) = 'DIRECTO'")
                ->orderBy('origen')
                ->orderBy('destino')
                ->first();
            $this->legRutaId = $firstRoute?->id;
            $this->legHora = '06:00';
        }
    }

    public function saveLeg(): void
    {
        if (!$this->canEdit()) {
            return;
        }

        $num = trim($this->legNumero);
        if ($num === '' || !$this->legRutaId || trim($this->legHora) === '') {
            Notification::make()->title('Complete N° de vuelo, tramo y hora')->warning()->send();
            return;
        }

        if ($this->legTipo === 'comercial' && preg_match('/^\d+(-\d+)+$/', $num)) {
            Notification::make()
                ->title('Número inválido')
                ->body('No unas varios vuelos con guion; registra cada tramo físico por separado.')
                ->danger()
                ->send();
            return;
        }

        $dup = ItinerarioVuelo::where('dia_semana', $this->selectedDay)
            ->where('numero_vuelo', $num)
            ->when($this->editingLegId, fn ($q) => $q->where('id', '!=', $this->editingLegId))
            ->exists();

        if ($dup) {
            Notification::make()
                ->title('Duplicado en el día')
                ->body("El vuelo {$num} ya existe en la plantilla de " . (ItinerarioVuelo::DIAS_SEMANA[$this->selectedDay] ?? '') . '.')
                ->warning()
                ->send();
            return;
        }

        $hora = strlen($this->legHora) === 5 ? $this->legHora . ':00' : $this->legHora;

        if ($this->editingLegId) {
            ItinerarioVuelo::whereKey($this->editingLegId)->update([
                'numero_vuelo' => $num,
                'ruta_id' => $this->legRutaId,
                'hora_despegue' => $hora,
                'tipo_vuelo' => $this->legTipo,
                'observaciones' => trim($this->legObs) ?: null,
            ]);
            $msg = "Tramo {$num} actualizado.";
        } else {
            $maxOrden = intval(ItinerarioVuelo::where('dia_semana', $this->selectedDay)->max('orden'));
            ItinerarioVuelo::create([
                'dia_semana' => $this->selectedDay,
                'orden' => $maxOrden + 10,
                'numero_vuelo' => $num,
                'ruta_id' => $this->legRutaId,
                'hora_despegue' => $hora,
                'tipo_vuelo' => $this->legTipo,
                'activo' => true,
                'observaciones' => trim($this->legObs) ?: null,
            ]);
            $msg = "Tramo {$num} agregado a " . (ItinerarioVuelo::DIAS_SEMANA[$this->selectedDay] ?? '') . '.';
        }

        $this->cancelEditLeg();
        $this->suggestNextLegDefaults();
        Notification::make()->title('Plantilla guardada')->body($msg)->success()->send();
    }

    public function editLeg(int $id): void
    {
        $leg = ItinerarioVuelo::find($id);
        if (!$leg) {
            return;
        }
        $this->editingLegId = $leg->id;
        $this->legNumero = $leg->numero_vuelo;
        $this->legRutaId = $leg->ruta_id;
        $this->legHora = substr((string) $leg->hora_despegue, 0, 5);
        $this->legTipo = $leg->tipo_vuelo ?: 'comercial';
        $this->legObs = (string) ($leg->observaciones ?? '');
    }

    public function cancelEditLeg(): void
    {
        $this->editingLegId = null;
        $this->legNumero = '';
        $this->legTipo = 'comercial';
        $this->legObs = '';
    }

    public function toggleLegActive(int $id): void
    {
        if (!$this->canEdit()) {
            return;
        }
        $leg = ItinerarioVuelo::find($id);
        if ($leg) {
            $leg->update(['activo' => !$leg->activo]);
        }
    }

    public function deleteLeg(int $id): void
    {
        if (!$this->canEdit()) {
            return;
        }
        $leg = ItinerarioVuelo::find($id);
        if ($leg) {
            $num = $leg->numero_vuelo;
            $leg->delete();
            if ($this->editingLegId === $id) {
                $this->cancelEditLeg();
            }
            Notification::make()->title('Tramo eliminado')->body("Se quitó el vuelo {$num} de la plantilla.")->success()->send();
        }
    }

    // ---- ACCIONES TAB 3: CARGA RÁPIDA DE UN DÍA ----

    public function cloneFromDate(): void
    {
        if (empty($this->cloneFecha)) {
            return;
        }
        $rows = ItinerarioService::getScheduleFromDate($this->cloneFecha);
        if (empty($rows)) {
            Notification::make()
                ->title('Sin vuelos en esa fecha')
                ->body('No se encontraron vuelos físicos el ' . Carbon::parse($this->cloneFecha)->format('d/m/Y') . '.')
                ->warning()
                ->send();
            return;
        }
        $this->batchRows = $rows;
        Notification::make()
            ->title('Itinerario clonado')
            ->body('Se trajeron ' . count($rows) . ' vuelos del ' . Carbon::parse($this->cloneFecha)->format('d/m/Y') . '. Ajusta lo necesario y guarda.')
            ->success()
            ->send();
    }

    public function loadBatchFromTemplate(): void
    {
        if (empty($this->batchFecha)) {
            return;
        }
        $isoDay = (int) Carbon::parse($this->batchFecha)->dayOfWeekIso;
        $legs = ItinerarioVuelo::where('dia_semana', $isoDay)
            ->where('activo', true)
            ->orderBy('hora_despegue')
            ->orderBy('orden')
            ->get();

        if ($legs->isEmpty()) {
            Notification::make()
                ->title('Sin plantilla para ese día')
                ->body((ItinerarioVuelo::DIAS_SEMANA[$isoDay] ?? 'Este día') . ' no tiene vuelos activos en el Itinerario Maestro.')
                ->warning()
                ->send();
            return;
        }

        $this->batchRows = $legs->map(fn ($l) => [
            'numero_vuelo' => $l->numero_vuelo,
            'tipo_vuelo' => $l->tipo_vuelo ?: 'comercial',
            'ruta_id' => $l->ruta_id,
            'hora_despegue' => substr((string) $l->hora_despegue, 0, 5),
        ])->values()->all();
    }

    public function addBatchRow(): void
    {
        $suggestedRutaId = null;
        $suggestedHora = '08:00';

        $last = end($this->batchRows);
        if ($last && !empty($last['ruta_id'])) {
            $prevRoute = Ruta::find($last['ruta_id']);
            if ($prevRoute) {
                $nextRoute = Ruta::whereRaw("UPPER(TRIM(COALESCE(via, ''))) = 'DIRECTO'")
                    ->where('origen', $prevRoute->destino)
                    ->orderBy('destino')
                    ->first();
                $suggestedRutaId = $nextRoute?->id;
            }
            if (!empty($last['hora_despegue'])) {
                try {
                    $suggestedHora = Carbon::createFromFormat('H:i', substr($last['hora_despegue'], 0, 5))
                        ->addMinutes(80)
                        ->format('H:i');
                } catch (\Throwable) {
                }
            }
        }

        if (!$suggestedRutaId) {
            $suggestedRutaId = Ruta::whereRaw("UPPER(TRIM(COALESCE(via, ''))) = 'DIRECTO'")
                ->orderBy('origen')
                ->orderBy('destino')
                ->value('id');
        }

        $this->batchRows[] = [
            'numero_vuelo' => '',
            'tipo_vuelo' => 'comercial',
            'ruta_id' => $suggestedRutaId,
            'hora_despegue' => $suggestedHora,
        ];
    }

    public function removeBatchRow(int $index): void
    {
        unset($this->batchRows[$index]);
        $this->batchRows = array_values($this->batchRows);
    }

    public function saveBatchDay(): void
    {
        if (!$this->canEdit()) {
            return;
        }

        if (empty($this->batchFecha) || empty($this->batchRows)) {
            Notification::make()->title('Agregue al menos un vuelo para guardar')->warning()->send();
            return;
        }

        $res = ItinerarioService::saveDailyBatch($this->batchFecha, $this->batchRows);

        if (!empty($res['errores'])) {
            Notification::make()
                ->title('Revisar observaciones')
                ->body(implode(' | ', array_slice($res['errores'], 0, 3)))
                ->warning()
                ->send();
        }

        if ($res['creados'] > 0) {
            Notification::make()
                ->title('Vuelos del día guardados')
                ->body("Se crearon {$res['creados']} vuelo(s) para el " . Carbon::parse($this->batchFecha)->format('d/m/Y') . ($res['omitidos'] > 0 ? " ({$res['omitidos']} omitidos por duplicado)." : '.'))
                ->success()
                ->send();
        } elseif (empty($res['errores'])) {
            Notification::make()
                ->title('Sin cambios')
                ->body('Todos los vuelos ingresados ya existían en esa fecha.')
                ->info()
                ->send();
        }
    }

    public function getViewData(): array
    {
        $directRoutes = Ruta::whereRaw("UPPER(TRIM(COALESCE(via, ''))) = 'DIRECTO'")
            ->orderBy('origen')
            ->orderBy('destino')
            ->get();
        $routesById = $directRoutes->keyBy('id');

        // Preview Tab 1
        $preview = (!empty($this->genDesde) && !empty($this->genHasta))
            ? ItinerarioService::previewRange($this->genDesde, $this->genHasta)
            : ['days' => [], 'total_nuevos' => 0, 'total_existentes' => 0, 'total_dias_operativos' => 0];

        $nuevosSeleccionados = 0;
        foreach ($preview['days'] as $d) {
            if (!in_array($d['fecha'], $this->excludedDates, true)) {
                $nuevosSeleccionados += $d['nuevos'];
            }
        }

        // Plantilla Tab 2
        $countsByDay = ItinerarioVuelo::where('activo', true)
            ->selectRaw('dia_semana, COUNT(*) as cnt')
            ->groupBy('dia_semana')
            ->pluck('cnt', 'dia_semana')
            ->toArray();

        $dayLegs = ItinerarioVuelo::with('ruta')
            ->where('dia_semana', $this->selectedDay)
            ->orderBy('hora_despegue')
            ->orderBy('orden')
            ->get();

        $dayChain = ItinerarioService::validateChain(
            $dayLegs->where('activo', true)->map(fn ($l) => [
                'numero_vuelo' => $l->numero_vuelo,
                'origen' => $l->ruta?->origen ?? '',
                'destino' => $l->ruta?->destino ?? '',
                'hora_despegue' => substr((string) $l->hora_despegue, 0, 5),
            ])->values()->all()
        );

        // Cadena Tab 3
        $batchChainInput = [];
        foreach ($this->batchRows as $r) {
            $rt = !empty($r['ruta_id']) ? $routesById->get(intval($r['ruta_id'])) : null;
            if ($rt) {
                $batchChainInput[] = [
                    'numero_vuelo' => $r['numero_vuelo'] ?: '?',
                    'origen' => $rt->origen,
                    'destino' => $rt->destino,
                    'hora_despegue' => $r['hora_despegue'] ?: '00:00',
                ];
            }
        }
        $batchChain = ItinerarioService::validateChain($batchChainInput);

        // Vuelos ya existentes en batchFecha para referencia visual
        $existingBatchCount = !empty($this->batchFecha)
            ? Vuelo::whereDate('fecha_operacion', $this->batchFecha)->where('es_conexion_virtual', false)->count()
            : 0;

        return [
            'directRoutes' => $directRoutes,
            'preview' => $preview,
            'nuevosSeleccionados' => $nuevosSeleccionados,
            'countsByDay' => $countsByDay,
            'dayLegs' => $dayLegs,
            'dayChain' => $dayChain,
            'batchChain' => $batchChain,
            'existingBatchCount' => $existingBatchCount,
            'diasSemana' => ItinerarioVuelo::DIAS_SEMANA,
            'diasCortos' => ItinerarioVuelo::DIAS_CORTOS,
            'canEdit' => $this->canEdit(),
        ];
    }
}
