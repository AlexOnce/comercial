<?php

namespace App\Filament\Resources\Tariffs\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Table;

class TariffsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                \Filament\Tables\Columns\TextColumn::make('route.full_route')->label('Ruta')->searchable()->sortable(),
                \Filament\Tables\Columns\TextColumn::make('fareClass.name')->label('Clase')->searchable()->sortable(),
                \Filament\Tables\Columns\TextInputColumn::make('price_with_tax')->label('Precio con Impuestos'),
                \Filament\Tables\Columns\TextInputColumn::make('price_without_tax')->label('Precio sin Impuestos'),
            ])
            ->defaultGroup('route.full_route')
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
