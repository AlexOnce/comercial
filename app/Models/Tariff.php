<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Tariff extends Model
{
    protected $fillable = ['route_id', 'fare_class_id', 'price_with_tax', 'price_without_tax'];

    public function route()
    {
        return $this->belongsTo(Route::class);
    }

    public function fareClass()
    {
        return $this->belongsTo(FareClass::class);
    }
}
