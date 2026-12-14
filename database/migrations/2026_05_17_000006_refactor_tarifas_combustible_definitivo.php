<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tarifas_combustible', function (Blueprint $table) {
            // Eliminar columnas de versiones anteriores si existen
            if (Schema::hasColumn('tarifas_combustible', 'codigo')) {
                $table->dropColumn('codigo');
            }
            if (Schema::hasColumn('tarifas_combustible', 'codigo_ruta')) {
                $table->dropColumn('codigo_ruta');
            }
            if (Schema::hasColumn('tarifas_combustible', 'ruta_id')) {
                $table->dropForeign(['ruta_id']);
                $table->dropColumn('ruta_id');
            }

            // Agregar columnas definitivas si no existen
            if (!Schema::hasColumn('tarifas_combustible', 'origen')) {
                $table->string('origen')->after('id');
            }
            if (!Schema::hasColumn('tarifas_combustible', 'destino')) {
                $table->string('destino')->after('origen');
            }
            if (!Schema::hasColumn('tarifas_combustible', 'precio_por_litro')) {
                $table->decimal('precio_por_litro', 10, 2)->after('destino');
            }
        });

        // Agregar índice único sobre origen+destino si no existe
        try {
            Schema::table('tarifas_combustible', function (Blueprint $table) {
                $table->unique(['origen', 'destino'], 'tarifas_combustible_origen_destino_unique');
            });
        } catch (\Exception $e) {
            // El índice ya existe, no hace nada
        }
    }

    public function down(): void
    {
        Schema::table('tarifas_combustible', function (Blueprint $table) {
            $table->dropColumn(['origen', 'destino', 'precio_por_litro']);
        });
    }
};
