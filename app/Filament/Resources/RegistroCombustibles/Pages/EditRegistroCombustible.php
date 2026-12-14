<?php

namespace App\Filament\Resources\RegistroCombustibles\Pages;

use App\Filament\Resources\RegistroCombustibles\RegistroCombustibleResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditRegistroCombustible extends EditRecord
{
    protected static string $resource = RegistroCombustibleResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        // Dado que la cantidad ya viene directamente en litros, multiplicamos litros * precio/litro
        $litros = floatval($data['cantidad_suministrada_gls'] ?? 0);
        $data['total_combustible'] = round($litros * floatval($data['precio_por_litro'] ?? 0), 2);

        return $data;
    }

    protected function getSavedNotification(): ?\Filament\Notifications\Notification
    {
        return null;
    }

    protected function afterSave(): void
    {
        $vuelo = $this->record->vuelo;
        $vueloNum = $vuelo ? $vuelo->numero_vuelo : '';
        $total = number_format($this->record->total_combustible, 2, ',', '.');
        
        session()->flash('swal', [
            'title' => '¡Registro Actualizado!',
            'text' => "El registro de combustible para el vuelo {$vueloNum} se ha actualizado de forma correcta por un monto de Bs. {$total}.",
            'icon' => 'success',
            'confirmButtonColor' => '#1d4ed8',
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make()
                ->after(function () {
                    session()->flash('swal', [
                        'title' => '¡Registro Eliminado!',
                        'text' => "El registro de combustible ha sido eliminado de forma permanente.",
                        'icon' => 'success',
                        'confirmButtonColor' => '#ef4444',
                    ]);
                }),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
