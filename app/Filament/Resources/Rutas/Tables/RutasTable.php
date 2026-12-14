<?php

namespace App\Filament\Resources\Rutas\Tables;

use App\Models\Ruta;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class RutasTable
{
    public static function configure(Table $table): Table
    {
        $iataOptions = Ruta::getIataSelectOptions();

        return $table
            ->columns([
                TextColumn::make('origen')
                    ->label('Origen')
                    ->badge()
                    ->color('info')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('destino')
                    ->label('Destino')
                    ->badge()
                    ->color('primary')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('tipo_ruta_badge')
                    ->label('Tipo')
                    ->getStateUsing(fn (Ruta $record) => $record->es_directa ? 'Directo' : 'Con escala')
                    ->badge()
                    ->color(fn (Ruta $record) => $record->es_directa ? 'success' : 'warning'),

                TextColumn::make('via')
                    ->label('Vía / Escala')
                    ->badge()
                    ->color(fn (Ruta $record) => $record->es_directa ? 'gray' : 'warning')
                    ->formatStateUsing(fn ($state) => strtoupper(trim((string) $state)) === 'DIRECTO' ? 'Directo' : "Vía {$state}")
                    ->searchable()
                    ->sortable(),

                TextColumn::make('ruta_completa')
                    ->label('Ruta Completa')
                    ->weight('bold')
                    ->color('primary')
                    ->searchable(['origen', 'destino', 'via']),
            ])
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->filters([
                SelectFilter::make('tipo_ruta')
                    ->label('Tipo de Ruta')
                    ->options([
                        'directo' => 'Solo Directas',
                        'escala' => 'Solo Con Escala (Vía)',
                    ])
                    ->query(function ($query, array $data) {
                        if (($data['value'] ?? null) === 'directo') {
                            return $query->directas();
                        }
                        if (($data['value'] ?? null) === 'escala') {
                            return $query->conEscala();
                        }
                        return $query;
                    }),

                SelectFilter::make('origen')
                    ->label('Origen')
                    ->options($iataOptions)
                    ->searchable(),

                SelectFilter::make('destino')
                    ->label('Destino')
                    ->options($iataOptions)
                    ->searchable(),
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
