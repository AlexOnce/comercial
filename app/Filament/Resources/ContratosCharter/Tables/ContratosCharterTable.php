<?php

namespace App\Filament\Resources\ContratosCharter\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ContratosCharterTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('numero_contrato')
                    ->label('N° Contrato')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->color('primary')
                    ->copyable()
                    ->copyMessage('Número de contrato copiado'),

                TextColumn::make('cliente')
                    ->label('Cliente / Empresa')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('monto_total')
                    ->label('Monto (Bs.)')
                    ->money('Bs.')
                    ->sortable()
                    ->alignRight(),

                TextColumn::make('fecha_contrato')
                    ->label('Fecha Contrato')
                    ->date('d/m/Y')
                    ->sortable()
                    ->alignCenter(),
            ])
            ->defaultSort('fecha_contrato', 'desc')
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
