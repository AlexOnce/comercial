<?php

namespace App\Filament\Resources\ClaseTarifarias\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\CheckboxList;
use Filament\Schemas\Schema;

class ClaseTarifariaForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('grupo_tarifario_id')
                    ->label('Grupo Tarifario')
                    ->relationship('grupoTarifario', 'nombre')
                    ->required(),
                TextInput::make('letra')
                    ->label('Código de Clase')
                    ->required(),
                TextInput::make('nombre_militar')
                    ->label('Nombre Descriptivo')
                    ->required(),
                CheckboxList::make('tiposPasajeros')
                    ->label('Tipos de Pasajeros Habilitados')
                    ->relationship('tiposPasajeros', 'descripcion')
                    ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->codigo} ({$record->descripcion})")
                    ->columns(['default' => 2, 'sm' => 3])
                    ->bulkToggleable()
                    ->required()
                    ->columnSpanFull(),
            ]);
    }
}

