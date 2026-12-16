<?php

namespace Database\Seeders;

use App\Models\Regional;
use App\Models\RegionalServiceTarifa;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\TipoCambioSat;
use Illuminate\Database\Seeder;

class SatRegionalTarifasSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Asegurar regionales operativas (incluyendo Trinidad y Guayaramerín)
        $elAlto = Regional::firstOrCreate(['name' => 'EL ALTO']);
        $cobija = Regional::firstOrCreate(['name' => 'COBIJA']);
        $cochabamba = Regional::firstOrCreate(['name' => 'COCHABAMBA']);
        $santaCruz = Regional::firstOrCreate(['name' => 'SANTA CRUZ']);
        $trinidad = Regional::firstOrCreate(['name' => 'TRINIDAD']);
        $guayaramerin = Regional::firstOrCreate(['name' => 'GUAYARAMERIN']);

        // 2. Corregir nombres menores en catálogo existente sin alterar IDs ni registros históricos
        Service::where('id', 40)->where('name', 'CARO DE AGUAS SERVIDAS')->update([
            'name' => 'CARRO DE AGUAS SERVIDAS',
        ]);
        Service::where('id', 46)->where('name', 'PUENTE DE ABORDAJE (181 a 210 min)')->update([
            'name' => 'PUENTE DE ABORDAJE (151 a 180 min)',
        ]);

        // Categorías existentes (IDs conocidos con fallback por nombre)
        $catSat = ServiceCategory::find(1) ?? ServiceCategory::firstOrCreate(['name' => 'SERVICIO DE ASISTENCIA EN TIERRA NAABOL (SAT)'], ['currency' => 'USD']);
        $catAter = ServiceCategory::find(2) ?? ServiceCategory::firstOrCreate(['name' => 'SERVICIO DE ATERRIZAJES NACIONALES'], ['currency' => 'BOB']);
        $catRoy = ServiceCategory::find(4) ?? ServiceCategory::firstOrCreate(['name' => 'SERVICIO DE ASISTENCIA EN TIERRA NAABOL (SAT) ROYALITY'], ['currency' => 'USD']);
        $catCarga = ServiceCategory::find(5) ?? ServiceCategory::firstOrCreate(['name' => 'SERVICIO DE INSPECCION DE CARGA'], ['currency' => 'BOB']);
        $catRuta = ServiceCategory::find(6) ?? ServiceCategory::firstOrCreate(['name' => 'SERVICIO DE RUTA NACIONAL (VARIABLE)'], ['currency' => 'BOB']);

        // Helper para asegurar un servicio por nombre dentro de una categoría
        $ensureService = function (ServiceCategory $cat, string $name, float $unitValue, string $currency): Service {
            return Service::firstOrCreate(
                ['service_category_id' => $cat->id, 'name' => $name],
                ['unit_value' => $unitValue, 'currency' => $currency]
            );
        };

        // 3. Servicios reales utilizados en los cuadros SAT (Abril–Septiembre)
        $cinta = $ensureService($catSat, 'CINTA TRANSPORTADORA DE EQUIPAJE', 33.71, 'USD');
        $puente121_150 = $ensureService($catSat, 'PUENTE DE ABORDAJE (121 a 150 min)', 56.00, 'USD');
        $puente151_180 = $ensureService($catSat, 'PUENTE DE ABORDAJE (151 a 180 min)', 64.00, 'USD');
        $puente181_210 = $ensureService($catSat, 'PUENTE DE ABORDAJE (181 a 210 min)', 72.00, 'USD');
        $puente211 = $ensureService($catSat, 'PUENTE DE ABORDAJE (211 min ADELANTE)', 80.00, 'USD');
        $hysterChico = $ensureService($catSat, 'HYSTER CHICO', 50.00, 'USD');
        $hysterGrande = $ensureService($catSat, 'HYSTER GRANDE', 80.00, 'USD');
        $dolliesSat = $ensureService($catSat, 'DOLLIES', 25.00, 'USD');
        $desplazamiento = $ensureService($catSat, 'DESPLAZAMIENTO VEHICULO', 20.00, 'USD');

        $dolliesRoy = $ensureService($catRoy, 'DOLLIES (ROYALTY 12.02%)', 3.01, 'USD');
        $estibajeSillaBob = $ensureService($catRoy, 'ESTIBAJE Y SILLA DE RUEDAS (185 Bs. * 12,02%)', 22.24, 'BOB');

        $rutaSluy = $ensureService($catRuta, 'SERVICIO EN RUTA (SLUY)', 36.19, 'BOB');
        $rutaSltr = $ensureService($catRuta, 'SERVICIO EN RUTA (SLTR)', 0.00, 'BOB');
        $rutaSlgm = $ensureService($catRuta, 'SERVICIO EN RUTA (SLGM)', 0.00, 'BOB');

        // Helper para asignar tarifario de una regional sin sobreescribir ajustes manuales previos
        $seedTarifas = function (Regional $regional, array $items): void {
            $orden = 10;
            foreach ($items as $item) {
                [$serviceId, $price, $currency, $variable] = $item;
                if (!$serviceId || !Service::find($serviceId)) {
                    continue;
                }
                RegionalServiceTarifa::firstOrCreate(
                    [
                        'regional_id' => $regional->id,
                        'service_id' => $serviceId,
                    ],
                    [
                        'unit_price' => $price,
                        'currency' => $currency,
                        'precio_variable' => $variable,
                        'activo' => true,
                        'orden' => $orden,
                    ]
                );
                $orden += 10;
            }
        };

        // 4. EL ALTO (LA PAZ) — Servicios reales observados en Abril–Agosto
        $seedTarifas($elAlto, [
            // SAT (USD)
            [1, 15.00, 'USD', false],               // ESCALERA MANUAL
            [3, 20.00, 'USD', false],               // BUS DE PASAJEROS
            [4, 10.00, 'USD', false],               // BUS ADICIONAL
            [9, 10.00, 'USD', false],               // CHATA PORTA-EQUIPAJE
            [$cinta->id, 33.71, 'USD', false],      // CINTA TRANSPORTADORA
            [12, 20.00, 'USD', false],              // TRACTOR DE ARRASTRE
            [40, 33.71, 'USD', false],              // CARRO DE AGUAS SERVIDAS
            [17, 10.00, 'USD', false],              // BARRA DE TIRO
            [18, 30.00, 'USD', false],              // TRACTOR REMOLQUE
            [20, 100.00, 'USD', false],             // UNID. POTENCIA DE TIERRA (0 a 60 min)
            [21, 100.00, 'USD', false],             // UNID. POTENCIA DE TIERRA (61 a 120 min)
            [33, 40.00, 'USD', false],              // PUENTE DE ABORDAJE (0 a 90 min)
            [34, 48.00, 'USD', false],              // PUENTE DE ABORDAJE (91 a 120 min)
            [$puente121_150->id, 56.00, 'USD', false],
            [$puente151_180->id, 64.00, 'USD', false],
            [$puente181_210->id, 72.00, 'USD', false],
            [$puente211->id, 80.00, 'USD', false],
            // Aterrizajes (BOB)
            [23, 400.00, 'BOB', false],             // ATERRIZAJES NACIONALES 40,00
            [24, 120.00, 'BOB', false],             // RECARGO NOCTURNO
            [25, 120.00, 'BOB', false],             // RECARGO DOM/FER
            [26, 80.00, 'BOB', false],              // ESTACIONAMIENTO NACIONAL
            // Servicio en Ruta desde LPB (BOB)
            [36, 19.48, 'BOB', true],               // SLCB
            [37, 44.77, 'BOB', true],               // SLVR
            [39, 47.82, 'BOB', true],               // SLCO
            [$rutaSluy->id, 36.19, 'BOB', true],    // SLUY
            // Royalty (USD y BOB desde Sep 2026)
            [28, 2.70, 'USD', false],               // ASEO CABINA
            [29, 1.20, 'USD', false],               // ESTIBADORES (USD)
            [$estibajeSillaBob->id, 22.24, 'BOB', false], // ESTIBAJE Y SILLA DE RUEDAS (BOB)
            // Inspección de Carga (BOB/kg)
            [30, 0.70, 'BOB', false],
            [31, 0.66, 'BOB', false],
            [32, 0.63, 'BOB', false],
        ]);

        // 5. COCHABAMBA — Servicios reales observados en Abril–Agosto
        $seedTarifas($cochabamba, [
            // SAT (USD)
            [1, 15.00, 'USD', false],               // ESCALERA MANUAL
            [9, 10.00, 'USD', false],               // CHATA PORTA-EQUIPAJE
            [$cinta->id, 33.71, 'USD', false],      // CINTA TRANSPORTADORA
            [12, 20.00, 'USD', false],              // TRACTOR DE ARRASTRE
            [13, 10.00, 'USD', false],              // ESTIBADORES PLATAFORMA
            [$desplazamiento->id, 20.00, 'USD', false], // DESPLAZAMIENTO VEHICULO
            [17, 10.00, 'USD', false],              // BARRA DE TIRO
            [18, 30.00, 'USD', false],              // TRACTOR REMOLQUE
            [20, 100.00, 'USD', false],             // UNID. POTENCIA DE TIERRA (0 a 60 min)
            [21, 100.00, 'USD', false],             // UNID. POTENCIA DE TIERRA (61 a 120 min)
            // Aterrizajes (BOB)
            [23, 400.00, 'BOB', false],             // ATERRIZAJES NACIONALES 40,00
            [22, 430.90, 'BOB', false],             // ATERRIZAJES NACIONALES 43,90
            [24, 120.00, 'BOB', false],             // RECARGO NOCTURNO
            [25, 120.00, 'BOB', false],             // RECARGO DOM/FER
            [26, 80.00, 'BOB', false],              // ESTACIONAMIENTO NACIONAL
            // Servicio en Ruta desde CBB (BOB, variable según conciliación mensual)
            [37, 26.25, 'BOB', true],               // SLVR
            [41, 19.48, 'BOB', true],               // SLLP
            [$rutaSltr->id, 0.00, 'BOB', true],     // SLTR (Trinidad)
            // Royalty (USD y BOB desde Sep 2026)
            [28, 2.70, 'USD', false],               // ASEO CABINA
            [29, 1.20, 'USD', false],               // ESTIBADORES (USD)
            [$estibajeSillaBob->id, 22.24, 'BOB', false], // ESTIBAJE Y SILLA DE RUEDAS (BOB)
            [$dolliesRoy->id, 3.01, 'USD', false],  // DOLLIES ROYALTY
            // Inspección de Carga (BOB/kg)
            [30, 0.70, 'BOB', false],
            [31, 0.66, 'BOB', false],
            [32, 0.63, 'BOB', false],
        ]);

        // 6. SANTA CRUZ — Servicios reales observados en Abril–Julio
        $seedTarifas($santaCruz, [
            // SAT (USD)
            [1, 15.00, 'USD', false],               // ESCALERA MANUAL
            [3, 20.00, 'USD', false],               // BUS DE PASAJEROS
            [5, 5.00, 'USD', false],                // BUS AERONAVES LIVIANAS
            [7, 20.00, 'USD', false],               // BUS VUELOS REGULARES
            [9, 10.00, 'USD', false],               // CHATA PORTA-EQUIPAJE
            [$cinta->id, 33.71, 'USD', false],      // CINTA TRANSPORTADORA
            [$dolliesSat->id, 25.00, 'USD', false], // DOLLIES
            [12, 20.00, 'USD', false],              // TRACTOR DE ARRASTRE
            [13, 10.00, 'USD', false],              // ESTIBADORES PLATAFORMA
            [17, 10.00, 'USD', false],              // BARRA DE TIRO
            [18, 30.00, 'USD', false],              // TRACTOR REMOLQUE
            [20, 100.00, 'USD', false],             // UNID. POTENCIA DE TIERRA (0 a 60 min)
            [21, 100.00, 'USD', false],             // UNID. POTENCIA DE TIERRA (61 a 120 min)
            [33, 40.00, 'USD', false],              // PUENTE DE ABORDAJE (0 a 90 min)
            [$hysterChico->id, 50.00, 'USD', false],
            [$hysterGrande->id, 80.00, 'USD', false],
            // Aterrizajes (BOB)
            [23, 400.00, 'BOB', false],
            [24, 120.00, 'BOB', false],
            [25, 120.00, 'BOB', false],
            [26, 80.00, 'BOB', false],
            // Servicio en Ruta desde VVI (BOB, variable — vigente Sep 2026)
            [36, 26.2520, 'BOB', true],             // SLCB
            [41, 27.7500, 'BOB', true],             // SLLP
            [$rutaSltr->id, 0.00, 'BOB', true],     // SLTR (Trinidad)
            // Royalty (USD y BOB desde Sep 2026)
            [28, 2.70, 'USD', false],
            [29, 1.20, 'USD', false],
            [$estibajeSillaBob->id, 22.24, 'BOB', false],
            // Inspección de Carga (BOB/kg)
            [30, 0.70, 'BOB', false],
            [31, 0.66, 'BOB', false],
            [32, 0.63, 'BOB', false],
        ]);

        // 7. COBIJA — Solo 4 servicios en BOB (tarifas propias de aeropuerto regional)
        $seedTarifas($cobija, [
            [23, 193.20, 'BOB', false],             // ATERRIZAJES NACIONALES (tarifa Cobija)
            [24, 57.96, 'BOB', false],              // RECARGO NOCTURNO (tarifa Cobija)
            [25, 57.96, 'BOB', false],              // RECARGO DOM/FER (tarifa Cobija)
            [41, 47.85, 'BOB', true],               // SERVICIO EN RUTA (SLLP)
        ]);

        // 8. TRINIDAD y GUAYARAMERIN — Plantilla base mínima en BOB (editable en Configuración SAT)
        $seedTarifas($trinidad, [
            [23, 193.20, 'BOB', true],              // ATERRIZAJES NACIONALES (ajustable)
            [24, 57.96, 'BOB', true],               // RECARGO NOCTURNO
            [25, 57.96, 'BOB', true],               // RECARGO DOM/FER
            [37, 0.00, 'BOB', true],                // RUTA SLVR
            [36, 0.00, 'BOB', true],                // RUTA SLCB
            [$rutaSlgm->id, 0.00, 'BOB', true],     // RUTA SLGM
        ]);

        $seedTarifas($guayaramerin, [
            [23, 193.20, 'BOB', true],              // ATERRIZAJES NACIONALES (ajustable)
            [24, 57.96, 'BOB', true],               // RECARGO NOCTURNO
            [25, 57.96, 'BOB', true],               // RECARGO DOM/FER
            [$rutaSltr->id, 0.00, 'BOB', true],     // RUTA SLTR
        ]);

        // 9. Sembrar Tipo de Cambio Diario oficial (29–30 Jun, Julio y Agosto 2026 desde cuadros SAT)
        $fxRates = [
            // Junio cambio a 9.73
            '2026-06-29' => 9.73, '2026-06-30' => 9.73,
            // Julio 2026 (fila DÓLAR VARIABLE oficial NAABOL LPB)
            '2026-07-01' => 9.76, '2026-07-02' => 9.78, '2026-07-03' => 9.80, '2026-07-04' => 9.83,
            '2026-07-05' => 9.83, '2026-07-06' => 9.83, '2026-07-07' => 9.89, '2026-07-08' => 9.96,
            '2026-07-09' => 10.10, '2026-07-10' => 10.24, '2026-07-11' => 10.40, '2026-07-12' => 10.40,
            '2026-07-13' => 10.40, '2026-07-14' => 10.50, '2026-07-15' => 10.70, '2026-07-16' => 10.75,
            '2026-07-17' => 10.75, '2026-07-18' => 10.85, '2026-07-19' => 10.85, '2026-07-20' => 10.85,
            '2026-07-21' => 10.90, '2026-07-22' => 11.00, '2026-07-23' => 11.13, '2026-07-24' => 11.21,
            '2026-07-25' => 11.37, '2026-07-26' => 11.37, '2026-07-27' => 11.37, '2026-07-28' => 11.37,
            '2026-07-29' => 11.89, '2026-07-30' => 11.89, '2026-07-31' => 12.15,
            // Agosto 2026 (fila DÓLAR VARIABLE oficial NAABOL)
            '2026-08-01' => 12.13, '2026-08-02' => 12.13, '2026-08-03' => 12.13, '2026-08-04' => 12.08,
            '2026-08-05' => 12.02, '2026-08-06' => 11.86, '2026-08-07' => 11.86, '2026-08-08' => 11.86,
            '2026-08-09' => 11.86, '2026-08-10' => 11.86, '2026-08-11' => 11.77, '2026-08-12' => 11.71,
            '2026-08-13' => 11.66, '2026-08-14' => 11.62, '2026-08-15' => 11.58, '2026-08-16' => 11.58,
            '2026-08-17' => 11.58, '2026-08-18' => 11.55, '2026-08-19' => 11.52, '2026-08-20' => 11.52,
            '2026-08-21' => 11.52, '2026-08-22' => 11.50, '2026-08-23' => 11.50, '2026-08-24' => 11.50,
            '2026-08-25' => 11.54, '2026-08-26' => 11.57, '2026-08-27' => 11.71, '2026-08-28' => 11.83,
            '2026-08-29' => 11.92, '2026-08-30' => 11.92, '2026-08-31' => 11.92,
            // Septiembre 2026 (fila DÓLAR VARIABLE oficial NAABOL)
            '2026-09-01' => 12.12, '2026-09-02' => 12.26, '2026-09-03' => 12.32, '2026-09-04' => 12.45,
            '2026-09-05' => 12.58, '2026-09-06' => 12.58, '2026-09-07' => 12.58, '2026-09-08' => 12.60,
            '2026-09-09' => 12.64, '2026-09-10' => 12.42, '2026-09-11' => 12.04, '2026-09-12' => 11.53,
            '2026-09-13' => 11.53, '2026-09-14' => 11.53, '2026-09-15' => 10.99, '2026-09-16' => 10.15,
            '2026-09-17' => 9.83,  '2026-09-18' => 10.01, '2026-09-19' => 11.00, '2026-09-20' => 11.00,
            '2026-09-21' => 11.00, '2026-09-22' => 11.90, '2026-09-23' => 12.06, '2026-09-24' => 12.26,
            '2026-09-25' => 12.22, '2026-09-26' => 12.05, '2026-09-27' => 12.05, '2026-09-28' => 12.05,
            '2026-09-29' => 12.02, '2026-09-30' => 12.02,
        ];

        foreach ($fxRates as $fecha => $tc) {
            TipoCambioSat::firstOrCreate(
                ['fecha' => $fecha],
                ['tipo_cambio' => $tc, 'observaciones' => 'Cargado desde cuadro SAT 2026']
            );
        }
    }
}
