<?php

namespace App\Filament\Pages;

use App\Models\ArrendamientoAeropuerto;
use App\Models\ArrendamientoEspacio;
use App\Models\ArrendamientoRegistro;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;

class ArrendamientosNaabol extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-building-office-2';
    protected string $view = 'filament.pages.arrendamientos-naabol';
    protected static ?string $slug = 'arrendamientos-naabol';
    protected static ?string $title = 'Arrendamientos NAABOL';
    protected static ?string $navigationLabel = 'Arrendamientos NAABOL';
    protected static \UnitEnum|string|null $navigationGroup = 'Servicios SAT';
    protected static ?int $navigationSort = 3;

    public static function canAccess(): bool
    {
        return auth()->user()?->isAdmin() || auth()->user()?->isSat() || auth()->user()?->isConsulta();
    }

    public function canEdit(): bool
    {
        return auth()->user()?->isAdmin() || auth()->user()?->isSat();
    }

    public string $activeTab = 'mensual'; // mensual | resumen | contratos

    #[Url(as: 'anio')]
    public int $anio = 2026;

    #[Url(as: 'aeropuerto')]
    public ?int $selectedAeropuertoId = null;

    // Filtro en Tab Resumen
    public string $filtroEstadoResumen = 'todos'; // todos | pagado | pendiente

    // Editor de mes independiente (Tab 1)
    public ?int $editingMes = null;
    public array $monthForm = []; // [espacio_id => ['monto_bs' => '', 'estado' => 'pendiente', 'observaciones' => '']]

    // CRUD Aeropuertos (Tab 3)
    public bool $showAeropuertoForm = false;
    public ?int $editingAeropuertoId = null;
    public string $aeroCodigo = '';
    public string $aeroNombre = '';
    public string $aeroOficial = '';

    // CRUD Espacios / Contratos (Tab 3)
    public ?int $editingEspacioId = null;
    public string $espObjeto = '';
    public string $espCategoria = 'arrendamiento';
    public string $espCanonBase = '0.00';
    public string $espDescuentoPct = '0.00';
    public string $espMontoFijo = '0.00';
    public bool $espEsVariable = false;
    public bool $espActivo = true;

    public function mount(): void
    {
        $maxAnio = ArrendamientoRegistro::max('anio');
        if ($maxAnio && !request()->has('anio')) {
            $this->anio = (int) $maxAnio;
        }

        if (!$this->selectedAeropuertoId) {
            $first = ArrendamientoAeropuerto::where('activo', true)->orderBy('orden')->orderBy('id')->first();
            $this->selectedAeropuertoId = $first?->id;
        }
    }

    public function setTab(string $tab): void
    {
        $this->activeTab = $tab;
        $this->editingMes = null;
    }

    public function selectAeropuerto(int $aeropuertoId): void
    {
        $this->selectedAeropuertoId = $aeropuertoId;
        $this->editingMes = null;
        $this->resetEspacioForm();
    }

    public function openMonthEditor(int $mes): void
    {
        if (!$this->selectedAeropuertoId || $mes < 1 || $mes > 12) {
            return;
        }

        $this->editingMes = $mes;
        $espacios = ArrendamientoEspacio::where('arrendamiento_aeropuerto_id', $this->selectedAeropuertoId)
            ->orderBy('orden')
            ->orderBy('id')
            ->get();

        $existing = ArrendamientoRegistro::whereIn('arrendamiento_espacio_id', $espacios->pluck('id'))
            ->where('anio', $this->anio)
            ->where('mes', $mes)
            ->get()
            ->keyBy('arrendamiento_espacio_id');

        $this->monthForm = [];
        foreach ($espacios as $esp) {
            $reg = $existing->get($esp->id);
            if (!$esp->activo && !$reg) {
                continue;
            }
            $this->monthForm[$esp->id] = [
                'objeto' => $esp->objeto,
                'categoria' => $esp->categoria,
                'es_variable' => (bool) $esp->es_variable,
                'monto_fijo' => (float) $esp->monto_mensual_fijo_bs,
                'monto_bs' => $reg ? number_format((float) $reg->monto_bs, 2, '.', '') : '',
                'estado' => $reg ? $reg->estado : 'pendiente',
                'observaciones' => $reg?->observaciones ?? '',
            ];
        }
    }

    public function closeMonthEditor(): void
    {
        $this->editingMes = null;
        $this->monthForm = [];
    }

    public function fillFixedForMonth(): void
    {
        if (!$this->canEdit() || !$this->editingMes) {
            return;
        }

        $filled = 0;
        foreach ($this->monthForm as $espId => $row) {
            $current = trim((string) ($row['monto_bs'] ?? ''));
            if ($current === '' && !$row['es_variable'] && floatval($row['monto_fijo']) > 0) {
                $this->monthForm[$espId]['monto_bs'] = number_format((float) $row['monto_fijo'], 2, '.', '');
                $filled++;
            }
        }

        Notification::make()
            ->title($filled > 0 ? "Se precargaron {$filled} cánones fijos" : 'Todos los cánones fijos ya tenían valor')
            ->info()
            ->send();
    }

    public function markEditingMonthPaid(): void
    {
        if (!$this->canEdit() || !$this->editingMes) {
            return;
        }

        foreach ($this->monthForm as $espId => $row) {
            if (is_numeric($row['monto_bs']) && floatval($row['monto_bs']) > 0) {
                $this->monthForm[$espId]['estado'] = 'pagado';
            }
        }
    }

    public function saveMonth(): void
    {
        if (!$this->canEdit() || !$this->editingMes || !$this->selectedAeropuertoId) {
            return;
        }

        $mes = $this->editingMes;
        $anio = $this->anio;
        $saved = 0;
        $removed = 0;

        DB::transaction(function () use ($mes, $anio, &$saved, &$removed) {
            foreach ($this->monthForm as $espId => $row) {
                $raw = str_replace(',', '.', trim((string) ($row['monto_bs'] ?? '')));
                $val = ($raw !== '' && is_numeric($raw)) ? round(floatval($raw), 2) : 0.0;

                if ($val > 0) {
                    ArrendamientoRegistro::updateOrCreate(
                        [
                            'arrendamiento_espacio_id' => (int) $espId,
                            'anio' => $anio,
                            'mes' => $mes,
                        ],
                        [
                            'monto_bs' => $val,
                            'estado' => in_array($row['estado'] ?? '', ['pagado', 'pendiente'], true) ? $row['estado'] : 'pendiente',
                            'observaciones' => trim((string) ($row['observaciones'] ?? '')) ?: null,
                            'user_id' => auth()->id(),
                        ]
                    );
                    $saved++;
                } else {
                    $deleted = ArrendamientoRegistro::where('arrendamiento_espacio_id', (int) $espId)
                        ->where('anio', $anio)
                        ->where('mes', $mes)
                        ->delete();
                    $removed += $deleted;
                }
            }
        });

        $mesNombre = ArrendamientoRegistro::MESES[$mes] ?? "Mes {$mes}";
        Notification::make()
            ->title("{$mesNombre} {$anio} guardado ({$saved} conceptos" . ($removed > 0 ? ", {$removed} limpiados" : '') . ')')
            ->success()
            ->send();

        $this->editingMes = null;
        $this->monthForm = [];
    }

    public function toggleCellEstado(int $espacioId, int $mes): void
    {
        if (!$this->canEdit()) {
            return;
        }

        $reg = ArrendamientoRegistro::where('arrendamiento_espacio_id', $espacioId)
            ->where('anio', $this->anio)
            ->where('mes', $mes)
            ->first();

        if (!$reg) {
            return;
        }

        $reg->estado = $reg->estado === 'pagado' ? 'pendiente' : 'pagado';
        $reg->save();
    }

    // --- Tab 3: Aeropuertos ---
    public function openNewAeropuerto(): void
    {
        $this->editingAeropuertoId = null;
        $this->aeroCodigo = '';
        $this->aeroNombre = '';
        $this->aeroOficial = '';
        $this->showAeropuertoForm = true;
    }

    public function saveAeropuerto(): void
    {
        if (!$this->canEdit()) {
            return;
        }

        $codigo = strtoupper(trim($this->aeroCodigo));
        $nombre = strtoupper(trim($this->aeroNombre));
        if ($codigo === '' || $nombre === '') {
            Notification::make()->title('Código IATA y nombre son obligatorios')->warning()->send();
            return;
        }

        $exists = ArrendamientoAeropuerto::where('codigo', $codigo)
            ->when($this->editingAeropuertoId, fn ($q) => $q->where('id', '!=', $this->editingAeropuertoId))
            ->exists();

        if ($exists) {
            Notification::make()->title("Ya existe un aeropuerto con código {$codigo}")->danger()->send();
            return;
        }

        $aero = ArrendamientoAeropuerto::updateOrCreate(
            ['id' => $this->editingAeropuertoId],
            [
                'codigo' => $codigo,
                'nombre' => $nombre,
                'nombre_oficial' => trim($this->aeroOficial) ?: null,
                'orden' => $this->editingAeropuertoId
                    ? (ArrendamientoAeropuerto::find($this->editingAeropuertoId)?->orden ?? 100)
                    : ((int) ArrendamientoAeropuerto::max('orden') + 10),
                'activo' => true,
            ]
        );

        $this->selectedAeropuertoId = $aero->id;
        $this->showAeropuertoForm = false;
        $this->editingAeropuertoId = null;

        Notification::make()->title("Aeropuerto {$aero->nombre} ({$aero->codigo}) guardado")->success()->send();
    }

    // --- Tab 3: Espacios / Contratos ---
    public function updatedEspCanonBase(): void
    {
        $this->recalcularMontoFijo();
    }

    public function updatedEspDescuentoPct(): void
    {
        $this->recalcularMontoFijo();
    }

    private function recalcularMontoFijo(): void
    {
        $base = floatval(str_replace(',', '.', $this->espCanonBase));
        $desc = max(0.0, min(100.0, floatval(str_replace(',', '.', $this->espDescuentoPct))));
        $neto = round($base * (1 - ($desc / 100)), 2);
        $this->espMontoFijo = number_format($neto, 2, '.', '');
    }

    public function editEspacio(int $id): void
    {
        $esp = ArrendamientoEspacio::find($id);
        if (!$esp) {
            return;
        }
        $this->editingEspacioId = $esp->id;
        $this->espObjeto = $esp->objeto;
        $this->espCategoria = $esp->categoria;
        $this->espCanonBase = number_format((float) $esp->canon_base_bs, 2, '.', '');
        $this->espDescuentoPct = number_format((float) $esp->descuento_pct, 2, '.', '');
        $this->espMontoFijo = number_format((float) $esp->monto_mensual_fijo_bs, 2, '.', '');
        $this->espEsVariable = (bool) $esp->es_variable;
        $this->espActivo = (bool) $esp->activo;
    }

    public function resetEspacioForm(): void
    {
        $this->editingEspacioId = null;
        $this->espObjeto = '';
        $this->espCategoria = 'arrendamiento';
        $this->espCanonBase = '0.00';
        $this->espDescuentoPct = '0.00';
        $this->espMontoFijo = '0.00';
        $this->espEsVariable = false;
        $this->espActivo = true;
    }

    public function saveEspacio(): void
    {
        if (!$this->canEdit() || !$this->selectedAeropuertoId) {
            return;
        }

        $objeto = trim($this->espObjeto);
        if ($objeto === '') {
            Notification::make()->title('El nombre/objeto del espacio es obligatorio')->warning()->send();
            return;
        }

        $base = round(floatval(str_replace(',', '.', $this->espCanonBase)), 2);
        $desc = round(max(0.0, min(100.0, floatval(str_replace(',', '.', $this->espDescuentoPct)))), 2);
        $fijo = $this->espEsVariable ? 0.0 : round(floatval(str_replace(',', '.', $this->espMontoFijo)), 2);

        $orden = $this->editingEspacioId
            ? (ArrendamientoEspacio::find($this->editingEspacioId)?->orden ?? 100)
            : ((int) ArrendamientoEspacio::where('arrendamiento_aeropuerto_id', $this->selectedAeropuertoId)->max('orden') + 10);

        ArrendamientoEspacio::updateOrCreate(
            ['id' => $this->editingEspacioId],
            [
                'arrendamiento_aeropuerto_id' => $this->selectedAeropuertoId,
                'objeto' => $objeto,
                'categoria' => $this->espCategoria,
                'canon_base_bs' => $base,
                'descuento_pct' => $desc,
                'monto_mensual_fijo_bs' => $fijo,
                'es_variable' => $this->espEsVariable,
                'orden' => $orden,
                'activo' => $this->espActivo,
            ]
        );

        Notification::make()
            ->title($this->editingEspacioId ? 'Contrato actualizado (meses anteriores no fueron alterados)' : 'Nuevo espacio registrado')
            ->success()
            ->send();

        $this->resetEspacioForm();
    }

    public function toggleEspacioActivo(int $id): void
    {
        if (!$this->canEdit()) {
            return;
        }
        $esp = ArrendamientoEspacio::find($id);
        if (!$esp) {
            return;
        }
        $esp->activo = !$esp->activo;
        $esp->save();
    }

    public function getViewData(): array
    {
        $aeropuertos = ArrendamientoAeropuerto::where('activo', true)
            ->orderBy('orden')
            ->orderBy('id')
            ->get();

        $selectedAero = $aeropuertos->firstWhere('id', $this->selectedAeropuertoId) ?? $aeropuertos->first();
        if ($selectedAero && $this->selectedAeropuertoId !== $selectedAero->id) {
            $this->selectedAeropuertoId = $selectedAero->id;
        }

        // Todos los registros del año seleccionado (una sola consulta liviana)
        $allRegsAnio = DB::table('arrendamiento_registros as r')
            ->join('arrendamiento_espacios as e', 'e.id', '=', 'r.arrendamiento_espacio_id')
            ->where('r.anio', $this->anio)
            ->select(
                'r.id',
                'r.arrendamiento_espacio_id',
                'e.arrendamiento_aeropuerto_id',
                'e.categoria',
                'r.mes',
                'r.monto_bs',
                'r.estado',
                'r.observaciones'
            )
            ->get();

        // Totales por aeropuerto para pills y resumen
        $totalesPorAero = [];
        $resumenAeropuertos = [];
        $mensualPorAero = [];
        $totalesMesGlobal = array_fill(1, 12, 0.0);

        foreach ($aeropuertos as $a) {
            $totalesPorAero[$a->id] = ['total' => 0.0, 'pagado' => 0.0, 'pendiente' => 0.0];
            $resumenAeropuertos[$a->id] = [
                'aeropuerto' => $a,
                'arrendamiento' => 0.0,
                'telefonia' => 0.0,
                'energia_electrica' => 0.0,
                'pagado' => 0.0,
                'pendiente' => 0.0,
                'total' => 0.0,
            ];
            $mensualPorAero[$a->id] = array_fill(1, 12, 0.0);
        }

        foreach ($allRegsAnio as $row) {
            $aid = (int) $row->arrendamiento_aeropuerto_id;
            $mes = (int) $row->mes;
            $monto = (float) $row->monto_bs;

            if (isset($totalesPorAero[$aid])) {
                $totalesPorAero[$aid]['total'] += $monto;
                if ($row->estado === 'pagado') {
                    $totalesPorAero[$aid]['pagado'] += $monto;
                } else {
                    $totalesPorAero[$aid]['pendiente'] += $monto;
                }
            }

            // Aplicar filtro de estado en Tab Resumen
            if ($this->filtroEstadoResumen !== 'todos' && $row->estado !== $this->filtroEstadoResumen) {
                continue;
            }

            if (isset($resumenAeropuertos[$aid])) {
                $cat = $row->categoria;
                if (isset($resumenAeropuertos[$aid][$cat])) {
                    $resumenAeropuertos[$aid][$cat] += $monto;
                }
                if ($row->estado === 'pagado') {
                    $resumenAeropuertos[$aid]['pagado'] += $monto;
                } else {
                    $resumenAeropuertos[$aid]['pendiente'] += $monto;
                }
                $resumenAeropuertos[$aid]['total'] += $monto;
                $mensualPorAero[$aid][$mes] += $monto;
                $totalesMesGlobal[$mes] += $monto;
            }
        }

        // Matriz del aeropuerto seleccionado
        $espaciosAero = $selectedAero
            ? ArrendamientoEspacio::where('arrendamiento_aeropuerto_id', $selectedAero->id)
                ->orderBy('orden')
                ->orderBy('id')
                ->get()
            : collect();

        $matriz = []; // [espacio_id][mes] => obj
        $totalesFila = [];
        $totalesMesAero = array_fill(1, 12, 0.0);
        $mesEstadoAero = []; // pagado | parcial | pendiente | vacio

        foreach ($espaciosAero as $e) {
            $matriz[$e->id] = [];
            $totalesFila[$e->id] = 0.0;
        }

        $mesStats = [];
        for ($m = 1; $m <= 12; $m++) {
            $mesStats[$m] = ['pagado' => 0, 'pendiente' => 0];
        }

        foreach ($allRegsAnio as $row) {
            if (!$selectedAero || (int) $row->arrendamiento_aeropuerto_id !== (int) $selectedAero->id) {
                continue;
            }
            $eid = (int) $row->arrendamiento_espacio_id;
            $mes = (int) $row->mes;
            $monto = (float) $row->monto_bs;
            $matriz[$eid][$mes] = $row;
            $totalesFila[$eid] = ($totalesFila[$eid] ?? 0.0) + $monto;
            $totalesMesAero[$mes] += $monto;
            $mesStats[$mes][$row->estado === 'pagado' ? 'pagado' : 'pendiente']++;
        }

        for ($m = 1; $m <= 12; $m++) {
            if ($mesStats[$m]['pagado'] > 0 && $mesStats[$m]['pendiente'] === 0) {
                $mesEstadoAero[$m] = 'pagado';
            } elseif ($mesStats[$m]['pagado'] > 0 && $mesStats[$m]['pendiente'] > 0) {
                $mesEstadoAero[$m] = 'parcial';
            } elseif ($mesStats[$m]['pendiente'] > 0) {
                $mesEstadoAero[$m] = 'pendiente';
            } else {
                $mesEstadoAero[$m] = 'vacio';
            }
        }

        $years = ArrendamientoRegistro::select('anio')
            ->distinct()
            ->orderBy('anio', 'desc')
            ->pluck('anio')
            ->map(fn ($y) => (int) $y)
            ->toArray();

        $curYear = (int) date('Y');
        if (!in_array($curYear, $years, true)) {
            array_unshift($years, $curYear);
        }
        if (!in_array($curYear + 1, $years, true)) {
            array_unshift($years, $curYear + 1);
        }
        rsort($years);

        // Totales globales del resumen
        $resumenGlobal = [
            'arrendamiento' => array_sum(array_column($resumenAeropuertos, 'arrendamiento')),
            'telefonia' => array_sum(array_column($resumenAeropuertos, 'telefonia')),
            'energia_electrica' => array_sum(array_column($resumenAeropuertos, 'energia_electrica')),
            'pagado' => array_sum(array_column($resumenAeropuertos, 'pagado')),
            'pendiente' => array_sum(array_column($resumenAeropuertos, 'pendiente')),
            'total' => array_sum(array_column($resumenAeropuertos, 'total')),
        ];

        return [
            'aeropuertos' => $aeropuertos,
            'selectedAero' => $selectedAero,
            'espaciosAero' => $espaciosAero,
            'totalesPorAero' => $totalesPorAero,
            'matriz' => $matriz,
            'totalesFila' => $totalesFila,
            'totalesMesAero' => $totalesMesAero,
            'mesEstadoAero' => $mesEstadoAero,
            'resumenAeropuertos' => $resumenAeropuertos,
            'resumenGlobal' => $resumenGlobal,
            'mensualPorAero' => $mensualPorAero,
            'totalesMesGlobal' => $totalesMesGlobal,
            'years' => $years,
            'meses' => ArrendamientoRegistro::MESES,
            'mesesCorto' => ArrendamientoRegistro::MESES_CORTO,
            'categorias' => ArrendamientoEspacio::CATEGORIAS,
        ];
    }
}
