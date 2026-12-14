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
        Schema::create('detalle_vuelo_pasajeros', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vuelo_id')->constrained('vuelos')->cascadeOnDelete();
            $table->foreignId('clase_tarifaria_id')->constrained('clases_tarifarias')->cascadeOnDelete();
            $table->foreignId('tipo_pasajero_id')->constrained('tipos_pasajeros')->cascadeOnDelete();
            $table->integer('cantidad')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('detalle_vuelo_pasajeros');
    }
};
