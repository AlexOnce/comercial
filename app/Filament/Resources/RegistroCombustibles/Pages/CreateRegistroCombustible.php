<?php

namespace App\Filament\Resources\RegistroCombustibles\Pages;

use App\Filament\Resources\RegistroCombustibles\RegistroCombustibleResource;
use App\Models\RegistroCombustible;
use Filament\Resources\Pages\CreateRecord;

class CreateRegistroCombustible extends CreateRecord
{
    protected static string $resource = RegistroCombustibleResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Dado que la cantidad ya viene directamente en litros, multiplicamos litros * precio/litro
        $litros = floatval($data['cantidad_suministrada_gls'] ?? 0);
        $data['total_combustible'] = round($litros * floatval($data['precio_por_litro'] ?? 0), 2);

        return $data;
    }

    protected function getCreatedNotification(): ?\Filament\Notifications\Notification
    {
        return null;
    }

    protected function afterCreate(): void
    {
        $vuelo = $this->record->vuelo;
        $vueloNum = $vuelo ? $vuelo->numero_vuelo : '';
        $total = number_format($this->record->total_combustible, 2, ',', '.');
        
        session()->flash('swal', [
            'title' => '¡Registro Exitoso!',
            'text' => "El registro de combustible para el vuelo {$vueloNum} se ha creado de forma correcta por un monto de Bs. {$total}.",
            'icon' => 'success',
            'confirmButtonColor' => '#1d4ed8',
        ]);
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
