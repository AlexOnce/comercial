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
        // 1. Regionales (La Paz, Santa Cruz, etc.)
        Schema::create('regionals', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        // 2. Categorías de Servicio (Tarifarios, Limpieza, etc.)
        Schema::create('service_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        // 3. Catálogo de Servicios
        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_category_id')->constrained()->onDelete('cascade');
            $table->string('name');
            $table->decimal('unit_value', 12, 2);
            $table->timestamps();
        });

        // 4. Vuelos Detallados (Cabecera)
        Schema::create('flights', function (Blueprint $table) {
            $table->id();
            $table->string('flight_number');
            $table->date('flight_date');
            $table->string('certificate_number')->nullable();
            $table->foreignId('regional_id')->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->nullable()->constrained()->onDelete('set null');
            $table->text('observations')->nullable();
            $table->timestamps();
        });

        // 5. Detalle de Servicios por Vuelo (Relación muchos a muchos)
        Schema::create('flight_service', function (Blueprint $table) {
            $table->id();
            $table->foreignId('flight_id')->constrained()->onDelete('cascade');
            $table->foreignId('service_id')->constrained()->onDelete('cascade');
            $table->integer('quantity')->default(1); // Cantidad de constancias
            $table->decimal('unit_price', 12, 2); // Copia del precio al momento del registro
            $table->decimal('total_amount', 12, 2); // cantidad * unit_price
            $table->text('service_observations')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('flight_service');
        Schema::dropIfExists('flights');
        Schema::dropIfExists('services');
        Schema::dropIfExists('service_categories');
        Schema::dropIfExists('regionals');
    }
};
