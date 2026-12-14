<?php

namespace App\Filament\Resources\FlightOperations\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Forms\Components\DatePicker;
use Illuminate\Database\Eloquent\Builder;

class FlightOperationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('operation_date')
                    ->label('Fecha')
                    ->date('d/m/Y')
                    ->sortable(),
                TextColumn::make('user.name')
                    ->label('Registrado por')
                    ->sortable(),
                TextColumn::make('flight_number')
                    ->label('Vuelo')
                    ->searchable(),
                TextColumn::make('route')
                    ->label('Ruta')
                    ->searchable(),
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
                    ->label('Diferencia')
                    ->money('BOB')
                    ->sortable()
                    ->color(fn ($state): string => match (true) {
                        $state === null => 'gray',
                        $state > 0 => 'success',
                        $state < 0 => 'danger',
                        default => 'warning',
                    })
                    ->weight('bold'),
            ])
            ->filters([
                SelectFilter::make('category')
                    ->label('Categoría')
                    ->options([
                        'mayor_1_hora' => 'Mayor a 1 hora',
                        'menor_1_hora' => 'Menor a 1 hora',
                        'transito' => 'Tránsito',
                    ]),
                Filter::make('operation_date')
                    ->label('Rango de Fechas')
                    ->form([
                        DatePicker::make('from')->label('Desde'),
                        DatePicker::make('until')->label('Hasta'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['from'],
                                fn (Builder $query, $date): Builder => $query->whereDate('operation_date', '>=', $date),
                            )
                            ->when(
                                $data['until'],
                                fn (Builder $query, $date): Builder => $query->whereDate('operation_date', '<=', $date),
                            );
                    })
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
