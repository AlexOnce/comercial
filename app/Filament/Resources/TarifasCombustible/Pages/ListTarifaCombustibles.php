<?php

namespace App\Filament\Resources\TarifasCombustible\Pages;

use App\Filament\Resources\TarifasCombustible\TarifaCombustibleResource;
use App\Models\TarifaCombustible;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListTarifaCombustibles extends ListRecords
{
    protected static string $resource = TarifaCombustibleResource::class;

    protected string $view = 'filament.pages.tarifas-combustible-page';

    public string $searchRuta = '';

    public function updatePrecioLitro(int $tarifaId, $precio): void
    {
        $tarifa = TarifaCombustible::find($tarifaId);
        if ($tarifa && is_numeric($precio) && floatval($precio) >= 0) {
            $val = round(floatval($precio), 2);
            $tarifa->update(['precio_por_litro' => $val]);

            Notification::make()
                ->title('Precio Actualizado')
                ->body("El tramo {$tarifa->origen} → {$tarifa->destino} se actualizó a Bs. " . number_format($val, 2))
                ->success()
                ->send();
        }
    }

    public function igualarPrecios(int $tarifaId): void
    {
        $tarifa = TarifaCombustible::find($tarifaId);
        if (!$tarifa) return;

        $retorno = TarifaCombustible::where('origen', $tarifa->destino)
            ->where('destino', $tarifa->origen)
            ->first();

        if ($retorno) {
            $retorno->update(['precio_por_litro' => $tarifa->precio_por_litro]);
        } else {
            TarifaCombustible::create([
                'origen' => $tarifa->destino,
                'destino' => $tarifa->origen,
                'precio_por_litro' => $tarifa->precio_por_litro,
            ]);
        }

        Notification::make()
            ->title('Ruta Sincronizada')
            ->body("Se igualó la tarifa de retorno ({$tarifa->destino} → {$tarifa->origen}) a Bs. " . number_format($tarifa->precio_por_litro, 2))
            ->success()
            ->send();
    }

    public function crearTramoRetorno(string $origen, string $destino, $precio = 10.74): void
    {
        TarifaCombustible::firstOrCreate(
            ['origen' => $origen, 'destino' => $destino],
            ['precio_por_litro' => floatval($precio)]
        );

        Notification::make()
            ->title('Tramo Registrado')
            ->body("Se creó el tramo {$origen} → {$destino} con tarifa Bs. " . number_format(floatval($precio), 2))
            ->success()
            ->send();
    }

    public function getRutasComercialesData(): array
    {
        $all = TarifaCombustible::orderBy('origen')->get();
        $grouped = [];

        foreach ($all as $t) {
            $key = $t->ruta_comercial;
            if (!isset($grouped[$key])) {
                $grouped[$key] = [
                    'ruta' => $key,
                    'iata' => $t->ruta_iata,
                    'es_nacional' => $t->es_nacional,
                    'origen_city' => $t->origen_info['city'],
                    'destino_city' => $t->destino_info['city'],
                    'origen_icao' => $t->origen,
                    'destino_icao' => $t->destino,
                    'ida' => null,
                    'vuelta' => null,
                ];
            }

            if (!$grouped[$key]['ida']) {
                $grouped[$key]['ida'] = $t;
            } elseif (!$grouped[$key]['vuelta'] && $t->origen === $grouped[$key]['ida']->destino && $t->destino === $grouped[$key]['ida']->origen) {
                $grouped[$key]['vuelta'] = $t;
            } elseif (!$grouped[$key]['ida'] && $t->origen === $grouped[$key]['vuelta']->destino && $t->destino === $grouped[$key]['vuelta']->origen) {
                $grouped[$key]['ida'] = $t;
            } else {
                $grouped[$key]['vuelta'] = $t;
            }
        }

        if ($this->searchRuta) {
            $s = mb_strtolower(trim($this->searchRuta));
            $grouped = array_filter($grouped, function ($item) use ($s) {
                return str_contains(mb_strtolower($item['ruta']), $s)
                    || str_contains(mb_strtolower($item['iata']), $s);
            });
        }

        return array_values($grouped);
    }

    public function getStats(): array
    {
        $all = TarifaCombustible::all();
        $rutas = $this->getRutasComercialesData();

        return [
            'rutas_count' => count($rutas),
            'tramos_count' => $all->count(),
        ];
    }

    protected function getHeaderActions(): array
    {
        $airportOptions = TarifaCombustible::getAirportSelectOptions();

        return [
            CreateAction::make()
                ->label('+ Nuevo Tramo')
                ->modalHeading('Registrar Nuevo Tramo de Tarifa')
                ->modalSubmitActionLabel('Guardar Tramo')
                ->modalWidth('md')
                ->modal(true)
                ->url(null)
                ->createAnother(false)
                ->successNotificationTitle('Tramo registrado exitosamente')
                ->form([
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
                        ->default(10.74),
                ]),
        ];
    }
}
