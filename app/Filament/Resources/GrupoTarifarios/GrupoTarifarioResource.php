<?php

namespace App\Filament\Resources\GrupoTarifarios;

use App\Filament\Resources\GrupoTarifarios\Pages\CreateGrupoTarifario;
use App\Filament\Resources\GrupoTarifarios\Pages\EditGrupoTarifario;
use App\Filament\Resources\GrupoTarifarios\Pages\ListGrupoTarifarios;
use App\Filament\Resources\GrupoTarifarios\Schemas\GrupoTarifarioForm;
use App\Filament\Resources\GrupoTarifarios\Tables\GrupoTarifariosTable;
use App\Models\GrupoTarifario;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class GrupoTarifarioResource extends Resource
{
    protected static ?string $model = GrupoTarifario::class;

    protected static ?string $modelLabel = 'Grupo Tarifario';
    protected static ?string $pluralModelLabel = 'Grupos Tarifarios';
    protected static \UnitEnum|string|null $navigationGroup = 'Configuración Comercial';
    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return GrupoTarifarioForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return GrupoTarifariosTable::configure($table);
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
            'index' => ListGrupoTarifarios::route('/'),
        ];
    }
}
