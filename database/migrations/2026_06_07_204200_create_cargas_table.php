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
        Schema::create('cargas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ruta_id')->constrained('rutas')->cascadeOnDelete();
            $table->integer('anio');
            $table->integer('mes');
            $table->decimal('peso_kg', 12, 2)->default(0);
            $table->decimal('ingresos_bs', 12, 2)->default(0);
            $table->timestamps();

            // Evitar registros duplicados para la misma ruta en el mismo mes y año
            $table->unique(['ruta_id', 'anio', 'mes'], 'cargas_ruta_anio_mes_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cargas');
    }
};
