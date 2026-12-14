<?php

namespace App\Filament\Resources\FareClasses\Pages;

use App\Filament\Resources\FareClasses\FareClassResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditFareClass extends EditRecord
{
    protected static string $resource = FareClassResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
