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
        // Clean up duplicate entries keeping only the latest one (highest ID)
        $duplicates = \DB::table('tarifas')
            ->select('ruta_id', 'clase_tarifaria_id', 'tipo_pasajero_id', \DB::raw('MAX(id) as max_id'))
            ->groupBy('ruta_id', 'clase_tarifaria_id', 'tipo_pasajero_id')
            ->havingRaw('COUNT(*) > 1')
            ->get();

        foreach ($duplicates as $duplicate) {
            \DB::table('tarifas')
                ->where('ruta_id', $duplicate->ruta_id)
                ->where('clase_tarifaria_id', $duplicate->clase_tarifaria_id)
                ->where('tipo_pasajero_id', $duplicate->tipo_pasajero_id)
                ->where('id', '<', $duplicate->max_id)
                ->delete();
        }

        Schema::table('tarifas', function (Blueprint $table) {
            // Agregar restricción UNIQUE para evitar duplicados de la misma tarifa
            $table->unique(['ruta_id', 'clase_tarifaria_id', 'tipo_pasajero_id'], 'tarifas_ruta_clase_pasajero_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tarifas', function (Blueprint $table) {
            $table->dropUnique('tarifas_ruta_clase_pasajero_unique');
        });
    }
};
