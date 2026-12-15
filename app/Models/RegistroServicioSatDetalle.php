<?php

namespace App\Models;

use App\Services\SatTarifaService;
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
        'tipo_cambio_aplicado',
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
        'unit_price' => 'decimal:4',
        'total_amount' => 'decimal:2',
        'tipo_cambio_aplicado' => 'decimal:4',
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
        static::saving(function (self $detalle) {
            $parent = $detalle->registro ?? RegistroServicioSat::find($detalle->registro_servicios_sat_id);

            // 1. Resolver tarifa regional solo si no fue especificada explícitamente
            $tarifa = ($parent && $parent->regional_id && $detalle->service_id)
                ? SatTarifaService::resolveTarifa((int) $parent->regional_id, (int) $detalle->service_id)
                : null;

            $currency = in_array($detalle->currency, ['USD', 'BOB'], true)
                ? $detalle->currency
                : ($tarifa['currency'] ?? (Service::find($detalle->service_id)?->currency ?: 'USD'));
            $detalle->currency = $currency;

            if ($detalle->unit_price === null) {
                $detalle->unit_price = $tarifa['unit_price'] ?? (Service::find($detalle->service_id)?->unit_value ?? 0);
            }

            // 2. Congelar tipo de cambio diario aplicado
            if ($detalle->tipo_cambio_aplicado !== null && floatval($detalle->tipo_cambio_aplicado) > 0) {
                $tipoCambio = floatval($detalle->tipo_cambio_aplicado);
            } elseif ($parent && floatval($parent->tipo_cambio) > 0) {
                $tipoCambio = floatval($parent->tipo_cambio);
            } else {
                $tipoCambio = SatTarifaService::getTipoCambioForDate($parent?->fecha?->format('Y-m-d'));
            }
            $detalle->tipo_cambio_aplicado = round($tipoCambio, 4);

            // 3. Prioridad absoluta al importe directo en Bs. (sin re-multiplicar para evitar errores de decimales)
            $hasExplicitBob = $detalle->amount_bob_nacional !== null
                && $detalle->isDirty('amount_bob_nacional');
            $hasExplicitUsd = $detalle->amount_usd_nacional !== null
                && $detalle->isDirty('amount_usd_nacional');

            if ($hasExplicitBob) {
                $bobNac = round(floatval($detalle->amount_bob_nacional), 2);
                $detalle->amount_bob_nacional = $bobNac;
                if ($hasExplicitUsd) {
                    $detalle->amount_usd_nacional = round(floatval($detalle->amount_usd_nacional), 2);
                } else {
                    $detalle->amount_usd_nacional = $tipoCambio > 0 ? round($bobNac / $tipoCambio, 2) : 0.00;
                }
            } elseif ($hasExplicitUsd) {
                $usdNac = round(floatval($detalle->amount_usd_nacional), 2);
                $detalle->amount_usd_nacional = $usdNac;
                $detalle->amount_bob_nacional = round($usdNac * $tipoCambio, 2);
            } else {
                // Fallback si se creó por código sin pasar monto directo
                $baseNac = floatval($detalle->quantity) * floatval($detalle->unit_price);
                if ($currency === 'USD') {
                    $detalle->amount_usd_nacional = round($baseNac, 2);
                    $detalle->amount_bob_nacional = round($baseNac * $tipoCambio, 2);
                } else {
                    $detalle->amount_bob_nacional = round($baseNac, 2);
                    $detalle->amount_usd_nacional = $tipoCambio > 0 ? round($baseNac / $tipoCambio, 2) : 0.00;
                }
            }

            // 4. Internacional (siempre en Bolivianos exactos)
            $bobInt = round(floatval($detalle->importe_internacional ?? 0), 2);
            $detalle->amount_bob_internacional = $bobInt;
            $detalle->amount_usd_internacional = $tipoCambio > 0 ? round($bobInt / $tipoCambio, 2) : 0.00;

            // 5. Suma pura en centavos enteros (sin deriva de punto flotante)
            $bobCents = (int) round($detalle->amount_bob_nacional * 100) + (int) round($detalle->amount_bob_internacional * 100);
            $usdCents = (int) round($detalle->amount_usd_nacional * 100) + (int) round($detalle->amount_usd_internacional * 100);

            $detalle->amount_bob = round($bobCents / 100, 2);
            $detalle->amount_usd = round($usdCents / 100, 2);
            $detalle->total_amount = $currency === 'USD' ? $detalle->amount_usd : $detalle->amount_bob;
        });
    }
}
