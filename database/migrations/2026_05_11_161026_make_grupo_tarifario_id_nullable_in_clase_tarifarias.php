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
        Schema::table('clases_tarifarias', function (Blueprint $table) {
            $table->foreignId('grupo_tarifario_id')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('clases_tarifarias', function (Blueprint $table) {
            $table->foreignId('grupo_tarifario_id')->nullable(false)->change();
        });
    }
};
