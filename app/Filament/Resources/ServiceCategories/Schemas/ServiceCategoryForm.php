<?php

namespace App\Filament\Resources\ServiceCategories\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ServiceCategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Categoría de Servicio')
                    ->description('Defina las categorías generales para clasificar las tasas y servicios especiales brindados a los vuelos (ej. Catering, Rampa, Combustible).')
                    ->icon('heroicon-o-tag')
                    ->schema([
                        TextInput::make('name')
                            ->label('Nombre de la Categoría')
                            ->required()
                            ->maxLength(100)
                            ->unique(ignoreRecord: true)
                            ->placeholder('Ej: Servicios de Rampa')
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
