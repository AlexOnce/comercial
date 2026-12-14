<?php

namespace App\Filament\Resources\Tarifas\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\TextInputColumn;
use Filament\Tables\Table;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Grouping\Group;
use App\Models\Ruta;

class TarifasTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('ruta.ruta_completa')
                    ->label('Ruta de Vuelo')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->icon('heroicon-m-map-pin'),

                TextColumn::make('claseTarifaria.letra')
                    ->label('Clase')
                    ->description(fn ($record) => $record->claseTarifaria->nombre_militar . ($record->claseTarifaria->grupoTarifario ? ' (' . $record->claseTarifaria->grupoTarifario->nombre . ')' : ''))
                    ->searchable()
                    ->sortable()
                    ->icon('heroicon-m-ticket')
                    ->alignCenter(),

                TextColumn::make('tipoPasajero.codigo')
                    ->label('Tipo Pasajero')
                    ->description(fn ($record) => $record->tipoPasajero->descripcion)
                    ->searchable()
                    ->sortable()
                    ->icon('heroicon-m-user')
                    ->alignCenter(),

                TextInputColumn::make('precio_boleto')
                    ->label('Precio del Boleto (Bs.)')
                    ->rules(['required', 'numeric', 'min:0'])
                    ->type('number')
                    ->alignEnd()
                    ->sortable(),
            ])
            ->filters([
                // Filtro de Ruta: muestra "CBB → LPB" ordenado por sort_order
                SelectFilter::make('ruta_id')
                    ->label('Ruta')
                    ->options(
                        Ruta::orderBy('sort_order')
                            ->get()
                            ->mapWithKeys(fn ($r) => [$r->id => "{$r->origen} → {$r->destino}"])
                    )
                    ->placeholder('Todas las rutas')
                    ->searchable(),

                SelectFilter::make('clase_tarifaria_id')
                    ->label('Clase Tarifaria')
                    ->relationship('claseTarifaria', 'letra')
                    ->getOptionLabelFromRecordUsing(fn ($record) =>
                        $record->letra . ' — ' . $record->nombre_militar)
                    ->placeholder('Todas las clases'),

                SelectFilter::make('tipo_pasajero_id')
                    ->label('Tipo Pasajero')
                    ->relationship('tipoPasajero', 'codigo')
                    ->getOptionLabelFromRecordUsing(fn ($record) =>
                        $record->codigo . ' · ' . $record->descripcion)
                    ->placeholder('Todos los tipos'),
            ])
            ->filtersLayout(FiltersLayout::AboveContent) // Filtros siempre visibles arriba
            ->filtersFormColumns(3)                      // Los 3 filtros en una fila
            ->groups([
                Group::make('ruta_id')
                    ->label('Ruta')
                    ->getTitleFromRecordUsing(fn ($record) => $record->ruta->ruta_completa)
                    ->orderQueryUsing(fn ($query, $direction) => 
                        $query->orderBy(
                            \App\Models\Ruta::select('sort_order')->whereColumn('rutas.id', 'tarifas.ruta_id'),
                            $direction
                        )->orderBy('ruta_id', $direction)
                    )
                    ->collapsible(),
            ])
            ->defaultGroup(
                Group::make('ruta_id')
                    ->label('Ruta')
                    ->getTitleFromRecordUsing(fn ($record) => $record->ruta->ruta_completa)
                    ->orderQueryUsing(fn ($query, $direction) => 
                        $query->orderBy(
                            \App\Models\Ruta::select('sort_order')->whereColumn('rutas.id', 'tarifas.ruta_id'),
                            $direction
                        )->orderBy('ruta_id', $direction)
                    )
                    ->collapsible()
            )
            ->defaultPaginationPageOption(100)
            ->paginationPageOptions([10, 25, 50, 100, 'all'])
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
