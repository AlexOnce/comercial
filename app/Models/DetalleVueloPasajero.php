<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DetalleVueloPasajero extends Model
{
    protected $table = 'detalle_vuelo_pasajeros';

    protected $fillable = [
        'vuelo_id',
        'ruta_comercial_id',
        'clase_tarifaria_id',
        'tipo_pasajero_id',
        'cantidad',
        'precio_unitario',
    ];

    protected $casts = [
        'cantidad' => 'integer',
        'precio_unitario' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $detalle): void {
            // Congelar automáticamente el precio unitario vigente sin DUA si no viene fijado
            if ($detalle->precio_unitario === null) {
                $rutaId = $detalle->ruta_comercial_id;
                if (!$rutaId && $detalle->vuelo_id) {
                    $rutaId = Vuelo::whereKey($detalle->vuelo_id)->value('ruta_id');
                }
                if ($rutaId && $detalle->clase_tarifaria_id && $detalle->tipo_pasajero_id) {
                    $precio = Tarifa::without(['ruta', 'claseTarifaria', 'tipoPasajero'])
                        ->where('ruta_id', $rutaId)
                        ->where('clase_tarifaria_id', $detalle->clase_tarifaria_id)
                        ->where('tipo_pasajero_id', $detalle->tipo_pasajero_id)
                        ->value('precio_boleto');

                    if ($precio !== null) {
                        $detalle->precio_unitario = round((float) $precio, 2);
                    }
                }
            }
        });
    }

    public function vuelo()
    {
        return $this->belongsTo(Vuelo::class, 'vuelo_id');
    }

    public function rutaComercial()
    {
        return $this->belongsTo(Ruta::class, 'ruta_comercial_id');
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
