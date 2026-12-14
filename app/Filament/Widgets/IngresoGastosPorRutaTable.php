<?php

namespace App\Filament\Widgets;

use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use App\Models\Ruta;
use App\Models\Vuelo;
use Illuminate\Database\Eloquent\Builder;

class IngresoGastosPorRutaTable extends BaseWidget
{
    protected static ?int $sort = 2;

    protected int | string | array $columnSpan = 'full';

    protected static ?string $heading = 'Resumen de Ingresos y Gastos por Ruta';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Ruta::query()->orderBy('sort_order')
            )
            ->columns([
                Tables\Columns\TextColumn::make('ruta_completa')
                    ->label('Ruta')
                    ->searchable(false)
                    ->sortable(false)
                    ->weight('bold')
                    ->icon('heroicon-o-map-pin'),

                Tables\Columns\TextColumn::make('total_vuelos')
                    ->label('Vuelos')
                    ->getStateUsing(function (Ruta $record): int {
                        return Vuelo::where('ruta_id', $record->id)->whereIn('tipo_vuelo', ['comercial', 'especial'])->count();
                    })
                    ->alignCenter()
                    ->badge()
                    ->color('gray'),

                Tables\Columns\TextColumn::make('total_pax')
                    ->label('PAX')
                    ->getStateUsing(function (Ruta $record): int {
                        return (int) Vuelo::where('ruta_id', $record->id)->whereIn('tipo_vuelo', ['comercial', 'especial'])->sum('total_pax');
                    })
                    ->alignCenter()
                    ->badge()
                    ->color('info'),

                Tables\Columns\TextColumn::make('peso_carga')
                    ->label('Carga (Kg)')
                    ->getStateUsing(function (Ruta $record): string {
                        $total = \App\Models\Carga::where('ruta_id', $record->id)->sum('peso_kg');
                        return number_format(floatval($total), 2, ',', '.');
                    })
                    ->alignEnd()
                    ->color('info')
                    ->icon('heroicon-o-scale'),

                Tables\Columns\TextColumn::make('ingresos')
                    ->label('Ingresos Pasajes (Bs.)')
                    ->getStateUsing(function (Ruta $record): string {
                        $total = Vuelo::where('ruta_id', $record->id)->whereIn('tipo_vuelo', ['comercial', 'especial'])->sum('ingreso_total');
                        return number_format(floatval($total), 2, ',', '.');
                    })
                    ->alignEnd()
                    ->color('success')
                    ->icon('heroicon-o-banknotes'),

                Tables\Columns\TextColumn::make('ingresos_carga')
                    ->label('Ingresos Carga (Bs.)')
                    ->getStateUsing(function (Ruta $record): string {
                        $total = \App\Models\Carga::where('ruta_id', $record->id)->sum('ingresos_bs');
                        return number_format(floatval($total), 2, ',', '.');
                    })
                    ->alignEnd()
                    ->color('success')
                    ->icon('heroicon-o-banknotes'),

                Tables\Columns\TextColumn::make('ingresos_totales')
                    ->label('Ingresos Totales (Bs.)')
                    ->getStateUsing(function (Ruta $record): string {
                        $paxTotal = Vuelo::where('ruta_id', $record->id)->whereIn('tipo_vuelo', ['comercial', 'especial'])->sum('ingreso_total');
                        $cargaTotal = \App\Models\Carga::where('ruta_id', $record->id)->sum('ingresos_bs');
                        return number_format(floatval($paxTotal + $cargaTotal), 2, ',', '.');
                    })
                    ->alignEnd()
                    ->color('success')
                    ->weight('bold')
                    ->icon('heroicon-o-arrow-trending-up'),

                Tables\Columns\TextColumn::make('gasto_combustible')
                    ->label('Combustible (Bs.)')
                    ->getStateUsing(function (Ruta $record): string {
                        $total = Vuelo::where('ruta_id', $record->id)->whereIn('tipo_vuelo', ['comercial', 'especial'])->sum('costo_combustible');
                        return number_format(floatval($total), 2, ',', '.');
                    })
                    ->alignEnd()
                    ->color('danger')
                    ->icon('heroicon-o-fire'),

                Tables\Columns\TextColumn::make('total_gastos')
                    ->label('Total Gastos (Bs.)')
                    ->getStateUsing(function (Ruta $record): string {
                        $combustible = floatval(Vuelo::where('ruta_id', $record->id)->whereIn('tipo_vuelo', ['comercial', 'especial'])->sum('costo_combustible'));
                        return number_format($combustible, 2, ',', '.');
                    })
                    ->alignEnd()
                    ->weight('bold')
                    ->color('danger')
                    ->icon('heroicon-o-arrow-trending-down'),

                Tables\Columns\TextColumn::make('rentabilidad')
                    ->label('Rentabilidad (Bs.)')
                    ->getStateUsing(function (Ruta $record): string {
                        $ingresosPax = floatval(Vuelo::where('ruta_id', $record->id)->whereIn('tipo_vuelo', ['comercial', 'especial'])->sum('ingreso_total'));
                        $ingresosCarga = floatval(\App\Models\Carga::where('ruta_id', $record->id)->sum('ingresos_bs'));
                        $combustible = floatval(Vuelo::where('ruta_id', $record->id)->whereIn('tipo_vuelo', ['comercial', 'especial'])->sum('costo_combustible'));
                        $rentabilidad = ($ingresosPax + $ingresosCarga) - $combustible;
                        return ($rentabilidad >= 0 ? '+' : '') . number_format($rentabilidad, 2, ',', '.');
                    })
                    ->alignEnd()
                    ->weight('bold')
                    ->color(function (Ruta $record): string {
                        $ingresosPax = floatval(Vuelo::where('ruta_id', $record->id)->whereIn('tipo_vuelo', ['comercial', 'especial'])->sum('ingreso_total'));
                        $ingresosCarga = floatval(\App\Models\Carga::where('ruta_id', $record->id)->sum('ingresos_bs'));
                        $combustible = floatval(Vuelo::where('ruta_id', $record->id)->whereIn('tipo_vuelo', ['comercial', 'especial'])->sum('costo_combustible'));
                        return (($ingresosPax + $ingresosCarga) - $combustible) >= 0 ? 'success' : 'danger';
                    })
                    ->icon(function (Ruta $record): string {
                        $ingresosPax = floatval(Vuelo::where('ruta_id', $record->id)->whereIn('tipo_vuelo', ['comercial', 'especial'])->sum('ingreso_total'));
                        $ingresosCarga = floatval(\App\Models\Carga::where('ruta_id', $record->id)->sum('ingresos_bs'));
                        $combustible = floatval(Vuelo::where('ruta_id', $record->id)->whereIn('tipo_vuelo', ['comercial', 'especial'])->sum('costo_combustible'));
                        return (($ingresosPax + $ingresosCarga) - $combustible) >= 0 ? 'heroicon-o-arrow-trending-up' : 'heroicon-o-arrow-trending-down';
                    }),
            ])
            ->paginated(false);
    }
}
