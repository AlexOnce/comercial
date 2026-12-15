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

    public function tarifasSat()
    {
        return $this->hasMany(RegionalServiceTarifa::class, 'regional_id');
    }

    public function activeSatServices()
    {
        return $this->belongsToMany(Service::class, 'regional_service_tarifas', 'regional_id', 'service_id')
            ->withPivot(['unit_price', 'currency', 'precio_variable', 'activo', 'orden'])
            ->wherePivot('activo', true)
            ->orderBy('regional_service_tarifas.orden');
    }

    public function isInternational(): bool
    {
        return in_array(strtoupper($this->name), ['EL ALTO', 'SANTA CRUZ']);
    }
}
