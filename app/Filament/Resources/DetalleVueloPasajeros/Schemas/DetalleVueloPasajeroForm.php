<?php

namespace App\Filament\Resources\DetalleVueloPasajeros\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Placeholder;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class DetalleVueloPasajeroForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([

                // ── Sección: selección del vuelo ────────────────────────────
                Section::make('Vuelo')
                    ->icon('heroicon-o-paper-airplane')
                    ->columns(3)
                    ->schema([
                        Select::make('vuelo_id')
                            ->label('N° Vuelo')
                            ->relationship('vuelo', 'numero_vuelo')
                            ->getOptionLabelFromRecordUsing(fn ($record) => "Vuelo {$record->numero_vuelo}" . ($record->hora_despegue ? " [" . \Carbon\Carbon::parse($record->hora_despegue)->format('H:i') . "]" : "") . " - {$record->fecha_operacion?->format('d/m/Y')}")
                            ->required()
                            ->live()
                            ->afterStateUpdated(fn ($set) => $set('detalles', []))
                            ->placeholder('Seleccione un Vuelo...')
                            ->columnSpan(1),

                        Placeholder::make('fecha_info')
                            ->label('Fecha de Operación')
                            ->content(function ($get) {
                                $v = \App\Models\Vuelo::find($get('vuelo_id'));
                                return $v ? $v->fecha_operacion?->format('d/m/Y') : '—';
                            })
                            ->columnSpan(1),

                        Placeholder::make('ruta_info')
                            ->label('Ruta')
                            ->content(function ($get) {
                                $v = \App\Models\Vuelo::find($get('vuelo_id'));
                                return $v && $v->ruta
                                    ? "{$v->ruta->origen} → {$v->ruta->destino}"
                                    : '—';
                            })
                            ->columnSpan(1),
                    ]),

                // ── Sección: detalle de pasajeros con Repeater ──────────────
                Section::make('Detalle de Pasajeros')
                    ->icon('heroicon-o-users')
                    ->description('Agregue una fila por cada clase tarifaria y tipo de pasajero.')
                    ->schema([
                        Repeater::make('detalles')
                            ->label('')
                            ->schema([
                                Select::make('clase_tarifaria_id')
                                    ->label('Clase')
                                    ->options(function () {
                                        return \App\Models\ClaseTarifaria::with('grupoTarifario')
                                            ->get()
                                            ->mapWithKeys(fn ($c) => [
                                                $c->id => $c->letra . ' — ' . $c->nombre_militar,
                                            ]);
                                    })
                                    ->required()
                                    ->live()
                                    ->afterStateUpdated(fn ($set) => $set('tipo_pasajero_id', null))
                                    ->placeholder('Clase...')
                                    ->columnSpan(2),

                                Select::make('tipo_pasajero_id')
                                    ->label('Tipo Pasajero')
                                    ->options(function ($get) {
                                        $claseId = $get('clase_tarifaria_id');
                                        if (!$claseId) return [];
                                        return \App\Models\TipoPasajero::whereIn(
                                            'id',
                                            \App\Models\Tarifa::where('clase_tarifaria_id', $claseId)
                                                ->pluck('tipo_pasajero_id')
                                                ->unique()
                                        )->get()->mapWithKeys(fn ($t) => [
                                            $t->id => $t->codigo . ' · ' . $t->descripcion,
                                        ]);
                                    })
                                    ->required()
                                    ->live()
                                    ->placeholder('Tipo...')
                                    ->columnSpan(2),

                                Placeholder::make('precio_ref')
                                    ->label('Precio Ref.')
                                    ->content(function ($get) {
                                        // Buscar el precio en tarifas para esta clase+tipo+ruta
                                        $claseId = $get('clase_tarifaria_id');
                                        $tipoId  = $get('tipo_pasajero_id');
                                        
                                        // Recuperar vuelo_id desde el formulario padre
                                        $vueloId = $get('../../vuelo_id');
                                        $tarifa = null;
                                        
                                        if ($claseId && $tipoId && $vueloId) {
                                            $vuelo = \App\Models\Vuelo::find($vueloId);
                                            if ($vuelo && $vuelo->ruta_id) {
                                                $tarifa = \App\Models\Tarifa::where('ruta_id', $vuelo->ruta_id)
                                                    ->where('clase_tarifaria_id', $claseId)
                                                    ->where('tipo_pasajero_id', $tipoId)
                                                    ->first();
                                            }
                                        }
                                        
                                        // Fallback en caso de no tener vuelo_id cargado aún
                                        if (!$tarifa && $claseId && $tipoId) {
                                            $tarifa = \App\Models\Tarifa::where('clase_tarifaria_id', $claseId)
                                                ->where('tipo_pasajero_id', $tipoId)
                                                ->first();
                                        }
                                        
                                        return $tarifa
                                            ? 'Bs. ' . number_format($tarifa->precio_boleto, 2)
                                            : '—';
                                    })
                                    ->columnSpan(1),

                                TextInput::make('cantidad')
                                    ->label('Cantidad')
                                    ->numeric()
                                    ->minValue(0)
                                    ->default(0)
                                    ->required()
                                    ->suffix('pax')
                                    ->columnSpan(1),
                            ])
                            ->columns(6)
                            ->addActionLabel('+ Agregar clase/tipo')
                            ->reorderable(false)
                            ->defaultItems(1)
                            ->itemLabel(function (array $state): ?string {
                                $clase = \App\Models\ClaseTarifaria::find($state['clase_tarifaria_id'] ?? null);
                                $tipo  = \App\Models\TipoPasajero::find($state['tipo_pasajero_id'] ?? null);
                                if (!$clase || !$tipo) return 'Nueva fila';
                                return "Clase {$clase->letra} — {$tipo->codigo}: " . ($state['cantidad'] ?? 0) . ' pax';
                            })
                            ->collapsible(),
                    ]),
            ]);
    }
}
