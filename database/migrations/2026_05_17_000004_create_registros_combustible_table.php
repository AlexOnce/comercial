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
        Schema::create('registros_combustible', function (Blueprint $table) {
            $table->id();
            // Relación única con el vuelo principal
            $table->foreignId('vuelo_id')->unique()->constrained('vuelos')->cascadeOnDelete();
            
            // Origen y Destino de recarga manuales seleccionados del catálogo
            $table->string('combustible_origen');
            $table->string('combustible_destino');
            
            $table->decimal('cantidad_suministrada_gls', 10, 2);
            $table->decimal('precio_por_litro', 10, 2);
            $table->decimal('total_combustible', 12, 2)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('registros_combustible');
    }
};
