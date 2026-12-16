<?php

namespace App\Filament\Resources\Vuelos\Tables;

use App\Filament\Pages\RegistroPasajeros;
use App\Models\Ruta;
use App\Models\Vuelo;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class VuelosTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('fecha_operacion')
                    ->label('Fecha')
                    ->date('d/m/Y')
                    ->sortable()
                    ->alignCenter(),

                TextColumn::make('hora_despegue')
                    ->label('Hora')
                    ->time('H:i')
                    ->placeholder('—')
                    ->sortable()
                    ->alignCenter(),

                TextColumn::make('numero_vuelo')
                    ->label('N° Vuelo')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->color('primary')
                    ->copyable()
                    ->copyMessage('Número de vuelo copiado'),

                TextColumn::make('tipo_vuelo')
                    ->label('Tipo')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'comercial' => 'info',
                        'charter' => 'warning',
                        'especial' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'comercial' => 'Comercial',
                        'charter' => 'Chárter',
                        'especial' => 'Especial',
                        default => $state,
                    })
                    ->sortable()
                    ->alignCenter(),

                TextColumn::make('ruta.origen')
                    ->label('Tramo')
                    ->getStateUsing(function (Vuelo $record): string {
                        if (!$record->ruta) {
                            return '—';
                        }
                        $base = "{$record->ruta->origen} → {$record->ruta->destino}";
                        if ($record->es_conexion_virtual) {
                            return "{$base} (Virtual)";
                        }
                        return $record->ruta->es_directa ? $base : "{$base} (vía {$record->ruta->via})";
                    })
                    ->badge()
                    ->color(fn (Vuelo $record) => $record->es_conexion_virtual ? 'warning' : 'gray')
                    ->searchable(query: fn (Builder $query, string $search) => $query->whereHas('ruta', fn ($q) => $q->where('origen', 'like', "%{$search}%")->orWhere('destino', 'like', "%{$search}%")))
                    ->sortable(),

                TextColumn::make('ocupacion_resumen')
                    ->label('PAX / Ocupación')
                    ->getStateUsing(function (Vuelo $record): string {
                        if ($record->es_conexion_virtual) {
                            return ((int) $record->total_pax) . ' PAX';
                        }
                        if ($record->tipo_vuelo !== 'comercial') {
                            return ((int) $record->total_pax) . ' PAX';
                        }
                        $asientos = $record->asientos_ocupados;
                        if ($asientos <= 0 && (int) $record->total_pax <= 0) {
                            return 'Sin cargar';
                        }
                        $pct = round(($asientos / 70) * 100, 1);
                        return "{$asientos}/70 ({$pct}%)";
                    })
                    ->description(function (Vuelo $record): ?string {
                        if ($record->tipo_vuelo !== 'comercial' || $record->es_conexion_virtual) {
                            return null;
                        }
                        $parts = [];
                        $prop = (int) ($record->total_pax ?? 0);
                        $tr = (int) ($record->pax_transito ?? 0);
                        $inf = (int) ($record->pax_infantes ?? 0);
                        if ($prop > 0) {
                            $parts[] = "{$prop} prop.";
                        }
                        if ($tr > 0) {
                            $parts[] = "+{$tr} tráns.";
                        }
                        if ($inf > 0) {
                            $parts[] = "{$inf} INF";
                        }
                        return empty($parts) ? null : implode(' · ', $parts);
                    })
                    ->badge()
                    ->color(function (Vuelo $record): string {
                        if ($record->es_conexion_virtual || $record->tipo_vuelo !== 'comercial') {
                            return 'gray';
                        }
                        $asientos = $record->asientos_ocupados;
                        if ($asientos <= 0 && (int) $record->total_pax <= 0) {
                            return 'gray';
                        }
                        $pct = ($asientos / 70) * 100;
                        if ($pct >= 80) {
                            return 'success';
                        }
                        if ($pct >= 50) {
                            return 'info';
                        }
                        return 'warning';
                    })
                    ->alignCenter(),

                TextColumn::make('ingreso_total')
                    ->label('Ingresos')
                    ->formatStateUsing(fn ($state) => floatval($state) > 0 ? 'Bs. ' . number_format(floatval($state), 2) : '—')
                    ->sortable()
                    ->alignRight(),

                TextColumn::make('costo_combustible')
                    ->label('Combustible')
                    ->getStateUsing(function (Vuelo $record): string {
                        if ($record->es_conexion_virtual) {
                            return '—';
                        }
                        $costo = floatval($record->costo_combustible ?? 0);
                        if ($costo <= 0) {
                            return 'Pendiente';
                        }
                        return 'Bs. ' . number_format($costo, 2);
                    })
                    ->description(function (Vuelo $record): ?string {
                        $lts = floatval($record->cantidad_suministrada_gls ?? 0);
                        if ($lts <= 0) {
                            return null;
                        }
                        $cnt = (int) ($record->registros_combustible_count ?? 0);
                        $txt = number_format($lts, 0) . ' Lts';
                        return $cnt > 1 ? "{$txt} ({$cnt} fact.)" : $txt;
                    })
                    ->badge()
                    ->color(function (Vuelo $record): string {
                        if ($record->es_conexion_virtual) {
                            return 'gray';
                        }
                        return floatval($record->costo_combustible ?? 0) > 0 ? 'success' : 'warning';
                    })
                    ->sortable()
                    ->alignCenter(),
            ])
            ->defaultSort('fecha_operacion', 'desc')
            ->filters([
                Filter::make('rango_fechas')
                    ->label('Rango de Fechas')
                    ->form([
                        DatePicker::make('desde')->label('Desde'),
                        DatePicker::make('hasta')->label('Hasta'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['desde'] ?? null, fn (Builder $q, $d) => $q->whereDate('fecha_operacion', '>=', $d))
                            ->when($data['hasta'] ?? null, fn (Builder $q, $h) => $q->whereDate('fecha_operacion', '<=', $h));
                    }),

                SelectFilter::make('tipo_vuelo')
                    ->label('Tipo de Vuelo')
                    ->options([
                        'comercial' => 'Comercial',
                        'charter' => 'Chárter',
                        'especial' => 'Especial',
                    ]),

                SelectFilter::make('ruta_id')
                    ->label('Tramo Directo')
                    ->options(fn () => Ruta::whereRaw("UPPER(TRIM(COALESCE(via, ''))) = 'DIRECTO'")
                        ->orderBy('origen')
                        ->orderBy('destino')
                        ->get()
                        ->mapWithKeys(fn (Ruta $r) => [$r->id => "{$r->origen} → {$r->destino}"])
                        ->all()),

                SelectFilter::make('estado_carga')
                    ->label('Estado de Carga')
                    ->options([
                        'sin_pax' => 'Sin pasajeros cargados',
                        'con_pax' => 'Con pasajeros cargados',
                        'sin_combustible' => 'Sin combustible cargado',
                        'con_combustible' => 'Con combustible cargado',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return match ($data['value'] ?? null) {
                            'sin_pax' => $query->where('total_pax', '<=', 0),
                            'con_pax' => $query->where('total_pax', '>', 0),
                            'sin_combustible' => $query->where(fn ($q) => $q->whereNull('costo_combustible')->orWhere('costo_combustible', '<=', 0)),
                            'con_combustible' => $query->where('costo_combustible', '>', 0),
                            default => $query,
                        };
                    }),

                TernaryFilter::make('es_conexion_virtual')
                    ->label('Conexiones Virtuales Históricas')
                    ->placeholder('Todos (físicos + virtuales)')
                    ->trueLabel('Solo conexiones virtuales')
                    ->falseLabel('Solo vuelos físicos')
                    ->default(false),
            ])
            ->recordActions([
                Action::make('ir_pasajeros')
                    ->label('Pasajeros')
                    ->color('info')
                    ->visible(fn (Vuelo $record) => $record->tipo_vuelo === 'comercial' && !$record->es_conexion_virtual)
                    ->url(fn (Vuelo $record) => RegistroPasajeros::getUrl()),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
