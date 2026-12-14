<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vuelos', function (Blueprint $table) {
            if (!Schema::hasColumn('vuelos', 'pax_transito')) {
                $table->unsignedSmallInteger('pax_transito')->default(0)->after('total_pax');
            }
            if (!Schema::hasColumn('vuelos', 'detalle_transito')) {
                $table->string('detalle_transito', 255)->nullable()->after('pax_transito');
            }
            if (!Schema::hasColumn('vuelos', 'es_conexion_virtual')) {
                $table->boolean('es_conexion_virtual')->default(false)->index()->after('detalle_transito');
            }
        });

        Schema::table('detalle_vuelo_pasajeros', function (Blueprint $table) {
            if (!Schema::hasColumn('detalle_vuelo_pasajeros', 'ruta_comercial_id')) {
                $table->foreignId('ruta_comercial_id')
                    ->nullable()
                    ->after('vuelo_id')
                    ->constrained('rutas')
                    ->nullOnDelete();

                $table->index(
                    ['vuelo_id', 'ruta_comercial_id', 'clase_tarifaria_id', 'tipo_pasajero_id'],
                    'dvp_vuelo_ruta_clase_tipo_idx'
                );
            }
        });

        // Marcar los registros históricos de vuelos virtuales unidos (ej. 715-8716, 702-703, 715-A)
        // que no corresponden a despegues físicos con combustible, sin alterar sus pasajeros ni ingresos.
        DB::statement("
            UPDATE vuelos v
            LEFT JOIN registros_combustible rc ON rc.vuelo_id = v.id
            SET v.es_conexion_virtual = 1
            WHERE v.tipo_vuelo = 'comercial'
              AND v.numero_vuelo LIKE '%-%'
              AND rc.id IS NULL
        ");
    }

    public function down(): void
    {
        Schema::table('detalle_vuelo_pasajeros', function (Blueprint $table) {
            if (Schema::hasColumn('detalle_vuelo_pasajeros', 'ruta_comercial_id')) {
                $table->dropIndex('dvp_vuelo_ruta_clase_tipo_idx');
                $table->dropConstrainedForeignId('ruta_comercial_id');
            }
        });

        Schema::table('vuelos', function (Blueprint $table) {
            $cols = array_filter(
                ['pax_transito', 'detalle_transito', 'es_conexion_virtual'],
                fn ($c) => Schema::hasColumn('vuelos', $c)
            );
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
