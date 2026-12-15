<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TipoCambioSat extends Model
{
    protected $table = 'tipos_cambio_sat';

    protected $fillable = [
        'fecha',
        'tipo_cambio',
        'observaciones',
        'user_id',
    ];

    protected $casts = [
        'fecha' => 'date',
        'tipo_cambio' => 'decimal:4',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
