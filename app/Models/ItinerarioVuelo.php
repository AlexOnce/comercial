<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ItinerarioVuelo extends Model
{
    protected $table = 'itinerarios_vuelo';

    protected $fillable = [
        'dia_semana',
        'orden',
        'numero_vuelo',
        'ruta_id',
        'hora_despegue',
        'tipo_vuelo',
        'activo',
        'observaciones',
    ];

    protected $casts = [
        'dia_semana' => 'integer',
        'orden' => 'integer',
        'activo' => 'boolean',
    ];

    public const DIAS_SEMANA = [
        1 => 'Lunes',
        2 => 'Martes',
        3 => 'Miércoles',
        4 => 'Jueves',
        5 => 'Viernes',
        6 => 'Sábado',
        7 => 'Domingo',
    ];

    public const DIAS_CORTOS = [
        1 => 'Lun',
        2 => 'Mar',
        3 => 'Mié',
        4 => 'Jue',
        5 => 'Vie',
        6 => 'Sáb',
        7 => 'Dom',
    ];

    public function ruta()
    {
        return $this->belongsTo(Ruta::class, 'ruta_id');
    }

    public function getDiaNombreAttribute(): string
    {
        return self::DIAS_SEMANA[$this->dia_semana] ?? (string) $this->dia_semana;
    }
}
