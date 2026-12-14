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
        Schema::table('flights', function (Blueprint $table) {
            $table->string('route')->after('flight_number')->nullable();
            $table->enum('category', ['mayor_1_hora', 'menor_1_hora', 'transito'])->after('route')->nullable();
            $table->integer('pax')->default(0)->after('category');
            $table->decimal('amount_with_a7', 12, 2)->default(0)->after('pax');
            $table->decimal('amount_without_a7', 12, 2)->default(0)->after('amount_with_a7');
            $table->decimal('fuel_cost', 12, 2)->nullable()->after('amount_without_a7');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('flights', function (Blueprint $table) {
            $table->dropColumn(['route', 'category', 'pax', 'amount_with_a7', 'amount_without_a7', 'fuel_cost']);
        });
    }
};
