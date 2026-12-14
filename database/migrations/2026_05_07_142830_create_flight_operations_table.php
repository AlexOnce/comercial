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
        Schema::create('flight_operations', function (Blueprint $table) {
            $table->id();
            $table->date('operation_date');
            $table->string('flight_number');
            $table->string('route');
            $table->enum('category', ['mayor_1_hora', 'menor_1_hora', 'transito']);
            $table->integer('pax')->default(0);
            $table->decimal('amount_with_a7', 12, 2)->default(0);
            $table->decimal('amount_without_a7', 12, 2)->default(0);
            $table->decimal('fuel_cost', 12, 2)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('flight_operations');
    }
};
