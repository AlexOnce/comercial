<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TarifaCombustible extends Model
{
    protected $table = 'tarifas_combustible';

    protected $fillable = [
        'origen',
        'destino',
        'precio_por_litro',
    ];

    protected $casts = [
        'precio_por_litro' => 'decimal:2',
    ];

    public static array $airportCatalog = [
        'SLLP' => ['iata' => 'LPB', 'city' => 'La Paz', 'name' => 'El Alto'],
        'SLCB' => ['iata' => 'CBB', 'city' => 'Cochabamba', 'name' => 'Jorge Wilstermann'],
        'SLVR' => ['iata' => 'VVI', 'city' => 'Santa Cruz', 'name' => 'Viru Viru'],
        'SLCO' => ['iata' => 'CIJ', 'city' => 'Cobija', 'name' => 'Cap. Aníbal Arab'],
        'SLTJ' => ['iata' => 'TJA', 'city' => 'Tarija', 'name' => 'Cap. Oriel Lea Plaza'],
        'SLAL' => ['iata' => 'SRE', 'city' => 'Sucre', 'name' => 'Alcantarí'],
        'SLUY' => ['iata' => 'UYU', 'city' => 'Uyuni', 'name' => 'Joya Andina'],
        'SLCP' => ['iata' => 'CCA', 'city' => 'Chimoré', 'name' => 'Soberanía Chimoré'],
        'SLTR' => ['iata' => 'TDD', 'city' => 'Trinidad', 'name' => 'Jorge Henrich Arauz'],
        'SLPO' => ['iata' => 'POI', 'city' => 'Potosí', 'name' => 'Cap. Nicolás Rojas'],
        'SLYA' => ['iata' => 'BYC', 'city' => 'Yacuiba', 'name' => 'Yacuiba'],
        'SLJO' => ['iata' => 'SJO', 'city' => 'San José', 'name' => 'San José de Chiquitos'],
        'SLRI' => ['iata' => 'RIB', 'city' => 'Riberalta', 'name' => 'Riberalta'],
        'SLGY' => ['iata' => 'GYA', 'city' => 'Guayaramerín', 'name' => 'Cap. Emilio Beltrán'],
        'SBSR' => ['iata' => 'SJP', 'city' => 'São José do Rio Preto', 'name' => 'Prof. Eribelto Manoel Reino'],
    ];

    public static array $iataAliases = [
        'TDO' => 'TDD', // Error común en planillas de Trinidad
    ];

    public static function getAirportSelectOptions(): array
    {
        $options = [];
        foreach (self::$airportCatalog as $icao => $info) {
            $suffix = str_starts_with($icao, 'SL') ? '' : ' - Internacional';
            $options[$icao] = "{$icao} · {$info['city']} ({$info['name']} - {$info['iata']}{$suffix})";
        }
        return $options;
    }

    public static function normalizeIata(?string $iata): string
    {
        $code = strtoupper(trim($iata ?? ''));
        return self::$iataAliases[$code] ?? $code;
    }

    public static function iataToIcao(?string $code): ?string
    {
        $normalized = self::normalizeIata($code);
        if ($normalized === '') {
            return null;
        }

        // Si ya es un código ICAO conocido
        if (isset(self::$airportCatalog[$normalized])) {
            return $normalized;
        }

        foreach (self::$airportCatalog as $icao => $info) {
            if (strtoupper($info['iata']) === $normalized) {
                return $icao;
            }
        }

        return null;
    }

    public static function getPrecioParaTramo(?string $origenIcao, ?string $destinoIcao, float $default = 10.74): float
    {
        if (!$origenIcao || !$destinoIcao) {
            return $default;
        }

        $ori = strtoupper(trim($origenIcao));
        $dst = strtoupper(trim($destinoIcao));

        $tarifa = self::where('origen', $ori)->where('destino', $dst)->first()
            ?? self::where('origen', $dst)->where('destino', $ori)->first();

        return $tarifa ? floatval($tarifa->precio_por_litro) : $default;
    }

    public static function getAirportDetails(?string $icao): array
    {
        $code = strtoupper(trim($icao ?? ''));
        return self::$airportCatalog[$code] ?? [
            'iata' => $code,
            'city' => $code,
            'name' => $code,
        ];
    }

    public function getOrigenInfoAttribute(): array
    {
        return self::getAirportDetails($this->origen);
    }

    public function getDestinoInfoAttribute(): array
    {
        return self::getAirportDetails($this->destino);
    }

    public function getRutaComercialAttribute(): string
    {
        $ori = $this->origen_info['city'];
        $dst = $this->destino_info['city'];
        
        // Orden alfabético para que tanto Ida como Retorno compartan exactamente la misma clave de ruta comercial
        $ciudades = [$ori, $dst];
        sort($ciudades);
        return "{$ciudades[0]} ⇄ {$ciudades[1]}";
    }

    public function getRutaIataAttribute(): string
    {
        $ori = $this->origen_info['iata'];
        $dst = $this->destino_info['iata'];
        $iatas = [$ori, $dst];
        sort($iatas);
        return "{$iatas[0]} ⇄ {$iatas[1]}";
    }

    public function getTramoCompletoAttribute(): string
    {
        return "{$this->origen} → {$this->destino}";
    }

    public function getEsNacionalAttribute(): bool
    {
        $ori = strtoupper($this->origen ?? '');
        $dst = strtoupper($this->destino ?? '');
        return str_starts_with($ori, 'SL') && str_starts_with($dst, 'SL');
    }
}

