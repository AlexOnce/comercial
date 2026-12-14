<?php

namespace App\Filament\Resources\FlightOperations\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Grid;

class FlightOperationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Información del Vuelo')
                    ->description('Datos generales de la operación')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                DatePicker::make('operation_date')
                                    ->label('Fecha de Operación')
                                    ->required(),
                                TextInput::make('flight_number')
                                    ->label('Número de Vuelo')
                                    ->required()
                                    ->placeholder('EJ: AV123'),
                                TextInput::make('route')
                                    ->label('Ruta')
                                    ->required()
                                    ->placeholder('EJ: LPB-VVI'),
                                Select::make('category')
                                    ->label('Categoría')
                                    ->options([
                                        'mayor_1_hora' => 'Mayor a 1 hora',
                                        'menor_1_hora' => 'Menor a 1 hora',
                                        'transito' => 'Pasajeros en Tránsito',
                                    ])
                                    ->required(),
                                TextInput::make('pax')
                                    ->label('Pasajeros (PAX)')
                                    ->required()
                                    ->numeric()
                                    ->default(0),
                            ]),
                    ]),

                Section::make('Datos Financieros')
                    ->description(' operativos')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                TextInput::make('amount_with_a7')
                                    ->label('Ingresos Con A7')
                                    ->required()
                                    ->numeric()
                                    ->prefix('Bs.')
                                    ->default(0.0),
                                TextInput::make('amount_without_a7')
                                    ->label('Ingresos Sin A7')
                                    ->required()
                                    ->numeric()
                                    ->prefix('Bs.')
                                    ->default(0.0),
                                TextInput::make('fuel_cost')
                                    ->label('Costo de Combustible')
                                    ->numeric()
                                    ->prefix('Bs.')
                                    ->placeholder('Opcional'),
                            ]),
                    ]),
            ]);
    }
}
