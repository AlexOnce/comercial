<?php

namespace App\Filament\Resources\Vuelos\Pages;

use App\Filament\Pages\ProgramacionItinerarios;
use App\Filament\Resources\Vuelos\VueloResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListVuelos extends ListRecords
{
    protected static string $resource = VueloResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('programar_itinerario')
                ->label('Programar por Itinerario')
                ->color('primary')
                ->visible(fn () => auth()->user()?->isAdmin() || auth()->user()?->isComercial())
                ->url(fn () => ProgramacionItinerarios::getUrl()),

            CreateAction::make()
                ->label('Nuevo Vuelo')
                ->color('gray'),
        ];
    }
}
