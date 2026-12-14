<?php

namespace App\Filament\Resources\Vuelos\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class VuelosTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('numero_vuelo')
                    ->label('N° Vuelo')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->color('primary')
                    ->copyable()
                    ->copyMessage('Número de vuelo copiado'),

                TextColumn::make('tipo_vuelo')
                    ->label('Tipo Vuelo')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'comercial' => 'info',
                        'charter' => 'warning',
                        'especial' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'comercial' => 'Comercial',
                        'charter' => 'Chárter',
                        'especial' => 'Especial',
                        default => $state,
                    })
                    ->sortable()
                    ->alignCenter(),

                TextColumn::make('hora_despegue')
                    ->label('Hora Despegue')
                    ->time('H:i')
                    ->sortable()
                    ->alignCenter(),

                TextColumn::make('ruta.full_route')
                    ->label('Ruta Comercial')
                    ->getStateUsing(fn ($record) => $record->ruta ? "{$record->ruta->origen} ➔ {$record->ruta->destino}" : '—')
                    ->badge()
                    ->color('gray')
                    ->searchable(query: fn ($query, $search) => $query->whereHas('ruta', fn ($q) => $q->where('origen', 'like', "%{$search}%")->orWhere('destino', 'like', "%{$search}%")))
                    ->sortable(),

                TextColumn::make('fecha_operacion')
                    ->label('Fecha de Operación')
                    ->date('d/m/Y')
                    ->sortable()
                    ->alignCenter(),


                TextColumn::make('detalle_vuelo_pasajeros_count')
                    ->label('Clases Cargadas')
                    ->counts('detalleVueloPasajeros')
                    ->badge()
                    ->color(fn ($state) => $state > 0 ? 'success' : 'gray')
                    ->alignCenter()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('fecha_operacion', 'desc')
            ->filters([
                SelectFilter::make('ruta_id')
                    ->label('Filtrar por Ruta')
                    ->relationship('ruta', 'origen')
                    ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->origen} - {$record->destino}"),
                SelectFilter::make('tipo_vuelo')
                    ->label('Filtrar por Tipo')
                    ->options([
                        'comercial' => 'Comercial',
                        'charter' => 'Chárter',
                        'especial' => 'Especial',
                    ]),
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
