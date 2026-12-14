<?php

namespace App\Filament\Resources\DetalleVueloPasajeros;

use App\Filament\Resources\DetalleVueloPasajeros\Pages\ListDetalleVueloPasajeros;
use App\Filament\Resources\DetalleVueloPasajeros\Schemas\DetalleVueloPasajeroForm;
use App\Filament\Resources\DetalleVueloPasajeros\Schemas\DetalleVueloPasajeroInfolist;
use App\Filament\Resources\DetalleVueloPasajeros\Tables\DetalleVueloPasajerosTable;
use App\Models\DetalleVueloPasajero;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class DetalleVueloPasajeroResource extends Resource
{
    protected static ?string $model = DetalleVueloPasajero::class;

    protected static ?string $modelLabel        = 'Registro de Pasajeros';
    protected static ?string $pluralModelLabel  = 'Registro de Pasajeros';
    protected static ?string $navigationLabel   = 'Registro de Pasajeros';
    protected static \UnitEnum|string|null $navigationGroup = 'Control de Pasajeros';
    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static bool $shouldRegisterNavigation = false;

    public static function form(Schema $schema): Schema
    {
        return DetalleVueloPasajeroForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return DetalleVueloPasajeroInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DetalleVueloPasajerosTable::configure($table);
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
            'index' => ListDetalleVueloPasajeros::route('/'),
        ];
    }
}
