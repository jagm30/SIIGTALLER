<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ya no hay titular con quien comparar: quien entrega el vehículo se elige en la orden
 * y la inspección de recepción toma sus datos de ahí.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inspecciones', function (Blueprint $table) {
            $table->dropColumn('persona_es_cliente');
        });
    }

    public function down(): void
    {
        Schema::table('inspecciones', function (Blueprint $table) {
            $table->boolean('persona_es_cliente')->default(true)->after('persona_telefono');
        });
    }
};
