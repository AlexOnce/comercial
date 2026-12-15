<?php

namespace App\Services;

use App\Models\ClaseTarifaria;
use App\Models\DetalleVueloPasajero;
use App\Models\Ruta;
use App\Models\Tarifa;
use App\Models\TipoPasajero;
use App\Models\Vuelo;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Smalot\PdfParser\Parser;

class PasajerosPdfImporter
{
    /**
     * Mapeo explícito de letra de clase comercial a su ID en clases_tarifarias
     * (evita colisión entre Clase #10 [T - Pelican Copper] y Clase #17 [T - Pasajeros Afectados]).
     */
    protected const LETRA_TO_CLASE_ID = [
        'B' => 1,
        'H' => 2,
        'K' => 3,
        'L' => 4,
        'M' => 5,
        'N' => 6,
        'O' => 7,
        'P' => 8,
        'Q' => 9,
        'T' => 10,
        'U' => 11,
        'V' => 12,
        'W' => 13,
        'S' => 14,
        'I' => 15,
        // XONE WAY corresponde a Clase B en rutas con conexión del Norte
        'X' => 1,
    ];

    /**
     * Resuelve la vía real de un pasajero en conexión según el tramo físico del vuelo
     * y el par origen-destino del boleto.
     */
    protected const STOPOVER_RULES = [
        'CBB->TDD|CBB->GYA' => 'TDD',
        'CBB->VVI|CBB->GYA' => 'VVI-TDD',
        'CBB->VVI|CBB->TDD' => 'VVI',
        'CBB->LPB|CBB->CIJ' => 'LPB',
        'VVI->LPB|VVI->CIJ' => 'LPB',
        'VVI->LPB|VVI->GYA' => 'LPB-CBB-TDD',
        'VVI->LPB|VVI->TDD' => 'LPB-CBB',
        'VVI->TDD|VVI->GYA' => 'TDD',
        'CIJ->LPB|CIJ->VVI' => 'LPB',
        'CIJ->LPB|CIJ->CBB' => 'LPB',
        'LPB->CBB|LPB->TDD' => 'CBB',
        'LPB->CBB|LPB->GYA' => 'CBB-TDD',
        'LPB->VVI|LPB->TDD' => 'VVI',
        'LPB->VVI|LPB->GYA' => 'VVI-TDD',
        'LPB->TDD|LPB->GYA' => 'TDD',
        'GYA->TDD|GYA->VVI' => 'TDD',
        'GYA->TDD|GYA->CBB' => 'TDD-VVI',
        'GYA->TDD|GYA->LPB' => 'TDD-VVI',
        'TDD->VVI|TDD->CBB' => 'VVI',
        'TDD->VVI|TDD->LPB' => 'VVI',
        'TDD->LPB|TDD->VVI' => 'LPB',
    ];

