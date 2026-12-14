<?php

namespace App\Filament\Resources\FlightOperations\Pages;

use App\Filament\Resources\FlightOperations\FlightOperationResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditFlightOperation extends EditRecord
{
    protected static string $resource = FlightOperationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
