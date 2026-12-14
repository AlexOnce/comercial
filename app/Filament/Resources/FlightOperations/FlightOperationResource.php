<?php

namespace App\Filament\Resources\FlightOperations;

use App\Filament\Resources\FlightOperations\Pages\CreateFlightOperation;
use App\Filament\Resources\FlightOperations\Pages\EditFlightOperation;
use App\Filament\Resources\FlightOperations\Pages\ListFlightOperations;
use App\Filament\Resources\FlightOperations\Schemas\FlightOperationForm;
use App\Filament\Resources\FlightOperations\Tables\FlightOperationsTable;
use App\Models\FlightOperation;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class FlightOperationResource extends Resource
{
    protected static ?string $model = FlightOperation::class;

    protected static ?string $modelLabel = 'Operación de Vuelo';

    protected static ?string $pluralModelLabel = 'Operaciones de Vuelo';

    protected static ?string $navigationLabel = 'Operaciones';

    protected static string|\UnitEnum|null $navigationGroup = 'Gestión Comercial';
    protected static bool $shouldRegisterNavigation = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $recordTitleAttribute = 'flight_number';

    public static function form(Schema $schema): Schema
    {
        return FlightOperationForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return FlightOperationsTable::configure($table);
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
            'index' => ListFlightOperations::route('/'),
            'create' => CreateFlightOperation::route('/create'),
            'edit' => EditFlightOperation::route('/{record}/edit'),
        ];
    }
}
