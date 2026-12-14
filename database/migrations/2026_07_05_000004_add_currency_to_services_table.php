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
        Schema::table('services', function (Blueprint $table) {
            $table->string('currency', 3)->default('USD'); // 'USD' o 'BOB'
        });

        // Inicializar con BOB las categorías de aterrizajes (ID 2) y ruta (ID 3)
        \DB::table('services')
            ->whereIn('service_category_id', [2, 3])
            ->update(['currency' => 'BOB']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->dropColumn('currency');
        });
    }
};
