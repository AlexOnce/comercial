<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\LogsActivity;

class RegistroCombustible extends Model
{
    use LogsActivity;

    protected $table = 'registros_combustible';

    protected $fillable = [
        'vuelo_id',
        'combustible_origen',
        'combustible_destino',
        'cantidad_suministrada_gls',
        'precio_por_litro',
        'total_combustible',
    ];

    protected $casts = [
        'cantidad_suministrada_gls' => 'decimal:2',
        'precio_por_litro' => 'decimal:2',
        'total_combustible' => 'decimal:2',
    ];

    public function vuelo()
    {
        return $this->belongsTo(Vuelo::class, 'vuelo_id');
    }

    protected static function booted()
    {
        static::saving(function ($registro) {
            // El combustible se introduce directamente en litros, por lo que el costo total es cantidad * precio_por_litro
            $registro->total_combustible = round(
                floatval($registro->cantidad_suministrada_gls) * floatval($registro->precio_por_litro),
                2
            );
        });

        static::saved(function ($registro) {
            // Si el registro fue reasignado a otro vuelo, limpiar el combustible del vuelo anterior
            if ($registro->wasChanged('vuelo_id')) {
                $previousVueloId = $registro->getOriginal('vuelo_id');
                if ($previousVueloId && $previousVueloId != $registro->vuelo_id) {
                    static::clearVueloFuel((int) $previousVueloId);
                }
            }

            $vuelo = Vuelo::find($registro->vuelo_id);
            if ($vuelo) {
                // Asociamos el total, origen, destino y precio de combustible al vuelo principal
                $vuelo->costo_combustible = $registro->total_combustible;
                $vuelo->cantidad_suministrada_gls = $registro->cantidad_suministrada_gls;
                $vuelo->precio_por_litro = $registro->precio_por_litro;
                $vuelo->combustible_origen = $registro->combustible_origen;
                $vuelo->combustible_destino = $registro->combustible_destino;
                $vuelo->save();
            }
        });

        static::deleted(function ($registro) {
            if ($registro->vuelo_id) {
                static::clearVueloFuel((int) $registro->vuelo_id);
            }
        });
    }

    public static function clearVueloFuel(int $vueloId): void
    {
        $vuelo = Vuelo::find($vueloId);
        if (!$vuelo) {
            return;
        }

        // Solo limpiar si no existe otro registro de combustible asociado a ese vuelo
        if (!static::where('vuelo_id', $vueloId)->exists()) {
            $vuelo->costo_combustible = null;
            $vuelo->cantidad_suministrada_gls = null;
            $vuelo->precio_por_litro = null;
            $vuelo->combustible_origen = null;
            $vuelo->combustible_destino = null;
            $vuelo->save();
        }
    }
}
