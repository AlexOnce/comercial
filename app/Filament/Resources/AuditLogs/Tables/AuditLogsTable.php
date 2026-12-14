<?php

namespace App\Filament\Resources\AuditLogs\Tables;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Actions\ViewAction;

class AuditLogsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')
                    ->label('Fecha/Hora')
                    ->dateTime('d/m/Y H:i:s')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('user.name')
                    ->label('Usuario')
                    ->placeholder('Sistema / Seeder')
                    ->searchable(),
                TextColumn::make('action')
                    ->label('Acción')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'create' => 'Creación',
                        'update' => 'Modificación',
                        'delete' => 'Eliminación',
                        default => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'create' => 'success',
                        'update' => 'warning',
                        'delete' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('auditable_type')
                    ->label('Módulo')
                    ->formatStateUsing(fn (string $state): string => class_basename($state))
                    ->searchable(),
                TextColumn::make('auditable_id')
                    ->label('ID Registro')
                    ->searchable(),
                TextColumn::make('ip_address')
                    ->label('Dirección IP')
                    ->searchable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                \Filament\Tables\Filters\SelectFilter::make('action')
                    ->label('Acción')
                    ->options([
                        'create' => 'Creación',
                        'update' => 'Modificación',
                        'delete' => 'Eliminación',
                    ]),
            ])
            ->actions([
                ViewAction::make()->modalWidth('5xl'),
            ]);
    }
}
