<?php

namespace App\Filament\Resources\Flights\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Repeater;
use Filament\Schemas\Schema;
use App\Models\Service;
use App\Models\Regional;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Grid;

class FlightForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Información General y Comercial')
                    ->schema([
                        Grid::make(3)
                            ->schema([
                                TextInput::make('flight_number')
                                    ->label('Número de Vuelo')
                                    ->required()
                                    ->placeholder('EJ: AV-123'),
                                DatePicker::make('operation_date')
                                    ->label('Fecha de Operación')
                                    ->required(),
                                DatePicker::make('flight_date')
                                    ->label('Fecha del Vuelo')
                                    ->required(),
                                Select::make('regional_id')
                                    ->label('Regional')
                                    ->options(Regional::all()->pluck('name', 'id'))
                                    ->searchable()
                                    ->required(),
                                Select::make('route_id')
                                    ->label('Ruta')
                                    ->relationship('routeModel', 'full_route')
                                    ->required()
                                    ->searchable(),
                                Select::make('category')
                                    ->label('Categoría')
                                    ->options([
                                        'mayor_1_hora' => 'Mayor a 1 hora',
                                        'menor_1_hora' => 'Menor a 1 hora',
                                        'transito' => 'Pasajeros en Tránsito',
                                    ])
                                    ->required(),
                                TextInput::make('certificate_number')
                                    ->label('Número de Constancia'),
                            ]),
                    ]),

                Section::make('Métricas Comerciales')
                    ->description('Datos para el análisis de rentabilidad')
                    ->schema([
                        Grid::make(4)
                            ->schema([
                                TextInput::make('pax')
                                    ->label('Pasajeros (PAX)')
                                    ->numeric()
                                    ->default(0),
                                TextInput::make('amount_with_a7')
                                    ->label('Ingresos Con A7')
                                    ->numeric()
                                    ->prefix('Bs.')
                                    ->default(0),
                                TextInput::make('amount_without_a7')
                                    ->label('Ingresos Sin A7')
                                    ->numeric()
                                    ->prefix('Bs.')
                                    ->default(0),
                                TextInput::make('fuel_cost')
                                    ->label('Costo Combustible')
                                    ->numeric()
                                    ->prefix('Bs.'),
                                TextInput::make('total_revenue')
                                    ->label('Total Revenue Generado')
                                    ->numeric()
                                    ->readOnly()
                                    ->prefix('Bs.')
                                    ->default(0),
                            ]),
                    ]),

                Section::make('Servicios Detallados')
                    ->description('Detalle los servicios aplicados a este vuelo')
                    ->schema([
                        Repeater::make('flightPaxes')
                            ->relationship()
                            ->schema([
                                Select::make('fare_class_id')
                                    ->label('Clase Tarifaria')
                                    ->relationship('fareClass', 'name')
                                    ->required(),
                                TextInput::make('quantity')
                                    ->label('Pasajeros')
                                    ->numeric()
                                    ->default(0)
                                    ->required(),
                            ])
                            ->columns(2)
                            ->label('Pasajeros por Clase'),

                        Repeater::make('services_repeater')
                            ->relationship('services')
                            ->schema([
                                Select::make('service_id')
                                    ->label('Servicio')
                                    ->options(Service::all()->pluck('name', 'id'))
                                    ->required()
                                    ->live()
                                    ->afterStateUpdated(function ($state, $set) {
                                        $service = Service::find($state);
                                        if ($service) {
                                            $set('unit_price', $service->unit_value);
                                            $set('total_amount', $service->unit_value * 1);
                                            $set('quantity', 1);
                                        }
                                    }),
                                TextInput::make('quantity')
                                    ->label('Cant.')
                                    ->numeric()
                                    ->default(1)
                                    ->required()
                                    ->live()
                                    ->afterStateUpdated(function ($state, $get, $set) {
                                        $unitPrice = $get('unit_price') ?? 0;
                                        $set('total_amount', $state * $unitPrice);
                                    }),
                                TextInput::make('unit_price')
                                    ->label('Precio U. (USD)')
                                    ->numeric()
                                    ->prefix('USD')
                                    ->readOnly()
                                    ->dehydrated(),
                                TextInput::make('total_amount')
                                    ->label('Total Serv. (USD)')
                                    ->numeric()
                                    ->prefix('USD')
                                    ->readOnly()
                                    ->dehydrated(),
                            ])
                            ->columns(4)
                            ->label('Añadir Servicio')
                            ->addActionLabel('Agregar otro servicio')
                    ]),

                Section::make('Notas Adicionales')
                    ->schema([
                        Textarea::make('observations')
                            ->label('Observaciones Generales')
                            ->columnSpanFull(),
                    ])->collapsed(),
            ]);
    }
}
