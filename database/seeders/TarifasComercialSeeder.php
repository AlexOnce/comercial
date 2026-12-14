<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TarifasComercialSeeder extends Seeder
{
    public function run(): void
    {
        // --- 1. RUTAS -------------------------------------------------------
        $rutas = [
            ['origen' => 'CBB', 'via' => 'DIRECTO', 'destino' => 'LPB'],
            ['origen' => 'CBB', 'via' => 'DIRECTO', 'destino' => 'VVI'],
            ['origen' => 'CBB', 'via' => 'DIRECTO', 'destino' => 'CIJ'],
            ['origen' => 'LPB', 'via' => 'DIRECTO', 'destino' => 'CBB'],
            ['origen' => 'LPB', 'via' => 'DIRECTO', 'destino' => 'VVI'],
            ['origen' => 'LPB', 'via' => 'DIRECTO', 'destino' => 'CIJ'],
            ['origen' => 'VVI', 'via' => 'DIRECTO', 'destino' => 'CBB'],
            ['origen' => 'VVI', 'via' => 'DIRECTO', 'destino' => 'LPB'],
            ['origen' => 'VVI', 'via' => 'DIRECTO', 'destino' => 'CIJ'],
            ['origen' => 'CIJ', 'via' => 'DIRECTO', 'destino' => 'LPB'],
            ['origen' => 'CIJ', 'via' => 'DIRECTO', 'destino' => 'VVI'],
            ['origen' => 'CIJ', 'via' => 'DIRECTO', 'destino' => 'CBB'],
        ];
        foreach ($rutas as $index => $r) {
            DB::table('rutas')->updateOrInsert(
                ['origen' => $r['origen'], 'destino' => $r['destino']],
                array_merge($r, [
                    'sort_order' => $index + 1,
                    'created_at' => now(),
                    'updated_at' => now()
                ])
            );
        }

        // --- 2. GRUPOS TARIFARIOS (FK requerida por clases_tarifarias) ------
        $gruposNombres = ['Pelican Gold', 'Pelican Silver', 'Pelican Copper', 'Descuento'];
        foreach ($gruposNombres as $index => $gn) {
            DB::table('grupos_tarifarios')->updateOrInsert(
                ['nombre' => $gn],
                ['nombre' => $gn, 'sort' => $index + 1, 'created_at' => now(), 'updated_at' => now()]
            );
        }
        $gold   = DB::table('grupos_tarifarios')->where('nombre', 'Pelican Gold')->first();
        $silver = DB::table('grupos_tarifarios')->where('nombre', 'Pelican Silver')->first();
        $copper = DB::table('grupos_tarifarios')->where('nombre', 'Pelican Copper')->first();
        $desc   = DB::table('grupos_tarifarios')->where('nombre', 'Descuento')->first();

        // --- 3. CLASES TARIFARIAS -------------------------------------------
        $clases = [
            [$gold->id,   'B', 'Pelican Gold B'],
            [$gold->id,   'H', 'Pelican Gold H'],
            [$silver->id, 'K', 'Pelican Silver K'],
            [$silver->id, 'L', 'Pelican Silver L'],
            [$silver->id, 'M', 'Pelican Silver M'],
            [$silver->id, 'N', 'Pelican Silver N'],
            [$silver->id, 'O', 'Pelican Silver O'],
            [$copper->id, 'P', 'Pelican Copper P'],
            [$copper->id, 'Q', 'Pelican Copper Q'],
            [$copper->id, 'T', 'Pelican Copper T'],
            [$copper->id, 'U', 'Pelican Copper U'],
            [$copper->id, 'V', 'Pelican Copper V'],
            [$copper->id, 'W', 'Pelican Copper W'],
            [$desc->id,   'S', 'Descuento S'],
        ];
        foreach ($clases as [$gId, $letra, $nombreMilitar]) {
            DB::table('clases_tarifarias')->updateOrInsert(
                ['letra' => $letra],
                ['grupo_tarifario_id' => $gId, 'letra' => $letra, 'nombre_militar' => $nombreMilitar,
                 'created_at' => now(), 'updated_at' => now()]
            );
        }

        // --- 4. TIPOS DE PASAJERO -------------------------------------------
        $tipos = [
            ['codigo' => 'ADT',    'descripcion' => 'Adulto'],
            ['codigo' => 'CHD',    'descripcion' => 'Nino'],
            ['codigo' => 'INF',    'descripcion' => 'Infante'],
            ['codigo' => 'SENIOR', 'descripcion' => 'Senior'],
            ['codigo' => 'DISC',   'descripcion' => 'Descuento'],
        ];
        foreach ($tipos as $t) {
            DB::table('tipos_pasajeros')->updateOrInsert(
                ['codigo' => $t['codigo']],
                array_merge($t, ['created_at' => now(), 'updated_at' => now()])
            );
        }

        // --- 5. TARIFAS (Ajustado a la tabla comercial de 31 columnas) ------
        $cols = [
            ['B','ADT'], ['B','CHD'], ['B','INF'],
            ['H','ADT'], ['H','CHD'], ['H','INF'],
            ['K','ADT'], ['K','CHD'], ['K','INF'],
            ['L','ADT'], ['L','CHD'], ['L','INF'],
            ['M','ADT'], ['M','CHD'],
            ['N','ADT'], ['N','CHD'],
            ['O','ADT'], ['O','CHD'],
            ['P','ADT'], ['P','CHD'],
            ['Q','ADT'], ['Q','CHD'],
            ['T','ADT'], ['T','CHD'],
            ['U','ADT'], ['U','CHD'],
            ['V','ADT'], ['V','CHD'],
            ['W','ADT'],
            ['S','SENIOR'], ['S','DISC'],
        ];

        // [origen, destino, ...31 montos exactos de la imagen]
        $data = [
            ['CBB','LPB', 539, 269, 53, 511, 261, 52, 486, 252, 49, 459, 243, 46, 431, 234, 405, 223, 377, 211, 349, 200, 324, 189, 297, 175, 270, 162, 243, 148, 216, 323, 269],
            ['CBB','VVI', 698, 348, 69, 663, 338, 66, 628, 325, 64, 593, 314, 59, 559, 302, 524, 287, 488, 274, 454, 259, 420, 243, 383, 228, 348, 209, 314, 193, 279, 418, 348],
            ['CBB','CIJ', 1610, 805, 161, 1530, 780, 153, 1449, 755, 146, 1369, 725, 137, 1288, 695, 1208, 662, 1128, 630, 1046, 597, 967, 560, 886, 522, 806, 483, 725, 443, 645, 965, 805],
            ['LPB','CBB', 539, 269, 53, 511, 261, 52, 486, 252, 49, 459, 243, 46, 431, 234, 405, 223, 377, 211, 349, 200, 324, 189, 297, 175, 270, 162, 243, 148, 216, 323, 269],
            ['LPB','VVI', 1103, 549, 110, 1048, 534, 105, 993, 516, 100, 938, 497, 94, 883, 477, 828, 454, 772, 432, 718, 408, 662, 385, 607, 359, 553, 331, 497, 303, 443, 661, 549],
            ['LPB','CIJ', 1536, 768, 153, 1382, 706, 138, 1229, 638, 123, 1105, 587, 111, 1076, 579, 1001, 552, 897, 502, 803, 459, 760, 440, 702, 415, 606, 363, 553, 337, 502, 920, 768],
            ['VVI','CBB', 698, 348, 69, 663, 338, 66, 628, 325, 64, 593, 314, 59, 559, 302, 524, 287, 488, 274, 454, 259, 420, 243, 383, 228, 348, 209, 314, 193, 279, 418, 348],
            ['VVI','LPB', 1103, 549, 110, 1048, 534, 105, 993, 516, 100, 938, 497, 94, 883, 477, 828, 454, 772, 432, 718, 408, 662, 385, 607, 359, 553, 331, 497, 303, 443, 661, 549],
            ['VVI','CIJ', 1775, 887, 177, 1686, 861, 169, 1598, 832, 161, 1508, 799, 152, 1421, 766, 1331, 732, 1243, 697, 1154, 657, 1065, 618, 976, 576, 888, 532, 799, 488, 710, 1064, 887],
            ['CIJ','LPB', 1536, 768, 153, 1382, 706, 138, 1229, 638, 123, 1105, 587, 111, 1076, 579, 1001, 552, 897, 502, 803, 459, 760, 440, 702, 415, 606, 363, 553, 337, 502, 920, 768],
            ['CIJ','VVI', 1775, 887, 177, 1686, 861, 169, 1598, 832, 161, 1508, 799, 152, 1421, 766, 1331, 732, 1243, 697, 1154, 657, 1065, 618, 976, 576, 888, 532, 799, 488, 710, 1064, 887],
            ['CIJ','CBB', 1610, 805, 161, 1530, 780, 153, 1449, 755, 146, 1369, 725, 137, 1288, 695, 1208, 662, 1128, 630, 1046, 597, 967, 560, 886, 522, 806, 483, 725, 443, 645, 965, 805]
        ];

        foreach ($data as $row) {
            $origen  = array_shift($row);
            $destino = array_shift($row);
            $ruta = DB::table('rutas')->where('origen', $origen)->where('destino', $destino)->first();
            if (!$ruta) continue;

            foreach ($cols as $i => [$clase, $tipo]) {
                $monto = $row[$i] ?? null;
                if ($monto === null) continue;

                $claseObj = DB::table('clases_tarifarias')->where('letra', $clase)->first();
                $tipoObj  = DB::table('tipos_pasajeros')->where('codigo', $tipo)->first();
                if (!$claseObj || !$tipoObj) continue;

                DB::table('tarifas')->updateOrInsert(
                    ['ruta_id' => $ruta->id, 'clase_tarifaria_id' => $claseObj->id, 'tipo_pasajero_id' => $tipoObj->id],
                    ['precio_boleto' => $monto, 'created_at' => now(), 'updated_at' => now()]
                );
            }
        }

        $total = count($data) * count($cols);
        $this->command->info("Listo: " . count($data) . " rutas, ~{$total} tarifas insertadas con datos de imagen.");
    }
}