    /**
     * Analiza un lote de PDFs de pases de abordar (idealmente los de un día) y devuelve
     * una vista previa completa sin modificar la base de datos.
     *
     * @param  array<int, array{path: string, name: string}>  $files
     * @param  string|null  $expectedDate  Fecha seleccionada en la interfaz (YYYY-MM-DD) para advertir si un PDF es de otro día
     */
    public function previewDay(array $files, ?string $expectedDate = null): array
    {
        $parser = new Parser();

        // Precargar catálogos en memoria para rendimiento y validación exacta
        $rutasAll = Ruta::all();
        $rutasByExact = [];
        $rutasByPair = [];
        foreach ($rutasAll as $r) {
            $o = strtoupper(trim((string) $r->origen));
            $d = strtoupper(trim((string) $r->destino));
            $v = strtoupper(trim((string) $r->via));
            $rutasByExact["{$o}|{$d}|{$v}"] = $r;
            $rutasByPair["{$o}->{$d}"][] = $r;
        }

        $tarifasMap = [];
        foreach (Tarifa::without(['ruta', 'claseTarifaria', 'tipoPasajero'])->get() as $t) {
            $tarifasMap["{$t->ruta_id}-{$t->clase_tarifaria_id}-{$t->tipo_pasajero_id}"] = round((float) $t->precio_boleto, 2);
        }

        $clasesById = ClaseTarifaria::all()->keyBy('id');
        $tiposById = TipoPasajero::all()->keyBy('id');

        $parsedFlights = [];
        $globalWarnings = [];
        $globalErrors = [];
        $seenFlightKeys = [];
        $datesFound = [];

        foreach ($files as $fileInfo) {
            $path = $fileInfo['path'] ?? '';
            $name = $fileInfo['name'] ?? basename($path);

            if (!is_string($path) || !is_file($path)) {
                $globalErrors[] = "[{$name}] No se pudo acceder al archivo temporal.";
                continue;
            }

            $parsed = $this->parseSinglePdf($parser, $path, $name);

            if (!empty($parsed['error'])) {
                $globalErrors[] = "[{$name}] {$parsed['error']}";
                $parsedFlights[] = [
                    'archivo' => $name,
                    'status' => 'error',
                    'error' => $parsed['error'],
                    'vuelo' => $parsed['vuelo'] ?? '—',
                    'fecha' => $parsed['fecha'] ?? null,
                    'hora' => $parsed['hora'] ?? null,
                    'v_ori' => $parsed['v_ori'] ?? null,
                    'v_dst' => $parsed['v_dst'] ?? null,
                    'tramo' => ($parsed['v_ori'] && $parsed['v_dst']) ? "{$parsed['v_ori']} → {$parsed['v_dst']}" : '—',
                    'propios_count' => 0,
                    'inf_propios' => 0,
                    'transito_seated' => 0,
                    'inf_transito' => 0,
                    'asientos_ocupados' => 0,
                    'ocupacion_pct' => 0.0,
                    'ingreso_estimado' => 0.0,
                    'desglose' => [],
                    'detalle_transito' => null,
                    'detalles' => [],
                    'missing_tarifas' => [],
                    'unparsed' => $parsed['unparsed'] ?? [],
                    'phys_ruta_id' => null,
                    'existing_vuelo_id' => null,
                    'existing_pax' => null,
                ];
                continue;
            }

            $fecha = $parsed['fecha'];
            $vueloNum = $parsed['vuelo'];
            $vOri = $parsed['v_ori'];
            $vDst = $parsed['v_dst'];
            $physPair = "{$vOri}->{$vDst}";
            $datesFound[$fecha] = true;

            if ($expectedDate && $fecha !== $expectedDate) {
                $globalWarnings[] = "[{$name}] La fecha interna del PDF ({$fecha}) es distinta al día seleccionado ({$expectedDate}).";
            }

            // Detectar duplicado dentro del mismo lote
            $batchKey = "{$fecha}|{$vueloNum}|{$vOri}|{$vDst}";
            $isDuplicate = isset($seenFlightKeys[$batchKey]);
            $seenFlightKeys[$batchKey] = true;
            if ($isDuplicate) {
                $globalWarnings[] = "[{$name}] PDF duplicado detectado en el lote (Vuelo {$vueloNum} {$physPair} del {$fecha}). Se omitirá automáticamente.";
            }

            // Buscar ruta física directa en BD
            $physRuta = $rutasByExact["{$vOri}|{$vDst}|DIRECTO"] ?? null;
            if (!$physRuta) {
                $globalWarnings[] = "[{$name}] El tramo físico directo {$physPair} aún no existe en Rutas; se creará automáticamente al importar.";
            }

            // Verificar si el vuelo ya existe en BD
            $existingVuelo = null;
            if ($physRuta) {
                $existingVuelo = Vuelo::whereDate('fecha_operacion', $fecha)
                    ->where('numero_vuelo', $vueloNum)
                    ->where('ruta_id', $physRuta->id)
                    ->where('es_conexion_virtual', false)
                    ->first();
            }

            // Clasificar pasajeros propios por (ruta_comercial_id, clase_id, tipo_id)
            $groupedDetalles = [];
            $desgloseMap = [];
            $missingTarifas = [];
            $ingresoEstimado = 0.0;
            $infPropios = 0;

            foreach ($parsed['propios'] as $p) {
                $pair = "{$p['ori']}->{$p['dst']}";
                $rutaComercial = $this->resolveCommercialRoute(
                    $physPair,
                    $p['ori'],
                    $p['dst'],
                    $rutasByExact,
                    $rutasByPair
                );

                [$claseId, $tipoId] = $this->parseTarifaCode($p['tarifa']);

                if ($tipoId === 3) {
                    $infPropios++;
                }

                if (!$claseId) {
                    $parsed['unparsed'][] = "Tarifa sin clase mapeada: {$p['tarifa']} (PNR {$p['pnr']}, {$pair})";
                    continue;
                }

                $rComId = $rutaComercial?->id;
                $rComLabel = $rutaComercial
                    ? "{$rutaComercial->origen}→{$rutaComercial->destino}"
                    : "{$p['ori']}→{$p['dst']}";
                $rComVia = $rutaComercial ? strtoupper((string) $rutaComercial->via) : 'DIRECTO';

                $desgloseKey = $rComId ? "id:{$rComId}" : "pair:{$pair}";
                if (!isset($desgloseMap[$desgloseKey])) {
                    $desgloseMap[$desgloseKey] = [
                        'label' => $rComLabel,
                        'via' => $rComVia,
                        'es_directo' => ($pair === $physPair),
                        'pax' => 0,
                    ];
                }
                $desgloseMap[$desgloseKey]['pax']++;

                $precio = null;
                if ($rComId) {
                    $tKey = "{$rComId}-{$claseId}-{$tipoId}";
                    if (array_key_exists($tKey, $tarifasMap)) {
                        $precio = $tarifasMap[$tKey];
                        $ingresoEstimado += $precio;
                    } else {
                        $cLetra = $clasesById[$claseId]->letra ?? "#{$claseId}";
                        $tCod = $tiposById[$tipoId]->codigo ?? "#{$tipoId}";
                        $mk = "{$rComLabel} ({$rComVia}) · Clase {$cLetra} · {$tCod}";
                        $missingTarifas[$mk] = ($missingTarifas[$mk] ?? 0) + 1;
                    }
                } else {
                    $cLetra = $clasesById[$claseId]->letra ?? "#{$claseId}";
                    $tCod = $tiposById[$tipoId]->codigo ?? "#{$tipoId}";
                    $mk = "{$pair} (Ruta nueva) · Clase {$cLetra} · {$tCod}";
                    $missingTarifas[$mk] = ($missingTarifas[$mk] ?? 0) + 1;
                }

                $dKey = ($rComId ?? "NEW:{$pair}") . "-{$claseId}-{$tipoId}";
                if (!isset($groupedDetalles[$dKey])) {
                    $groupedDetalles[$dKey] = [
                        'ruta_comercial_id' => $rComId,
                        'ruta_ori' => $p['ori'],
                        'ruta_dst' => $p['dst'],
                        'ruta_via' => $rComVia,
                        'clase_tarifaria_id' => $claseId,
                        'tipo_pasajero_id' => $tipoId,
                        'cantidad' => 0,
                        'precio_unitario' => $precio,
                    ];
                }
                $groupedDetalles[$dKey]['cantidad']++;
            }

            // Ordenar desglose (directo primero, luego conexiones por pax desc)
            uasort($desgloseMap, function ($a, $b) {
                if ($a['es_directo'] !== $b['es_directo']) {
                    return $a['es_directo'] ? -1 : 1;
                }
                return $b['pax'] <=> $a['pax'];
            });

            // Tránsito sentado (excluyendo INF en tránsito para no inflar ocupación)
            $seatedTransito = [];
            $infTransito = 0;
            foreach ($parsed['transito'] as $tr) {
                [, $trTipoId] = $this->parseTarifaCode($tr['tarifa']);
                if ($trTipoId === 3) {
                    $infTransito++;
                } else {
                    $seatedTransito[] = $tr;
                }
            }

            $trCounts = [];
            foreach ($seatedTransito as $tr) {
                $trCounts[$tr['ori']] = ($trCounts[$tr['ori']] ?? 0) + 1;
            }
            $detalleTransito = null;
            if (count($trCounts) === 1) {
                $oriKey = array_key_first($trCounts);
                $detalleTransito = "vienen de {$oriKey}";
            } elseif (count($trCounts) > 1) {
                $parts = [];
                foreach ($trCounts as $oriKey => $cnt) {
                    $parts[] = "{$cnt} {$oriKey}";
                }
                $detalleTransito = implode(' + ', $parts);
            }

            $propiosCount = count($parsed['propios']);
            $transitoSeatedCount = count($seatedTransito);
            $asientosOcupados = max(0, $propiosCount - $infPropios) + $transitoSeatedCount;
            $ocupPct = round(($asientosOcupados / 70) * 100, 1);

            if (!empty($parsed['unparsed'])) {
                $globalWarnings[] = "[{$name}] {$vueloNum} ({$physPair}): " . count($parsed['unparsed']) . ' línea(s) no se pudieron interpretar automáticamente.';
            }
            if (!empty($missingTarifas)) {
                $sumMissing = array_sum($missingTarifas);
                $globalWarnings[] = "[{$name}] {$vueloNum} ({$physPair}): {$sumMissing} PAX sin tarifa configurada en la matriz (" . implode('; ', array_keys($missingTarifas)) . ').';
            }
            if ($asientosOcupados > 70) {
                $globalWarnings[] = "[{$name}] {$vueloNum} ({$physPair}): {$asientosOcupados} asientos ocupados (supera 70, revisar PDF).";
            }

            $status = $isDuplicate ? 'duplicate' : ($existingVuelo ? 'exists' : 'new');

            $parsedFlights[] = [
                'archivo' => $name,
                'status' => $status,
                'error' => null,
                'vuelo' => $vueloNum,
                'fecha' => $fecha,
                'hora' => $parsed['hora'],
                'v_ori' => $vOri,
                'v_dst' => $vDst,
                'tramo' => "{$vOri} → {$vDst}",
                'propios_count' => $propiosCount,
                'inf_propios' => $infPropios,
                'transito_seated' => $transitoSeatedCount,
                'inf_transito' => $infTransito,
                'asientos_ocupados' => $asientosOcupados,
                'ocupacion_pct' => $ocupPct,
                'ingreso_estimado' => round($ingresoEstimado, 2),
                'desglose' => array_values($desgloseMap),
                'detalle_transito' => $detalleTransito,
                'detalles' => array_values($groupedDetalles),
                'missing_tarifas' => $missingTarifas,
                'unparsed' => $parsed['unparsed'],
                'phys_ruta_id' => $physRuta?->id,
                'existing_vuelo_id' => $existingVuelo?->id,
                'existing_pax' => $existingVuelo ? (int) $existingVuelo->total_pax : null,
            ];
        }

        // Ordenar cronológicamente (fecha, hora, número de vuelo)
        usort($parsedFlights, function ($a, $b) {
            return [$a['fecha'] ?? '9999', $a['hora'] ?? '99', $a['vuelo'] ?? '']
                <=> [$b['fecha'] ?? '9999', $b['hora'] ?? '99', $b['vuelo'] ?? ''];
        });

        if (count($datesFound) > 1) {
            $datesList = implode(', ', array_keys($datesFound));
            $globalWarnings[] = "Los PDFs subidos corresponden a más de una fecha ({$datesList}). Verifique si desea importarlos juntos.";
        }

        // Calcular totales de vuelos válidos no duplicados
        $validFlights = array_filter($parsedFlights, fn ($f) => in_array($f['status'], ['new', 'exists'], true));
        $newCount = count(array_filter($parsedFlights, fn ($f) => $f['status'] === 'new'));
        $existsCount = count(array_filter($parsedFlights, fn ($f) => $f['status'] === 'exists'));
        $dupCount = count(array_filter($parsedFlights, fn ($f) => $f['status'] === 'duplicate'));
        $errCount = count(array_filter($parsedFlights, fn ($f) => $f['status'] === 'error'));

        $totVuelos = count($validFlights);
        $totPropios = array_sum(array_column($validFlights, 'propios_count'));
        $totInfPropios = array_sum(array_column($validFlights, 'inf_propios'));
        $totTransito = array_sum(array_column($validFlights, 'transito_seated'));
        $totAsientos = array_sum(array_column($validFlights, 'asientos_ocupados'));
        $totIngreso = round(array_sum(array_column($validFlights, 'ingreso_estimado')), 2);
        $totUnparsed = array_sum(array_map(fn ($f) => count($f['unparsed']), $validFlights));
        $totCap = $totVuelos * 70;
        $occGlobal = $totCap > 0 ? round(($totAsientos / $totCap) * 100, 1) : 0.0;

        $sortedDates = array_keys($datesFound);
        sort($sortedDates);

        return [
            'flights' => $parsedFlights,
            'dates_found' => $sortedDates,
            'primary_date' => $sortedDates[0] ?? $expectedDate,
            'warnings' => $globalWarnings,
            'errors' => $globalErrors,
            'totals' => [
                'files' => count($files),
                'valid' => $totVuelos,
                'new' => $newCount,
                'exists' => $existsCount,
                'duplicates' => $dupCount,
                'errors' => $errCount,
                'propios' => $totPropios,
                'inf_propios' => $totInfPropios,
                'transito' => $totTransito,
                'asientos' => $totAsientos,
                'capacidad' => $totCap,
                'ocupacion_pct' => $occGlobal,
                'ingreso' => $totIngreso,
                'unparsed' => $totUnparsed,
            ],
        ];
    }

