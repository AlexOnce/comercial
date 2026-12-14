<?php

namespace App\Filament\Resources\FareClasses\Pages;

use App\Filament\Resources\FareClasses\FareClassResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListFareClasses extends ListRecords
{
    protected static string $resource = FareClassResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
