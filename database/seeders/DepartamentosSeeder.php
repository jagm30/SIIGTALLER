<?php

namespace Database\Seeders;

use App\Models\Departamento;
use Illuminate\Database\Seeder;

class DepartamentosSeeder extends Seeder
{
    public function run(): void
    {
        $departamentos = [
            'OFICINA DEL C. SECRETARIO',
            'DIRECCION DE LA GUARDIA ESTATAL FUERZA CIUDADANA',
            'DIRECCION DE LA GUARDIA ESTATAL VIAL PREVENTIVA',
            'DIRECCION DE LA GUARDIA ESTATAL PREVENTIVA',
            'SUBSECRETARIA DE SERVICIOS ESTRATEGICOS DE SEGURIDAD',
            'DIRECCION FUERZA DE REACCION INMEDIATA PAKAL',
            'SUBSECRETARIA DE INTELIGENCIA E INVESTIGACION',
            'SUBSECRETARIA VIAL PREVENTIVA Y DE TURISMO',
            'DIRECCION DE LA GUARDIA ESTATAL DE CAMINOS',
            'SUBSECRETARIA DE EJECUCION DE SANCIONES PENALES Y MEDIDAS DE SEGURIDAD',
        ];

        foreach ($departamentos as $i => $nombre) {
            Departamento::updateOrCreate(
                ['nombre' => $nombre],
                ['activo' => true, 'orden' => $i + 1],
            );
        }
    }
}
