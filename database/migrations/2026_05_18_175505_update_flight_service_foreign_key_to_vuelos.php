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
        Schema::disableForeignKeyConstraints();

        Schema::table('flight_service', function (Blueprint $table) {
            // Eliminar la clave foránea anterior que apuntaba a 'flights'
            $table->dropForeign(['flight_id']);

            // Volver a crear la clave foránea apuntando a la tabla correcta 'vuelos'
            $table->foreign('flight_id')
                ->references('id')
                ->on('vuelos')
                ->cascadeOnDelete();
        });

        Schema::enableForeignKeyConstraints();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::disableForeignKeyConstraints();

        Schema::table('flight_service', function (Blueprint $table) {
            $table->dropForeign(['flight_id']);

            $table->foreign('flight_id')
                ->references('id')
                ->on('flights')
                ->cascadeOnDelete();
        });

        Schema::enableForeignKeyConstraints();
    }
};
