<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('arrendamiento_aeropuertos', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 10)->unique();
            $table->string('nombre', 100);
            $table->string('nombre_oficial', 180)->nullable();
            $table->foreignId('regional_id')->nullable()->constrained('regionals')->nullOnDelete();
            $table->unsignedInteger('orden')->default(0);
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('arrendamiento_espacios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('arrendamiento_aeropuerto_id')
                ->constrained('arrendamiento_aeropuertos')
                ->cascadeOnDelete();
            $table->string('objeto', 200);
            $table->enum('categoria', ['arrendamiento', 'telefonia', 'energia_electrica'])
                ->default('arrendamiento');
            $table->decimal('canon_base_bs', 12, 2)->default(0);
            $table->decimal('descuento_pct', 5, 2)->default(0);
            $table->decimal('monto_mensual_fijo_bs', 12, 2)->default(0);
            $table->boolean('es_variable')->default(false);
            $table->unsignedInteger('orden')->default(0);
            $table->boolean('activo')->default(true);
            $table->timestamps();

            $table->index(['arrendamiento_aeropuerto_id', 'activo'], 'arr_esp_aero_activo_idx');
        });

        Schema::create('arrendamiento_registros', function (Blueprint $table) {
            $table->id();
            $table->foreignId('arrendamiento_espacio_id')
                ->constrained('arrendamiento_espacios')
                ->cascadeOnDelete();
            $table->unsignedSmallInteger('anio');
            $table->unsignedTinyInteger('mes'); // 1..12 independiente por mes
            $table->decimal('monto_bs', 12, 2)->default(0);
            $table->enum('estado', ['pendiente', 'pagado'])->default('pendiente');
            $table->string('observaciones', 255)->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->timestamps();

            $table->unique(['arrendamiento_espacio_id', 'anio', 'mes'], 'arr_reg_espacio_anio_mes_unique');
            $table->index(['anio', 'mes'], 'arr_reg_anio_mes_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('arrendamiento_registros');
        Schema::dropIfExists('arrendamiento_espacios');
        Schema::dropIfExists('arrendamiento_aeropuertos');
    }
};
