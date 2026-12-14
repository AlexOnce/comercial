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
        // 1. Agregar columna currency a service_categories
        Schema::table('service_categories', function (Blueprint $table) {
            $table->string('currency', 3)->default('USD'); // 'USD' o 'BOB'
        });

        // 2. Establecer BOB para categorías 2 (Aterrizajes) y 3 (Ruta)
        \DB::table('service_categories')
            ->whereIn('name', ['SERVICIO DE ATERRIZAJES NACIONALES', 'SERVICIO DE RUTA NACIONAL'])
            ->update(['currency' => 'BOB']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('service_categories', function (Blueprint $table) {
            $table->dropColumn('currency');
        });
    }
};
