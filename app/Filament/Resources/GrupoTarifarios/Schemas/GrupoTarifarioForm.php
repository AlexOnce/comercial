<?php

namespace App\Filament\Resources\GrupoTarifarios\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class GrupoTarifarioForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('nombre')
                    ->label('Nombre del Grupo')
                    ->required(),
                TextInput::make('sort')
                    ->label('Orden de Visualización')
                    ->numeric()
                    ->default(0)
                    ->helperText('Los números más altos aparecerán al final de la matriz.'),
            ]);
    }
}
