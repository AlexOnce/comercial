<?php

namespace App\Filament\Resources\DetalleVueloPasajeros\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class DetalleVueloPasajerosTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('vuelo.numero_vuelo')
                    ->label('Vuelo')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('vuelo.ruta.origen')
                    ->label('Origen')
                    ->sortable(),
                TextColumn::make('vuelo.ruta.destino')
                    ->label('Destino')
                    ->sortable(),
                TextColumn::make('vuelo.fecha_operacion')
                    ->label('Fecha')
                    ->date()
                    ->sortable(),
                TextColumn::make('claseTarifaria.letra')
                    ->label('Clase')
                    ->badge()
                    ->sortable(),
                TextColumn::make('tipoPasajero.codigo')
                    ->label('Pax')
                    ->sortable(),
                TextColumn::make('cantidad')
                    ->label('Cant.')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('recaudacion')
                    ->label('Recaudación')
                    ->money('BOB')
                    ->state(function ($record) {
                        if ($record->precio_unitario !== null) {
                            return floatval($record->precio_unitario) * $record->cantidad;
                        }

                        $rutaId = $record->ruta_comercial_id ?? $record->vuelo?->ruta_id;
                        $tarifa = \App\Models\Tarifa::where('ruta_id', $rutaId)
                            ->where('clase_tarifaria_id', $record->clase_tarifaria_id)
                            ->where('tipo_pasajero_id', $record->tipo_pasajero_id)
                            ->first();

                        return $tarifa ? (floatval($tarifa->precio_boleto) * $record->cantidad) : 0;
                    })
                    ->summarize(\Filament\Tables\Columns\Summarizers\Summarizer::make()
                        ->label('Total Recaudado')
                        ->using(function ($query) {
                            $ids = $query->pluck('id');
                            return \App\Models\DetalleVueloPasajero::with(['vuelo', 'vuelo.ruta', 'tipoPasajero'])
                                ->whereIn('id', $ids)
                                ->get()
                                ->sum(function ($record) {
                                    if ($record->precio_unitario !== null) {
                                        return floatval($record->precio_unitario) * $record->cantidad;
                                    }

                                    $rutaId = $record->ruta_comercial_id ?? $record->vuelo?->ruta_id;
                                    $tarifa = \App\Models\Tarifa::where('ruta_id', $rutaId)
                                        ->where('clase_tarifaria_id', $record->clase_tarifaria_id)
                                        ->where('tipo_pasajero_id', $record->tipo_pasajero_id)
                                        ->first();

                                    return $tarifa ? (floatval($tarifa->precio_boleto) * $record->cantidad) : 0;
                                });
                        })),
            ])
            ->filters([
                \Filament\Tables\Filters\SelectFilter::make('ruta_id')
                    ->label('Filtrar por Ruta')
                    ->relationship('vuelo.ruta', 'origen')
                    ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->origen} - {$record->destino}"),
                \Filament\Tables\Filters\Filter::make('fecha_operacion')
                    ->form([
                        \Filament\Forms\Components\DatePicker::make('desde')->label('Desde'),
                        \Filament\Forms\Components\DatePicker::make('hasta')->label('Hasta'),
                    ])
                    ->query(function ($query, array $data) {
                        return $query
                            ->when($data['desde'], fn ($q) => $q->whereHas('vuelo', fn($qv) => $qv->whereDate('fecha_operacion', '>=', $data['desde'])))
                            ->when($data['hasta'], fn ($q) => $q->whereHas('vuelo', fn($qv) => $qv->whereDate('fecha_operacion', '<=', $data['hasta'])));
                    }),
                \Filament\Tables\Filters\SelectFilter::make('clase_tarifaria_id')
                    ->label('Filtrar por Clase')
                    ->relationship('claseTarifaria', 'letra'),
            ])
            ->recordActions([
                \Filament\Tables\Actions\EditAction::make()
                    ->form([
                        \Filament\Forms\Components\TextInput::make('cantidad')
                            ->label('Cantidad')
                            ->numeric()
                            ->required()
                            ->rules([
                                fn ($record) => function (string $attribute, $value, \Closure $fail) use ($record) {
                                    // Los infantes (INF) viajan en regazo y no ocupan asiento
                                    if (strtoupper(trim((string) ($record->tipoPasajero?->codigo ?? ''))) === 'INF') {
                                        return;
                                    }

                                    $vueloId = $record->vuelo_id;
                                    $existingSeated = \App\Models\DetalleVueloPasajero::where('vuelo_id', $vueloId)
                                        ->where('id', '!=', $record->id)
                                        ->whereHas('tipoPasajero', fn ($q) => $q->whereRaw("UPPER(TRIM(codigo)) != 'INF'"))
                                        ->sum('cantidad');

                                    if (($existingSeated + (int) $value) > 70) {
                                        $fail("Límite de asientos excedido. El vuelo ya tiene {$existingSeated} pasajeros sentados registrados (sin contar INF), el máximo es 70 asientos.");
                                    }
                                }
                            ])
                    ]),
                \Filament\Tables\Actions\DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    // DeleteBulkAction::make(),
                ]),
            ]);
    }
}
