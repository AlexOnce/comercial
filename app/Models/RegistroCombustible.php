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
            // Si el registro fue reasignado a otro vuelo, recalcular o limpiar el combustible del vuelo anterior
            if ($registro->wasChanged('vuelo_id')) {
                $previousVueloId = $registro->getOriginal('vuelo_id');
                if ($previousVueloId && $previousVueloId != $registro->vuelo_id) {
                    static::syncVueloFuel((int) $previousVueloId);
                }
            }

            if ($registro->vuelo_id) {
                static::syncVueloFuel((int) $registro->vuelo_id);
            }
        });

        static::deleted(function ($registro) {
            if ($registro->vuelo_id) {
                static::syncVueloFuel((int) $registro->vuelo_id);
            }
        });
    }

    public static function syncVueloFuel(int $vueloId): void
    {
        $vuelo = Vuelo::find($vueloId);
        if (!$vuelo) {
            return;
        }

        $registros = static::where('vuelo_id', $vueloId)->orderByDesc('cantidad_suministrada_gls')->get();

        if ($registros->isEmpty()) {
            $vuelo->costo_combustible = null;
            $vuelo->cantidad_suministrada_gls = null;
            $vuelo->precio_por_litro = null;
            $vuelo->combustible_origen = null;
            $vuelo->combustible_destino = null;
            $vuelo->save();
            return;
        }

        $totalLitros = round($registros->sum(fn ($r) => floatval($r->cantidad_suministrada_gls)), 2);
        $totalCosto = round($registros->sum(fn ($r) => floatval($r->total_combustible)), 2);
        $principal = $registros->first();

        $vuelo->cantidad_suministrada_gls = $totalLitros;
        $vuelo->costo_combustible = $totalCosto;
        $vuelo->precio_por_litro = $registros->count() === 1
            ? floatval($principal->precio_por_litro)
            : ($totalLitros > 0 ? round($totalCosto / $totalLitros, 2) : floatval($principal->precio_por_litro));
        $vuelo->combustible_origen = $principal->combustible_origen;
        $vuelo->combustible_destino = $principal->combustible_destino;
        $vuelo->save();
    }

    public static function clearVueloFuel(int $vueloId): void
    {
        static::syncVueloFuel($vueloId);
    }
}
