<?php

namespace App\Filament\Resources\ContratosCharter;

use App\Filament\Resources\ContratosCharter\Pages\CreateContratoCharter;
use App\Filament\Resources\ContratosCharter\Pages\EditContratoCharter;
use App\Filament\Resources\ContratosCharter\Pages\ListContratosCharter;
use App\Filament\Resources\ContratosCharter\Schemas\ContratoCharterForm;
use App\Filament\Resources\ContratosCharter\Tables\ContratosCharterTable;
use App\Models\ContratoCharter;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class ContratoCharterResource extends Resource
{
    protected static ?string $model = ContratoCharter::class;

    protected static ?string $modelLabel = 'Contrato Chárter';
    protected static ?string $pluralModelLabel = 'Contratos Chárter';
    protected static ?string $navigationLabel = 'Contratos Chárter';
    protected static \UnitEnum|string|null $navigationGroup = 'Control de Chárter';
    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    public static function form(Schema $schema): Schema
    {
        return ContratoCharterForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ContratosCharterTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListContratosCharter::route('/'),
            'create' => CreateContratoCharter::route('/create'),
            'edit' => EditContratoCharter::route('/{record}/edit'),
        ];
    }
}
