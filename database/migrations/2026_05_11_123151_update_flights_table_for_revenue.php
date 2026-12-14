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
            if (!Schema::hasColumn('flights', 'route_id')) {
                $table->foreignId('route_id')->nullable()->constrained('routes')->nullOnDelete();
            }
            if (!Schema::hasColumn('flights', 'operation_date')) {
                $table->date('operation_date')->nullable();
            }
            if (!Schema::hasColumn('flights', 'total_revenue')) {
                $table->decimal('total_revenue', 12, 2)->default(0);
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('flights', function (Blueprint $table) {
            $table->dropForeign(['route_id']);
            $table->dropColumn(['route_id', 'operation_date', 'total_revenue']);
        });
    }
};
