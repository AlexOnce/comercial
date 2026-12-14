<?php

namespace App\Filament\Resources\ClaseTarifarias\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ClaseTarifariasTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('grupoTarifario.nombre')
                    ->label('Grupo Tarifario')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('letra')
                    ->label('Código')
                    ->searchable(),
                TextColumn::make('nombre_militar')
                    ->label('Nombre')
                    ->searchable(),
                TextColumn::make('tiposPasajeros.codigo')
                    ->label('Pasajeros Habilitados')
                    ->badge()
                    ->color('info')
                    ->separator(', '),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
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
