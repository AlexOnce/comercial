<?php

namespace App\Filament\Resources\RegistroCombustibles\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Filament\Forms\Components\DatePicker;

class RegistroCombustiblesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                // ── Vuelo ──────────────────────────────────────────────────
                TextColumn::make('vuelo.numero_vuelo')
                    ->label('N° Vuelo')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('vuelo.fecha_operacion')
                    ->label('Fecha')
                    ->date('d/m/Y')
                    ->sortable(),

                TextColumn::make('vuelo.ruta.origen')
                    ->label('Origen')
                    ->sortable(),

                TextColumn::make('vuelo.ruta.destino')
                    ->label('Destino')
                    ->sortable(),

                // ── Datos de combustible ───────────────────────────────────
                TextColumn::make('tramo_recarga')
                    ->label('Recarga (ICAO)')
                    ->getStateUsing(fn ($record) => "{$record->combustible_origen} → {$record->combustible_destino}")
                    ->badge()
                    ->color('gray')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('cantidad_suministrada_gls')
                    ->label('Litros')
                    ->numeric(decimalPlaces: 2)
                    ->suffix(' lts')
                    ->sortable()
                    ->summarize(
                        Sum::make()
                            ->label('Total Litros')
                            ->numeric(decimalPlaces: 2)
                            ->suffix(' lts')
                    ),

                TextColumn::make('precio_por_litro')
                    ->label('Precio/Litro')
                    ->money('BOB')
                    ->sortable(),

                TextColumn::make('total_combustible')
                    ->label('Total Bs.')
                    ->money('BOB')
                    ->sortable()
                    ->summarize(
                        Sum::make()
                            ->label('Total Bs.')
                            ->money('BOB')
                    ),
            ])
            ->defaultSort('vuelo.fecha_operacion', 'desc')
            ->filters([
                // Filtro por ruta
                SelectFilter::make('ruta')
                    ->label('Filtrar por Ruta')
                    ->relationship('vuelo.ruta', 'origen')
                    ->getOptionLabelFromRecordUsing(
                        fn ($record) => "{$record->origen} → {$record->destino}"
                    ),

                // Filtro por rango de fecha de operación
                Filter::make('fecha_operacion')
                    ->form([
                        DatePicker::make('desde')->label('Desde'),
                        DatePicker::make('hasta')->label('Hasta'),
                    ])
                    ->query(function ($query, array $data) {
                        return $query
                            ->when(
                                $data['desde'],
                                fn ($q) => $q->whereHas(
                                    'vuelo',
                                    fn ($qv) => $qv->whereDate('fecha_operacion', '>=', $data['desde'])
                                )
                            )
                            ->when(
                                $data['hasta'],
                                fn ($q) => $q->whereHas(
                                    'vuelo',
                                    fn ($qv) => $qv->whereDate('fecha_operacion', '<=', $data['hasta'])
                                )
                            );
                    }),
            ])
            ->recordActions([
                ViewAction::make()->modalWidth('3xl'),
                EditAction::make()
                    ->modalWidth('3xl')
                    ->mutateFormDataUsing(function (array $data): array {
                        $litros = floatval($data['cantidad_suministrada_gls'] ?? 0);
                        $precio = floatval($data['precio_por_litro'] ?? 10.74);
                        $data['total_combustible'] = round($litros * $precio, 2);
                        return $data;
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    // DeleteBulkAction::make(),
                ]),
            ]);
    }
}
