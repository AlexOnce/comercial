<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Route extends Model
{
    protected $fillable = ['origin', 'destination'];

    protected $appends = ['full_route'];

    public function getFullRouteAttribute()
    {
        return "{$this->origin} - {$this->destination}";
    }
}
