<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FlightPax extends Model
{
    protected $fillable = ['flight_id', 'fare_class_id', 'quantity'];

    public function flight()
    {
        return $this->belongsTo(Flight::class);
    }

    public function fareClass()
    {
        return $this->belongsTo(FareClass::class);
    }
}
