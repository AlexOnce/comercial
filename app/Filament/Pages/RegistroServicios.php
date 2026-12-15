<?php

namespace App\Filament\Pages;

use App\Models\Regional;
use App\Models\RegistroServicioSat;
use App\Models\Service;
use App\Models\TipoCambioSat;
use App\Services\SatTarifaService;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\DB;

class RegistroServicios extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-check';
    protected string $view = 'filament.pages.registro-servicios';
    protected static ?string $slug = 'registro-servicios';
    protected static ?string $title = 'Registro Diario de Servicios SAT';
    protected static ?string $navigationLabel = 'Registro Diario';
    protected static \UnitEnum|string|null $navigationGroup = 'Servicios SAT';
    protected static ?int $navigationSort = 1;

    public static function canAccess(): bool
    {
        return auth()->user()?->isAdmin() || auth()->user()?->isSat() || auth()->user()?->isConsulta();
    }

    public function canEdit(): bool
    {
        return auth()->user()?->isAdmin() || auth()->user()?->isSat();
    }

    public string $tipo = 'detallado';
    public $regionalId = '';
    public $fecha = '';
    public $observacionesGeneral = '';
    public $cantidades = [];
    public $importes_manuales = [];
    public $importes_internacional = [];
    public $observaciones = [];
    public array $preciosCargados = [];
    public array $monedasCargadas = [];
    public ?array $data = [];
    public bool $exists = false;
    public $tipo_cambio = 11.92;
    public string $tcOrigen = '';
    public bool $sincronizarTcDia = true;

    public function getHeaderActions(): array
    {
        return [
            Action::make('mover_registro')
                ->label('Mover a Otra Fecha / Regional')
                ->color('warning')
                ->visible(fn() => $this->exists && $this->canEdit())
                ->form([
                    Select::make('nueva_regional_id')
                        ->label('Nueva Regional')
                        ->options(Regional::orderBy('id')->pluck('name', 'id'))
                        ->default(fn() => $this->regionalId)
                        ->required(),
                    DatePicker::make('nueva_fecha')
                        ->label('Nueva Fecha (Día)')
                        ->default(fn() => $this->fecha)
                        ->required(),
                ])
                ->action(function (array $data) {
                    $queryDate = Carbon::parse($this->fecha)->format('Y-m-d');
                    $registro = RegistroServicioSat::where('tipo', 'detallado')
                        ->where('regional_id', $this->regionalId)
                        ->whereDate('fecha', $queryDate)
                        ->first();

                    if (!$registro) {
                        return;
                    }

                    $newQueryDate = Carbon::parse($data['nueva_fecha'])->format('Y-m-d');
                    $collision = RegistroServicioSat::where('tipo', 'detallado')
                        ->where('regional_id', $data['nueva_regional_id'])
                        ->whereDate('fecha', $newQueryDate)
                        ->where('id', '!=', $registro->id)
                        ->exists();

                    if ($collision) {
                        Notification::make()
                            ->title('Ya existe un registro')
                            ->body('La fecha y regional destino ya tienen un registro diario cargado.')
                            ->danger()
                            ->send();
                        return;
                    }

                    $registro->update([
                        'regional_id' => $data['nueva_regional_id'],
                        'fecha' => $newQueryDate,
                    ]);

                    $this->regionalId = $data['nueva_regional_id'];
                    $this->fecha = $newQueryDate;
                    $this->loadExistingData();

                    Notification::make()
                        ->title('Registro movido')
                        ->body('El registro diario se actualizó a la nueva fecha/regional.')
                        ->success()
                        ->send();
                }),
        ];
    }

    public static function getTipoCambioForDate(?string $dateString): float
    {
        return SatTarifaService::getTipoCambioForDate($dateString);
    }

    public function mount(): void
    {
        $this->tipo = 'detallado';
        $this->fecha = request()->query('fecha', date('Y-m-d'));
        $firstRegional = Regional::orderBy('id')->first();
        $this->regionalId = request()->query('regional', $firstRegional?->id ?? '');

        $this->loadExistingData();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Grid::make(3)
                    ->schema([
                        Select::make('regionalId')
                            ->label('Regional')
                            ->options(Regional::orderBy('id')->pluck('name', 'id'))
                            ->required()
                            ->selectablePlaceholder(false)
                            ->live()
                            ->afterStateUpdated(function ($state) {
                                $this->regionalId = $state;
                                $this->loadExistingData();
                            })
                            ->native(false),

                        DatePicker::make('fecha')
                            ->label('Fecha de Operación (Día)')
                            ->required()
                            ->maxDate(now()->addDays(1))
                            ->live()
                            ->afterStateUpdated(function ($state) {
                                $this->fecha = $state;
                                $this->loadExistingData();
                            })
                            ->native(false),

                        TextInput::make('tipo_cambio')
                            ->label('Tipo de Cambio del Día (Bs. / USD)')
                            ->numeric()
                            ->step('0.0001')
                            ->required()
                            ->disabled(fn() => !$this->canEdit())
                            ->helperText(fn() => $this->tcOrigen ?: null)
                            ->live(debounce: 300)
                            ->afterStateUpdated(function ($state) {
                                $this->tipo_cambio = floatval($state);
                            }),
                    ]),
            ])
            ->statePath('data');
    }

    public function selectDate(string $dateString): void
    {
        $this->fecha = Carbon::parse($dateString)->format('Y-m-d');
        $this->loadExistingData();
    }

    public function stepDay(int $delta): void
    {
        if (!$this->fecha) {
            return;
        }
        $next = Carbon::parse($this->fecha)->addDays($delta);
        if ($next->gt(now()->addDays(1))) {
            return;
        }
        $this->fecha = $next->format('Y-m-d');
        $this->loadExistingData();
    }

    public function loadExistingData(): void
    {
        $this->cantidades = [];
        $this->importes_manuales = [];
        $this->importes_internacional = [];
        $this->observaciones = [];
        $this->preciosCargados = [];
        $this->monedasCargadas = [];
        $this->observacionesGeneral = '';
        $this->exists = false;
        $this->tcOrigen = '';

        if ($this->regionalId && $this->fecha) {
            $queryDate = Carbon::parse($this->fecha)->format('Y-m-d');

            $registro = RegistroServicioSat::with('detalles')
                ->where('tipo', 'detallado')
                ->where('regional_id', $this->regionalId)
                ->whereDate('fecha', $queryDate)
                ->first();

            $fxExacto = TipoCambioSat::whereDate('fecha', $queryDate)->first();

            if ($registro) {
                $this->exists = true;
                $this->observacionesGeneral = (string) ($registro->observaciones ?? '');
                $this->tipo_cambio = floatval($registro->tipo_cambio ?: SatTarifaService::getTipoCambioForDate($queryDate));
                $this->tcOrigen = 'TC guardado en este día';
                $this->sincronizarTcDia = !$fxExacto;

                foreach ($registro->detalles as $detalle) {
                    $sid = $detalle->service_id;
                    $this->cantidades[$sid] = $this->formatNumberInput(floatval($detalle->quantity));
                    $this->importes_internacional[$sid] = floatval($detalle->importe_internacional) > 0
                        ? $this->formatNumberInput(floatval($detalle->importe_internacional))
                        : '';
                    $this->observaciones[$sid] = (string) ($detalle->service_observations ?? '');
                    $this->preciosCargados[$sid] = floatval($detalle->unit_price);
                    $this->monedasCargadas[$sid] = $detalle->currency ?: 'USD';

                    // Cargar siempre el importe exacto en Bs. guardado (sin re-multiplicar)
                    $valBob = floatval($detalle->amount_bob_nacional) > 0
                        ? floatval($detalle->amount_bob_nacional)
                        : floatval($detalle->amount_bob);
                    $this->importes_manuales[$sid] = $valBob > 0 ? number_format($valBob, 2, '.', '') : '';
                }
            } else {
                $this->tipo_cambio = SatTarifaService::getTipoCambioForDate($queryDate);
                if ($fxExacto) {
                    $this->tcOrigen = 'TC oficial del día cargado';
                    $this->sincronizarTcDia = false;
                } elseif ($queryDate < '2026-06-29') {
                    $this->tcOrigen = 'TC fijo histórico (6.96)';
                    $this->sincronizarTcDia = false;
                } else {
                    $this->tcOrigen = 'Heredado del último TC registrado — se guardará para hoy';
                    $this->sincronizarTcDia = true;
                }
            }

            $this->form->fill([
                'regionalId' => $this->regionalId,
                'fecha' => $queryDate,
                'tipo_cambio' => number_format(floatval($this->tipo_cambio), 4, '.', ''),
            ]);
        }
    }

    private function formatNumberInput(float $num): string
    {
        if ($num == 0.0) {
            return '';
        }
        return $num == (int) $num ? (string) (int) $num : rtrim(rtrim(number_format($num, 2, '.', ''), '0'), '.');
    }

    public function save(): void
    {
        if (!$this->canEdit()) {
            Notification::make()->title('Solo lectura')->body('No tienes permisos para guardar registros SAT.')->warning()->send();
            return;
        }

        if (!$this->regionalId || !$this->fecha) {
            $this->dispatch('swal', [
                'title' => 'Validación requerida',
                'text' => 'Seleccione la regional y la fecha operativa.',
                'icon' => 'warning',
                'confirmButtonColor' => '#ea580c',
            ]);
            return;
        }

        $tc = floatval(str_replace(',', '.', (string) ($this->data['tipo_cambio'] ?? $this->tipo_cambio)));
        if ($tc <= 0) {
            $this->dispatch('swal', [
                'title' => 'Tipo de cambio inválido',
                'text' => 'El tipo de cambio del día debe ser mayor a 0.',
                'icon' => 'warning',
                'confirmButtonColor' => '#ea580c',
            ]);
            return;
        }
        $this->tipo_cambio = $tc;

        $fechaString = Carbon::parse($this->fecha)->format('Y-m-d');
        $regionalId = intval($this->regionalId);

        DB::transaction(function () use ($fechaString, $regionalId, $tc) {
            // Sincronizar TC diario compartido si corresponde (para que las otras regionales del mismo día lo hereden)
            if ($this->sincronizarTcDia) {
                SatTarifaService::saveTipoCambioForDate($fechaString, $tc, 'Registrado desde Registro Diario SAT', auth()->id());
            }

            $registro = RegistroServicioSat::updateOrCreate(
                [
                    'tipo' => 'detallado',
                    'regional_id' => $regionalId,
                    'fecha' => $fechaString,
                ],
                [
                    'observaciones' => trim((string) $this->observacionesGeneral) ?: null,
                    'user_id' => auth()->id(),
                    'tipo_cambio' => round($tc, 4),
                ]
            );

            $registro->detalles()->delete();

            $serviceIds = array_unique(array_merge(
                array_keys($this->cantidades),
                array_keys($this->importes_manuales),
                array_keys($this->importes_internacional)
            ));

            foreach ($serviceIds as $serviceId) {
                $qty = floatval(str_replace(',', '.', (string) ($this->cantidades[$serviceId] ?? 0)));
                $impInt = floatval(str_replace(',', '.', (string) ($this->importes_internacional[$serviceId] ?? 0)));
                $rawManual = $this->importes_manuales[$serviceId] ?? null;
                $impManual = ($rawManual !== '' && $rawManual !== null)
                    ? floatval(str_replace(',', '.', (string) $rawManual))
                    : null;

                if ($qty <= 0 && $impInt <= 0 && ($impManual === null || $impManual <= 0)) {
                    continue;
                }

                if (!Service::whereKey($serviceId)->exists()) {
                    continue;
                }

                // Usar tarifa congelada si se está editando una línea ya existente, o tarifa vigente de la regional
                $tarifa = SatTarifaService::resolveTarifa($regionalId, intval($serviceId));
                $unitPrice = array_key_exists($serviceId, $this->preciosCargados)
                    ? floatval($this->preciosCargados[$serviceId])
                    : floatval($tarifa['unit_price']);
                $currency = array_key_exists($serviceId, $this->monedasCargadas)
                    ? $this->monedasCargadas[$serviceId]
                    : $tarifa['currency'];

                $detalleData = [
                    'service_id' => intval($serviceId),
                    'quantity' => round($qty, 2),
                    'importe_internacional' => round($impInt, 2),
                    'unit_price' => round($unitPrice, 4),
                    'currency' => $currency,
                    'tipo_cambio_aplicado' => round($tc, 4),
                    'service_observations' => trim((string) ($this->observaciones[$serviceId] ?? '')) ?: null,
                ];

                // Guardar siempre el importe exacto en Bs. ingresado (suma pura, sin re-multiplicar)
                if ($impManual !== null && $impManual >= 0) {
                    $detalleData['amount_bob_nacional'] = round($impManual, 2);
                }

                $registro->detalles()->create($detalleData);
            }
        });

        Notification::make()
            ->title('Día guardado')
            ->body('Registro SAT del ' . Carbon::parse($fechaString)->format('d/m/Y') . ' guardado con TC Bs. ' . number_format($tc, 4) . '.')
            ->success()
            ->send();

        $this->loadExistingData();
    }

    public function deleteRegistry(): void
    {
        if (!$this->canEdit() || !$this->regionalId || !$this->fecha) {
            return;
        }

        $fechaString = Carbon::parse($this->fecha)->format('Y-m-d');
        $registro = RegistroServicioSat::where('tipo', 'detallado')
            ->where('regional_id', $this->regionalId)
            ->whereDate('fecha', $fechaString)
            ->first();

        if ($registro) {
            $registro->delete();

            Notification::make()
                ->title('Registro eliminado')
                ->body('Se eliminó el registro SAT del ' . Carbon::parse($fechaString)->format('d/m/Y') . '.')
                ->success()
                ->send();

            $this->loadExistingData();
        }
    }

    public function getViewData(): array
    {
        $regionalSeleccionada = $this->regionalId ? Regional::find($this->regionalId) : null;
        $extraServiceIds = array_keys($this->preciosCargados);

        $categorias = $regionalSeleccionada
            ? SatTarifaService::getCategoriasForRegional($regionalSeleccionada->id, $extraServiceIds)
            : collect();

        // Respetar tarifa congelada de días ya registrados al editar
        $tarifasEfectivas = [];
        $monedasEfectivas = [];
        foreach ($categorias as $cat) {
            foreach ($cat->services as $srv) {
                $price = array_key_exists($srv->id, $this->preciosCargados)
                    ? floatval($this->preciosCargados[$srv->id])
                    : floatval($srv->regional_unit_price);
                $currency = array_key_exists($srv->id, $this->monedasCargadas)
                    ? $this->monedasCargadas[$srv->id]
                    : $srv->regional_currency;

                $srv->effective_unit_price = $price;
                $srv->effective_currency = $currency;
                $tarifasEfectivas[$srv->id] = $price;
                $monedasEfectivas[$srv->id] = $currency;
            }
        }

        // Resumen rápido de días cargados en el mes seleccionado para esta regional
        $diasMes = [];
        $totalMesBob = 0.0;
        $diasCargadosCount = 0;
        $selectedDay = null;
        $mesLabel = '';

        if ($regionalSeleccionada && $this->fecha) {
            $carbonFecha = Carbon::parse($this->fecha);
            $selectedDay = (int) $carbonFecha->day;
            $daysInMonth = $carbonFecha->daysInMonth;
            $meses = [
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
            $mesLabel = ($meses[$carbonFecha->month] ?? $carbonFecha->month) . ' ' . $carbonFecha->year;

            $registrosMes = DB::table('registro_servicios_sat as r')
                ->leftJoin('registro_servicios_sat_detalles as d', 'd.registro_servicios_sat_id', '=', 'r.id')
                ->where('r.tipo', 'detallado')
                ->where('r.regional_id', $regionalSeleccionada->id)
                ->whereYear('r.fecha', $carbonFecha->year)
                ->whereMonth('r.fecha', $carbonFecha->month)
                ->groupBy('r.id', 'r.fecha', 'r.tipo_cambio')
                ->selectRaw('r.fecha, r.tipo_cambio, COALESCE(SUM(d.amount_bob), 0) as total_bob')
                ->get()
                ->keyBy(fn($row) => (int) Carbon::parse($row->fecha)->day);

            for ($d = 1; $d <= $daysInMonth; $d++) {
                $dateStr = $carbonFecha->copy()->day($d)->format('Y-m-d');
                $rec = $registrosMes->get($d);
                $bob = $rec ? floatval($rec->total_bob) : 0.0;
                if ($rec) {
                    $diasCargadosCount++;
                    $totalMesBob += $bob;
                }
                $diasMes[] = [
                    'day' => $d,
                    'date' => $dateStr,
                    'has_data' => (bool) $rec,
                    'total_bob' => $bob,
                    'tc' => $rec ? floatval($rec->tipo_cambio) : null,
                ];
            }
        }

        return [
            'categorias' => $categorias,
            'regionalSeleccionada' => $regionalSeleccionada,
            'tarifasEfectivas' => $tarifasEfectivas,
            'monedasEfectivas' => $monedasEfectivas,
            'diasMes' => $diasMes,
            'selectedDay' => $selectedDay,
            'mesLabel' => $mesLabel,
            'totalMesBob' => $totalMesBob,
            'diasCargadosCount' => $diasCargadosCount,
            'canEdit' => $this->canEdit(),
        ];
    }
}
