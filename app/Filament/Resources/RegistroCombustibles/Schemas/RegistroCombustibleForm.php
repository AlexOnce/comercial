<?php

namespace App\Filament\Resources\RegistroCombustibles\Schemas;

use App\Models\Ruta;
use App\Models\TarifaCombustible;
use App\Models\Vuelo;
use Carbon\Carbon;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class RegistroCombustibleForm
{
    /** @var array<int, ?Vuelo> */
    private static array $vueloCache = [];

    private static function findVuelo($vueloId): ?Vuelo
    {
        if (!$vueloId) {
            return null;
        }
        $id = (int) $vueloId;
        if (!array_key_exists($id, self::$vueloCache)) {
            self::$vueloCache[$id] = Vuelo::with('ruta')->find($id);
        }
        return self::$vueloCache[$id];
    }

    public static function configure(Schema $schema): Schema
    {
        $airportOptions = TarifaCombustible::getAirportSelectOptions();

        return $schema
            ->columns(1)
            ->components([

                // ── Sección: selección del vuelo ───────────────────────────
                Section::make('Vuelo')
                    ->icon('heroicon-o-paper-airplane')
                    ->columns(1)
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                DatePicker::make('filtro_fecha')
                                    ->label('Filtrar Vuelos por Fecha')
                                    ->placeholder('Todas las fechas')
                                    ->live()
                                    ->dehydrated(false)
                                    ->default(fn ($record) => $record?->vuelo?->fecha_operacion?->format('Y-m-d')),

                                Select::make('filtro_ruta')
                                    ->label('Filtrar Vuelos por Ruta')
                                    ->options(fn () => Ruta::all()->mapWithKeys(fn ($r) => [$r->id => $r->ruta_completa]))
                                    ->placeholder('Todas las rutas')
                                    ->searchable()
                                    ->live()
                                    ->dehydrated(false)
                                    ->default(fn ($record) => $record?->vuelo?->ruta_id),
                            ]),

                        Select::make('vuelo_id')
                            ->label('N° Vuelo')
                            ->relationship(
                                name: 'vuelo',
                                titleAttribute: 'numero_vuelo',
                                modifyQueryUsing: function ($query, $get, $record) {
                                    $fecha = $get('filtro_fecha');
                                    $rutaId = $get('filtro_ruta');

                                    $query->with('ruta')
                                        ->where(function ($q) use ($record) {
                                            $q->where('es_conexion_virtual', false)
                                                ->when($record?->vuelo_id, fn ($innerQ) => $innerQ->orWhere('vuelos.id', $record->vuelo_id));
                                        })
                                        ->when($fecha, fn ($q) => $q->whereDate('fecha_operacion', $fecha))
                                        ->when($rutaId, fn ($q) => $q->where('ruta_id', $rutaId));

                                    // Si estamos editando, permitimos el vuelo actual
                                    $vueloIdActual = $record?->vuelo_id;

                                    $query->where(function ($q) use ($vueloIdActual) {
                                        $q->whereDoesntHave('registroCombustible')
                                            ->when($vueloIdActual, fn ($innerQ) => $innerQ->orWhere('vuelos.id', $vueloIdActual));
                                    });

                                    return $query->orderBy('fecha_operacion', 'desc')->orderBy('hora_despegue', 'asc');
                                }
                            )
                            ->getOptionLabelFromRecordUsing(function ($record) {
                                $ruta = $record->ruta ? " · {$record->ruta->origen} → {$record->ruta->destino}" : ' · Sin ruta';
                                $hora = $record->hora_despegue ? ' [' . Carbon::parse($record->hora_despegue)->format('H:i') . ']' : '';
                                $fecha = $record->fecha_operacion?->format('d/m/Y') ?? '—';
                                return "Vuelo {$record->numero_vuelo}{$ruta}{$hora} - {$fecha}";
                            })
                            ->required()
                            ->live()
                            ->searchable()
                            ->preload()
                            ->unique(ignoreRecord: true)
                            ->placeholder('Seleccione un Vuelo...')
                            ->afterStateUpdated(function ($state, $set, $get) {
                                if (!$state) {
                                    $set('combustible_origen', null);
                                    $set('combustible_destino', null);
                                    $set('precio_por_litro', null);
                                    $set('total_combustible', null);
                                    return;
                                }

                                $vuelo = Vuelo::with('ruta')->find($state);
                                if ($vuelo && $vuelo->ruta) {
                                    $origenIcao = TarifaCombustible::iataToIcao($vuelo->ruta->origen);
                                    $destinoIcao = TarifaCombustible::iataToIcao($vuelo->ruta->destino);

                                    if ($origenIcao) {
                                        $set('combustible_origen', $origenIcao);
                                    }
                                    if ($destinoIcao) {
                                        $set('combustible_destino', $destinoIcao);
                                    }

                                    if ($origenIcao && $destinoIcao) {
                                        $precio = TarifaCombustible::getPrecioParaTramo($origenIcao, $destinoIcao);
                                        $set('precio_por_litro', $precio);

                                        $cant = floatval($get('cantidad_suministrada_gls') ?? 0);
                                        if ($cant > 0) {
                                            $set('total_combustible', round($cant * $precio, 2));
                                        }
                                    }
                                }
                            }),

                        Grid::make(4)
                            ->schema([
                                Placeholder::make('fecha_info')
                                    ->label('Fecha de Operación')
                                    ->content(fn ($get) => self::findVuelo($get('vuelo_id'))?->fecha_operacion?->format('d/m/Y') ?? '—'),

                                Placeholder::make('ruta_info')
                                    ->label('Ruta Comercial')
                                    ->content(function ($get) {
                                        $v = self::findVuelo($get('vuelo_id'));
                                        return $v && $v->ruta
                                            ? "{$v->ruta->origen} → {$v->ruta->destino}"
                                            : '—';
                                    }),

                                Placeholder::make('hora_despegue_info')
                                    ->label('Hora de Despegue')
                                    ->content(function ($get) {
                                        $v = self::findVuelo($get('vuelo_id'));
                                        return $v && $v->hora_despegue
                                            ? Carbon::parse($v->hora_despegue)->format('H:i')
                                            : '—';
                                    }),

                                Placeholder::make('tipo_vuelo_info')
                                    ->label('Tipo de Vuelo / PAX')
                                    ->content(function ($get) {
                                        $v = self::findVuelo($get('vuelo_id'));
                                        if (!$v) {
                                            return '—';
                                        }
                                        $tipo = ucfirst($v->tipo_vuelo ?? 'comercial');
                                        return "{$tipo} (" . ($v->total_pax ?? 0) . ' PAX)';
                                    }),
                            ]),
                    ]),

                // ── Sección: datos de combustible ──────────────────────────
                Section::make('Datos de Combustible')
                    ->icon('heroicon-o-fire')
                    ->columns(2)
                    ->schema([

                        Select::make('combustible_origen')
                            ->label('Origen Recarga (ICAO)')
                            ->options($airportOptions)
                            ->required()
                            ->live()
                            ->searchable()
                            ->placeholder('Seleccione Origen...')
                            ->afterStateUpdated(function ($state, $get, $set) {
                                $destino = $get('combustible_destino');
                                if ($state && $destino) {
                                    $precio = TarifaCombustible::getPrecioParaTramo($state, $destino);
                                    $set('precio_por_litro', $precio);
                                    $cant = floatval($get('cantidad_suministrada_gls') ?? 0);
                                    if ($cant > 0) {
                                        $set('total_combustible', round($cant * $precio, 2));
                                    }
                                }
                            })
                            ->columnSpan(1),

                        Select::make('combustible_destino')
                            ->label('Destino Recarga (ICAO)')
                            ->options($airportOptions)
                            ->required()
                            ->live()
                            ->searchable()
                            ->placeholder('Seleccione Destino...')
                            ->afterStateUpdated(function ($state, $get, $set) {
                                $origen = $get('combustible_origen');
                                if ($state && $origen) {
                                    $precio = TarifaCombustible::getPrecioParaTramo($origen, $state);
                                    $set('precio_por_litro', $precio);
                                    $cant = floatval($get('cantidad_suministrada_gls') ?? 0);
                                    if ($cant > 0) {
                                        $set('total_combustible', round($cant * $precio, 2));
                                    }
                                }
                            })
                            ->columnSpan(1),

                        TextInput::make('cantidad_suministrada_gls')
                            ->label('Cantidad Suministrada (Litros)')
                            ->numeric()
                            ->minValue(0.01)
                            ->rule('gt:0')
                            ->step(0.01)
                            ->required()
                            ->suffix('lts')
                            ->live(debounce: 300)
                            ->helperText('Volumen de combustible suministrado en litros (debe ser mayor a 0)')
                            ->afterStateUpdated(function ($state, $get, $set) {
                                $precio = floatval($get('precio_por_litro') ?? 0);
                                if (!$precio) {
                                    $origen = $get('combustible_origen');
                                    $destino = $get('combustible_destino');
                                    if ($origen && $destino) {
                                        $precio = TarifaCombustible::getPrecioParaTramo($origen, $destino);
                                        $set('precio_por_litro', $precio);
                                    }
                                }
                                $cant = floatval($state ?? 0);
                                if ($cant > 0 && $precio > 0) {
                                    $set('total_combustible', round($cant * $precio, 2));
                                } else {
                                    $set('total_combustible', 0);
                                }
                            })
                            ->columnSpan(1),

                        TextInput::make('precio_por_litro')
                            ->label('Precio por Litro (Bs.)')
                            ->numeric()
                            ->minValue(0.01)
                            ->rule('gt:0')
                            ->step(0.01)
                            ->live(debounce: 300)
                            ->dehydrated()
                            ->required()
                            ->default(10.74)
                            ->prefix('Bs.')
                            ->helperText('Tarifa estándar nacional: Bs. 10.74 / lt')
                            ->afterStateUpdated(function ($state, $get, $set) {
                                $cant = floatval($get('cantidad_suministrada_gls') ?? 0);
                                $precio = floatval($state ?? 0);
                                if ($cant > 0 && $precio > 0) {
                                    $set('total_combustible', round($cant * $precio, 2));
                                } else {
                                    $set('total_combustible', 0);
                                }
                            })
                            ->columnSpan(1),

                        TextInput::make('total_combustible')
                            ->label('Total Costo Combustible (Bs.)')
                            ->numeric()
                            ->readOnly()
                            ->dehydrated()
                            ->prefix('Bs.')
                            ->helperText('Cálculo automático en tiempo real: Litros × Precio por Litro')
                            ->columnSpan(2),
                    ]),
            ]);
    }
}
