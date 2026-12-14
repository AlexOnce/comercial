<?php

namespace App\Filament\Resources\Tarifas\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;

class TarifaForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Información de la Tarifa')
                    ->description('Ingrese los detalles correspondientes a la tarifa.')
                    ->icon('heroicon-o-currency-dollar')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                Select::make('ruta_id')
                                    ->label('Ruta de Vuelo')
                                    ->relationship('ruta', 'origen')
                                    ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->origen} ➝ {$record->destino}")
                                    ->searchable()
                                    ->preload()
                                    ->required()
                                    ->columnSpanFull(),

                                Select::make('clase_tarifaria_id')
                                    ->label('Clase Tarifaria')
                                    ->relationship('claseTarifaria', 'letra')
                                    ->getOptionLabelFromRecordUsing(fn ($record) => $record->nombre_militar ? "{$record->letra} - {$record->nombre_militar}" : $record->letra)
                                    ->searchable()
                                    ->preload()
                                    ->required(),

                                Select::make('tipo_pasajero_id')
                                    ->label('Tipo de Pasajero')
                                    ->relationship('tipoPasajero', 'codigo')
                                    ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->codigo} - {$record->descripcion}")
                                    ->searchable()
                                    ->preload()
                                    ->required()
                                    ->rules([
                                        fn ($get, $record) => function (string $attribute, $value, $fail) use ($get, $record) {
                                            $rutaId = $get('ruta_id');
                                            $claseId = $get('clase_tarifaria_id');
                                            if (!$rutaId || !$claseId || !$value) {
                                                return;
                                            }

                                            $query = \App\Models\Tarifa::where('ruta_id', $rutaId)
                                                ->where('clase_tarifaria_id', $claseId)
                                                ->where('tipo_pasajero_id', $value);

                                            if ($record) {
                                                $query->where('id', '!=', $record->id);
                                            }

                                            if ($query->exists()) {
                                                $fail('Ya existe una tarifa registrada para esta combinación de Ruta, Clase y Tipo de Pasajero.');
                                            }
                                        }
                                    ]),

                                TextInput::make('precio_boleto')
                                    ->label('Precio del Boleto')
                                    ->required()
                                    ->numeric()
                                    ->prefix('Bs.')
                                    ->minValue(0)
                                    ->step(0.01)
                                    ->default(0.0)
                                    ->columnSpan(2),
                            ]),
                    ]),
            ]);
    }
}
