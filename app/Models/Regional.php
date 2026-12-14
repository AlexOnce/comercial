<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Regional extends Model
{
    protected $fillable = ['name'];

    public function flights()
    {
        return $this->hasMany(Flight::class);
    }

    public function serviciosSat()
    {
        return $this->hasMany(RegistroServicioSat::class);
    }

    public function isInternational(): bool
    {
        return in_array(strtoupper($this->name), ['EL ALTO', 'SANTA CRUZ']);
    }
}
