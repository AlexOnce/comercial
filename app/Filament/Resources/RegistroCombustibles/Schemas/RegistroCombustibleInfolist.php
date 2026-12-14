<?php

namespace App\Filament\Resources\RegistroCombustibles\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class RegistroCombustibleInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Vuelo')
                    ->icon('heroicon-o-paper-airplane')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('vuelo.numero_vuelo')
                            ->label('N° Vuelo'),
                        TextEntry::make('vuelo.fecha_operacion')
                            ->label('Fecha')
                            ->date('d/m/Y'),
                        TextEntry::make('vuelo.ruta.origen')
                            ->label('Ruta')
                            ->formatStateUsing(function ($record) {
                                return $record->vuelo?->ruta
                                    ? "{$record->vuelo->ruta->origen} → {$record->vuelo->ruta->destino}"
                                    : '—';
                            }),
                    ]),

                Section::make('Datos de Combustible')
                    ->icon('heroicon-o-fire')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('combustible_origen')
                            ->label('Lugar de Recarga (Origen)'),
                        TextEntry::make('combustible_destino')
                            ->label('Lugar de Recarga (Destino)'),
                        TextEntry::make('cantidad_suministrada_gls')
                            ->label('Litros Suministrados')
                            ->suffix(' lts'),
                        TextEntry::make('precio_por_litro')
                            ->label('Precio / Litro')
                            ->prefix('Bs. '),
                        TextEntry::make('total_combustible')
                            ->label('Total Combustible')
                            ->prefix('Bs. ')
                            ->columnSpan(2),
                    ]),
            ]);
    }
}
