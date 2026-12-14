<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tarifas_combustible', function (Blueprint $table) {
            $table->id();
            $table->string('origen');   // Código ICAO de origen (ej: SLCB, SLLP)
            $table->string('destino');  // Código ICAO de destino (ej: SLLP, SLVR)
            $table->decimal('precio_por_litro', 10, 2);
            $table->unique(['origen', 'destino']); // Combinación única de ruta de combustible
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tarifas_combustible');
    }
};
