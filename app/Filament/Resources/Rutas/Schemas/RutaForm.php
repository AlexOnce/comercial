<?php

namespace App\Filament\Resources\Rutas\Schemas;

use App\Models\Ruta;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class RutaForm
{
    public static function configure(Schema $schema): Schema
    {
        $iataOptions = Ruta::getIataSelectOptions();

        return $schema
            ->columns(1)
            ->components([
                Section::make('Definición de Ruta Comercial')
                    ->description('Indica el origen, destino y si el vuelo opera de forma directa o con escalas (vía).')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                Select::make('origen')
                                    ->label('Aeropuerto Origen (IATA)')
                                    ->options($iataOptions)
                                    ->searchable()
                                    ->required(),

                                Select::make('destino')
                                    ->label('Aeropuerto Destino (IATA)')
                                    ->options($iataOptions)
                                    ->searchable()
                                    ->different('origen')
                                    ->required(),
                            ]),

                        Select::make('tipo_ruta')
                            ->label('Tipo de Ruta')
                            ->options([
                                'directo' => 'Directo (tramo físico sin escalas)',
                                'escala' => 'Con escala / Vía (conexión)',
                            ])
                            ->default('directo')
                            ->dehydrated(false)
                            ->live()
                            ->required()
                            ->afterStateHydrated(function ($component, $record) {
                                if (!$record) {
                                    $component->state('directo');
                                    return;
                                }
                                $isDirect = strtoupper(trim((string) $record->via)) === 'DIRECTO';
                                $component->state($isDirect ? 'directo' : 'escala');
                            })
                            ->afterStateUpdated(function ($state, $set, $get) {
                                if ($state === 'directo') {
                                    $set('via', 'DIRECTO');
                                    $set('escalas_selector', []);
                                } elseif (strtoupper(trim((string) $get('via'))) === 'DIRECTO') {
                                    $set('via', '');
                                }
                            }),

                        Select::make('escalas_selector')
                            ->label('Seleccionar Escalas en orden (Vía)')
                            ->options($iataOptions)
                            ->multiple()
                            ->searchable()
                            ->dehydrated(false)
                            ->live()
                            ->visible(fn ($get) => $get('tipo_ruta') === 'escala')
                            ->helperText('Elige los aeropuertos intermedios en orden; se rellena automáticamente el campo Vía.')
                            ->afterStateHydrated(function ($component, $record) {
                                if (!$record) {
                                    return;
                                }
                                $via = strtoupper(trim((string) $record->via));
                                if ($via !== '' && $via !== 'DIRECTO') {
                                    $component->state(array_values(array_filter(explode('-', $via))));
                                }
                            })
                            ->afterStateUpdated(function ($state, $set) {
                                if (is_array($state) && count($state) > 0) {
                                    $set('via', implode('-', array_map('strtoupper', $state)));
                                }
                            }),

                        TextInput::make('via')
                            ->label('Vía (valor guardado)')
                            ->default('DIRECTO')
                            ->required()
                            ->readOnly(fn ($get) => $get('tipo_ruta') !== 'escala')
                            ->dehydrated(true)
                            ->helperText(fn ($get) => $get('tipo_ruta') === 'escala'
                                ? 'Ejemplo: LPB, TDD o VVI-TDD (se completa automáticamente al elegir escalas arriba).'
                                : 'Se guarda automáticamente como DIRECTO.')
                            ->unique(
                                table: 'rutas',
                                column: 'via',
                                ignoreRecord: true,
                                modifyRuleUsing: fn ($rule, $get) => $rule
                                    ->where('origen', strtoupper(trim((string) $get('origen'))))
                                    ->where('destino', strtoupper(trim((string) $get('destino'))))
                            )
                            ->validationMessages([
                                'unique' => 'Ya existe una ruta registrada con el mismo Origen, Destino y Vía.',
                            ]),
                    ]),
            ]);
    }
}
