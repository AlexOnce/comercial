<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vuelos', function (Blueprint $table) {
            $table->unsignedSmallInteger('pax_infantes')
                ->default(0)
                ->after('total_pax')
                ->comment('Infantes (INF) en regazo incluidos en total_pax pero que no ocupan asiento');
        });
    }

    public function down(): void
    {
        Schema::table('vuelos', function (Blueprint $table) {
            $table->dropColumn('pax_infantes');
        });
    }
};
