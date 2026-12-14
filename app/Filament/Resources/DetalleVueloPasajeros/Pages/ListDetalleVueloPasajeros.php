<?php

namespace App\Filament\Resources\DetalleVueloPasajeros\Pages;

use App\Filament\Resources\DetalleVueloPasajeros\DetalleVueloPasajeroResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListDetalleVueloPasajeros extends ListRecords
{
    protected static string $resource = DetalleVueloPasajeroResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->action(function (array $data, \Filament\Actions\CreateAction $action) {
                    $vueloId = $data['vuelo_id'];
                    $detalles = $data['detalles'] ?? [];

                    $existingTotal = \App\Models\DetalleVueloPasajero::where('vuelo_id', $vueloId)->sum('cantidad');
                    $newTotal = collect($detalles)->sum('cantidad');

                    if (($existingTotal + $newTotal) > 70) {
                        \Filament\Notifications\Notification::make()
                            ->title('Límite excedido')
                            ->body("El vuelo tiene {$existingTotal} pasajeros registrados. El máximo es 70 (intentaste agregar {$newTotal}).")
                            ->danger()
                            ->send();
                        
                        $action->halt();
                    }

                    foreach ($detalles as $detalle) {
                        \App\Models\DetalleVueloPasajero::create([
                            'vuelo_id'           => $vueloId,
                            'clase_tarifaria_id' => $detalle['clase_tarifaria_id'],
                            'tipo_pasajero_id'   => $detalle['tipo_pasajero_id'],
                            'cantidad'           => $detalle['cantidad'],
                        ]);
                    }
                    $action->success();
                }),
        ];
    }
}
