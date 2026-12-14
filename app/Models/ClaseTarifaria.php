<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClaseTarifaria extends Model
{
    protected $table = 'clases_tarifarias';
    protected $fillable = ['grupo_tarifario_id', 'letra', 'nombre_militar'];
    protected $with = ['grupoTarifario'];

    public function grupoTarifario()
    {
        return $this->belongsTo(GrupoTarifario::class, 'grupo_tarifario_id');
    }

    public function tiposPasajeros()
    {
        return $this->belongsToMany(TipoPasajero::class, 'clase_tarifaria_tipo_pasajero');
    }
}

