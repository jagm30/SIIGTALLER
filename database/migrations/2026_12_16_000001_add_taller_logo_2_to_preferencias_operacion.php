<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $existe = DB::table('preferencias_operacion')->whereNull('sucursal_id')->where('clave', 'taller_logo_2')->exists();

        if (! $existe) {
            DB::table('preferencias_operacion')->insert([
                'sucursal_id' => null,
                'grupo' => 'taller',
                'clave' => 'taller_logo_2',
                'valor' => null,
                'tipo' => 'string',
                'descripcion' => 'Segundo logo del taller (ruta del archivo guardado).',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('preferencias_operacion')->where('clave', 'taller_logo_2')->delete();
    }
};
