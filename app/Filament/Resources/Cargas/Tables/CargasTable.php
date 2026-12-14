<?php

namespace App\Filament\Resources\Cargas\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\SelectColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\TextInputColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class CargasTable
{
    public static function configure(Table $table): Table
    {
        $months = [
            1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
            5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
            9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre'
        ];

        $years = array_combine(range(2025, 2035), range(2025, 2035));

        return $table
            ->columns([
                TextColumn::make('ruta.origen')
                    ->label('Ruta')
                    ->formatStateUsing(fn ($record) => $record->ruta?->ruta_completa ?? 'Sin Ruta')
                    ->searchable(['origen', 'destino', 'via'])
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('anio')
                    ->label('Año')
                    ->sortable()
                    ->alignCenter(),

                TextColumn::make('mes')
                    ->label('Mes')
                    ->sortable()
                    ->formatStateUsing(fn ($state) => $months[$state] ?? $state)
                    ->alignCenter(),

                TextColumn::make('peso_kg')
                    ->label('Peso (Kg)')
                    ->numeric(2, ',', '.')
                    ->sortable()
                    ->alignEnd()
                    ->icon('heroicon-o-scale'),

                TextColumn::make('ingresos_bs')
                    ->label('Ingresos (Bs.)')
                    ->numeric(2, ',', '.')
                    ->sortable()
                    ->alignEnd()
                    ->color('success')
                    ->weight('bold')
                    ->icon('heroicon-o-banknotes'),
            ])
            ->filters([
                SelectFilter::make('ruta_id')
                    ->relationship('ruta', 'origen')
                    ->getOptionLabelFromRecordUsing(fn ($record) => $record->ruta_completa)
                    ->searchable()
                    ->preload()
                    ->label('Ruta'),

                SelectFilter::make('anio')
                    ->options($years)
                    ->label('Año'),

                SelectFilter::make('mes')
                    ->options($months)
                    ->label('Mes'),
            ])
            ->recordActions([
                EditAction::make()
                    ->slideOver(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
