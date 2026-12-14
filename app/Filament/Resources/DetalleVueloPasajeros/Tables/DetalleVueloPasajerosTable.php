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
                        $tarifa = \App\Models\Tarifa::where('ruta_id', $record->vuelo->ruta_id)
                            ->where('clase_tarifaria_id', $record->clase_tarifaria_id)
                            ->where('tipo_pasajero_id', $record->tipo_pasajero_id)
                            ->first();
                        
                        if (!$tarifa) {
                            return 0;
                        }

                        $precioSinDua = $tarifa->precio_boleto;
                        return $precioSinDua * $record->cantidad;
                    })
                    ->summarize(\Filament\Tables\Columns\Summarizers\Summarizer::make()
                        ->label('Total Recaudado')
                        ->using(function ($query) {
                            // Obtenemos los IDs filtrados y luego cargamos los modelos con sus relaciones
                            $ids = $query->pluck('id');
                            return \App\Models\DetalleVueloPasajero::with(['vuelo', 'vuelo.ruta', 'tipoPasajero'])
                                ->whereIn('id', $ids)
                                ->get()
                                ->sum(function ($record) {
                                    $tarifa = \App\Models\Tarifa::where('ruta_id', $record->vuelo->ruta_id)
                                        ->where('clase_tarifaria_id', $record->clase_tarifaria_id)
                                        ->where('tipo_pasajero_id', $record->tipo_pasajero_id)
                                        ->first();
                                    
                                    if (!$tarifa) {
                                        return 0;
                                    }

                                    $precioSinDua = $tarifa->precio_boleto;
                                    return $precioSinDua * $record->cantidad;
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
                                    $vueloId = $record->vuelo_id;
                                    $existingTotal = \App\Models\DetalleVueloPasajero::where('vuelo_id', $vueloId)
                                        ->where('id', '!=', $record->id)
                                        ->sum('cantidad');
                                    
                                    if (($existingTotal + (int) $value) > 70) {
                                        $fail("Límite excedido. El vuelo ya tiene {$existingTotal} pasajeros registrados, el máximo total permitido es 70.");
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
