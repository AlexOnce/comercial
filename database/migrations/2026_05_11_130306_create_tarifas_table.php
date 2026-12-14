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
        Schema::create('tarifas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ruta_id')->constrained('rutas')->cascadeOnDelete();
            $table->foreignId('clase_tarifaria_id')->constrained('clases_tarifarias')->cascadeOnDelete();
            $table->foreignId('tipo_pasajero_id')->constrained('tipos_pasajeros')->cascadeOnDelete();
            $table->decimal('monto_con_a7', 12, 2)->default(0);
            $table->decimal('monto_sin_a7', 12, 2)->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tarifas');
    }
};
