<?php

namespace App\Models;

use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class ArrendamientoRegistro extends Model
{
    use LogsActivity;

    protected $table = 'arrendamiento_registros';

    public const MESES = [
        1 => 'Enero',
        2 => 'Febrero',
        3 => 'Marzo',
        4 => 'Abril',
        5 => 'Mayo',
        6 => 'Junio',
        7 => 'Julio',
        8 => 'Agosto',
        9 => 'Septiembre',
        10 => 'Octubre',
        11 => 'Noviembre',
        12 => 'Diciembre',
    ];

    public const MESES_CORTO = [
        1 => 'Ene',
        2 => 'Feb',
        3 => 'Mar',
        4 => 'Abr',
        5 => 'May',
        6 => 'Jun',
        7 => 'Jul',
        8 => 'Ago',
        9 => 'Sep',
        10 => 'Oct',
        11 => 'Nov',
        12 => 'Dic',
    ];

    protected $fillable = [
        'arrendamiento_espacio_id',
        'anio',
        'mes',
        'monto_bs',
        'estado',
        'observaciones',
        'user_id',
    ];

    protected $casts = [
        'anio' => 'integer',
        'mes' => 'integer',
        'monto_bs' => 'decimal:2',
    ];

    public function espacio()
    {
        return $this->belongsTo(ArrendamientoEspacio::class, 'arrendamiento_espacio_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
