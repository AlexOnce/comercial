<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('itinerarios_vuelo')) {
            Schema::create('itinerarios_vuelo', function (Blueprint $table) {
                $table->id();
                $table->unsignedTinyInteger('dia_semana'); // 1=Lun .. 7=Dom (ISO-8601)
                $table->unsignedSmallInteger('orden')->default(10);
                $table->string('numero_vuelo', 30);
                $table->foreignId('ruta_id')->constrained('rutas')->cascadeOnDelete();
                $table->time('hora_despegue');
                $table->string('tipo_vuelo', 20)->default('comercial');
                $table->boolean('activo')->default(true);
                $table->string('observaciones')->nullable();
                $table->timestamps();

                $table->index(['dia_semana', 'orden'], 'itinerarios_dia_orden_idx');
                $table->unique(['dia_semana', 'numero_vuelo'], 'itinerarios_dia_vuelo_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('itinerarios_vuelo');
    }
};
