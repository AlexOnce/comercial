<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TipoPasajero extends Model
{
    protected $table = 'tipos_pasajeros';
    protected $fillable = ['codigo', 'descripcion'];

    public function clasesTarifarias()
    {
        return $this->belongsToMany(ClaseTarifaria::class, 'clase_tarifaria_tipo_pasajero');
    }
}

