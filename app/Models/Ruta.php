<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ruta extends Model
{
    protected $table = 'rutas';
    protected $fillable = ['origen', 'destino', 'via', 'sort_order'];
    protected $appends = ['ruta_completa'];

    public function getRutaCompletaAttribute()
    {
        return "{$this->origen}-{$this->via}-{$this->destino}";
    }

    public function getEsDirectaAttribute(): bool
    {
        return strtoupper(trim((string) $this->via)) === 'DIRECTO';
    }

    public function scopeDirectas($query)
    {
        return $query->whereRaw("UPPER(TRIM(COALESCE(via, ''))) = 'DIRECTO'");
    }

    public function scopeConEscala($query)
    {
        return $query->whereRaw("UPPER(TRIM(COALESCE(via, ''))) != 'DIRECTO'");
    }

    /**
     * Opciones de aeropuertos por código IATA centralizadas desde TarifaCombustible::$airportCatalog.
     */
    public static function getIataSelectOptions(): array
    {
        $options = [];
        foreach (TarifaCombustible::$airportCatalog as $icao => $info) {
            $iata = strtoupper($info['iata']);
            $options[$iata] = "{$iata} · {$info['city']} ({$info['name']})";
        }
        return $options;
    }

    public function cargas()
    {
        return $this->hasMany(Carga::class, 'ruta_id');
    }

    public function tarifas()
    {
        return $this->hasMany(Tarifa::class, 'ruta_id');
    }

    /**
     * Obtiene los IDs de las rutas excluidas del cálculo del Factor Ocupacional:
     * - Cobija - Santa Cruz (CIJ -> VVI)
     * - Santa Cruz - Cobija (VVI -> CIJ)
     * - La Paz - Cochabamba (LPB -> CBB)
     * - Cochabamba - La Paz (CBB -> LPB)
     */
    public static function getExcludedOccupancyRouteIds(): array
    {
        return static::where(function ($query) {
            $query->where(fn($q) => $q->where('origen', 'CIJ')->where('destino', 'VVI'))
                  ->orWhere(fn($q) => $q->where('origen', 'VVI')->where('destino', 'CIJ'))
                  ->orWhere(fn($q) => $q->where('origen', 'LPB')->where('destino', 'CBB'))
                  ->orWhere(fn($q) => $q->where('origen', 'CBB')->where('destino', 'LPB'));
        })->pluck('id')->toArray();
    }
}