    /**
     * Inserta (o actualiza si $overwriteExisting es true) los vuelos de una vista previa
     * en una única transacción atómica, preservando combustible vinculado en vuelos existentes.
     */
    public function importPreview(array $preview, bool $overwriteExisting = false): array
    {
        $created = 0;
        $updated = 0;
        $skipped = 0;
        $totalPropios = 0;
        $totalInfantes = 0;
        $totalTransito = 0;
        $totalIngreso = 0.0;

        DB::transaction(function () use (
            $preview,
            $overwriteExisting,
            &$created,
            &$updated,
            &$skipped,
            &$totalPropios,
            &$totalInfantes,
            &$totalTransito,
            &$totalIngreso
        ) {
            foreach ($preview['flights'] ?? [] as $fl) {
                $status = $fl['status'] ?? 'error';
                if ($status === 'error' || $status === 'duplicate') {
                    $skipped++;
                    continue;
                }

                // Asegurar ruta física directa en BD
                $physRutaId = $fl['phys_ruta_id'];
                if (!$physRutaId) {
                    $rutaFis = Ruta::firstOrCreate(
                        [
                            'origen' => strtoupper($fl['v_ori']),
                            'destino' => strtoupper($fl['v_dst']),
                            'via' => 'DIRECTO',
                        ],
                        ['sort_order' => 0]
                    );
                    $physRutaId = $rutaFis->id;
                }

                // Re-verificar existencia en BD dentro de la transacción
                $existing = Vuelo::whereDate('fecha_operacion', $fl['fecha'])
                    ->where('numero_vuelo', $fl['vuelo'])
                    ->where('ruta_id', $physRutaId)
                    ->where('es_conexion_virtual', false)
                    ->first();

                if ($existing && !$overwriteExisting) {
                    $skipped++;
                    continue;
                }

                if ($existing) {
                    // Actualizar en sitio para conservar ID y cualquier registro de combustible vinculado
                    $existing->hora_despegue = $fl['hora'];
                    $existing->pax_transito = (int) $fl['transito_seated'];
                    $existing->detalle_transito = $fl['detalle_transito'];
                    $existing->save();

                    DetalleVueloPasajero::where('vuelo_id', $existing->id)->delete();
                    $vuelo = $existing;
                    $updated++;
                } else {
                    $vuelo = Vuelo::create([
                        'numero_vuelo' => $fl['vuelo'],
                        'tipo_vuelo' => 'comercial',
                        'hora_despegue' => $fl['hora'],
                        'ruta_id' => $physRutaId,
                        'fecha_operacion' => $fl['fecha'],
                        'total_pax' => 0,
                        'pax_infantes' => 0,
                        'pax_transito' => (int) $fl['transito_seated'],
                        'detalle_transito' => $fl['detalle_transito'],
                        'es_conexion_virtual' => false,
                        'ingreso_total' => 0.00,
                    ]);
                    $created++;
                }

                foreach ($fl['detalles'] as $det) {
                    $rComId = $det['ruta_comercial_id'];
                    if (!$rComId) {
                        $rNew = Ruta::firstOrCreate(
                            [
                                'origen' => strtoupper($det['ruta_ori']),
                                'destino' => strtoupper($det['ruta_dst']),
                                'via' => strtoupper($det['ruta_via'] ?: 'DIRECTO'),
                            ],
                            ['sort_order' => 0]
                        );
                        $rComId = $rNew->id;
                    }

                    // DetalleVueloPasajero::saving() congelará automáticamente precio_unitario vigente si viene null
                    DetalleVueloPasajero::create([
                        'vuelo_id' => $vuelo->id,
                        'ruta_comercial_id' => $rComId,
                        'clase_tarifaria_id' => (int) $det['clase_tarifaria_id'],
                        'tipo_pasajero_id' => (int) $det['tipo_pasajero_id'],
                        'cantidad' => (int) $det['cantidad'],
                        'precio_unitario' => $det['precio_unitario'],
                    ]);
                }

                $vuelo->unsetRelation('detalleVueloPasajeros');
                $vuelo->load('detalleVueloPasajeros.tipoPasajero');
                $vuelo->calcularTotales();
                $vuelo->refresh();

                $totalPropios += (int) $vuelo->total_pax;
                $totalInfantes += (int) $vuelo->pax_infantes;
                $totalTransito += (int) $vuelo->pax_transito;
                $totalIngreso += (float) $vuelo->ingreso_total;
            }
        });

        return [
            'created' => $created,
            'updated' => $updated,
            'skipped' => $skipped,
            'total_propios' => $totalPropios,
            'total_infantes' => $totalInfantes,
            'total_transito' => $totalTransito,
            'total_ingreso' => round($totalIngreso, 2),
            'target_date' => $preview['primary_date'] ?? null,
        ];
    }

