<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('detalle_vuelo_pasajeros', function (Blueprint $table) {
            $table->decimal('precio_unitario', 10, 2)
                ->nullable()
                ->after('cantidad')
                ->comment('Tarifa unitaria sin DUA (Bs.) congelada al momento de registrar el vuelo');
        });
    }

    public function down(): void
    {
        Schema::table('detalle_vuelo_pasajeros', function (Blueprint $table) {
            $table->dropColumn('precio_unitario');
        });
    }
};
