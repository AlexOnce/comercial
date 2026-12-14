<?php

namespace App\Filament\Resources\ContratosCharter\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\DatePicker;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;

class ContratoCharterForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Detalles del Contrato Chárter')
                    ->description('Ingrese la información del contrato e ingresos.')
                    ->icon('heroicon-o-document-text')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                TextInput::make('numero_contrato')
                                    ->label('Número de Contrato')
                                    ->required()
                                    ->unique(ignoreRecord: true)
                                    ->placeholder('Ej: CONTRATO-2026-001'),

                                TextInput::make('cliente')
                                    ->label('Cliente / Empresa')
                                    ->required()
                                    ->placeholder('Ej: Minera San Cristóbal'),

                                TextInput::make('monto_total')
                                    ->label('Monto Total del Contrato (Ingreso)')
                                    ->required()
                                    ->numeric()
                                    ->minValue(0)
                                    ->step(0.01)
                                    ->prefix('Bs.')
                                    ->placeholder('0.00'),

                                DatePicker::make('fecha_contrato')
                                    ->label('Fecha del Contrato')
                                    ->required()
                                    ->default(now()),
                            ]),
                    ]),
            ]);
    }
}
