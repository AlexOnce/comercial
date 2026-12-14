<?php

namespace App\Filament\Resources\TipoPasajeros\Pages;

use App\Filament\Resources\TipoPasajeros\TipoPasajeroResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListTipoPasajeros extends ListRecords
{
    protected static string $resource = TipoPasajeroResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