    /**
     * Extrae encabezado, tramo físico y filas de pasajeros de un PDF individual.
     */
    protected function parseSinglePdf(Parser $parser, string $path, string $fileName): array
    {
        try {
            $pdf = $parser->parseFile($path);
            $text = $pdf->getText();
        } catch (\Throwable $e) {
            return ['error' => 'No se pudo leer el PDF: ' . $e->getMessage()];
        }

        if (!preg_match('/REPORTE\s+GENERAL\s+DEL\s+VUELO\s+(\S+)/iu', $text, $mVuelo)) {
            return ['error' => 'No se encontró el encabezado "REPORTE GENERAL DEL VUELO".'];
        }
        if (!preg_match('/Fecha\s+de\s+Salida:\s*([0-9\/]+\s+[0-9:]+)/iu', $text, $mFecha)) {
            return ['error' => 'No se encontró la "Fecha de Salida" en el PDF.'];
        }

        $vuelo = trim($mVuelo[1]);
        $fechaRaw = trim($mFecha[1]);
        try {
            $dt = Carbon::createFromFormat('d/m/Y H:i', $fechaRaw);
        } catch (\Throwable $e) {
            return ['error' => "Formato de fecha inválido en el PDF: {$fechaRaw}"];
        }

        // Extraer tramo físico del nombre del archivo (ej. "715 CBB-VVI.pdf", "706 VVILPB.pdf", "8718GYA-TDD.pdf")
        $stem = strtoupper((string) pathinfo($fileName, PATHINFO_FILENAME));
        $stemClean = preg_replace('/^\s*\d+\s*/', '', $stem);
        if (!preg_match('/([A-Z]{3})\s*[-–_\s]?\s*([A-Z]{3})/', (string) $stemClean, $mTr)) {
            return [
                'error' => "No se pudo identificar el tramo físico (ej. CBB-VVI) en el nombre de archivo \"{$fileName}\".",
                'vuelo' => $vuelo,
                'fecha' => $dt->format('Y-m-d'),
                'hora' => $dt->format('H:i:00'),
                'v_ori' => null,
                'v_dst' => null,
            ];
        }
        $vOri = $mTr[1];
        $vDst = $mTr[2];

        // Normalizar líneas y reconstruir filas envueltas:
        // smalot/pdfparser puede omitir espacios entre No/ORIGEN/DESTINO/PNR/PASAJERO (ej. "6VVI CBB ZMSTAECADIMA")
        $rawLines = preg_split('/\R/u', $text) ?: [];
        $filas = [];

        $rowStartRe = '/^(\d{1,3})\s*([A-Z]{3})\s*([A-Z]{3})\s*([A-Z0-9]{6})\s*(.*)$/';

        foreach ($rawLines as $raw) {
            $line = trim((string) preg_replace('/\s+/u', ' ', $raw));
            if ($line === '') {
                continue;
            }
            if ($this->shouldSkipLine($line)) {
                continue;
            }
            if (preg_match($rowStartRe, $line, $mStart) && (int) $mStart[1] >= 1 && (int) $mStart[1] <= 150) {
                $filas[] = $line;
            } elseif (!empty($filas)) {
                $filas[count($filas) - 1] .= ' ' . $line;
            }
        }

        $propios = [];
        $transito = [];
        $unparsed = [];
        $seenNos = [];

        // Gramática exacta de códigos de tarifa TAMEP (permite que el nombre quede pegado al inicio, ej. "EDWINBONE WAYADT" o "ANITAPTAMEP-PCADT")
        $knownTarifaRe = '/((?:[BHKLMNOPQTUVWX]TAMEP-X?(?:PG|PS|PC|TS)|[BX]ONE\s+WAY|BCHD|BINF|SSENIOR|SDISC|ISERV|IFAB|IVAC(?:-X)?)(?:ADT|CHD|INF))(?:\s+|(?=[0-9+]))/i';
        // Respaldo genérico si en el futuro aparece un nuevo prefijo tarifario
        $fallbackTarifaRe = '/\s+((?:[A-Z0-9]+(?:-[A-Z0-9]+)+|[A-Z0-9]+(?:\s+WAY)?)(?:ADT|CHD|INF))\s+(\S+)/';

        foreach ($filas as $f) {
            if (!preg_match($rowStartRe, $f, $m)) {
                continue;
            }
            $no = (int) $m[1];
            $ori = $m[2];
            $dst = $m[3];
            $pnr = $m[4];
            $resto = $m[5];
            $seenNos[$no] = true;

            // Unir guiones partidos por salto de línea (ej. "KTAMEP- PSADT" -> "KTAMEP-PSADT")
            $restoNorm = (string) preg_replace('/-\s+/', '-', $resto);
            $restoNorm = (string) preg_replace('/\s+/', ' ', trim($restoNorm));

            $tarifa = null;
            if (preg_match($knownTarifaRe, $restoNorm, $mt)) {
                $tarifa = strtoupper(trim((string) preg_replace('/\s+/', ' ', $mt[1])));
            } elseif (preg_match($fallbackTarifaRe, ' ' . $restoNorm, $mt2)) {
                $tarifa = strtoupper(trim((string) preg_replace('/\s+/', ' ', $mt2[1])));
            } else {
                $unparsed[] = $f;
                continue;
            }

            $rec = [
                'no' => $no,
                'ori' => $ori,
                'dst' => $dst,
                'pnr' => $pnr,
                'tarifa' => $tarifa,
            ];

            if ($ori === $vOri) {
                $propios[] = $rec;
            } else {
                $transito[] = $rec;
            }
        }

        // Auditoría automática de correlatividad (1..N) para nunca perder un pasajero en silencio
        if (!empty($seenNos)) {
            $maxNo = max(array_keys($seenNos));
            $missingNos = [];
            for ($n = 1; $n <= $maxNo; $n++) {
                if (!isset($seenNos[$n])) {
                    $missingNos[] = $n;
                }
            }
            if (!empty($missingNos)) {
                $unparsed[] = 'Salto de numeración en el PDF — faltan fila(s): #' . implode(', #', $missingNos);
            }
        }

        return [
            'error' => null,
            'vuelo' => $vuelo,
            'fecha' => $dt->format('Y-m-d'),
            'hora' => $dt->format('H:i:00'),
            'v_ori' => $vOri,
            'v_dst' => $vDst,
            'propios' => $propios,
            'transito' => $transito,
            'unparsed' => $unparsed,
        ];
    }

