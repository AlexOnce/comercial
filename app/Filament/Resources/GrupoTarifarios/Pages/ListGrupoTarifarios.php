<?php

namespace App\Filament\Resources\GrupoTarifarios\Pages;

use App\Filament\Resources\GrupoTarifarios\GrupoTarifarioResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListGrupoTarifarios extends ListRecords
{
    protected static string $resource = GrupoTarifarioResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
