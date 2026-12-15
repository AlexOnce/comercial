<?php

namespace App\Filament\Resources\Vuelos\RelationManagers;

use Filament\Actions\AssociateAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\DissociateAction;
use Filament\Actions\DissociateBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class DetalleVueloPasajerosRelationManager extends RelationManager
{
    protected static string $relationship = 'detalleVueloPasajeros';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('clase_tarifaria_id')
                    ->required()
                    ->numeric(),
                TextInput::make('tipo_pasajero_id')
                    ->required()
                    ->numeric(),
                TextInput::make('cantidad')
                    ->required()
                    ->numeric()
                    ->default(0),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('cantidad')
            ->columns([
                TextColumn::make('claseTarifaria.letra')
                    ->label('Clase')
                    ->badge()
                    ->sortable(),
                TextColumn::make('tipoPasajero.descripcion')
                    ->label('Tipo de Pasajero')
                    ->sortable(),
                TextColumn::make('tipoPasajero.codigo')
                    ->label('Código')
                    ->sortable(),
                TextColumn::make('cantidad')
                    ->label('Cantidad (PAX)')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('monto_recaudado')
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
                    }),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                CreateAction::make(),
                AssociateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DissociateAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DissociateBulkAction::make(),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
