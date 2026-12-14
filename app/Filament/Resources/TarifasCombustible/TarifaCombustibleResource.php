<?php

namespace App\Filament\Resources\TarifasCombustible;

use App\Filament\Resources\TarifasCombustible\Pages\CreateTarifaCombustible;
use App\Filament\Resources\TarifasCombustible\Pages\EditTarifaCombustible;
use App\Filament\Resources\TarifasCombustible\Pages\ListTarifaCombustibles;
use App\Models\TarifaCombustible;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Section;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\TextInputColumn;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Filters\SelectFilter;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Tables\Columns\Summarizers\Average;

class TarifaCombustibleResource extends Resource
{
    protected static ?string $model = TarifaCombustible::class;

    protected static ?string $modelLabel       = 'Tarifa de Combustible';
    protected static ?string $pluralModelLabel = 'Tarifas de Combustible';
    protected static ?string $navigationLabel  = 'Tarifas de Combustible';
    protected static string|\UnitEnum|null $navigationGroup = 'Control de Combustible';
    protected static ?int $navigationSort = 2;
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCurrencyDollar;

    public static function form(Schema $schema): Schema
    {
        $airportOptions = TarifaCombustible::getAirportSelectOptions();

        return $schema
            ->components([
                Select::make('origen')
                    ->label('Aeropuerto Origen')
                    ->options($airportOptions)
                    ->searchable()
                    ->required(),

                Select::make('destino')
                    ->label('Aeropuerto Destino')
                    ->options($airportOptions)
                    ->searchable()
                    ->different('origen')
                    ->required(),

                TextInput::make('precio_por_litro')
                    ->label('Precio por Litro (Bs.)')
                    ->numeric()
                    ->minValue(0.01)
                    ->step(0.01)
                    ->prefix('Bs.')
                    ->required()
                    ->default(10.74)
                    ->helperText('Tarifa regulada referencial: Bs. 10.74'),
            ]);
    }

    public static function table(Table $table): Table
    {
        $airports = TarifaCombustible::getAirportSelectOptions();

        return $table
            ->columns([
                TextColumn::make('ruta_comercial')
                    ->label('Ruta Comercial')
                    ->description(fn (TarifaCombustible $record) => $record->ruta_iata)
                    ->icon('heroicon-m-paper-airplane')
                    ->weight('bold')
                    ->searchable(query: function ($query, $search) {
                        return $query->where('origen', 'like', "%{$search}%")
                            ->orWhere('destino', 'like', "%{$search}%");
                    })
                    ->sortable(query: fn ($query, $direction) => 
                        $query->orderByRaw("IF(origen < destino, CONCAT(origen, '-', destino), CONCAT(destino, '-', origen)) {$direction}")
                    ),

                TextColumn::make('tramo_completo')
                    ->label('Tramo / Sentido')
                    ->badge()
                    ->color(fn (TarifaCombustible $record) => $record->es_nacional ? 'primary' : 'warning')
                    ->description(fn (TarifaCombustible $record) => "{$record->origen_info['city']} → {$record->destino_info['city']}"),

                TextColumn::make('origen')
                    ->label('Origen')
                    ->badge()
                    ->color('info')
                    ->description(fn (TarifaCombustible $record) => $record->origen_info['iata'])
                    ->sortable(),

                TextColumn::make('destino')
                    ->label('Destino')
                    ->badge()
                    ->color('success')
                    ->description(fn (TarifaCombustible $record) => $record->destino_info['iata'])
                    ->sortable(),

                TextInputColumn::make('precio_por_litro')
                    ->label('Precio por Litro (Bs.)')
                    ->rules(['required', 'numeric', 'min:0'])
                    ->type('number')
                    ->step('0.01')
                    ->alignEnd()
                    ->sortable(),

                TextColumn::make('es_nacional')
                    ->label('Ámbito')
                    ->badge()
                    ->formatStateUsing(fn ($state) => $state ? 'Nacional' : 'Internacional')
                    ->color(fn ($state) => $state ? 'success' : 'gray'),
            ])
            ->defaultSort('origen', 'asc')
            ->groups([
                Group::make('ruta_comercial')
                    ->label('Ruta Comercial')
                    ->getTitleFromRecordUsing(fn (TarifaCombustible $record) => "✈️ {$record->ruta_comercial}  ({$record->ruta_iata})")
                    ->orderQueryUsing(fn ($query, $direction) => 
                        $query->orderByRaw("IF(origen < destino, CONCAT(origen, '-', destino), CONCAT(destino, '-', origen)) {$direction}")->orderBy('origen', 'asc')
                    )
                    ->collapsible(),
            ])
            ->defaultGroup(
                Group::make('ruta_comercial')
                    ->label('Ruta Comercial')
                    ->getTitleFromRecordUsing(fn (TarifaCombustible $record) => "✈️ {$record->ruta_comercial}  ({$record->ruta_iata})")
                    ->orderQueryUsing(fn ($query, $direction) => 
                        $query->orderByRaw("IF(origen < destino, CONCAT(origen, '-', destino), CONCAT(destino, '-', origen)) {$direction}")->orderBy('origen', 'asc')
                    )
            )
            ->filters([
                SelectFilter::make('origen')
                    ->label('Aeropuerto Origen')
                    ->options($airports)
                    ->searchable(),

                SelectFilter::make('destino')
                    ->label('Aeropuerto Destino')
                    ->options($airports)
                    ->searchable(),
            ])
            ->recordActions([
                EditAction::make()
                    ->modalWidth('md')
                    ->modalHeading('Editar Tarifa de Combustible'),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTarifaCombustibles::route('/'),
        ];
    }
}
