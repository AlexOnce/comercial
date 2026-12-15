<?php

namespace App\Filament\Resources\Cargas\Pages;

use App\Filament\Resources\Cargas\CargaResource;
use App\Models\Carga;
use App\Models\Ruta;
use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Grid;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ListCargas extends ListRecords
{
    protected static string $resource = CargaResource::class;

    protected string $view = 'filament.pages.registro-carga-page';

    public int $selectedYear = 2026;
    public int $selectedMonth = 11;
    public bool $isEditing = false;
    public string $searchRuta = '';

    /** @var array<int, array{peso_kg: mixed, ingresos_bs: mixed}> */
    public array $inputs = [];

    /** @var array<int, int> Rutas agregadas manualmente durante una sesión de edición */
    public array $addedRouteIds = [];

    public string $routeToAdd = '';

    protected const ORIGEN_ORDER = [
        'CBB' => 1,
        'LPB' => 2,
        'VVI' => 3,
        'CIJ' => 4,
        'TDD' => 5,
        'GYA' => 6,
    ];

    public static array $cityNames = [
        'LPB' => 'La Paz',
        'CBB' => 'Cochabamba',
        'VVI' => 'Santa Cruz',
        'CIJ' => 'Cobija (Pando)',
        'TDD' => 'Trinidad (Beni)',
        'GYA' => 'Guayaramerín (Beni)',
        'TJA' => 'Tarija',
        'SRE' => 'Sucre',
        'UYU' => 'Uyuni',
        'CCA' => 'Chimoré',
        'POI' => 'Potosí',
        'BYC' => 'Yacuiba',
        'SJO' => 'San José',
        'RIB' => 'Riberalta',
        'SJP' => 'São José do Rio Preto',
    ];

    public static array $monthsNames = [
        1 => 'Enero',
        2 => 'Febrero',
        3 => 'Marzo',
        4 => 'Abril',
        5 => 'Mayo',
        6 => 'Junio',
        7 => 'Julio',
        8 => 'Agosto',
        9 => 'Septiembre',
        10 => 'Octubre',
        11 => 'Noviembre',
        12 => 'Diciembre',
    ];

    public static array $monthsShort = [
        1 => 'Ene',
        2 => 'Feb',
        3 => 'Mar',
        4 => 'Abr',
        5 => 'May',
        6 => 'Jun',
        7 => 'Jul',
        8 => 'Ago',
        9 => 'Sep',
        10 => 'Oct',
        11 => 'Nov',
        12 => 'Dic',
    ];

    public function mount(): void
    {
        parent::mount();

        $latest = Carga::orderBy('anio', 'desc')->orderBy('mes', 'desc')->first();
        if ($latest) {
            $this->selectedYear = (int) $latest->anio;
            $this->selectedMonth = (int) $latest->mes;
        } else {
            $this->selectedYear = (int) date('Y');
            $this->selectedMonth = (int) date('n');
        }

        $this->loadMonthInputs();
    }

    public function canEditCarga(): bool
    {
        $user = auth()->user();
        return (bool) ($user?->isAdmin() || $user?->isComercial() || $user?->isCarga());
    }

    public function selectPeriod(int $year, int $month): void
    {
        $this->selectedYear = $year;
        $this->selectedMonth = $month;
        $this->isEditing = false;
        $this->addedRouteIds = [];
        $this->routeToAdd = '';
        $this->loadMonthInputs();
    }

    public function updatedSelectedYear(): void
    {
        $this->isEditing = false;
        $this->addedRouteIds = [];
        $this->routeToAdd = '';
        $this->loadMonthInputs();
    }

    public function startEditing(): void
    {
        if (!$this->canEditCarga()) {
            return;
        }
        $this->addedRouteIds = [];
        $this->routeToAdd = '';
        $this->loadMonthInputs();
        $this->isEditing = true;
    }

    public function cancelEditing(): void
    {
        $this->isEditing = false;
        $this->addedRouteIds = [];
        $this->routeToAdd = '';
        $this->loadMonthInputs();
    }

    public function addRouteToEdit(): void
    {
        if (!$this->canEditCarga() || !$this->isEditing) {
            return;
        }

        $rutaId = (int) $this->routeToAdd;
        if ($rutaId <= 0) {
            return;
        }

        if (!in_array($rutaId, $this->addedRouteIds, true)) {
            $this->addedRouteIds[] = $rutaId;
        }

        if (!isset($this->inputs[$rutaId])) {
            $this->inputs[$rutaId] = [
                'peso_kg' => '',
                'ingresos_bs' => '',
            ];
        }

        $this->routeToAdd = '';
    }

    /**
     * Devuelve las rutas deduplicadas por par único (Origen → Destino),
     * ya que en carga no aplican transbordos ni vías.
     *
     * @return Collection<int, Ruta>
     */
    public static function getUniqueCargoRutas(): Collection
    {
        $usedRutaIds = Carga::query()
            ->select('ruta_id')
            ->distinct()
            ->pluck('ruta_id')
            ->flip()
            ->all();

        $all = Ruta::all();

        return $all
            ->groupBy(fn (Ruta $r) => strtoupper((string) $r->origen) . '->' . strtoupper((string) $r->destino))
            ->map(function (Collection $group) use ($usedRutaIds) {
                return $group->sort(function (Ruta $a, Ruta $b) use ($usedRutaIds) {
                    // 1. Priorizar la ruta que ya tenga registros históricos en cargas
                    $aUsed = isset($usedRutaIds[$a->id]) ? 0 : 1;
                    $bUsed = isset($usedRutaIds[$b->id]) ? 0 : 1;
                    if ($aUsed !== $bUsed) {
                        return $aUsed <=> $bUsed;
                    }
                    // 2. Priorizar la ruta directa si existe
                    if ($a->es_directa !== $b->es_directa) {
                        return $a->es_directa ? -1 : 1;
                    }
                    // 3. Menor sort_order explícito, luego menor id
                    $aSort = ((int) ($a->sort_order ?? 0)) > 0 ? (int) $a->sort_order : 9999;
                    $bSort = ((int) ($b->sort_order ?? 0)) > 0 ? (int) $b->sort_order : 9999;
                    if ($aSort !== $bSort) {
                        return $aSort <=> $bSort;
                    }
                    return $a->id <=> $b->id;
                })->first();
            })
            ->filter()
            ->sort(function (Ruta $a, Ruta $b) {
                $oriA = strtoupper((string) $a->origen);
                $oriB = strtoupper((string) $b->origen);
                $ordA = self::ORIGEN_ORDER[$oriA] ?? 99;
                $ordB = self::ORIGEN_ORDER[$oriB] ?? 99;
                if ($ordA !== $ordB) {
                    return $ordA <=> $ordB;
                }
                if ($oriA !== $oriB) {
                    return strcmp($oriA, $oriB);
                }
                return strcmp(strtoupper((string) $a->destino), strtoupper((string) $b->destino));
            })
            ->values();
    }

    public function loadMonthInputs(): void
    {
        $rutas = self::getUniqueCargoRutas();
        $existing = Carga::where('anio', $this->selectedYear)
            ->where('mes', $this->selectedMonth)
            ->get()
            ->keyBy('ruta_id');

        $this->inputs = [];
        foreach ($rutas as $ruta) {
            $rec = $existing->get($ruta->id);
            $this->inputs[$ruta->id] = [
                'peso_kg' => $rec ? (float) $rec->peso_kg : '',
                'ingresos_bs' => $rec ? (float) $rec->ingresos_bs : '',
            ];
        }

        // Asegurar que cualquier registro histórico cuya ruta_id no haya sido la canónica también se cargue
        foreach ($existing as $rutaId => $rec) {
            if (!isset($this->inputs[$rutaId])) {
                $this->inputs[$rutaId] = [
                    'peso_kg' => (float) $rec->peso_kg,
                    'ingresos_bs' => (float) $rec->ingresos_bs,
                ];
            }
        }
    }

    public function saveMonth(): void
    {
        if (!$this->canEditCarga()) {
            Notification::make()
                ->title('Sin permisos')
                ->body('Tu usuario tiene acceso solo de lectura en Carga.')
                ->danger()
                ->send();
            return;
        }

        $year = $this->selectedYear;
        $month = $this->selectedMonth;
        $saved = 0;
        $deleted = 0;
        $totalKg = 0.0;
        $totalBs = 0.0;

        DB::transaction(function () use ($year, $month, &$saved, &$deleted, &$totalKg, &$totalBs) {
            foreach ($this->inputs as $rutaId => $vals) {
                $peso = round(max(0, floatval($vals['peso_kg'] ?? 0)), 2);
                $ingresos = round(max(0, floatval($vals['ingresos_bs'] ?? 0)), 2);

                if ($peso > 0 || $ingresos > 0) {
                    Carga::updateOrCreate(
                        [
                            'ruta_id' => (int) $rutaId,
                            'anio' => $year,
                            'mes' => $month,
                        ],
                        [
                            'peso_kg' => $peso,
                            'ingresos_bs' => $ingresos,
                        ]
                    );
                    $saved++;
                    $totalKg += $peso;
                    $totalBs += $ingresos;
                } else {
                    $removed = Carga::where('ruta_id', (int) $rutaId)
                        ->where('anio', $year)
                        ->where('mes', $month)
                        ->delete();
                    $deleted += $removed;
                }
            }
        });

        $this->isEditing = false;
        $this->addedRouteIds = [];
        $this->routeToAdd = '';
        $this->loadMonthInputs();

        $monthName = self::$monthsNames[$month] ?? (string) $month;
        Notification::make()
            ->title("Carga de {$monthName} {$year} guardada")
            ->body("{$saved} rutas registradas · " . number_format($totalKg, 2) . ' Kg · Bs. ' . number_format($totalBs, 2) . ($deleted > 0 ? " ({$deleted} eliminadas)" : ''))
            ->success()
            ->send();
    }

    public function getMonthsStatusForYear(): array
    {
        $rows = Carga::where('anio', $this->selectedYear)
            ->select(
                'mes',
                DB::raw('COUNT(*) as rutas_count'),
                DB::raw('SUM(peso_kg) as total_kg'),
                DB::raw('SUM(ingresos_bs) as total_bs')
            )
            ->groupBy('mes')
            ->get()
            ->keyBy('mes');

        $result = [];
        for ($m = 1; $m <= 12; $m++) {
            $r = $rows->get($m);
            $result[$m] = [
                'short' => self::$monthsShort[$m],
                'name' => self::$monthsNames[$m],
                'has_data' => $r !== null && (floatval($r->total_kg) > 0 || floatval($r->total_bs) > 0),
                'rutas_count' => $r ? (int) $r->rutas_count : 0,
                'total_kg' => $r ? round(floatval($r->total_kg), 2) : 0.0,
                'total_bs' => $r ? round(floatval($r->total_bs), 2) : 0.0,
            ];
        }
        return $result;
    }

    public function getViewPayload(): array
    {
        $rutas = self::getUniqueCargoRutas();
        $rutasById = $rutas->keyBy('id');

        // Incluir cualquier ruta histórica presente en $this->inputs que no estuviera en el set canónico
        $extraIds = array_diff(array_keys($this->inputs), $rutasById->keys()->all());
        if (!empty($extraIds)) {
            foreach (Ruta::whereIn('id', $extraIds)->get() as $extraRuta) {
                $rutas->push($extraRuta);
            }
        }

        $liveTotalKg = 0.0;
        $liveTotalBs = 0.0;
        $activeCount = 0;

        $visibleRows = [];
        $availableToAdd = [];

        foreach ($rutas as $ruta) {
            $in = $this->inputs[$ruta->id] ?? ['peso_kg' => '', 'ingresos_bs' => ''];
            $kg = floatval($in['peso_kg'] ?? 0);
            $bs = floatval($in['ingresos_bs'] ?? 0);
            $hasData = ($kg > 0 || $bs > 0);
            $isAddedInEdit = $this->isEditing && in_array($ruta->id, $this->addedRouteIds, true);

            if ($hasData) {
                $activeCount++;
                $liveTotalKg += $kg;
                $liveTotalBs += $bs;
            }

            $oriCode = strtoupper((string) $ruta->origen);
            $dstCode = strtoupper((string) $ruta->destino);
            $oriCity = self::$cityNames[$oriCode] ?? $oriCode;
            $dstCity = self::$cityNames[$dstCode] ?? $dstCode;

            // Solo mostrar rutas con registros (o las recién agregadas manualmente en modo edición)
            if ($hasData || $isAddedInEdit) {
                $visibleRows[] = [
                    'id' => $ruta->id,
                    'origen' => $oriCode,
                    'destino' => $dstCode,
                    'ori_city' => $oriCity,
                    'dst_city' => $dstCity,
                    'search_text' => mb_strtolower("{$oriCode} {$dstCode} {$oriCity} {$dstCity}"),
                    'kg' => $kg,
                    'bs' => $bs,
                    'has_data' => $hasData,
                ];
            } else {
                $availableToAdd[$ruta->id] = "{$oriCode} → {$dstCode} · {$oriCity} → {$dstCity}";
            }
        }

        // Aplicar buscador sobre las rutas visibles
        $filtered = array_filter($visibleRows, function ($row) {
            if (trim($this->searchRuta) !== '') {
                $needle = mb_strtolower(trim($this->searchRuta));
                return str_contains($row['search_text'], $needle);
            }
            return true;
        });

        // Ordenar de mayor a menor ingreso (las recién agregadas vacías quedan al final para llenarlas)
        usort($filtered, function ($a, $b) {
            if ($a['has_data'] !== $b['has_data']) {
                return $a['has_data'] ? -1 : 1;
            }
            return $b['bs'] <=> $a['bs'];
        });

        // Comparación con el mes anterior
        $prevMonth = $this->selectedMonth - 1;
        $prevYear = $this->selectedYear;
        if ($prevMonth < 1) {
            $prevMonth = 12;
            $prevYear--;
        }
        $prevKg = floatval(Carga::where('anio', $prevYear)->where('mes', $prevMonth)->sum('peso_kg'));
        $prevBs = floatval(Carga::where('anio', $prevYear)->where('mes', $prevMonth)->sum('ingresos_bs'));

        $kgDeltaPct = $prevKg > 0 ? round((($liveTotalKg - $prevKg) / $prevKg) * 100, 1) : null;
        $bsDeltaPct = $prevBs > 0 ? round((($liveTotalBs - $prevBs) / $prevBs) * 100, 1) : null;

        $latest = Carga::orderBy('anio', 'desc')->orderBy('mes', 'desc')->first();

        return [
            'rows' => array_values($filtered),
            'available_to_add' => $availableToAdd,
            'active_count' => $activeCount,
            'total_kg' => round($liveTotalKg, 2),
            'total_bs' => round($liveTotalBs, 2),
            'prev_month_label' => (self::$monthsShort[$prevMonth] ?? $prevMonth) . " {$prevYear}",
            'kg_delta_pct' => $kgDeltaPct,
            'bs_delta_pct' => $bsDeltaPct,
            'months_status' => $this->getMonthsStatusForYear(),
            'selected_month_name' => self::$monthsNames[$this->selectedMonth] ?? (string) $this->selectedMonth,
            'latest_label' => $latest ? ((self::$monthsNames[(int) $latest->mes] ?? $latest->mes) . " {$latest->anio}") : 'Sin datos',
            'can_edit' => $this->canEditCarga(),
        ];
    }

    private static function getNextUnregisteredPeriod(): array
    {
        $latest = Carga::orderBy('anio', 'desc')->orderBy('mes', 'desc')->first();
        if ($latest) {
            $nextMonth = (int) $latest->mes + 1;
            $nextYear = (int) $latest->anio;
            if ($nextMonth > 12) {
                $nextMonth = 1;
                $nextYear++;
            }
            return [$nextYear, $nextMonth];
        }

        return [(int) date('Y'), (int) date('n')];
    }

    private static function buildModalRowsForPeriod(int $year, int $month): array
    {
        $rutas = self::getUniqueCargoRutas();

        $existing = Carga::where('anio', $year)
            ->where('mes', $month)
            ->get()
            ->keyBy('ruta_id');

        $rows = [];
        foreach ($rutas as $ruta) {
            $rec = $existing->get($ruta->id);
            $ori = strtoupper((string) $ruta->origen);
            $dst = strtoupper((string) $ruta->destino);
            $oriCity = self::$cityNames[$ori] ?? $ori;
            $dstCity = self::$cityNames[$dst] ?? $dst;

            $rows[] = [
                'ruta_id' => $ruta->id,
                'ruta_label' => "{$ori} → {$dst} · {$oriCity} → {$dstCity}",
                'peso_kg' => $rec ? (float) $rec->peso_kg : null,
                'ingresos_bs' => $rec ? (float) $rec->ingresos_bs : null,
            ];
        }

        return $rows;
    }

    protected function getHeaderActions(): array
    {
        if (!$this->canEditCarga()) {
            return [];
        }

        [$defaultYear, $defaultMonth] = self::getNextUnregisteredPeriod();

        return [
            Action::make('nuevoRegistroMensual')
                ->label('Nuevo Registro Mensual')
                ->color('success')
                ->modalHeading('Nuevo Registro Mensual de Carga')
                ->modalDescription('Seleccione el año y mes e ingrese Peso (Kg) e Ingresos (Bs.) solo en los tramos Origen → Destino que tuvieron carga. Los vacíos se omiten.')
                ->modalWidth('6xl')
                ->modalSubmitActionLabel('Guardar carga del mes')
                ->fillForm(function (array $arguments) use ($defaultYear, $defaultMonth): array {
                    $year = (int) ($arguments['anio'] ?? $defaultYear);
                    $month = (int) ($arguments['mes'] ?? $defaultMonth);

                    return [
                        'anio' => $year,
                        'mes' => $month,
                        'items' => self::buildModalRowsForPeriod($year, $month),
                    ];
                })
                ->form([
                    Grid::make(2)->schema([
                        Select::make('anio')
                            ->label('Año')
                            ->options(array_combine(range(2025, 2030), range(2025, 2030)))
                            ->default($defaultYear)
                            ->live()
                            ->required()
                            ->afterStateUpdated(function ($state, $get, $set) {
                                $m = (int) ($get('mes') ?? date('n'));
                                $set('items', self::buildModalRowsForPeriod((int) $state, $m));
                            }),

                        Select::make('mes')
                            ->label('Mes')
                            ->options(self::$monthsNames)
                            ->default($defaultMonth)
                            ->live()
                            ->required()
                            ->afterStateUpdated(function ($state, $get, $set) {
                                $y = (int) ($get('anio') ?? date('Y'));
                                $set('items', self::buildModalRowsForPeriod($y, (int) $state));
                            }),
                    ]),

                    Placeholder::make('resumen_mensual')
                        ->label('Resumen en tiempo real')
                        ->content(function ($get) {
                            $items = $get('items') ?? [];
                            $filled = collect($items)->filter(
                                fn ($i) => floatval($i['peso_kg'] ?? 0) > 0 || floatval($i['ingresos_bs'] ?? 0) > 0
                            );
                            $totalKg = $filled->sum(fn ($i) => floatval($i['peso_kg'] ?? 0));
                            $totalBs = $filled->sum(fn ($i) => floatval($i['ingresos_bs'] ?? 0));
                            return "Rutas con carga: {$filled->count()}"
                                . ' · Total Peso: ' . number_format($totalKg, 2) . ' Kg'
                                . ' · Total Ingresos: Bs. ' . number_format($totalBs, 2);
                        }),

                    Repeater::make('items')
                        ->label('Rutas Origen → Destino')
                        ->default(fn () => self::buildModalRowsForPeriod($defaultYear, $defaultMonth))
                        ->addable(false)
                        ->reorderable(false)
                        ->deletable(false)
                        ->columns(12)
                        ->schema([
                            Hidden::make('ruta_id'),

                            TextInput::make('ruta_label')
                                ->label('Origen → Destino')
                                ->disabled()
                                ->dehydrated(false)
                                ->columnSpan(6),

                            TextInput::make('peso_kg')
                                ->label('Peso (Kg)')
                                ->numeric()
                                ->minValue(0)
                                ->step(0.01)
                                ->suffix('Kg')
                                ->placeholder('0.00')
                                ->live(onBlur: true)
                                ->columnSpan(3),

                            TextInput::make('ingresos_bs')
                                ->label('Ingresos (Bs.)')
                                ->numeric()
                                ->minValue(0)
                                ->step(0.01)
                                ->prefix('Bs.')
                                ->placeholder('0.00')
                                ->live(onBlur: true)
                                ->columnSpan(3),
                        ]),
                ])
                ->action(function (array $data) {
                    $year = (int) $data['anio'];
                    $month = (int) $data['mes'];
                    $items = $data['items'] ?? [];

                    $saved = 0;
                    $totalKg = 0.0;
                    $totalBs = 0.0;

                    DB::transaction(function () use ($year, $month, $items, &$saved, &$totalKg, &$totalBs) {
                        foreach ($items as $item) {
                            $rutaId = (int) ($item['ruta_id'] ?? 0);
                            $peso = round(max(0, floatval($item['peso_kg'] ?? 0)), 2);
                            $ingresos = round(max(0, floatval($item['ingresos_bs'] ?? 0)), 2);

                            if ($rutaId <= 0) {
                                continue;
                            }

                            if ($peso > 0 || $ingresos > 0) {
                                Carga::updateOrCreate(
                                    [
                                        'ruta_id' => $rutaId,
                                        'anio' => $year,
                                        'mes' => $month,
                                    ],
                                    [
                                        'peso_kg' => $peso,
                                        'ingresos_bs' => $ingresos,
                                    ]
                                );
                                $saved++;
                                $totalKg += $peso;
                                $totalBs += $ingresos;
                            }
                        }
                    });

                    if ($saved === 0) {
                        Notification::make()
                            ->title('Sin registros guardados')
                            ->body('No se ingresó Peso ni Ingresos en ninguna ruta.')
                            ->warning()
                            ->send();
                        return;
                    }

                    $this->selectPeriod($year, $month);

                    $monthName = self::$monthsNames[$month] ?? (string) $month;
                    Notification::make()
                        ->title("Carga de {$monthName} {$year} registrada")
                        ->body("{$saved} rutas guardadas · " . number_format($totalKg, 2) . ' Kg · Bs. ' . number_format($totalBs, 2))
                        ->success()
                        ->send();
                }),
        ];
    }
}
