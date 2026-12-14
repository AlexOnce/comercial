<?php

namespace App\Filament\Resources\DetalleVueloPasajeros\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class DetalleVueloPasajeroInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('vuelo_id')
                    ->numeric(),
                TextEntry::make('clase_tarifaria_id')
                    ->numeric(),
                TextEntry::make('tipo_pasajero_id')
                    ->numeric(),
                TextEntry::make('cantidad')
                    ->numeric(),
                TextEntry::make('created_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('updated_at')
                    ->dateTime()
                    ->placeholder('-'),
            ]);
    }
}
