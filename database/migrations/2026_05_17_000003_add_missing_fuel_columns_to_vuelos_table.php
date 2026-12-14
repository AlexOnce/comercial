<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('vuelos', function (Blueprint $table) {
            // Agregamos las columnas faltantes de forma segura verificando si no existen
            if (!Schema::hasColumn('vuelos', 'precio_por_litro')) {
                $table->decimal('precio_por_litro', 10, 2)->nullable()->after('cantidad_suministrada_gls');
            }
            if (!Schema::hasColumn('vuelos', 'combustible_origen')) {
                $table->string('combustible_origen')->nullable()->after('precio_por_litro');
            }
            if (!Schema::hasColumn('vuelos', 'combustible_destino')) {
                $table->string('combustible_destino')->nullable()->after('combustible_origen');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vuelos', function (Blueprint $table) {
            $table->dropColumn(['precio_por_litro', 'combustible_origen', 'combustible_destino']);
        });
    }
};
