<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Service extends Model
{
    protected $fillable = ['service_category_id', 'name', 'unit_value', 'currency'];

    protected $casts = [
        'unit_value' => 'decimal:2',
        'currency' => 'string',
    ];

    public function category()
    {
        return $this->belongsTo(ServiceCategory::class, 'service_category_id');
    }

    public function flights()
    {
        return $this->belongsToMany(Flight::class, 'flight_service')
            ->withPivot(['quantity', 'unit_price', 'total_amount', 'service_observations'])
            ->withTimestamps();
    }
}
