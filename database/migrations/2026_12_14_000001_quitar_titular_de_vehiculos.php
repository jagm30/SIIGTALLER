<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * El vehículo ya no tiene titular: pertenece a un departamento y lo pueden traer
 * distintas personas. Quién lo entregó se registra en cada orden (ordenes_servicio.cliente_id).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('vehiculo_propietarios');

        Schema::table('vehiculos', function (Blueprint $table) {
            $table->dropConstrainedForeignId('cliente_id');
        });
    }

    public function down(): void
    {
        Schema::table('vehiculos', function (Blueprint $table) {
            $table->foreignId('cliente_id')->nullable()->after('id')->constrained('clientes')->restrictOnDelete();
        });

        Schema::create('vehiculo_propietarios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehiculo_id')->constrained('vehiculos')->cascadeOnDelete();
            $table->foreignId('cliente_id')->constrained('clientes')->restrictOnDelete();
            $table->date('desde');
            $table->date('hasta')->nullable();
            $table->timestamps();

            $table->index(['vehiculo_id', 'hasta']);
        });
    }
};
