<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RegistroServicioSatDetalle extends Model
{
    protected $table = 'registro_servicios_sat_detalles';

    protected $fillable = [
        'registro_servicios_sat_id',
        'service_id',
        'quantity',
        'importe_internacional',
        'unit_price',
        'total_amount',
        'service_observations',
        'currency',
        'amount_usd',
        'amount_bob',
        'amount_usd_nacional',
        'amount_bob_nacional',
        'amount_usd_internacional',
        'amount_bob_internacional',
    ];

    protected $casts = [
        'quantity' => 'decimal:2',
        'importe_internacional' => 'decimal:2',
        'unit_price' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'amount_usd' => 'decimal:2',
        'amount_bob' => 'decimal:2',
        'amount_usd_nacional' => 'decimal:2',
        'amount_bob_nacional' => 'decimal:2',
        'amount_usd_internacional' => 'decimal:2',
        'amount_bob_internacional' => 'decimal:2',
        'currency' => 'string',
    ];

    public function registro()
    {
        return $this->belongsTo(RegistroServicioSat::class, 'registro_servicios_sat_id');
    }

    public function service()
    {
        return $this->belongsTo(Service::class, 'service_id');
    }

    protected static function booted()
    {
        static::saving(function ($detalle) {
            $service = \App\Models\Service::find($detalle->service_id);
            $currency = $service && $service->currency ? $service->currency : 'USD';
            $detalle->currency = $currency;

            $parent = $detalle->registro;
            $tipoCambio = $parent && $parent->tipo_cambio
                ? floatval($parent->tipo_cambio)
                : floatval(\App\Models\Configuracion::getVal('tipo_cambio_dolar', 6.9600));

            // 1. Calcular Nacional (respetando importe manual directo si fue provisto)
            if ($detalle->amount_bob_nacional !== null && floatval($detalle->amount_bob_nacional) > 0 && (floatval($detalle->unit_price) == 0 || $detalle->isDirty('amount_bob_nacional'))) {
                $baseAmountBOB = floatval($detalle->amount_bob_nacional);
                $detalle->amount_bob_nacional = round($baseAmountBOB, 2);
                $detalle->amount_usd_nacional = $tipoCambio > 0 ? round($baseAmountBOB / $tipoCambio, 2) : 0;
            } elseif ($detalle->amount_usd_nacional !== null && floatval($detalle->amount_usd_nacional) > 0 && (floatval($detalle->unit_price) == 0 || $detalle->isDirty('amount_usd_nacional'))) {
                $baseAmountUSD = floatval($detalle->amount_usd_nacional);
                $detalle->amount_usd_nacional = round($baseAmountUSD, 2);
                $detalle->amount_bob_nacional = round($baseAmountUSD * $tipoCambio, 2);
            } else {
                $baseAmountNac = floatval($detalle->quantity) * floatval($detalle->unit_price);
                if ($currency === 'USD') {
                    $detalle->amount_usd_nacional = round($baseAmountNac, 2);
                    $detalle->amount_bob_nacional = round($baseAmountNac * $tipoCambio, 2);
                } else {
                    $detalle->amount_bob_nacional = round($baseAmountNac, 2);
                    $detalle->amount_usd_nacional = round($baseAmountNac / $tipoCambio, 2);
                }
            }

            // 2. Calcular Internacional (el importe internacional se ingresa siempre en Bolivianos BOB)
            $baseAmountIntBOB = floatval($detalle->importe_internacional ?? 0);
            $detalle->amount_bob_internacional = round($baseAmountIntBOB, 2);
            $detalle->amount_usd_internacional = $tipoCambio > 0 ? round($baseAmountIntBOB / $tipoCambio, 2) : 0;

            // 3. Guardar montos combinados totales en campos originales para compatibilidad
            $detalle->amount_usd = $detalle->amount_usd_nacional + $detalle->amount_usd_internacional;
            $detalle->amount_bob = $detalle->amount_bob_nacional + $detalle->amount_bob_internacional;

            // total_amount es la suma de los montos totales facturados en la moneda del servicio
            if ($currency === 'USD') {
                $detalle->total_amount = round($detalle->amount_usd_nacional + $detalle->amount_usd_internacional, 2);
            } else {
                $detalle->total_amount = round($detalle->amount_bob_nacional + $baseAmountIntBOB, 2);
            }
        });
    }
}
