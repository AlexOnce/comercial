<?php

namespace App\Filament\Resources\Services\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use App\Models\ServiceCategory;

class ServiceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Información del Servicio')
                    ->description('Especifique el nombre y asigne la categoría principal de servicio comercial o tasa aeroportuaria.')
                    ->icon('heroicon-o-document-text')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('Nombre del Servicio / Tasa')
                            ->required()
                            ->maxLength(150)
                            ->placeholder('Ej: Escalera Manual, Bus de Pasajeros, etc.')
                            ->columnSpan(1),

                        Select::make('service_category_id')
                            ->label('Categoría del Servicio')
                            ->options(ServiceCategory::all()->pluck('name', 'id'))
                            ->required()
                            ->searchable()
                            ->preload()
                            ->placeholder('Seleccione una Categoría...')
                            ->columnSpan(1),
                    ]),

                Section::make('Configuración de Tarifas')
                    ->description('Establezca el precio base y defina si se factura en dólares (USD) o bolivianos (BOB) según contrato.')
                    ->icon('heroicon-o-currency-dollar')
                    ->columns(2)
                    ->schema([
                        TextInput::make('unit_value')
                            ->label('Tarifa / Valor Unitario')
                            ->numeric()
                            ->step(0.01)
                            ->required()
                            ->placeholder('Ej: 15.00')
                            ->columnSpan(1),

                        Select::make('currency')
                            ->label('Moneda de Facturación')
                            ->options([
                                'USD' => 'Dólares (USD)',
                                'BOB' => 'Bolivianos (BOB)',
                            ])
                            ->required()
                            ->default('USD')
                            ->native(false)
                            ->columnSpan(1),
                    ]),
            ]);
    }
}
