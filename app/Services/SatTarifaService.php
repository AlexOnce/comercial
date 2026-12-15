<?php

namespace App\Services;

use App\Models\Configuracion;
use App\Models\RegionalServiceTarifa;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\TipoCambioSat;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class SatTarifaService
{
    /**
     * Obtiene el Tipo de Cambio USD -> BOB correspondiente a una fecha exacta.
     * Prioridad:
     * 1. Registro exacto en `tipos_cambio_sat` para esa fecha.
     * 2. Antes del 29/06/2026: 6.9600 fijo.
     * 3. Último TC registrado en `tipos_cambio_sat` anterior o igual a la fecha.
     * 4. Respaldo global en `configuraciones` (`tipo_cambio_dolar`).
     */
    public static function getTipoCambioForDate(?string $dateString): float
    {
        if (empty($dateString)) {
            return floatval(Configuracion::getVal('tipo_cambio_dolar', '11.9200'));
        }

        $date = Carbon::parse($dateString)->format('Y-m-d');

        $exact = TipoCambioSat::whereDate('fecha', $date)->first();
        if ($exact) {
            return floatval($exact->tipo_cambio);
        }

        if ($date < '2026-06-29') {
            return 6.9600;
        }

        $latest = TipoCambioSat::whereDate('fecha', '<=', $date)
            ->orderBy('fecha', 'desc')
            ->first();

        if ($latest) {
            return floatval($latest->tipo_cambio);
        }

        return floatval(Configuracion::getVal('tipo_cambio_dolar', '11.9200'));
    }

    /**
     * Registra o actualiza el TC oficial del día (compartido por todas las regionales).
     */
    public static function saveTipoCambioForDate(string $dateString, float $tipoCambio, ?string $observaciones = null, ?int $userId = null): TipoCambioSat
    {
        $date = Carbon::parse($dateString)->format('Y-m-d');

        return TipoCambioSat::updateOrCreate(
            ['fecha' => $date],
            [
                'tipo_cambio' => round($tipoCambio, 4),
                'observaciones' => $observaciones,
                'user_id' => $userId ?? auth()->id(),
            ]
        );
    }

    /**
     * Devuelve el mapa [service_id => RegionalServiceTarifa] para una regional.
     */
    public static function getTarifaMapForRegional(int $regionalId, bool $onlyActive = false): Collection
    {
        $query = RegionalServiceTarifa::where('regional_id', $regionalId);
        if ($onlyActive) {
            $query->where('activo', true);
        }

        return $query->get()->keyBy('service_id');
    }

    /**
     * Resuelve precio unitario, moneda y flag de precio variable para (regional, servicio).
     * Si la regional no tiene configuración explícita, hace fallback al catálogo global `services`.
     */
    public static function resolveTarifa(int $regionalId, int $serviceId): array
    {
        $tarifa = RegionalServiceTarifa::where('regional_id', $regionalId)
            ->where('service_id', $serviceId)
            ->first();

        if ($tarifa) {
            return [
                'unit_price' => floatval($tarifa->unit_price),
                'currency' => $tarifa->currency ?: 'USD',
                'precio_variable' => (bool) $tarifa->precio_variable,
                'activo' => (bool) $tarifa->activo,
            ];
        }

        $service = Service::find($serviceId);

        return [
            'unit_price' => $service ? floatval($service->unit_value) : 0.0,
            'currency' => ($service && $service->currency) ? $service->currency : 'USD',
            'precio_variable' => false,
            'activo' => false,
        ];
    }

    /**
     * Devuelve las categorías con únicamente los servicios activos para la regional
     * (más cualquier $extraServiceIds que ya tenga movimiento guardado en la fecha/mes),
     * anotando en cada servicio su tarifa regional efectiva.
     */
    public static function getCategoriasForRegional(int $regionalId, array $extraServiceIds = []): Collection
    {
        $tarifas = self::getTarifaMapForRegional($regionalId, false);
        $activeIds = $tarifas->filter(fn ($t) => $t->activo)->keys()->all();
        $allowedIds = array_values(array_unique(array_merge($activeIds, $extraServiceIds)));

        if (empty($allowedIds)) {
            return collect();
        }

        $categorias = ServiceCategory::with(['services' => function ($q) use ($allowedIds) {
            $q->whereIn('id', $allowedIds)->orderBy('id', 'asc');
        }])->orderBy('id', 'asc')->get();

        $result = collect();

        foreach ($categorias as $cat) {
            if ($cat->services->isEmpty()) {
                continue;
            }

            $enrichedServices = $cat->services->map(function (Service $srv) use ($tarifas) {
                $t = $tarifas->get($srv->id);
                $srv->regional_unit_price = $t ? floatval($t->unit_price) : floatval($srv->unit_value);
                $srv->regional_currency = $t ? ($t->currency ?: 'USD') : ($srv->currency ?: 'USD');
                $srv->regional_precio_variable = $t ? (bool) $t->precio_variable : false;
                $srv->regional_activo = $t ? (bool) $t->activo : false;
                $srv->regional_orden = $t ? intval($t->orden) : 9999;

                return $srv;
            })->sortBy(fn ($s) => [$s->regional_orden, $s->id])->values();

            $catClone = clone $cat;
            $catClone->setRelation('services', $enrichedServices);
            $result->push($catClone);
        }

        return $result;
    }
}
