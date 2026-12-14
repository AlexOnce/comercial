<?php

namespace App\Filament\Resources\Tariffs\Schemas;

use Filament\Schemas\Schema;

class TariffForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                \Filament\Forms\Components\Select::make('route_id')
                    ->label('Ruta')
                    ->relationship('route', 'id')
                    ->getOptionLabelFromRecordUsing(fn ($record) => $record->full_route)
                    ->required()
                    ->searchable(),
                \Filament\Forms\Components\Select::make('fare_class_id')
                    ->label('Clase Tarifaria')
                    ->relationship('fareClass', 'name')
                    ->required()
                    ->searchable(),
                \Filament\Forms\Components\TextInput::make('price_with_tax')
                    ->label('Precio con Impuestos')
                    ->numeric()
                    ->required()
                    ->default(0),
                \Filament\Forms\Components\TextInput::make('price_without_tax')
                    ->label('Precio sin Impuestos')
                    ->numeric()
                    ->required()
                    ->default(0),
            ]);
    }
}
