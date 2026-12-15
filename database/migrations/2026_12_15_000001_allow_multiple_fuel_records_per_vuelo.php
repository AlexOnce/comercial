<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('registros_combustible', function (Blueprint $table) {
            // Crear índice no-único primero para que la FK siga respaldada al eliminar el UNIQUE
            $table->index('vuelo_id', 'registros_combustible_vuelo_id_idx');
            $table->dropUnique('registros_combustible_vuelo_id_unique');
        });
    }

    public function down(): void
    {
        Schema::table('registros_combustible', function (Blueprint $table) {
            $table->unique('vuelo_id', 'registros_combustible_vuelo_id_unique');
            $table->dropIndex('registros_combustible_vuelo_id_idx');
        });
    }
};
