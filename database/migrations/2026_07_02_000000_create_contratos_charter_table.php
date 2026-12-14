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
        Schema::create('contratos_charter', function (Blueprint $table) {
            $table->id();
            $table->string('numero_contrato')->unique();
            $table->string('cliente');
            $table->decimal('monto_total', 12, 2);
            $table->date('fecha_contrato');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('contratos_charter');
    }
};
