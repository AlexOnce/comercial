<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VueloServicio extends Model
{
    protected $table = 'flight_service';

    protected $fillable = [
        'flight_id',
        'service_id',
        'quantity',
        'unit_price',
        'total_amount',
        'service_observations'
    ];

    protected $casts = [
        'quantity' => 'integer',
        'unit_price' => 'decimal:2',
        'total_amount' => 'decimal:2',
    ];

    public function vuelo()
    {
        return $this->belongsTo(Vuelo::class, 'flight_id');
    }

    public function service()
    {
        return $this->belongsTo(Service::class, 'service_id');
    }
}
