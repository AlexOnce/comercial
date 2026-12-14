<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;
use App\Models\Regional;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\RegistroServicioSat;
use Filament\Notifications\Notification;
use Filament\Actions\Action;

use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Schemas\Schema;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\DatePicker;
use Filament\Schemas\Components\Grid;
use Filament\Forms\Components\TextInput;

class RegistroServicios extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-check';
    protected string $view = 'filament.pages.registro-servicios';
    protected static ?string $slug = 'registro-servicios';
    protected static ?string $title = 'Registro de Servicios SAT';
    protected static ?string $navigationLabel = 'Registro Servicios';
    protected static \UnitEnum|string|null $navigationGroup = 'Servicios SAT';
    protected static ?int $navigationSort = 2;

    public static function canAccess(): bool
    {
        return auth()->user()?->isAdmin() || auth()->user()?->isSat() || auth()->user()?->isConsulta();
    }

    public $tipo = 'detallado';
    public $regionalId = '';
    public $fecha = '';
    public $observacionesGeneral = '';
    public $cantidades = [];
    public $importes_manuales = [];
    public $importes_internacional = [];
    public $observaciones = [];
    public ?array $data = [];
    public $exists = false;
    public $tipo_cambio;

    public function getHeaderActions(): array
    {
        return [
            Action::make('mover_registro')
                ->label('Cambiar Fecha / Regional')
                ->icon('heroicon-o-arrows-right-left')
                ->color('warning')
                ->visible(fn () => $this->exists)
                ->form([
                    Select::make('nuevo_tipo')
                        ->label('Nuevo Tipo')
                        ->options([
                            'detallado' => 'Registro Detallado (Diario)',
                            'general' => 'Registro General (Mensual)',
                        ])
                        ->default(fn () => $this->tipo)
                        ->live()
                        ->required(),
                    Select::make('nueva_regional_id')
                        ->label('Nueva Regional')
                        ->options(Regional::all()->pluck('name', 'id'))
                        ->default(fn () => $this->regionalId)
                        ->required(),
                    DatePicker::make('nueva_fecha')
                        ->label('Nueva Fecha (Día)')
                        ->default(fn () => $this->fecha)
                        ->visible(fn ($get) => $get('nuevo_tipo') === 'detallado')
                        ->required(),
                    Select::make('nuevo_mes')
                        ->label('Nuevo Mes de Operación')
                        ->options(function () {
                            $opts = [];
                            $curY = intval(date('Y'));
                            $meses = [
                                '01' => 'Enero', '02' => 'Febrero', '03' => 'Marzo', '04' => 'Abril',
                                '05' => 'Mayo', '06' => 'Junio', '07' => 'Julio', '08' => 'Agosto',
                                '09' => 'Septiembre', '10' => 'Octubre', '11' => 'Noviembre', '12' => 'Diciembre'
                            ];
                            foreach (range($curY - 3, $curY + 2) as $y) {
                                foreach ($meses as $m => $nombre) {
                                    $opts["{$y}-{$m}-01"] = "{$nombre} {$y}";
                                }
                            }
                            return $opts;
                        })
                        ->default(fn () => \Carbon\Carbon::parse($this->fecha)->startOfMonth()->format('Y-m-d'))
                        ->visible(fn ($get) => $get('nuevo_tipo') === 'general')
                        ->required(),
                ])
                ->action(function (array $data) {
                    $fechaObj = \Carbon\Carbon::parse($this->fecha);
                    $queryDate = $this->tipo === 'general' ? $fechaObj->startOfMonth()->format('Y-m-d') : $fechaObj->format('Y-m-d');
                    
                    $registro = RegistroServicioSat::where('tipo', $this->tipo)
                        ->where('regional_id', $this->regionalId)
                        ->where('fecha', $queryDate)
                        ->first();
                    
                    if ($registro) {
                        $selectedDate = $data['nuevo_tipo'] === 'general' ? $data['nuevo_mes'] : $data['nueva_fecha'];
                        $newFechaObj = \Carbon\Carbon::parse($selectedDate);
                        $newQueryDate = $data['nuevo_tipo'] === 'general' ? $newFechaObj->startOfMonth()->format('Y-m-d') : $newFechaObj->format('Y-m-d');
                        
                        $exists = RegistroServicioSat::where('tipo', $data['nuevo_tipo'])
                            ->where('regional_id', $data['nueva_regional_id'])
                            ->where('fecha', $newQueryDate)
                            ->exists();
                            
                        if ($exists) {
                            Notification::make()
                                ->title('Error')
                                ->body('Ya existe un registro en la fecha/mes y regional destino. No se puede mover.')
                                ->danger()
                                ->send();
                            return;
                        }
                        
                        $registro->update([
                            'tipo' => $data['nuevo_tipo'],
                            'regional_id' => $data['nueva_regional_id'],
                            'fecha' => $newQueryDate,
                        ]);
                        
                        $this->tipo = $data['nuevo_tipo'];
                        $this->regionalId = $data['nueva_regional_id'];
                        $this->fecha = $newQueryDate;
                        
                        $this->form->fill([
                            'tipo' => $this->tipo,
                            'regionalId' => $this->regionalId,
                            'fecha' => $this->fecha,
                            'mes_general' => $this->fecha,
                            'tipo_cambio' => $this->tipo_cambio,
                        ]);
                        
                        $this->loadExistingData();
                        
                        Notification::make()
                            ->title('Registro Movido')
                            ->body('El registro ha sido actualizado a la nueva fecha/regional exitosamente.')
                            ->success()
                            ->send();
                    }
                })
        ];
    }

    public static function getTipoCambioForDate(?string $dateString): float
    {
        if (empty($dateString)) {
            return floatval(\App\Models\Configuracion::getVal('tipo_cambio_dolar', '9.7300'));
        }
        $date = \Carbon\Carbon::parse($dateString);
        if ($date->lt(\Carbon\Carbon::parse('2026-06-29'))) {
            return 6.9600;
        }
        return floatval(\App\Models\Configuracion::getVal('tipo_cambio_dolar', '9.7300'));
    }

    public function mount()
    {
        $this->fecha = date('Y-m-d');
        $this->tipo_cambio = static::getTipoCambioForDate($this->fecha);
        $firstRegional = Regional::first();
        if ($firstRegional) {
            $this->regionalId = $firstRegional->id;
        }

        $mesGeneralVal = \Carbon\Carbon::parse($this->fecha)->startOfMonth()->format('Y-m-d');

        $this->form->fill([
            'tipo' => $this->tipo,
            'regionalId' => $this->regionalId,
            'fecha' => $this->fecha,
            'mes_general' => $mesGeneralVal,
            'tipo_cambio' => $this->tipo_cambio,
        ]);

        $this->loadExistingData();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Grid::make(4)
                    ->schema([
                        Select::make('tipo')
                            ->label('Tipo de Registro')
                            ->options([
                                'detallado' => 'Registro Detallado (Diario)',
                                'general' => 'Registro General (Mensual)',
                            ])
                            ->required()
                            ->selectablePlaceholder(false)
                            ->live()
                            ->afterStateUpdated(function ($state) {
                                $this->tipo = $state;
                                if ($state === 'general') {
                                    $this->fecha = \Carbon\Carbon::parse($this->fecha ?: now())->startOfMonth()->format('Y-m-d');
                                }
                                $this->loadExistingData();
                            })
                            ->native(false),

                        Select::make('regionalId')
                            ->label('Regional')
                            ->options(Regional::all()->pluck('name', 'id'))
                            ->required()
                            ->placeholder('Seleccione una Regional...')
                            ->live()
                            ->afterStateUpdated(function ($state) {
                                $this->regionalId = $state;
                                $this->loadExistingData();
                            })
                            ->native(false),

                        DatePicker::make('fecha')
                            ->label('Fecha de Operación (Día)')
                            ->required()
                            ->maxDate(now())
                            ->visible(fn ($get) => $get('tipo') === 'detallado')
                            ->live()
                            ->afterStateUpdated(function ($state) {
                                $this->fecha = $state;
                                $this->loadExistingData();
                            })
                            ->native(false),

                        Select::make('mes_general')
                            ->label('Mes de Operación')
                            ->options(function () {
                                $opts = [];
                                $curY = intval(date('Y'));
                                $meses = [
                                    '01' => 'Enero', '02' => 'Febrero', '03' => 'Marzo', '04' => 'Abril',
                                    '05' => 'Mayo', '06' => 'Junio', '07' => 'Julio', '08' => 'Agosto',
                                    '09' => 'Septiembre', '10' => 'Octubre', '11' => 'Noviembre', '12' => 'Diciembre'
                                ];
                                foreach (range($curY - 3, $curY + 2) as $y) {
                                    foreach ($meses as $m => $nombre) {
                                        $opts["{$y}-{$m}-01"] = "{$nombre} {$y}";
                                    }
                                }
                                return $opts;
                            })
                            ->required()
                            ->visible(fn ($get) => $get('tipo') === 'general')
                            ->live()
                            ->afterStateUpdated(function ($state) {
                                $this->fecha = $state;
                                $this->loadExistingData();
                            })
                            ->native(false),

                        TextInput::make('tipo_cambio')
                            ->label('Tipo de Cambio')
                            ->numeric()
                            ->required()
                            ->live()
                            ->afterStateUpdated(function ($state) {
                                $this->tipo_cambio = floatval($state);
                            }),
                    ])
            ])
            ->statePath('data');
    }

    public function loadExistingData()
    {
        $this->cantidades = [];
        $this->importes_manuales = [];
        $this->importes_internacional = [];
        $this->observaciones = [];
        $this->observacionesGeneral = '';
        $this->exists = false;

        if ($this->tipo && $this->regionalId && $this->fecha) {
            $fechaObj = \Carbon\Carbon::parse($this->fecha);
            $queryDate = $this->tipo === 'general'
                ? $fechaObj->startOfMonth()->format('Y-m-d')
                : $fechaObj->format('Y-m-d');

            $registro = RegistroServicioSat::with('detalles.service')
                ->where('tipo', $this->tipo)
                ->where('regional_id', $this->regionalId)
                ->where('fecha', $queryDate)
                ->first();

            if ($registro) {
                $this->exists = true;
                $this->observacionesGeneral = $registro->observaciones;
                $this->tipo_cambio = floatval($registro->tipo_cambio ?? static::getTipoCambioForDate($this->fecha));

                foreach ($registro->detalles as $detalle) {
                    $this->cantidades[$detalle->service_id] = $detalle->quantity;
                    $this->importes_internacional[$detalle->service_id] = $detalle->importe_internacional;
                    $this->observaciones[$detalle->service_id] = $detalle->service_observations;
                    
                    // Cargar importe registrado para que sea editable directamente
                    $s = $detalle->service;
                    if ($s && $s->currency === 'USD') {
                        $this->importes_manuales[$detalle->service_id] = $detalle->amount_usd_nacional ?: $detalle->amount_usd;
                    } else {
                        $this->importes_manuales[$detalle->service_id] = $detalle->amount_bob_nacional ?: $detalle->amount_bob;
                    }
                }
            } else {
                $this->tipo_cambio = static::getTipoCambioForDate($this->fecha);
            }

            $mesGeneralVal = $fechaObj->startOfMonth()->format('Y-m-d');

            $this->form->fill([
                'tipo' => $this->tipo,
                'regionalId' => $this->regionalId,
                'fecha' => $this->fecha,
                'mes_general' => $mesGeneralVal,
                'tipo_cambio' => $this->tipo_cambio,
            ]);
        }
    }

    public function save()
    {
        if (!$this->tipo || !$this->regionalId || !$this->fecha) {
            $this->dispatch('swal', [
                'title' => '¡Validación Requerida!',
                'text' => 'Por favor, complete el tipo de registro, regional y fecha.',
                'icon' => 'warning',
                'confirmButtonColor' => '#ea580c',
            ]);
            return;
        }

        $this->tipo_cambio = floatval($this->data['tipo_cambio'] ?? $this->tipo_cambio ?? \App\Models\Configuracion::getVal('tipo_cambio_dolar', 6.9600));

        $fechaObj = \Carbon\Carbon::parse($this->fecha);
        $fechaString = $this->tipo === 'general'
            ? $fechaObj->startOfMonth()->format('Y-m-d')
            : $fechaObj->format('Y-m-d');

        \DB::transaction(function () use ($fechaString) {
            $registro = RegistroServicioSat::updateOrCreate(
                [
                    'tipo' => $this->tipo,
                    'regional_id' => $this->regionalId,
                    'fecha' => $fechaString,
                ],
                [
                    'observaciones' => $this->observacionesGeneral ?? null,
                    'user_id' => auth()->id(),
                    'tipo_cambio' => $this->tipo_cambio,
                ]
            );

            $registro->detalles()->delete();
            $serviceIds = array_unique(array_merge(
                array_keys($this->cantidades),
                array_keys($this->importes_manuales),
                array_keys($this->importes_internacional)
            ));
 
            foreach ($serviceIds as $serviceId) {
                $qty = floatval($this->cantidades[$serviceId] ?? 0);
                $impInt = floatval($this->importes_internacional[$serviceId] ?? 0);
                $impManual = isset($this->importes_manuales[$serviceId]) && $this->importes_manuales[$serviceId] !== '' && $this->importes_manuales[$serviceId] !== null
                    ? floatval($this->importes_manuales[$serviceId])
                    : null;

                if ($qty > 0 || $impInt > 0 || ($impManual !== null && $impManual > 0)) {
                    $service = Service::find($serviceId);
                    if ($service) {
                        $detalleData = [
                            'service_id' => $serviceId,
                            'quantity' => $qty,
                            'importe_internacional' => $impInt,
                            'unit_price' => $service->unit_value,
                            'service_observations' => $this->observaciones[$serviceId] ?? null,
                        ];

                        // Si el usuario ingresó un importe manual específico, aplicarlo directamente
                        if ($impManual !== null && $impManual > 0) {
                            if ($service->currency === 'USD') {
                                $detalleData['amount_usd_nacional'] = $impManual;
                            } else {
                                $detalleData['amount_bob_nacional'] = $impManual;
                            }
                        }

                        $registro->detalles()->create($detalleData);
                    }
                }
            }
        });

        $this->dispatch('swal', [
            'title' => '¡Registro Exitoso!',
            'text' => 'Los servicios SAT se han guardado de forma correcta con sus importes exactos.',
            'icon' => 'success',
            'confirmButtonColor' => '#1d4ed8',
        ]);

        $this->loadExistingData();
    }

    public function deleteRegistry()
    {
        if (!$this->tipo || !$this->regionalId || !$this->fecha) {
            return;
        }

        $fechaObj = \Carbon\Carbon::parse($this->fecha);
        $fechaString = $this->tipo === 'general'
            ? $fechaObj->startOfMonth()->format('Y-m-d')
            : $fechaObj->format('Y-m-d');

        $registro = RegistroServicioSat::where('tipo', $this->tipo)
            ->where('regional_id', $this->regionalId)
            ->where('fecha', $fechaString)
            ->first();

        if ($registro) {
            $registro->delete();

            $this->dispatch('swal', [
                'title' => '¡Registro Eliminado!',
                'text' => 'El registro de servicios SAT ha sido eliminado de la base de datos.',
                'icon' => 'success',
                'confirmButtonColor' => '#1d4ed8',
            ]);

            $this->loadExistingData();
        }
    }

    public function getViewData(): array
    {
        $categorias = ServiceCategory::with(['services' => function ($q) {
            $q->orderBy('id', 'asc');
        }])->get();

        $regionalSeleccionada = null;
        if ($this->regionalId) {
            $regionalSeleccionada = Regional::find($this->regionalId);
        }

        return [
            'categorias' => $categorias,
            'regionalSeleccionada' => $regionalSeleccionada,
        ];
    }
}
