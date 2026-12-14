<?php

namespace App\Filament\Resources\ClaseTarifarias;

use App\Filament\Resources\ClaseTarifarias\Pages\CreateClaseTarifaria;
use App\Filament\Resources\ClaseTarifarias\Pages\EditClaseTarifaria;
use App\Filament\Resources\ClaseTarifarias\Pages\ListClaseTarifarias;
use App\Filament\Resources\ClaseTarifarias\Schemas\ClaseTarifariaForm;
use App\Filament\Resources\ClaseTarifarias\Tables\ClaseTarifariasTable;
use App\Models\ClaseTarifaria;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class ClaseTarifariaResource extends Resource
{
    protected static ?string $model = ClaseTarifaria::class;

    protected static ?string $modelLabel = 'Clase Tarifaria';
    protected static ?string $pluralModelLabel = 'Clases Tarifarias';
    protected static \UnitEnum|string|null $navigationGroup = 'Configuración Comercial';
    protected static ?int $navigationSort = 3;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return ClaseTarifariaForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ClaseTarifariasTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListClaseTarifarias::route('/'),
        ];
    }
}