    protected function shouldSkipLine(string $line): bool
    {
        $upper = strtoupper($line);
        foreach ([
            'REPORTE GENERAL',
            'FECHA DE SALIDA',
            'FECHA DE IMPRESION',
            'FECHA DE IMPRESIÓN',
            'LISTA DE PASES',
            'NOORIGEN',
            'NO ORIGEN',
            'ABOUT:BLANK',
            'OBSERVACIO',
        ] as $prefix) {
            if (str_starts_with($upper, $prefix)) {
                return true;
            }
        }

        // Cabecera Chrome de fecha/hora ("14/12/26, 09:20") o paginación ("1/2", "2/2")
        if (preg_match('/^\d{2}\/\d{2}\/\d{2,4},\s*\d{2}:\d{2}\b/', $line)) {
            return true;
        }
        if (preg_match('/^\d+\/\d+$/', $line)) {
            return true;
        }

        return false;
    }

    /**
     * Resuelve la ruta comercial exacta del boleto (directa o con escala específica según el tramo físico).
     */
    protected function resolveCommercialRoute(
        string $physPair,
        string $ori,
        string $dst,
        array $rutasByExact,
        array $rutasByPair
    ): ?Ruta {
        $ori = strtoupper($ori);
        $dst = strtoupper($dst);
        $pair = "{$ori}->{$dst}";

        // 1. Si el boleto coincide con el tramo físico del vuelo, es la ruta DIRECTA
        if ($pair === $physPair) {
            return $rutasByExact["{$ori}|{$dst}|DIRECTO"] ?? ($rutasByPair[$pair][0] ?? null);
        }

        // 2. Regla explícita de escala según el tramo físico que aborda el pasajero
        $ruleKey = "{$physPair}|{$pair}";
        if (isset(self::STOPOVER_RULES[$ruleKey])) {
            $via = self::STOPOVER_RULES[$ruleKey];
            if (isset($rutasByExact["{$ori}|{$dst}|{$via}"])) {
                return $rutasByExact["{$ori}|{$dst}|{$via}"];
            }
        }

        // 3. Fallback: preferir ruta directa si existe, o la primera ruta con escala registrada para ese par
        if (isset($rutasByExact["{$ori}|{$dst}|DIRECTO"])) {
            return $rutasByExact["{$ori}|{$dst}|DIRECTO"];
        }

        return $rutasByPair[$pair][0] ?? null;
    }

