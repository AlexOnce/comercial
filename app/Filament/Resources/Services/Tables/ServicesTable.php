<?php

namespace App\Filament\Resources\Services\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ServicesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('category.name')
                    ->label('Categoría de Servicio')
                    ->badge()
                    ->color('gray')
                    ->sortable()
                    ->searchable()
                    ->weight('semibold'),

                TextColumn::make('name')
                    ->label('Nombre del Servicio / Tasa')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('unit_value')
                    ->label('Tarifa / Valor Unitario')
                    ->formatStateUsing(fn ($record) => $record->currency === 'USD' ? '$ ' . number_format($record->unit_value, 2) : 'Bs. ' . number_format($record->unit_value, 2))
                    ->sortable()
                    ->alignRight()
                    ->weight('extrabold')
                    ->color(fn ($record) => $record->currency === 'USD' ? 'success' : 'info')
                    ->icon(fn ($record) => $record->currency === 'USD' ? 'heroicon-o-currency-dollar' : 'heroicon-o-banknotes'),

                TextColumn::make('currency')
                    ->label('Moneda')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'USD' => 'success',
                        'BOB' => 'info',
                    })
                    ->sortable()
                    ->alignCenter(),

                TextColumn::make('created_at')
                    ->label('Creado el')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('updated_at')
                    ->label('Actualizado el')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('name', 'asc')
            ->filters([
                SelectFilter::make('service_category_id')
                    ->label('Filtrar por Categoría')
                    ->relationship('category', 'name'),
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
