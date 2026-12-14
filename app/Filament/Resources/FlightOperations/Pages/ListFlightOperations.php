<?php

namespace App\Filament\Resources\FlightOperations\Pages;

use App\Filament\Resources\FlightOperations\FlightOperationResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListFlightOperations extends ListRecords
{
    protected static string $resource = FlightOperationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
