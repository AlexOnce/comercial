<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DetalleVueloPasajero extends Model
{
    protected $table = 'detalle_vuelo_pasajeros';

    protected $fillable = [
        'vuelo_id',
        'ruta_comercial_id',
        'clase_tarifaria_id',
        'tipo_pasajero_id',
        'cantidad',
    ];

    public function vuelo()
    {
        return $this->belongsTo(Vuelo::class, 'vuelo_id');
    }

    public function rutaComercial()
    {
        return $this->belongsTo(Ruta::class, 'ruta_comercial_id');
    }

    public function claseTarifaria()
    {
        return $this->belongsTo(ClaseTarifaria::class, 'clase_tarifaria_id');
    }

    public function tipoPasajero()
    {
        return $this->belongsTo(TipoPasajero::class, 'tipo_pasajero_id');
    }
}
