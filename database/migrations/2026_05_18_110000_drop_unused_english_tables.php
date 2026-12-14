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
        // Desactivar restricciones de clave foránea temporalmente para el borrado seguro
        Schema::disableForeignKeyConstraints();

        Schema::dropIfExists('flight_paxes');
        Schema::dropIfExists('tariffs');
        Schema::dropIfExists('fare_classes');
        Schema::dropIfExists('flight_operations');
        Schema::dropIfExists('flights');
        Schema::dropIfExists('routes');

        Schema::enableForeignKeyConstraints();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No revertible
    }
};
