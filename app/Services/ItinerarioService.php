<?php

namespace App\Services;

use App\Models\ItinerarioVuelo;
use App\Models\Ruta;
use App\Models\Vuelo;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ItinerarioService
{
    /**
     * Valida la continuidad física de aeronave en una secuencia de tramos ordenados por hora.
     * Cada elemento debe contener ['numero_vuelo', 'origen', 'destino', 'hora_despegue'].
     *
     * @return array{ok: bool, cadena: array<int, string>, alertas: array<int, string>}
     */
    public static function validateChain(array $legs): array
    {
        if (empty($legs)) {
            return ['ok' => true, 'cadena' => [], 'alertas' => []];
        }

        usort($legs, fn ($a, $b) => strcmp((string) ($a['hora_despegue'] ?? ''), (string) ($b['hora_despegue'] ?? '')));

        $cadena = [];
        $alertas = [];
        $prevDest = null;
        $prevFlight = null;

        foreach ($legs as $idx => $leg) {
            $orig = strtoupper(trim((string) ($leg['origen'] ?? '')));
            $dest = strtoupper(trim((string) ($leg['destino'] ?? '')));
            $num = (string) ($leg['numero_vuelo'] ?? '');

            if ($idx === 0 && $orig !== '') {
                $cadena[] = $orig;
            }

            if ($prevDest !== null && $orig !== '' && $orig !== $prevDest) {
                $alertas[] = "Salto de aeronave entre vuelo {$prevFlight} (llega a {$prevDest}) y vuelo {$num} (sale de {$orig}).";
                $cadena[] = "⚠ {$orig}";
            }

            if ($dest !== '') {
                $cadena[] = $dest;
            }

            $prevDest = $dest ?: $prevDest;
            $prevFlight = $num;
        }

        return [
            'ok' => empty($alertas),
            'cadena' => $cadena,
            'alertas' => $alertas,
        ];
    }

    /**
     * Calcula la vista previa de generación de vuelos para un rango de fechas (sin escribir en BD).
     */
    public static function previewRange(string $desde, string $hasta): array
    {
        $start = Carbon::parse($desde)->startOfDay();
        $end = Carbon::parse($hasta)->startOfDay();

        if ($end->lt($start)) {
            return ['days' => [], 'total_nuevos' => 0, 'total_existentes' => 0, 'total_dias_operativos' => 0];
        }

        // Límite sano de seguridad: máximo 93 días (~3 meses) por lote
        if ($start->diffInDays($end) > 93) {
            $end = $start->copy()->addDays(93);
        }

        $plantillas = ItinerarioVuelo::with('ruta')
            ->where('activo', true)
            ->orderBy('dia_semana')
            ->orderBy('hora_despegue')
            ->orderBy('orden')
            ->get()
            ->groupBy('dia_semana');

        // Precargar vuelos existentes en el rango para evitar N+1
        $existentesRaw = Vuelo::whereBetween('fecha_operacion', [$start->format('Y-m-d'), $end->format('Y-m-d')])
            ->get(['fecha_operacion', 'numero_vuelo']);

        $existentesMap = [];
        foreach ($existentesRaw as $v) {
            $key = $v->fecha_operacion->format('Y-m-d') . '|' . trim((string) $v->numero_vuelo);
            $existentesMap[$key] = true;
        }

        $days = [];
        $totalNuevos = 0;
        $totalExistentes = 0;
        $totalDiasOperativos = 0;

        foreach (CarbonPeriod::create($start, $end) as $date) {
            $isoDay = (int) $date->dayOfWeekIso; // 1=Lun .. 7=Dom
            $fechaStr = $date->format('Y-m-d');
            $items = $plantillas->get($isoDay, collect());

            $legsPreview = [];
            $nuevosDia = 0;
            $existentesDia = 0;

            foreach ($items as $it) {
                $num = trim((string) $it->numero_vuelo);
                $exists = isset($existentesMap["{$fechaStr}|{$num}"]);
                if ($exists) {
                    $existentesDia++;
                } else {
                    $nuevosDia++;
                }

                $legsPreview[] = [
                    'itinerario_id' => $it->id,
                    'numero_vuelo' => $num,
                    'ruta_id' => $it->ruta_id,
                    'origen' => $it->ruta?->origen ?? '?',
                    'destino' => $it->ruta?->destino ?? '?',
                    'hora_despegue' => substr((string) $it->hora_despegue, 0, 5),
                    'tipo_vuelo' => $it->tipo_vuelo ?: 'comercial',
                    'exists' => $exists,
                ];
            }

            if ($items->isNotEmpty()) {
                $totalDiasOperativos++;
            }

            $totalNuevos += $nuevosDia;
            $totalExistentes += $existentesDia;

            $days[] = [
                'fecha' => $fechaStr,
                'fecha_fmt' => $date->format('d/m/Y'),
                'dia_semana' => $isoDay,
                'dia_nombre' => ItinerarioVuelo::DIAS_SEMANA[$isoDay] ?? '',
                'dia_corto' => ItinerarioVuelo::DIAS_CORTOS[$isoDay] ?? '',
                'nuevos' => $nuevosDia,
                'existentes' => $existentesDia,
                'legs' => $legsPreview,
            ];
        }

        return [
            'days' => $days,
            'total_nuevos' => $totalNuevos,
            'total_existentes' => $totalExistentes,
            'total_dias_operativos' => $totalDiasOperativos,
        ];
    }

    /**
     * Genera los vuelos faltantes para el rango de fechas desde el Itinerario Maestro activo.
     * Nunca sobrescribe ni duplica vuelos ya existentes.
     *
     * @return array{creados: int, omitidos: int, dias_afectados: int}
     */
    public static function generateRange(string $desde, string $hasta, array $skipDates = []): array
    {
        $preview = self::previewRange($desde, $hasta);
        $skipMap = array_flip($skipDates);

        $creados = 0;
        $omitidos = 0;
        $diasAfectados = 0;

        DB::transaction(function () use ($preview, $skipMap, &$creados, &$omitidos, &$diasAfectados) {
            foreach ($preview['days'] as $day) {
                if (isset($skipMap[$day['fecha']]) || empty($day['legs'])) {
                    continue;
                }

                $creadosHoy = 0;
                foreach ($day['legs'] as $leg) {
                    $exists = Vuelo::whereDate('fecha_operacion', $day['fecha'])
                        ->where('numero_vuelo', $leg['numero_vuelo'])
                        ->exists();

                    if ($exists) {
                        $omitidos++;
                        continue;
                    }

                    Vuelo::create([
                        'numero_vuelo' => $leg['numero_vuelo'],
                        'tipo_vuelo' => $leg['tipo_vuelo'] ?: 'comercial',
                        'hora_despegue' => strlen($leg['hora_despegue']) === 5 ? $leg['hora_despegue'] . ':00' : $leg['hora_despegue'],
                        'ruta_id' => $leg['ruta_id'],
                        'fecha_operacion' => $day['fecha'],
                        'total_pax' => 0,
                        'pax_infantes' => 0,
                        'pax_transito' => 0,
                        'es_conexion_virtual' => false,
                        'ingreso_total' => 0.00,
                    ]);
                    $creados++;
                    $creadosHoy++;
                }

                if ($creadosHoy > 0) {
                    $diasAfectados++;
                }
            }
        });

        return [
            'creados' => $creados,
            'omitidos' => $omitidos,
            'dias_afectados' => $diasAfectados,
        ];
    }

    /**
     * Extrae los vuelos físicos de una fecha existente para clonarlos en Carga Rápida de un Día.
     */
    public static function getScheduleFromDate(string $sourceDate): array
    {
        $vuelos = Vuelo::with('ruta')
            ->whereDate('fecha_operacion', Carbon::parse($sourceDate)->format('Y-m-d'))
            ->where('es_conexion_virtual', false)
            ->orderBy('hora_despegue')
            ->orderBy('id')
            ->get();

        return $vuelos->map(fn (Vuelo $v) => [
            'numero_vuelo' => (string) $v->numero_vuelo,
            'tipo_vuelo' => $v->tipo_vuelo ?: 'comercial',
            'ruta_id' => $v->ruta_id,
            'hora_despegue' => $v->hora_despegue ? substr((string) $v->hora_despegue, 0, 5) : '08:00',
        ])->values()->all();
    }

    /**
     * Guarda en lote un conjunto de vuelos físicos para una fecha puntual, omitiendo duplicados.
     *
     * @return array{creados: int, omitidos: int, errores: array<int, string>}
     */
    public static function saveDailyBatch(string $fecha, array $rows): array
    {
        $fechaStr = Carbon::parse($fecha)->format('Y-m-d');
        $creados = 0;
        $omitidos = 0;
        $errores = [];

        $validDirectRouteIds = Ruta::whereRaw("UPPER(TRIM(COALESCE(via, ''))) = 'DIRECTO'")
            ->pluck('id')
            ->flip()
            ->all();

        DB::transaction(function () use ($fechaStr, $rows, $validDirectRouteIds, &$creados, &$omitidos, &$errores) {
            foreach ($rows as $idx => $row) {
                $num = trim((string) ($row['numero_vuelo'] ?? ''));
                $tipo = in_array($row['tipo_vuelo'] ?? 'comercial', ['comercial', 'charter', 'especial'], true)
                    ? $row['tipo_vuelo']
                    : 'comercial';
                $rutaId = !empty($row['ruta_id']) ? intval($row['ruta_id']) : null;
                $hora = trim((string) ($row['hora_despegue'] ?? ''));

                if ($num === '') {
                    continue;
                }

                if ($tipo === 'comercial' && preg_match('/^\d+(-\d+)+$/', $num)) {
                    $errores[] = "Fila " . ($idx + 1) . " ({$num}): no unas tramos con guion.";
                    continue;
                }

                if ($tipo !== 'charter' && (!$rutaId || !isset($validDirectRouteIds[$rutaId]))) {
                    $errores[] = "Fila " . ($idx + 1) . " ({$num}): seleccione un tramo físico directo válido.";
                    continue;
                }

                if ($tipo !== 'charter' && $hora === '') {
                    $errores[] = "Fila " . ($idx + 1) . " ({$num}): falta la hora de despegue.";
                    continue;
                }

                $exists = Vuelo::whereDate('fecha_operacion', $fechaStr)
                    ->where('numero_vuelo', $num)
                    ->exists();

                if ($exists) {
                    $omitidos++;
                    continue;
                }

                Vuelo::create([
                    'numero_vuelo' => $num,
                    'tipo_vuelo' => $tipo,
                    'hora_despegue' => $hora !== '' ? (strlen($hora) === 5 ? $hora . ':00' : $hora) : null,
                    'ruta_id' => $rutaId,
                    'fecha_operacion' => $fechaStr,
                    'total_pax' => 0,
                    'pax_infantes' => 0,
                    'pax_transito' => 0,
                    'es_conexion_virtual' => false,
                    'ingreso_total' => 0.00,
                ]);
                $creados++;
            }
        });

        return [
            'creados' => $creados,
            'omitidos' => $omitidos,
            'errores' => $errores,
        ];
    }
}
