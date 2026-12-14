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
        Schema::create('clases_tarifarias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('grupo_tarifario_id')->constrained('grupos_tarifarios')->cascadeOnDelete();
            $table->string('letra');
            $table->string('nombre_militar');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('clases_tarifarias');
    }
};
