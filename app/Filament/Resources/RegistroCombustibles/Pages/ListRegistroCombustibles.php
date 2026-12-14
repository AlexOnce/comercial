<?php

namespace App\Filament\Resources\RegistroCombustibles\Pages;

use App\Filament\Resources\RegistroCombustibles\RegistroCombustibleResource;
use App\Models\RegistroCombustible;
use App\Models\TarifaCombustible;
use App\Models\Vuelo;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\DB;

class ListRegistroCombustibles extends ListRecords
{
    protected static string $resource = RegistroCombustibleResource::class;

    private static function buildPendingRowsForDate(?string $fecha): array
    {
        if (!$fecha) {
            return [];
        }

        $vuelos = Vuelo::with('ruta')
            ->fisicos()
            ->whereDate('fecha_operacion', $fecha)
            ->whereDoesntHave('registroCombustible')
            ->orderBy('hora_despegue', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $rows = [];
        foreach ($vuelos as $v) {
            $origenIcao = TarifaCombustible::iataToIcao($v->ruta?->origen);
            $destinoIcao = TarifaCombustible::iataToIcao($v->ruta?->destino);
            $precio = ($origenIcao && $destinoIcao)
                ? TarifaCombustible::getPrecioParaTramo($origenIcao, $destinoIcao)
                : 10.74;

            $rutaTxt = $v->ruta ? "{$v->ruta->origen} → {$v->ruta->destino}" : 'Sin ruta';
            $horaTxt = $v->hora_despegue ? ' [' . Carbon::parse($v->hora_despegue)->format('H:i') . ']' : '';

            $rows[] = [
                'vuelo_id' => $v->id,
                'vuelo_label' => "Vuelo {$v->numero_vuelo} · {$rutaTxt}{$horaTxt}",
                'combustible_origen' => $origenIcao,
                'combustible_destino' => $destinoIcao,
                'cantidad_suministrada_gls' => null,
                'precio_por_litro' => $precio,
            ];
        }

        return $rows;
    }

    protected function getHeaderActions(): array
    {
        $airportOptions = TarifaCombustible::getAirportSelectOptions();

        return [
            // 1. Carga Rápida Masiva por Fecha
            Action::make('cargaRapidaFecha')
                ->label('Carga Rápida por Fecha')
                ->color('success')
                ->modalHeading('Carga Rápida de Combustible por Fecha')
                ->modalDescription('Seleccione una fecha para ver todos los vuelos pendientes de combustible. Solo escriba los litros de los vuelos que desea registrar (los que deje vacíos se omitirán).')
                ->modalWidth('6xl')
                ->modalSubmitActionLabel('Guardar registros ingresados')
                ->form([
                    DatePicker::make('fecha_carga')
                        ->label('Fecha de Operación')
                        ->required()
                        ->live()
                        ->default(function () {
                            $latestPending = Vuelo::fisicos()
                                ->whereDoesntHave('registroCombustible')
                                ->orderBy('fecha_operacion', 'desc')
                                ->value('fecha_operacion');
                            return $latestPending
                                ? Carbon::parse($latestPending)->format('Y-m-d')
                                : now()->format('Y-m-d');
                        })
                        ->afterStateUpdated(function ($state, $set) {
                            $set('items', self::buildPendingRowsForDate($state));
                        }),

                    Placeholder::make('resumen_pendientes')
                        ->label('Estado del día')
                        ->content(function ($get) {
                            $items = $get('items') ?? [];
                            $count = count($items);
                            if ($count === 0) {
                                return 'Todos los vuelos de esta fecha ya tienen combustible registrado (o no hay vuelos cargados).';
                            }
                            $filled = collect($items)->filter(fn ($i) => floatval($i['cantidad_suministrada_gls'] ?? 0) > 0);
                            $totalLts = $filled->sum(fn ($i) => floatval($i['cantidad_suministrada_gls'] ?? 0));
                            $totalBs = $filled->sum(fn ($i) => round(floatval($i['cantidad_suministrada_gls'] ?? 0) * floatval($i['precio_por_litro'] ?? 10.74), 2));
                            return "{$count} vuelos pendientes en esta fecha · Por guardar ahora: {$filled->count()} (" . number_format($totalLts, 2) . ' lts · Bs. ' . number_format($totalBs, 2) . ')';
                        }),

                    Repeater::make('items')
                        ->label('Vuelos pendientes de combustible')
                        ->default(function () {
                            $latestPending = Vuelo::fisicos()
                                ->whereDoesntHave('registroCombustible')
                                ->orderBy('fecha_operacion', 'desc')
                                ->value('fecha_operacion');
                            $fecha = $latestPending
                                ? Carbon::parse($latestPending)->format('Y-m-d')
                                : now()->format('Y-m-d');
                            return self::buildPendingRowsForDate($fecha);
                        })
                        ->addable(false)
                        ->reorderable(false)
                        ->deletable(true)
                        ->columns(12)
                        ->schema([
                            Hidden::make('vuelo_id'),

                            TextInput::make('vuelo_label')
                                ->label('Vuelo y Ruta')
                                ->disabled()
                                ->dehydrated(false)
                                ->columnSpan(4),

                            Select::make('combustible_origen')
                                ->label('Origen (ICAO)')
                                ->options($airportOptions)
                                ->searchable()
                                ->placeholder('Origen...')
                                ->columnSpan(2),

                            Select::make('combustible_destino')
                                ->label('Destino (ICAO)')
                                ->options($airportOptions)
                                ->searchable()
                                ->placeholder('Destino...')
                                ->columnSpan(2),

                            TextInput::make('cantidad_suministrada_gls')
                                ->label('Litros')
                                ->numeric()
                                ->minValue(0.01)
                                ->step(0.01)
                                ->suffix('lts')
                                ->placeholder('Omitir')
                                ->live(onBlur: true)
                                ->columnSpan(2),

                            TextInput::make('precio_por_litro')
                                ->label('Bs./Lt')
                                ->numeric()
                                ->minValue(0.01)
                                ->step(0.01)
                                ->default(10.74)
                                ->prefix('Bs.')
                                ->columnSpan(2),
                        ]),
                ])
                ->action(function (array $data) {
                    $items = $data['items'] ?? [];
                    $saved = 0;
                    $totalLts = 0;
                    $totalBs = 0;
                    $skippedMissingAirports = 0;

                    DB::transaction(function () use ($items, &$saved, &$totalLts, &$totalBs, &$skippedMissingAirports) {
                        foreach ($items as $item) {
                            $litros = floatval($item['cantidad_suministrada_gls'] ?? 0);
                            $vueloId = (int) ($item['vuelo_id'] ?? 0);
                            if ($litros <= 0 || $vueloId <= 0) {
                                continue;
                            }

                            if (RegistroCombustible::where('vuelo_id', $vueloId)->exists()) {
                                continue;
                            }

                            $ori = $item['combustible_origen'] ?? null;
                            $dst = $item['combustible_destino'] ?? null;
                            if (!$ori || !$dst) {
                                $skippedMissingAirports++;
                                continue;
                            }

                            $precio = floatval($item['precio_por_litro'] ?? 10.74);
                            if ($precio <= 0) {
                                $precio = 10.74;
                            }

                            $reg = RegistroCombustible::create([
                                'vuelo_id' => $vueloId,
                                'combustible_origen' => $ori,
                                'combustible_destino' => $dst,
                                'cantidad_suministrada_gls' => round($litros, 2),
                                'precio_por_litro' => round($precio, 2),
                            ]);

                            $saved++;
                            $totalLts += floatval($reg->cantidad_suministrada_gls);
                            $totalBs += floatval($reg->total_combustible);
                        }
                    });

                    if ($saved === 0) {
                        Notification::make()
                            ->title('Sin registros guardados')
                            ->body($skippedMissingAirports > 0
                                ? "Se omitieron {$skippedMissingAirports} filas porque faltaba seleccionar Origen o Destino ICAO."
                                : 'No se ingresaron litros mayores a 0 en ningún vuelo.')
                            ->warning()
                            ->send();
                        return;
                    }

                    $extra = $skippedMissingAirports > 0
                        ? " ({$skippedMissingAirports} omitidos por faltar Origen/Destino ICAO)"
                        : '';

                    Notification::make()
                        ->title("Carga rápida completada: {$saved} registros")
                        ->body('Total registrado: ' . number_format($totalLts, 2) . ' lts · Bs. ' . number_format($totalBs, 2) . $extra)
                        ->success()
                        ->send();
                }),

            // 2. Crear registro individual
            CreateAction::make()
                ->label('Crear registro individual')
                ->modalWidth('3xl')
                ->createAnother(true)
                ->mutateFormDataUsing(function (array $data): array {
                    $litros = floatval($data['cantidad_suministrada_gls'] ?? 0);
                    $precio = floatval($data['precio_por_litro'] ?? 10.74);
                    $data['total_combustible'] = round($litros * $precio, 2);
                    return $data;
                }),
        ];
    }
}
