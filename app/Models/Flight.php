<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;

class Flight extends Model
{
    protected $fillable = [
        'flight_number',
        'flight_date',
        'certificate_number',
        'regional_id',
        'user_id',
        'observations',
        'route',
        'category',
        'pax',
        'amount_with_a7',
        'amount_without_a7',
        'fuel_cost',
        'route_id',
        'operation_date',
        'total_revenue'
    ];

    protected $casts = [
        'flight_date' => 'date',
        'amount_with_a7' => 'decimal:2',
        'amount_without_a7' => 'decimal:2',
        'fuel_cost' => 'decimal:2',
        'operation_date' => 'date',
        'total_revenue' => 'decimal:2',
    ];

    public function regional()
    {
        return $this->belongsTo(Regional::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function services()
    {
        return $this->belongsToMany(Service::class, 'flight_service')
            ->withPivot(['quantity', 'unit_price', 'total_amount', 'service_observations'])
            ->withTimestamps();
    }

    public function flightPaxes()
    {
        return $this->hasMany(FlightPax::class);
    }

    public function routeModel()
    {
        return $this->belongsTo(Route::class, 'route_id');
    }

    public function calculateTotalRevenue()
    {
        $total = 0;
        foreach ($this->flightPaxes as $pax) {
            $tariff = Tariff::where('route_id', $this->route_id)
                ->where('fare_class_id', $pax->fare_class_id)
                ->first();
            
            if ($tariff) {
                $total += $tariff->price_without_tax * $pax->quantity;
            }
        }
        
        $this->updateQuietly(['total_revenue' => $total]);
        return $total;
    }

    /**
     * Get the commercial profit/loss difference.
     * (Income without A7 - Fuel Cost)
     */
    protected function difference(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->fuel_cost === null ? null : $this->amount_without_a7 - $this->fuel_cost,
        );
    }

    /**
     * Get the total amount from detailed services.
     */
    protected function totalServicesAmount(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->services->sum('pivot.total_amount'),
        );
    }
}
