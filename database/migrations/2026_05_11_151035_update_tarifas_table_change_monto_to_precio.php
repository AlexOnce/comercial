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
        Schema::table('tarifas', function (Blueprint $table) {
            $table->dropColumn(['monto_con_a7', 'monto_sin_a7']);
            $table->decimal('precio_boleto', 12, 2)->default(0)->after('tipo_pasajero_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tarifas', function (Blueprint $table) {
            $table->decimal('monto_con_a7', 12, 2)->default(0);
            $table->decimal('monto_sin_a7', 12, 2)->default(0);
            $table->dropColumn('precio_boleto');
        });
    }
};
