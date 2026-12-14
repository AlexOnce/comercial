<?php

namespace App\Filament\Resources\RegistroCombustibles;

use App\Filament\Resources\RegistroCombustibles\Pages\CreateRegistroCombustible;
use App\Filament\Resources\RegistroCombustibles\Pages\EditRegistroCombustible;
use App\Filament\Resources\RegistroCombustibles\Pages\ListRegistroCombustibles;
use App\Filament\Resources\RegistroCombustibles\Pages\ViewRegistroCombustible;
use App\Filament\Resources\RegistroCombustibles\Schemas\RegistroCombustibleForm;
use App\Filament\Resources\RegistroCombustibles\Schemas\RegistroCombustibleInfolist;
use App\Filament\Resources\RegistroCombustibles\Tables\RegistroCombustiblesTable;
use App\Models\RegistroCombustible;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class RegistroCombustibleResource extends Resource
{
    protected static ?string $model = RegistroCombustible::class;

    protected static ?string $modelLabel       = 'Registro de Combustible';
    protected static ?string $pluralModelLabel = 'Registro de Combustible';
    protected static ?string $navigationLabel  = 'Registro de Combustible';
    protected static \UnitEnum|string|null $navigationGroup = 'Control de Combustible';
    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFire;

    public static function form(Schema $schema): Schema
    {
        return RegistroCombustibleForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return RegistroCombustibleInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return RegistroCombustiblesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRegistroCombustibles::route('/'),
        ];
    }
}
