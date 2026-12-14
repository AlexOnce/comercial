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
        Schema::create('registro_servicios_sat', function (Blueprint $table) {
            $table->id();
            $table->string('tipo'); // 'detallado' (diario) o 'general' (mensual)
            $table->foreignId('regional_id')->constrained('regionals')->cascadeOnDelete();
            $table->date('fecha'); // fecha del registro (si es mensual se normaliza al 1er día del mes)
            $table->text('observaciones')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            // Evitar duplicados del mismo tipo para una regional en una misma fecha
            $table->unique(['tipo', 'regional_id', 'fecha'], 'unique_registro_servicios_sat');
        });

        Schema::create('registro_servicios_sat_detalles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('registro_servicios_sat_id')
                ->constrained('registro_servicios_sat')
                ->cascadeOnDelete()
                ->name('fk_rss_detalles_parent');
            $table->foreignId('service_id')->constrained('services')->cascadeOnDelete();
            $table->integer('quantity')->default(0);
            $table->decimal('unit_price', 12, 2);
            $table->decimal('total_amount', 12, 2);
            $table->text('service_observations')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('registro_servicios_sat_detalles');
        Schema::dropIfExists('registro_servicios_sat');
    }
};
