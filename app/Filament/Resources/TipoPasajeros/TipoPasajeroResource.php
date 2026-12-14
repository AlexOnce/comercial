<?php

namespace App\Filament\Resources\TipoPasajeros;

use App\Filament\Resources\TipoPasajeros\Pages\CreateTipoPasajero;
use App\Filament\Resources\TipoPasajeros\Pages\EditTipoPasajero;
use App\Filament\Resources\TipoPasajeros\Pages\ListTipoPasajeros;
use App\Filament\Resources\TipoPasajeros\Schemas\TipoPasajeroForm;
use App\Filament\Resources\TipoPasajeros\Tables\TipoPasajerosTable;
use App\Models\TipoPasajero;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class TipoPasajeroResource extends Resource
{
    protected static ?string $model = TipoPasajero::class;

    protected static ?string $modelLabel = 'Tipo de Pasajero';
    protected static ?string $pluralModelLabel = 'Tipos de Pasajero';
    protected static \UnitEnum|string|null $navigationGroup = 'Configuración Comercial';
    protected static ?int $navigationSort = 4;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return TipoPasajeroForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TipoPasajerosTable::configure($table);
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
            'index' => ListTipoPasajeros::route('/'),
        ];
    }
}