    /**
     * Mapea el código de tarifa del PDF (ej. BONE WAYADT, XONE WAYADT, KTAMEP-PSINF, SSENIORADT, ISERVADT, IFABADT, IVACADT)
     * a [clase_tarifaria_id, tipo_pasajero_id].
     *
     * @return array{0: ?int, 1: int}
     */
    public function parseTarifaCode(string $code): array
    {
        $u = strtoupper(trim($code));
        $letra = substr($u, 0, 1);
        $claseId = self::LETRA_TO_CLASE_ID[$letra] ?? null;

        if (str_contains($u, 'SENIOR')) {
            return [$claseId, 4]; // SENIOR
        }
        if (str_contains($u, 'DISC')) {
            return [$claseId, 5]; // DISC
        }
        if ($letra === 'I' && str_contains($u, 'VAC')) {
            return [$claseId, 10]; // VAC
        }
        if ($letra === 'I' && str_contains($u, 'FAB')) {
            return [$claseId, 6]; // E. MAYOR
        }
        if ($letra === 'I') {
            return [$claseId, 8]; // T. S (ISERV)
        }
        if (str_ends_with($u, 'INF')) {
            return [$claseId, 3]; // INF
        }
        if (str_ends_with($u, 'CHD')) {
            return [$claseId, 2]; // CHD
        }

        return [$claseId, 1]; // ADT
    }
}
