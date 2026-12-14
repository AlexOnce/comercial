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
        Schema::table('registro_servicios_sat', function (Blueprint $table) {
            $table->decimal('tipo_cambio', 12, 4)->default(6.9600);
        });

        Schema::table('registro_servicios_sat_detalles', function (Blueprint $table) {
            $table->string('currency', 3)->default('USD');
            $table->decimal('amount_usd', 12, 2)->default(0.00);
            $table->decimal('amount_bob', 12, 2)->default(0.00);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('registro_servicios_sat', function (Blueprint $table) {
            $table->dropColumn('tipo_cambio');
        });

        Schema::table('registro_servicios_sat_detalles', function (Blueprint $table) {
            $table->dropColumn(['currency', 'amount_usd', 'amount_bob']);
        });
    }
};
