<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GrupoTarifario extends Model
{
    protected $table = 'grupos_tarifarios';
    protected $fillable = ['nombre', 'sort'];

    public function clasesTarifarias()
    {
        return $this->hasMany(ClaseTarifaria::class, 'grupo_tarifario_id')->orderBy('letra');
    }
}
