<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\LogsActivity;

class Tarifa extends Model
{
    use LogsActivity;

    protected $table = 'tarifas';
    protected $fillable = ['ruta_id', 'clase_tarifaria_id', 'tipo_pasajero_id', 'precio_boleto'];
    
    // Eager load relations por defecto para evitar duplicados y queries N+1
    protected $with = ['ruta', 'claseTarifaria', 'tipoPasajero'];

    public function ruta()
    {
        return $this->belongsTo(Ruta::class, 'ruta_id');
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
