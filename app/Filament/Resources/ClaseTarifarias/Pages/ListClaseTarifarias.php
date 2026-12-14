<?php

namespace App\Filament\Resources\ClaseTarifarias\Pages;

use App\Filament\Resources\ClaseTarifarias\ClaseTarifariaResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListClaseTarifarias extends ListRecords
{
    protected static string $resource = ClaseTarifariaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
