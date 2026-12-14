<?php

namespace App\Services;

use App\Models\RegistroCombustible;
use App\Models\TarifaCombustible;
use App\Models\Vuelo;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use ZipArchive;

class CombustibleExcelImporter
{
    /**
     * Lista las hojas disponibles en un archivo .xlsx
     */
    public function getSheetNames(string $filePath): array
    {
        $zip = new ZipArchive();
        if ($zip->open($filePath) !== true) {
            throw new \RuntimeException('No se pudo abrir el archivo Excel (.xlsx).');
        }

        try {
            $wbXml = $zip->getFromName('xl/workbook.xml');
            if (!$wbXml) {
                throw new \RuntimeException('Archivo Excel inválido (falta workbook.xml).');
            }

            $wb = new \SimpleXMLElement($wbXml);
            $wb->registerXPathNamespace('m', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
            $sheets = [];
            foreach ($wb->xpath('//m:sheets/m:sheet') as $sh) {
                $name = (string) $sh['name'];
                $sheets[$name] = $name;
            }
            return $sheets;
        } finally {
            $zip->close();
        }
    }

    /**
     * Parsea las filas de recarga de una hoja (o todas) del CUADRO DE CONTROL Excel.
     *
     * @return array<int, array<string, mixed>>
     */
    public function parseSheets(string $filePath, ?string $sheetFilter = null): array
    {
        $zip = new ZipArchive();
        if ($zip->open($filePath) !== true) {
            throw new \RuntimeException('No se pudo abrir el archivo Excel (.xlsx).');
        }

        try {
            // Shared strings
            $sharedStrings = [];
            $ssXml = $zip->getFromName('xl/sharedStrings.xml');
            if ($ssXml) {
                $ss = new \SimpleXMLElement($ssXml);
                $ss->registerXPathNamespace('m', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
                foreach ($ss->xpath('//m:si') as $si) {
                    $si->registerXPathNamespace('m', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
                    $text = '';
                    foreach ($si->xpath('.//m:t') as $t) {
                        $text .= (string) $t;
                    }
                    $sharedStrings[] = $text;
                }
            }

            // Relationships
            $relsXml = $zip->getFromName('xl/_rels/workbook.xml.rels');
            $rels = [];
            if ($relsXml) {
                $relsEl = new \SimpleXMLElement($relsXml);
                foreach ($relsEl->Relationship as $rel) {
                    $rels[(string) $rel['Id']] = (string) $rel['Target'];
                }
            }

            // Workbook sheets
            $wbXml = $zip->getFromName('xl/workbook.xml');
            $wb = new \SimpleXMLElement($wbXml);
            $wb->registerXPathNamespace('m', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');

            $records = [];
            foreach ($wb->xpath('//m:sheets/m:sheet') as $sh) {
                $name = (string) $sh['name'];
                if ($sheetFilter && strcasecmp($name, $sheetFilter) !== 0) {
                    continue;
                }

                $rAttrs = $sh->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships');
                $rid = (string) $rAttrs['id'];
                $target = $rels[$rid] ?? null;
                if (!$target) {
                    continue;
                }
                if (!str_starts_with($target, 'xl/')) {
                    $target = 'xl/' . ltrim($target, '/');
                }

                $sheetXml = $zip->getFromName($target);
                if (!$sheetXml) {
                    continue;
                }

                $sheetRecords = $this->parseWorksheetXml($sheetXml, $sharedStrings, $name);
                $records = array_merge($records, $sheetRecords);
            }

            return $records;
        } finally {
            $zip->close();
        }
    }

    /**
     * Importa los registros parseados hacia registros_combustible.
     * Agrupa automáticamente múltiples facturas del mismo (fecha + vuelo + aeropuerto).
     */
    public function import(string $filePath, ?string $sheetFilter = null, bool $updateExisting = false): array
    {
        $rows = $this->parseSheets($filePath, $sheetFilter);

        // Agrupar filas por (fecha, vuelo, aeropuerto normalizado) para sumar 2das facturas del mismo vuelo
        $grouped = [];
        $skippedNoFlightNum = [];

        foreach ($rows as $row) {
            if (empty($row['fecha']) || $row['litros'] <= 0) {
                continue;
            }
            if (empty($row['vuelo'])) {
                $skippedNoFlightNum[] = $row;
                continue;
            }

            $aeropIata = TarifaCombustible::normalizeIata($row['aerop']);
            $key = $row['fecha'] . '|' . strtoupper(trim($row['vuelo'])) . '|' . $aeropIata;

            if (!isset($grouped[$key])) {
                $grouped[$key] = [
                    'sheet' => $row['sheet'],
                    'fecha' => $row['fecha'],
                    'vuelo' => trim($row['vuelo']),
                    'aerop' => $aeropIata,
                    'facturas' => array_filter([$row['factura']]),
                    'litros' => $row['litros'],
                    'precio' => $row['precio'] > 0 ? $row['precio'] : 10.74,
                    'importe' => $row['importe'],
                ];
            } else {
                $grouped[$key]['litros'] = round($grouped[$key]['litros'] + $row['litros'], 2);
                $grouped[$key]['importe'] = round($grouped[$key]['importe'] + $row['importe'], 2);
                if (!empty($row['factura'])) {
                    $grouped[$key]['facturas'][] = $row['factura'];
                }
            }
        }

        $created = 0;
        $updated = 0;
        $alreadySynced = 0;
        $skippedExistingDiff = 0;
        $unmatchedFlights = [];

        DB::transaction(function () use (
            $grouped,
            $updateExisting,
            &$created,
            &$updated,
            &$alreadySynced,
            &$skippedExistingDiff,
            &$unmatchedFlights
        ) {
            // Cachear vuelos por fecha para rendimiento
            $dates = array_unique(array_column($grouped, 'fecha'));
            $vuelosByDate = Vuelo::with(['ruta', 'registroCombustible'])
                ->whereIn('fecha_operacion', $dates)
                ->get()
                ->groupBy(fn ($v) => $v->fecha_operacion?->format('Y-m-d'));

            foreach ($grouped as $item) {
                $dayFlights = $vuelosByDate->get($item['fecha'], collect());

                // 1) Coincidencia exacta: N° vuelo + aeropuerto de origen
                $match = $dayFlights->first(function ($v) use ($item) {
                    return strcasecmp(trim((string) $v->numero_vuelo), $item['vuelo']) === 0
                        && TarifaCombustible::normalizeIata($v->ruta?->origen) === $item['aerop'];
                });

                // 2) Respaldo: coincidencia exacta de N° vuelo sin origen (ej. chárter sin ruta)
                if (!$match) {
                    $match = $dayFlights->first(
                        fn ($v) => strcasecmp(trim((string) $v->numero_vuelo), $item['vuelo']) === 0
                    );
                }

                // 3) Respaldo para tramos tipo "715-B" cuyo origen coincide con el aeropuerto de recarga
                if (!$match) {
                    $match = $dayFlights->first(function ($v) use ($item) {
                        $num = strtoupper(trim((string) $v->numero_vuelo));
                        $target = strtoupper($item['vuelo']);
                        return str_starts_with($num, $target . '-')
                            && TarifaCombustible::normalizeIata($v->ruta?->origen) === $item['aerop'];
                    });
                }

                if (!$match) {
                    $unmatchedFlights[] = $item;
                    continue;
                }

                $origenIcao = TarifaCombustible::iataToIcao($match->ruta?->origen)
                    ?? TarifaCombustible::iataToIcao($item['aerop'])
                    ?? 'SLLP';
                $destinoIcao = TarifaCombustible::iataToIcao($match->ruta?->destino)
                    ?? $origenIcao;

                $existing = RegistroCombustible::where('vuelo_id', $match->id)->first();

                if ($existing) {
                    $sameLitros = abs(floatval($existing->cantidad_suministrada_gls) - $item['litros']) < 0.01;
                    $samePrecio = abs(floatval($existing->precio_por_litro) - $item['precio']) < 0.01;

                    if ($sameLitros && $samePrecio) {
                        $alreadySynced++;
                    } elseif ($updateExisting) {
                        $existing->cantidad_suministrada_gls = $item['litros'];
                        $existing->precio_por_litro = $item['precio'];
                        $existing->save();
                        $updated++;
                    } else {
                        $skippedExistingDiff++;
                    }
                } else {
                    RegistroCombustible::create([
                        'vuelo_id' => $match->id,
                        'combustible_origen' => $origenIcao,
                        'combustible_destino' => $destinoIcao,
                        'cantidad_suministrada_gls' => $item['litros'],
                        'precio_por_litro' => $item['precio'],
                    ]);
                    $created++;
                }
            }
        });

        return [
            'rows_parsed' => count($rows),
            'grouped_count' => count($grouped),
            'created' => $created,
            'updated' => $updated,
            'already_synced' => $alreadySynced,
            'skipped_existing_diff' => $skippedExistingDiff,
            'skipped_no_flight_num' => count($skippedNoFlightNum),
            'unmatched_flights' => $unmatchedFlights,
        ];
    }

    private function parseWorksheetXml(string $xml, array $sharedStrings, string $sheetName): array
    {
        $sx = new \SimpleXMLElement($xml);
        $sx->registerXPathNamespace('m', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');

        $rows = [];
        foreach ($sx->xpath('//m:sheetData/m:row') as $rowEl) {
            $rnum = (int) $rowEl['r'];
            $rowDict = [];
            foreach ($rowEl->c as $c) {
                $ref = (string) $c['r'];
                $col = preg_replace('/[0-9]/', '', $ref);
                $type = (string) $c['t'];
                $val = null;

                if ($type === 's' && isset($c->v)) {
                    $val = $sharedStrings[(int) $c->v] ?? '';
                } elseif ($type === 'inlineStr' && isset($c->is)) {
                    $val = (string) $c->is->t;
                } elseif (isset($c->v)) {
                    $val = (string) $c->v;
                }

                if ($val !== null && trim($val) !== '') {
                    $rowDict[$col] = trim($val);
                }
            }
            if (!empty($rowDict)) {
                $rows[] = ['r' => $rnum, 'cols' => $rowDict];
            }
        }

        // Detectar fila de encabezados (contiene FECHA)
        $hdr1 = null;
        $hdr2 = null;
        foreach (array_slice($rows, 0, 15) as $idx => $row) {
            $joined = mb_strtoupper(implode(' ', $row['cols']));
            if (str_contains($joined, 'FECHA')) {
                $hdr1 = $row;
                $hdr2 = $rows[$idx + 1] ?? null;
                break;
            }
        }

        if (!$hdr1 || !$hdr2) {
            return [];
        }

        $colFecha = $colVuelo = $colAerop = $colFactura = null;
        foreach ($hdr1['cols'] as $col => $val) {
            $u = mb_strtoupper($val);
            if (str_contains($u, 'FECHA')) {
                $colFecha = $col;
            } elseif (str_contains($u, 'VUELO')) {
                $colVuelo = $col;
            } elseif (str_contains($u, 'AEROP')) {
                $colAerop = $col;
            } elseif (str_contains($u, 'FACTURA')) {
                $colFactura = $col;
            }
        }

        // Ordenar columnas del sub-encabezado de izquierda a derecha
        $hdr2Cols = $hdr2['cols'];
        uksort($hdr2Cols, fn ($a, $b) => $this->colToIndex($a) <=> $this->colToIndex($b));

        $colVol = $colPrecio = $colImporte = null;
        foreach ($hdr2Cols as $col => $val) {
            $u = mb_strtoupper($val);
            if ($colVol === null && (str_contains($u, 'VOL') || str_contains($u, 'LTS'))) {
                $colVol = $col;
            } elseif ($colPrecio === null && str_contains($u, 'PRECIO')) {
                $colPrecio = $col;
            } elseif ($colImporte === null && str_contains($u, 'IMPORTE')) {
                $colImporte = $col;
            }
        }

        if (!$colFecha || !$colVol) {
            return [];
        }

        $parsed = [];
        foreach ($rows as $row) {
            if ($row['r'] <= $hdr2['r']) {
                continue;
            }

            $allText = mb_strtoupper(implode(' ', $row['cols']));
            if (str_contains($allText, 'TOTALES')) {
                break;
            }

            $rawFecha = $row['cols'][$colFecha] ?? null;
            $litros = $this->toFloat($row['cols'][$colVol] ?? 0);
            if (!$rawFecha && $litros <= 0) {
                continue;
            }

            $fecha = $this->parseExcelDate($rawFecha);
            if (!$fecha || $litros <= 0) {
                continue;
            }

            $precio = $colPrecio ? $this->toFloat($row['cols'][$colPrecio] ?? 10.74) : 10.74;
            $importe = $colImporte ? $this->toFloat($row['cols'][$colImporte] ?? 0) : round($litros * $precio, 2);

            $parsed[] = [
                'sheet' => $sheetName,
                'row' => $row['r'],
                'fecha' => $fecha,
                'vuelo' => $colVuelo ? trim((string) ($row['cols'][$colVuelo] ?? '')) : '',
                'aerop' => $colAerop ? trim((string) ($row['cols'][$colAerop] ?? '')) : '',
                'factura' => $colFactura ? trim((string) ($row['cols'][$colFactura] ?? '')) : '',
                'litros' => round($litros, 2),
                'precio' => round($precio > 0 ? $precio : 10.74, 2),
                'importe' => round($importe, 2),
            ];
        }

        return $parsed;
    }

    private function colToIndex(string $col): int
    {
        $n = 0;
        for ($i = 0; $i < strlen($col); $i++) {
            $n = $n * 26 + (ord($col[$i]) - ord('A') + 1);
        }
        return $n;
    }

    private function toFloat($val): float
    {
        if (is_numeric($val)) {
            return (float) $val;
        }
        $clean = str_replace([',', ' '], '', (string) $val);
        return is_numeric($clean) ? (float) $clean : 0.0;
    }

    private function parseExcelDate(?string $val): ?string
    {
        if (!$val) {
            return null;
        }

        if (is_numeric($val)) {
            $num = (float) $val;
            if ($num >= 40000 && $num <= 60000) {
                return Carbon::create(1899, 12, 30)->addDays((int) round($num))->format('Y-m-d');
            }
            return null;
        }

        if (preg_match('/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{2,4})$/', trim($val), $m)) {
            $y = (int) $m[3];
            if ($y < 100) {
                $y += 2000;
            }
            return sprintf('%04d-%02d-%02d', $y, (int) $m[2], (int) $m[1]);
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', trim($val))) {
            return trim($val);
        }

        return null;
    }
}
