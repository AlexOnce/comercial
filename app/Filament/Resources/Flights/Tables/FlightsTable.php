<?php

namespace App\Filament\Resources\Flights\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class FlightsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('flight_date')
                    ->label('Fecha')
                    ->date('d/m/Y')
                    ->sortable(),
                TextColumn::make('flight_number')
                    ->label('Vuelo')
                    ->searchable(),
                TextColumn::make('regional.name')
                    ->label('Regional')
                    ->sortable(),
                TextColumn::make('pax')
                    ->label('PAX')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('amount_without_a7')
                    ->label('Ingresos s/A7')
                    ->money('BOB')
                    ->sortable(),
                TextColumn::make('fuel_cost')
                    ->label('Combustible')
                    ->money('BOB')
                    ->sortable(),
                TextColumn::make('difference')
                    ->label('Rentabilidad')
                    ->money('BOB')
                    ->sortable()
                    ->color(fn ($state): string => match (true) {
                        $state === null => 'gray',
                        $state > 0 => 'success',
                        $state < 0 => 'danger',
                        default => 'warning',
                    })
                    ->weight('bold'),
                TextColumn::make('services_count')
                    ->label('Servicios')
                    ->counts('services')
                    ->badge(),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
