<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('vuelos')
            ->where('tipo_vuelo', 'eventual')
            ->update(['tipo_vuelo' => 'especial']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('vuelos')
            ->where('tipo_vuelo', 'especial')
            ->update(['tipo_vuelo' => 'eventual']);
    }
};
