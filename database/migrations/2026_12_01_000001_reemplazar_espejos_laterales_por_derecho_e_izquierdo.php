<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * «Espejos laterales» se sustituye por un punto por lado (los crea ChecklistRecepcionSeeder).
 * Se retira con borrado lógico: las recepciones anteriores conservan su respuesta.
 */
return new class extends Migration
{
    private const POR_LADO = ['Espejo lateral derecho', 'Espejo lateral izquierdo'];

    public function up(): void
    {
        $this->puntos(['Espejos laterales'])->update(['deleted_at' => now()]);
        $this->puntos(self::POR_LADO)->update(['obligatorio' => true]);
    }

    public function down(): void
    {
        $this->puntos(['Espejos laterales'])->update(['deleted_at' => null]);
        $this->puntos(self::POR_LADO)->update(['obligatorio' => false]);
    }

    private function puntos(array $nombres)
    {
        return DB::table('checklist_items')->where('grupo', 'exterior')->whereIn('nombre', $nombres);
    }
};
