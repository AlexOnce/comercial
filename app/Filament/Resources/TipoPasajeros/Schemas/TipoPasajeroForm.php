<?php

namespace App\Filament\Resources\TipoPasajeros\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class TipoPasajeroForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('codigo')
                    ->required(),
                TextInput::make('descripcion')
                    ->required(),
            ]);
    }
}
