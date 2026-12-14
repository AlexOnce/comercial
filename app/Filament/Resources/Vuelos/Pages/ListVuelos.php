<?php

namespace App\Filament\Resources\Vuelos\Pages;

use App\Filament\Resources\Vuelos\VueloResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListVuelos extends ListRecords
{
    protected static string $resource = VueloResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
