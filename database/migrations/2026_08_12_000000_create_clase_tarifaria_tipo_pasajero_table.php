<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('clase_tarifaria_tipo_pasajero', function (Blueprint $table) {
            $table->foreignId('clase_tarifaria_id')->constrained('clases_tarifarias')->cascadeOnDelete();
            $table->foreignId('tipo_pasajero_id')->constrained('tipos_pasajeros')->cascadeOnDelete();
            $table->primary(['clase_tarifaria_id', 'tipo_pasajero_id'], 'clase_tipo_pasajero_primary');
        });

        // Poblado automático basado en las tarifas existentes en el sistema
        $tarifasExistentes = DB::table('tarifas')
            ->select('clase_tarifaria_id', 'tipo_pasajero_id')
            ->whereNotNull('clase_tarifaria_id')
            ->whereNotNull('tipo_pasajero_id')
            ->distinct()
            ->get();

        foreach ($tarifasExistentes as $tarifa) {
            DB::table('clase_tarifaria_tipo_pasajero')->insertOrIgnore([
                'clase_tarifaria_id' => $tarifa->clase_tarifaria_id,
                'tipo_pasajero_id' => $tarifa->tipo_pasajero_id,
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('clase_tarifaria_tipo_pasajero');
    }
};
