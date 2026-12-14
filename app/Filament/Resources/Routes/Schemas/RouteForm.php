<?php

namespace App\Filament\Resources\Routes\Schemas;

use Filament\Schemas\Schema;

class RouteForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                \Filament\Forms\Components\TextInput::make('origin')->label('Origen')->required(),
                \Filament\Forms\Components\TextInput::make('destination')->label('Destino')->required(),
            ]);
    }
}
