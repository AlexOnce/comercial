<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Limpiar detalles huérfanos heredados de eliminaciones sin cascada
        DB::statement('
            DELETE d FROM registro_servicios_sat_detalles d
            LEFT JOIN registro_servicios_sat r ON r.id = d.registro_servicios_sat_id
            WHERE r.id IS NULL
        ');

        // 2. Ampliar precisión de precios unitarios y congelar TC por línea de detalle
        Schema::table('services', function (Blueprint $table) {
            $table->decimal('unit_value', 12, 4)->change();
        });

        Schema::table('registro_servicios_sat_detalles', function (Blueprint $table) {
            $table->decimal('unit_price', 12, 4)->change();
            if (!Schema::hasColumn('registro_servicios_sat_detalles', 'tipo_cambio_aplicado')) {
                $table->decimal('tipo_cambio_aplicado', 12, 4)->nullable()->after('currency');
            }
            $table->foreign('registro_servicios_sat_id', 'reg_sat_detalles_registro_fk')
                ->references('id')
                ->on('registro_servicios_sat')
                ->onDelete('cascade');
        });

        // Backfill del tipo de cambio aplicado en todos los registros históricos existentes
        DB::statement('
            UPDATE registro_servicios_sat_detalles d
            INNER JOIN registro_servicios_sat r ON r.id = d.registro_servicios_sat_id
            SET d.tipo_cambio_aplicado = r.tipo_cambio
            WHERE d.tipo_cambio_aplicado IS NULL
        ');

        // 3. Tabla centralizada de Tipo de Cambio Diario SAT (Dólar Variable)
        if (!Schema::hasTable('tipos_cambio_sat')) {
            Schema::create('tipos_cambio_sat', function (Blueprint $table) {
                $table->id();
                $table->date('fecha')->unique();
                $table->decimal('tipo_cambio', 12, 4);
                $table->string('observaciones')->nullable();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        // 4. Tarifario SAT específico por Regional (servicios activos, precio y moneda propios)
        if (!Schema::hasTable('regional_service_tarifas')) {
            Schema::create('regional_service_tarifas', function (Blueprint $table) {
                $table->id();
                $table->foreignId('regional_id')->constrained('regionals')->cascadeOnDelete();
                $table->foreignId('service_id')->constrained('services')->cascadeOnDelete();
                $table->decimal('unit_price', 12, 4)->default(0);
                $table->string('currency', 3)->default('USD');
                $table->boolean('precio_variable')->default(false);
                $table->boolean('activo')->default(true);
                $table->unsignedSmallInteger('orden')->default(0);
                $table->timestamps();

                $table->unique(['regional_id', 'service_id'], 'reg_svc_tarifa_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('regional_service_tarifas');
        Schema::dropIfExists('tipos_cambio_sat');

        Schema::table('registro_servicios_sat_detalles', function (Blueprint $table) {
            $table->dropForeign('reg_sat_detalles_registro_fk');
            if (Schema::hasColumn('registro_servicios_sat_detalles', 'tipo_cambio_aplicado')) {
                $table->dropColumn('tipo_cambio_aplicado');
            }
            $table->decimal('unit_price', 12, 2)->change();
        });

        Schema::table('services', function (Blueprint $table) {
            $table->decimal('unit_value', 12, 2)->change();
        });
    }
};
