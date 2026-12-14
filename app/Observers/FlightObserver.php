<?php

namespace App\Observers;

use App\Models\Flight;

class FlightObserver
{
    /**
     * Handle the Flight "creating" event.
     */
    public function creating(Flight $flight): void
    {
        if (auth()->check()) {
            $flight->user_id = auth()->id();
        }
    }
}
