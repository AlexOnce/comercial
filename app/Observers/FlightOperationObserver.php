<?php

namespace App\Observers;

use App\Models\FlightOperation;

class FlightOperationObserver
{
    /**
     * Handle the FlightOperation "creating" event.
     */
    public function creating(FlightOperation $flightOperation): void
    {
        if (auth()->check()) {
            $flightOperation->user_id = auth()->id();
        }
    }
}
