<?php

namespace App\Filament\Resources\Cargas;

use App\Filament\Resources\Cargas\Pages\CreateCarga;
use App\Filament\Resources\Cargas\Pages\EditCarga;
use App\Filament\Resources\Cargas\Pages\ListCargas;
use App\Filament\Resources\Cargas\Schemas\CargaForm;
use App\Filament\Resources\Cargas\Tables\CargasTable;
use App\Models\Carga;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class CargaResource extends Resource
{
    protected static ?string $model = Carga::class;

    protected static ?string $modelLabel = 'Carga';
    protected static ?string $pluralModelLabel = 'Registro de Carga';
    protected static ?string $navigationLabel = 'Registro de Carga';
    protected static \UnitEnum|string|null $navigationGroup = 'Control de Carga';
    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBox;

    public static function form(Schema $schema): Schema
    {
        return CargaForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CargasTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCargas::route('/'),
            'create' => CreateCarga::route('/create'),
            'edit' => EditCarga::route('/{record}/edit'),
        ];
    }
}
