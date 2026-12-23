<?php

namespace App\Models;

use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class ArrendamientoEspacio extends Model
{
    use LogsActivity;

    protected $table = 'arrendamiento_espacios';

    public const CATEGORIAS = [
        'arrendamiento' => 'Arrendamiento de Espacios',
        'telefonia' => 'Telefonía',
        'energia_electrica' => 'Energía Eléctrica',
    ];

    protected $fillable = [
        'arrendamiento_aeropuerto_id',
        'objeto',
        'categoria',
        'canon_base_bs',
        'descuento_pct',
        'monto_mensual_fijo_bs',
        'es_variable',
        'orden',
        'activo',
    ];

    protected $casts = [
        'canon_base_bs' => 'decimal:2',
        'descuento_pct' => 'decimal:2',
        'monto_mensual_fijo_bs' => 'decimal:2',
        'es_variable' => 'boolean',
        'orden' => 'integer',
        'activo' => 'boolean',
    ];

    public function aeropuerto()
    {
        return $this->belongsTo(ArrendamientoAeropuerto::class, 'arrendamiento_aeropuerto_id');
    }

    public function registros()
    {
        return $this->hasMany(ArrendamientoRegistro::class, 'arrendamiento_espacio_id');
    }

    public function getCategoriaLabelAttribute(): string
    {
        return self::CATEGORIAS[$this->categoria] ?? ucfirst((string) $this->categoria);
    }
}
