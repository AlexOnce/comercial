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
        Schema::table('registro_servicios_sat_detalles', function (Blueprint $table) {
            $table->decimal('quantity_internacional', 12, 2)->default(0.00);
            $table->decimal('amount_usd_nacional', 12, 2)->default(0.00);
            $table->decimal('amount_bob_nacional', 12, 2)->default(0.00);
            $table->decimal('amount_usd_internacional', 12, 2)->default(0.00);
            $table->decimal('amount_bob_internacional', 12, 2)->default(0.00);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('registro_servicios_sat_detalles', function (Blueprint $table) {
            $table->dropColumn([
                'quantity_internacional',
                'amount_usd_nacional',
                'amount_bob_nacional',
                'amount_usd_internacional',
                'amount_bob_internacional'
            ]);
        });
    }
};
