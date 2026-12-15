<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\LogsActivity;

class RegistroServicioSat extends Model
{
    use LogsActivity;

    protected $table = 'registro_servicios_sat';

    protected $fillable = [
        'tipo',
        'regional_id',
        'fecha',
        'observaciones',
        'user_id',
        'tipo_cambio',
    ];

    protected $casts = [
        'fecha' => 'date',
        'tipo_cambio' => 'decimal:4',
    ];

    public function regional()
    {
        return $this->belongsTo(Regional::class, 'regional_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function detalles()
    {
        return $this->hasMany(RegistroServicioSatDetalle::class, 'registro_servicios_sat_id');
    }

    protected static function booted()
    {
        static::deleting(function (self $registro) {
            $registro->detalles()->delete();
        });
    }
}
