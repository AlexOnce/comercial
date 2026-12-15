<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RegionalServiceTarifa extends Model
{
    protected $table = 'regional_service_tarifas';

    protected $fillable = [
        'regional_id',
        'service_id',
        'unit_price',
        'currency',
        'precio_variable',
        'activo',
        'orden',
    ];

    protected $casts = [
        'unit_price' => 'decimal:4',
        'precio_variable' => 'boolean',
        'activo' => 'boolean',
        'orden' => 'integer',
    ];

    public function regional()
    {
        return $this->belongsTo(Regional::class, 'regional_id');
    }

    public function service()
    {
        return $this->belongsTo(Service::class, 'service_id');
    }
}
