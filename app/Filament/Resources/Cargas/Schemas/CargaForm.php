<?php

namespace App\Filament\Resources\Cargas\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;

class CargaForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Registro de Carga Facturada')
                    ->description('Ingrese los detalles de carga mensual por ruta.')
                    ->icon('heroicon-o-archive-box')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                Select::make('ruta_id')
                                    ->label('Origen → Destino')
                                    ->options(function () {
                                        return \App\Filament\Resources\Cargas\Pages\ListCargas::getUniqueCargoRutas()
                                            ->mapWithKeys(function ($r) {
                                                $ori = strtoupper((string) $r->origen);
                                                $dst = strtoupper((string) $r->destino);
                                                $oriCity = \App\Filament\Resources\Cargas\Pages\ListCargas::$cityNames[$ori] ?? $ori;
                                                $dstCity = \App\Filament\Resources\Cargas\Pages\ListCargas::$cityNames[$dst] ?? $dst;
                                                return [$r->id => "{$ori} → {$dst} · {$oriCity} → {$dstCity}"];
                                            })
                                            ->toArray();
                                    })
                                    ->searchable()
                                    ->required()
                                    ->unique(
                                        table: 'cargas',
                                        column: 'ruta_id',
                                        ignoreRecord: true,
                                        modifyRuleUsing: fn ($rule, $get) => $rule
                                            ->where('anio', $get('anio'))
                                            ->where('mes', $get('mes'))
                                    )
                                    ->validationMessages([
                                        'unique' => 'Ya existe un registro de carga para esta ruta en el mes y año seleccionados.',
                                    ])
                                    ->columnSpanFull(),

                                Select::make('anio')
                                    ->label('Año')
                                    ->options(array_combine(range(2025, 2035), range(2025, 2035)))
                                    ->default(2026)
                                    ->required(),

                                Select::make('mes')
                                    ->label('Mes')
                                    ->options([
                                        1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
                                        5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
                                        9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre'
                                    ])
                                    ->required(),

                                TextInput::make('peso_kg')
                                    ->label('Peso de la Carga (Kg)')
                                    ->required()
                                    ->numeric()
                                    ->minValue(0)
                                    ->step(0.01)
                                    ->default(0.0)
                                    ->prefix('Kg'),

                                TextInput::make('ingresos_bs')
                                    ->label('Ingresos Generados (Bs.)')
                                    ->required()
                                    ->numeric()
                                    ->minValue(0)
                                    ->step(0.01)
                                    ->default(0.0)
                                    ->prefix('Bs.'),
                            ]),
                    ]),
            ]);
    }
}
