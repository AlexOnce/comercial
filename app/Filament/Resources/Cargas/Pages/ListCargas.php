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
use Illuminate\Support\Facades\DB;

class ListCargas extends ListRecords
{
    protected static string $resource = CargaResource::class;

    protected string $view = 'filament.pages.registro-carga-page';

    public int $selectedYear = 2026;
    public int $selectedMonth = 11;
    public bool $showAllRoutes = false;
    public bool $isEditing = false;
    public string $searchRuta = '';

    /** @var array<int, array{peso_kg: mixed, ingresos_bs: mixed}> */
    public array $inputs = [];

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
        $this->loadMonthInputs();
    }

    public function updatedSelectedYear(): void
    {
        $this->isEditing = false;
        $this->loadMonthInputs();
    }

    public function startEditing(bool $showAll = false): void
    {
        if (!$this->canEditCarga()) {
            return;
        }
        $this->loadMonthInputs(forceShowAll: $showAll);
        $this->isEditing = true;
    }

    public function cancelEditing(): void
    {
        $this->isEditing = false;
        $this->loadMonthInputs();
    }

    public function goToNextUnregisteredMonth(): void
    {
        $latest = Carga::orderBy('anio', 'desc')->orderBy('mes', 'desc')->first();
        if ($latest) {
            $nextMonth = (int) $latest->mes + 1;
            $nextYear = (int) $latest->anio;
            if ($nextMonth > 12) {
                $nextMonth = 1;
                $nextYear++;
            }
            $this->selectedYear = $nextYear;
            $this->selectedMonth = $nextMonth;
        } else {
            $this->selectedYear = (int) date('Y');
            $this->selectedMonth = (int) date('n');
        }

        $this->loadMonthInputs(forceShowAll: true);
        $this->isEditing = $this->canEditCarga();
    }

    public function loadMonthInputs(bool $forceShowAll = false): void
    {
        $rutas = $this->getOrderedRutas();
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

        // Si el mes no tiene datos aún y estamos editando (o se pidió mostrar todas), mostrar todas las rutas
        $this->showAllRoutes = $forceShowAll;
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
        $this->loadMonthInputs(forceShowAll: false);

        $monthName = self::$monthsNames[$month] ?? (string) $month;
        Notification::make()
            ->title("Carga de {$monthName} {$year} guardada")
            ->body("{$saved} rutas activas · " . number_format($totalKg, 2) . ' Kg · Bs. ' . number_format($totalBs, 2) . ($deleted > 0 ? " ({$deleted} rutas en cero eliminadas)" : ''))
            ->success()
            ->send();
    }

    public function getOrderedRutas()
    {
        // Primero rutas principales (sort_order > 0), luego nuevas rutas ordenadas por id
        return Ruta::orderByRaw('CASE WHEN COALESCE(sort_order, 0) > 0 THEN 0 ELSE 1 END ASC')
            ->orderBy('sort_order', 'asc')
            ->orderBy('id', 'asc')
            ->get();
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
        $rutas = $this->getOrderedRutas();

        // Calcular totales en vivo desde $this->inputs
        $liveTotalKg = 0.0;
        $liveTotalBs = 0.0;
        $activeCount = 0;

        $rows = [];
        foreach ($rutas as $ruta) {
            $in = $this->inputs[$ruta->id] ?? ['peso_kg' => '', 'ingresos_bs' => ''];
            $kg = floatval($in['peso_kg'] ?? 0);
            $bs = floatval($in['ingresos_bs'] ?? 0);
            $hasData = ($kg > 0 || $bs > 0);

            if ($hasData) {
                $activeCount++;
                $liveTotalKg += $kg;
                $liveTotalBs += $bs;
            }

            $oriCode = strtoupper($ruta->origen);
            $dstCode = strtoupper($ruta->destino);
            $oriCity = self::$cityNames[$oriCode] ?? $oriCode;
            $dstCity = self::$cityNames[$dstCode] ?? $dstCode;

            $rows[] = [
                'id' => $ruta->id,
                'origen' => $oriCode,
                'destino' => $dstCode,
                'via' => $ruta->via,
                'ori_city' => $oriCity,
                'dst_city' => $dstCity,
                'search_text' => mb_strtolower("{$oriCode} {$dstCode} {$oriCity} {$dstCity} {$ruta->via}"),
                'kg' => $kg,
                'bs' => $bs,
                'has_data' => $hasData,
            ];
        }

        // Filtrar según pestaña (solo con carga vs todas) y buscador
        $filtered = array_filter($rows, function ($row) {
            if (!$this->showAllRoutes && !$row['has_data']) {
                return false;
            }
            if (trim($this->searchRuta) !== '') {
                $needle = mb_strtolower(trim($this->searchRuta));
                return str_contains($row['search_text'], $needle);
            }
            return true;
        });

        // Si estamos en "Solo con carga", ordenar de mayor a menor ingreso para leerlo al instante
        if (!$this->showAllRoutes) {
            usort($filtered, fn($a, $b) => $b['bs'] <=> $a['bs']);
        }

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
            'total_routes' => count($rows),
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
        $rutas = Ruta::orderByRaw('CASE WHEN COALESCE(sort_order, 0) > 0 THEN 0 ELSE 1 END ASC')
            ->orderBy('sort_order', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $existing = Carga::where('anio', $year)
            ->where('mes', $month)
            ->get()
            ->keyBy('ruta_id');

        $rows = [];
        foreach ($rutas as $ruta) {
            $rec = $existing->get($ruta->id);
            $ori = strtoupper($ruta->origen);
            $dst = strtoupper($ruta->destino);
            $oriCity = self::$cityNames[$ori] ?? $ori;
            $dstCity = self::$cityNames[$dst] ?? $dst;
            $via = ($ruta->via && strtoupper($ruta->via) !== 'DIRECTO') ? " (vía {$ruta->via})" : '';

            $rows[] = [
                'ruta_id' => $ruta->id,
                'ruta_label' => "{$ori} → {$dst} · {$oriCity} → {$dstCity}{$via}",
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
                ->modalDescription('Seleccione el año y mes e ingrese Peso (Kg) e Ingresos (Bs.) en las rutas que tuvieron carga. Las rutas que deje vacías se omitirán.')
                ->modalWidth('6xl')
                ->modalSubmitActionLabel('Guardar carga del mes')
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
                            return "Rutas con carga: {$filled->count()} / " . count($items)
                                . ' · Total Peso: ' . number_format($totalKg, 2) . ' Kg'
                                . ' · Total Ingresos: Bs. ' . number_format($totalBs, 2);
                        }),

                    Repeater::make('items')
                        ->label('Rutas comerciales')
                        ->default(fn () => self::buildModalRowsForPeriod($defaultYear, $defaultMonth))
                        ->addable(false)
                        ->reorderable(false)
                        ->deletable(false)
                        ->columns(12)
                        ->schema([
                            Hidden::make('ruta_id'),

                            TextInput::make('ruta_label')
                                ->label('Ruta Comercial')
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
