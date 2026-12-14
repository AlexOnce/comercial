<?php

namespace App\Filament\Resources\Cargas\Pages;

use App\Filament\Resources\Cargas\CargaResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditCarga extends EditRecord
{
    protected static string $resource = CargaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
