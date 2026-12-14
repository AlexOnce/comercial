<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;

class FlightOperation extends Model
{
    protected $fillable = [
        'operation_date',
        'flight_number',
        'route',
        'category',
        'pax',
        'amount_with_a7',
        'amount_without_a7',
        'fuel_cost',
        'user_id',
    ];

    protected $casts = [
        'operation_date' => 'date',
        'amount_with_a7' => 'decimal:2',
        'amount_without_a7' => 'decimal:2',
        'fuel_cost' => 'decimal:2',
    ];

    /**
     * Get the profit/loss difference.
     */
    protected function difference(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->fuel_cost === null ? null : $this->amount_without_a7 - $this->fuel_cost,
        );
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
