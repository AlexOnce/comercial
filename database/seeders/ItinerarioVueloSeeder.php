<?php

namespace Database\Seeders;

use App\Models\ItinerarioVuelo;
use App\Models\Ruta;
use Illuminate\Database\Seeder;

class ItinerarioVueloSeeder extends Seeder
{
    public function run(): void
    {
        // No sobrescribir si el usuario ya personalizó su itinerario maestro
        if (ItinerarioVuelo::count() > 0) {
            return;
        }

        // Mapa dinámico "ORIG->DEST" => ruta_id (solo tramos directos)
        $routeMap = [];
        foreach (Ruta::whereRaw("UPPER(TRIM(COALESCE(via, ''))) = 'DIRECTO'")->get() as $r) {
            $routeMap[strtoupper($r->origen) . '->' . strtoupper($r->destino)] = $r->id;
        }

        // Itinerario semanal real de TAMEP (extraído de operación Diciembre 2026)
        $weekly = [
            // 1 = Lunes (7 vuelos)
            1 => [
                ['700',  'VVI->LPB', '05:45'],
                ['8100', 'LPB->CIJ', '08:00'],
                ['8101', 'CIJ->LPB', '10:20'],
                ['703',  'LPB->VVI', '12:30'],
                ['704',  'VVI->CBB', '16:00'],
                ['705',  'CBB->VVI', '17:20'],
                ['708',  'VVI->CBB', '20:00'],
            ],
            // 2 = Martes (sin vuelos regulares programados)
            2 => [],
            // 3 = Miércoles (11 vuelos — Circuito Norte vía LPB)
            3 => [
                ['7300', 'CBB->VVI', '05:30'],
                ['7301', 'VVI->LPB', '06:50'],
                ['7302', 'LPB->VVI', '08:30'],
                ['7303', 'VVI->TDD', '10:10'],
                ['7304', 'TDD->GYA', '11:30'],
                ['7305', 'GYA->TDD', '13:00'],
                ['7306', 'TDD->VVI', '14:30'],
                ['7307', 'VVI->CBB', '15:50'],
                ['705',  'CBB->VVI', '17:20'],
                ['706',  'VVI->LPB', '19:00'],
                ['707',  'LPB->VVI', '21:00'],
            ],
            // 4 = Jueves (8 vuelos)
            4 => [
                ['700',  'VVI->LPB', '05:50'],
                ['7401', 'LPB->CIJ', '08:00'],
                ['7402', 'CIJ->LPB', '10:20'],
                ['703',  'LPB->VVI', '12:30'],
                ['704',  'VVI->CBB', '16:00'],
                ['705',  'CBB->VVI', '17:20'],
                ['706',  'VVI->LPB', '19:00'],
                ['707',  'LPB->VVI', '21:00'],
            ],
            // 5 = Viernes (10 vuelos — Circuito Norte vía CBB)
            5 => [
                ['700',  'VVI->LPB', '05:45'],
                ['709',  'LPB->CBB', '07:30'],
                ['710',  'CBB->TDD', '08:50'],
                ['711',  'TDD->GYA', '10:20'],
                ['712',  'GYA->TDD', '12:00'],
                ['713',  'TDD->VVI', '13:30'],
                ['704',  'VVI->CBB', '16:00'],
                ['705',  'CBB->VVI', '17:20'],
                ['706',  'VVI->LPB', '19:00'],
                ['707',  'LPB->VVI', '21:00'],
            ],
            // 6 = Sábado (5 vuelos)
            6 => [
                ['700',  'VVI->LPB', '05:50'],
                ['8601', 'LPB->CIJ', '08:00'],
                ['8602', 'CIJ->LPB', '10:20'],
                ['703',  'LPB->VVI', '12:30'],
                ['714',  'VVI->CBB', '14:20'],
            ],
            // 7 = Domingo (9 vuelos — Circuito Norte vía VVI)
            7 => [
                ['715',  'CBB->VVI', '08:50'],
                ['716',  'VVI->TDD', '10:10'],
                ['717',  'TDD->GYA', '11:30'],
                ['718',  'GYA->TDD', '13:10'],
                ['719',  'TDD->VVI', '14:40'],
                ['704',  'VVI->CBB', '16:00'],
                ['705',  'CBB->VVI', '17:20'],
                ['706',  'VVI->LPB', '19:00'],
                ['707',  'LPB->VVI', '21:00'],
            ],
        ];

        foreach ($weekly as $dia => $legs) {
            $orden = 10;
            foreach ($legs as [$num, $routeKey, $hora]) {
                $rutaId = $routeMap[$routeKey] ?? null;
                if (!$rutaId) {
                    continue;
                }
                ItinerarioVuelo::firstOrCreate(
                    ['dia_semana' => $dia, 'numero_vuelo' => $num],
                    [
                        'orden' => $orden,
                        'ruta_id' => $rutaId,
                        'hora_despegue' => $hora . ':00',
                        'tipo_vuelo' => 'comercial',
                        'activo' => true,
                    ]
                );
                $orden += 10;
            }
        }
    }
}
