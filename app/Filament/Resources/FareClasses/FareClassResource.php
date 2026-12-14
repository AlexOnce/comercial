<?php

namespace App\Filament\Resources\FareClasses;

use App\Filament\Resources\FareClasses\Pages\CreateFareClass;
use App\Filament\Resources\FareClasses\Pages\EditFareClass;
use App\Filament\Resources\FareClasses\Pages\ListFareClasses;
use App\Filament\Resources\FareClasses\Schemas\FareClassForm;
use App\Filament\Resources\FareClasses\Tables\FareClassesTable;
use App\Models\FareClass;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class FareClassResource extends Resource
{
    protected static ?string $model = FareClass::class;

    protected static ?string $modelLabel = 'Clase Tarifaria';
    protected static ?string $pluralModelLabel = 'Clases Tarifarias (Antiguo)';
    protected static \UnitEnum|string|null $navigationGroup = 'Configuración Comercial';
    protected static bool $shouldRegisterNavigation = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return FareClassForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return FareClassesTable::configure($table);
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
            'index' => ListFareClasses::route('/'),
            'create' => CreateFareClass::route('/create'),
            'edit' => EditFareClass::route('/{record}/edit'),
        ];
    }
}
