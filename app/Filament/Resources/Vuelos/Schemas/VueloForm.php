<?php

namespace App\Filament\Resources\Vuelos\Schemas;

use App\Models\Ruta;
use App\Models\Vuelo;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Schemas\Schema;

class VueloForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('numero_vuelo')
                    ->label('Número de Vuelo')
                    ->required()
                    ->helperText('Ingresa el número del vuelo físico (ej. 715, 8716). No unas tramos con guion.')
                    ->rules([
                        fn ($get, ?Vuelo $record) => function (string $attribute, $value, $fail) use ($get, $record) {
                            $val = trim((string) $value);

                            // Impedir crear nuevos vuelos comerciales uniendo tramos (ej. 715-8716 o 715-8716-8717)
                            if (!$record && ($get('tipo_vuelo') ?? 'comercial') === 'comercial' && preg_match('/^\d+(-\d+)+$/', $val)) {
                                $fail('No unas varios números de vuelo con guion. Registra cada vuelo físico por separado y carga los transbordos dentro de Registro Pasajeros.');
                                return;
                            }

                            $fecha = $get('fecha_operacion');
                            if ($fecha) {
                                $query = Vuelo::where('numero_vuelo', $val)
                                    ->whereDate('fecha_operacion', $fecha);

                                if ($record) {
                                    $query->where('id', '!=', $record->id);
                                }

                                if ($query->exists()) {
                                    $fail("Ya existe el vuelo {$val} registrado para la fecha especificada.");
                                }
                            }
                        },
                    ]),

                Select::make('tipo_vuelo')
                    ->label('Tipo de Vuelo')
                    ->options([
                        'comercial' => 'Comercial',
                        'charter' => 'Chárter',
                        'especial' => 'Especial',
                    ])
                    ->default('comercial')
                    ->selectablePlaceholder(false)
                    ->required()
                    ->live(),

                TimePicker::make('hora_despegue')
                    ->label('Hora de Despegue')
                    ->seconds(false)
                    ->required(fn ($get) => $get('tipo_vuelo') !== 'charter'),

                Select::make('ruta_id')
                    ->label('Tramo Físico (Ruta Directa)')
                    ->relationship(
                        name: 'ruta',
                        titleAttribute: 'origen',
                        modifyQueryUsing: function ($query, ?Vuelo $record) {
                            $rutaActualId = $record?->ruta_id;
                            return $query
                                ->where(function ($q) use ($rutaActualId) {
                                    $q->whereRaw("UPPER(TRIM(COALESCE(via, ''))) = 'DIRECTO'")
                                        ->when($rutaActualId, fn ($inner) => $inner->orWhere('id', $rutaActualId));
                                })
                                ->orderBy('origen')
                                ->orderBy('destino');
                        }
                    )
                    ->getOptionLabelFromRecordUsing(fn (Ruta $record) => "{$record->origen} → {$record->destino}" . ($record->es_directa ? ' (Directo)' : " (vía {$record->via})"))
                    ->searchable()
                    ->preload()
                    ->helperText('Solo se muestran tramos físicos directos. Los destinos con transbordo se cargan en Registro Pasajeros.')
                    ->required(fn ($get) => $get('tipo_vuelo') !== 'charter'),

                DatePicker::make('fecha_operacion')
                    ->label('Fecha de Operación')
                    ->required(),

                TextInput::make('total_pax')
                    ->label('Total Pasajeros (PAX)')
                    ->numeric()
                    ->minValue(0)
                    ->default(0)
                    ->visible(fn ($get) => $get('tipo_vuelo') === 'especial'),

                TextInput::make('ingreso_total')
                    ->label('Ingreso Total (Bs.)')
                    ->numeric()
                    ->prefix('Bs.')
                    ->minValue(0)
                    ->step(0.01)
                    ->default(0.00)
                    ->required(fn ($get) => $get('tipo_vuelo') === 'especial')
                    ->visible(fn ($get) => $get('tipo_vuelo') === 'especial'),
            ]);
    }
}
