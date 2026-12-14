<?php

namespace App\Filament\Resources\FareClasses\Schemas;

use Filament\Schemas\Schema;

class FareClassForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                \Filament\Forms\Components\TextInput::make('name')->label('Nombre')->required(),
                \Filament\Forms\Components\TextInput::make('code')->label('Código')->required(),
            ]);
    }
}
