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
        Schema::table('vuelos', function (Blueprint $table) {
            $table->decimal('cantidad_suministrada_gls', 10, 2)->nullable()->after('costo_combustible');
            $table->decimal('precio_por_litro', 10, 2)->nullable()->after('cantidad_suministrada_gls');
            $table->string('combustible_origen')->nullable()->after('precio_por_litro');
            $table->string('combustible_destino')->nullable()->after('combustible_origen');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vuelos', function (Blueprint $table) {
            $table->dropColumn(['cantidad_suministrada_gls', 'precio_por_litro', 'combustible_origen', 'combustible_destino']);
        });
    }
};
