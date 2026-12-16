<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\LogsActivity;

class Vuelo extends Model
{
    use LogsActivity;

    protected $table = 'vuelos';

    protected $fillable = [
        'numero_vuelo',
        'tipo_vuelo',
        'hora_despegue',
        'ruta_id',
        'fecha_operacion',
        'total_pax',
        'pax_infantes',
        'pax_transito',
        'detalle_transito',
        'es_conexion_virtual',
        'costo_combustible',
        'cantidad_suministrada_gls',
        'precio_por_litro',
        'combustible_origen',
        'combustible_destino',
        'ingreso_total',
    ];

    protected $casts = [
        'fecha_operacion' => 'date',
        'total_pax' => 'integer',
        'pax_infantes' => 'integer',
        'pax_transito' => 'integer',
        'es_conexion_virtual' => 'boolean',
        'costo_combustible' => 'decimal:2',
        'cantidad_suministrada_gls' => 'decimal:2',
        'precio_por_litro' => 'decimal:2',
        'ingreso_total' => 'decimal:2',
    ];

    protected static function booted()
    {
        // El cálculo y la asociación se delegan al modelo independiente RegistroCombustible
    }

    public function scopeFisicos($query)
    {
        return $query->where('es_conexion_virtual', false);
    }

    public function getPaxABordoAttribute(): int
    {
        return (int) ($this->total_pax ?? 0) + (int) ($this->pax_transito ?? 0);
    }

    /**
     * Asientos físicos realmente ocupados para el cálculo del Factor Ocupacional (base 70).
     * Excluye infantes (INF) que viajan en regazo y no ocupan asiento.
     */
    public function getAsientosOcupadosAttribute(): int
    {
        $sentadosPropios = max(0, (int) ($this->total_pax ?? 0) - (int) ($this->pax_infantes ?? 0));
        return $sentadosPropios + (int) ($this->pax_transito ?? 0);
    }

    public function ruta()
    {
        return $this->belongsTo(Ruta::class, 'ruta_id');
    }

    public function registroCombustible()
    {
        return $this->hasOne(RegistroCombustible::class, 'vuelo_id');
    }

    public function registrosCombustible()
    {
        return $this->hasMany(RegistroCombustible::class, 'vuelo_id');
    }

    public function services()
    {
        return $this->belongsToMany(Service::class, 'flight_service', 'flight_id', 'service_id')
            ->withPivot(['quantity', 'unit_price', 'total_amount', 'service_observations'])
            ->withTimestamps();
    }

    public function detalleVueloPasajeros()
    {
        return $this->hasMany(DetalleVueloPasajero::class, 'vuelo_id');
    }

    /**
     * Desglose de pasajeros propios agrupados por ruta comercial del boleto
     * (ej. ['CBB→VVI' => 34, 'CBB→TDD' => 14, 'CBB→GYA' => 18]).
     */
    public function getDesglosePropioPorRuta(): array
    {
        $this->loadMissing(['ruta', 'detalleVueloPasajeros.rutaComercial']);

        $grupos = [];
        foreach ($this->detalleVueloPasajeros as $det) {
            if ((int) $det->cantidad <= 0) {
                continue;
            }
            $rutaObj = $det->rutaComercial ?? $this->ruta;
            $label = $rutaObj ? "{$rutaObj->origen}→{$rutaObj->destino}" : 'Sin ruta';
            $rutaId = $rutaObj?->id ?? 0;

            if (!isset($grupos[$rutaId])) {
                $grupos[$rutaId] = [
                    'ruta_id' => $rutaId,
                    'label' => $label,
                    'es_directo' => ($rutaId === (int) $this->ruta_id),
                    'pax' => 0,
                ];
            }
            $grupos[$rutaId]['pax'] += (int) $det->cantidad;
        }

        // Mostrar primero la ruta directa del tramo físico, luego las conexiones ordenadas por PAX desc
        uasort($grupos, function ($a, $b) {
            if ($a['es_directo'] !== $b['es_directo']) {
                return $a['es_directo'] ? -1 : 1;
            }
            return $b['pax'] <=> $a['pax'];
        });

        return array_values($grupos);
    }

    public function calcularTotales()
    {
        if (($this->tipo_vuelo ?? 'comercial') !== 'comercial') {
            return ['ingreso' => $this->ingreso_total, 'pax' => $this->total_pax];
        }

        $totalIngreso = 0;
        $totalPax = 0;
        $totalInfantes = 0;

        $this->loadMissing('detalleVueloPasajeros.tipoPasajero');

        // Precargar tarifas vigentes solo como respaldo para detalles sin precio_unitario congelado
        $rutaIds = $this->detalleVueloPasajeros
            ->filter(fn ($d) => $d->precio_unitario === null)
            ->map(fn ($d) => (int) ($d->ruta_comercial_id ?? $this->ruta_id))
            ->filter()
            ->unique()
            ->values()
            ->all();

        $tarifasMap = [];
        if (!empty($rutaIds)) {
            $tarifas = Tarifa::without(['ruta', 'claseTarifaria', 'tipoPasajero'])
                ->whereIn('ruta_id', $rutaIds)
                ->get();
            foreach ($tarifas as $t) {
                $tarifasMap["{$t->ruta_id}-{$t->clase_tarifaria_id}-{$t->tipo_pasajero_id}"] = floatval($t->precio_boleto);
            }
        }

        foreach ($this->detalleVueloPasajeros as $detalle) {
            $qty = (int) $detalle->cantidad;
            $totalPax += $qty;

            if (strtoupper(trim((string) ($detalle->tipoPasajero?->codigo ?? ''))) === 'INF') {
                $totalInfantes += $qty;
            }

            if ($detalle->precio_unitario !== null) {
                $totalIngreso += floatval($detalle->precio_unitario) * $qty;
            } else {
                $rutaTarifaId = (int) ($detalle->ruta_comercial_id ?? $this->ruta_id);
                $key = "{$rutaTarifaId}-{$detalle->clase_tarifaria_id}-{$detalle->tipo_pasajero_id}";
                if (isset($tarifasMap[$key])) {
                    $totalIngreso += $tarifasMap[$key] * $qty;
                }
            }
        }

        $this->updateQuietly([
            'ingreso_total' => round($totalIngreso, 2),
            'total_pax' => $totalPax,
            'pax_infantes' => $totalInfantes,
        ]);

        return ['ingreso' => round($totalIngreso, 2), 'pax' => $totalPax, 'infantes' => $totalInfantes];
    }
}
