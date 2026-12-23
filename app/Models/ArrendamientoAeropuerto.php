<?php

namespace App\Models;

use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class ArrendamientoAeropuerto extends Model
{
    use LogsActivity;

    protected $table = 'arrendamiento_aeropuertos';

    protected $fillable = [
        'codigo',
        'nombre',
        'nombre_oficial',
        'regional_id',
        'orden',
        'activo',
    ];

    protected $casts = [
        'orden' => 'integer',
        'activo' => 'boolean',
    ];

    public function regional()
    {
        return $this->belongsTo(Regional::class, 'regional_id');
    }

    public function espacios()
    {
        return $this->hasMany(ArrendamientoEspacio::class, 'arrendamiento_aeropuerto_id')
            ->orderBy('orden')
            ->orderBy('id');
    }
}
