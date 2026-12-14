<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\LogsActivity;

class ContratoCharter extends Model
{
    use LogsActivity;

    protected $table = 'contratos_charter';

    protected $fillable = [
        'numero_contrato',
        'cliente',
        'monto_total',
        'fecha_contrato',
    ];

    protected $casts = [
        'fecha_contrato' => 'date',
        'monto_total' => 'decimal:2',
    ];
}
