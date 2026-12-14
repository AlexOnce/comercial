<?php

namespace App\Filament\Resources\ContratosCharter\Pages;

use App\Filament\Resources\ContratosCharter\ContratoCharterResource;
use Filament\Resources\Pages\ListRecords;

class ListContratosCharter extends ListRecords
{
    protected static string $resource = ContratoCharterResource::class;

    protected function getHeaderActions(): array
    {
        return [
            \Filament\Actions\CreateAction::make(),
        ];
    }
}
