<?php

namespace Tests\Feature;

use App\Enums\Rol;
use App\Models\Departamento;
use Database\Seeders\DepartamentosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\DatosDelTaller;
use Tests\TestCase;

class DepartamentoRecepcionTest extends TestCase
{
    use RefreshDatabase, DatosDelTaller;

    protected function setUp(): void
    {
        parent::setUp();
        $this->cargarCatalogos();
        $this->seed(DepartamentosSeeder::class);
    }

    public function test_abrir_orden_con_departamento_guarda_el_dato(): void
    {
        $recepcion = $this->usuario(Rol::Recepcionista);
        $vehiculo  = $this->vehiculo();
        $depto     = Departamento::first();

        $this->actingAs($recepcion)
            ->post(route('ordenes.store'), [
                'vehiculo_id'    => $vehiculo->id,
                'cliente_id' => $this->persona()->id,
                'departamento_id' => $depto->id,
                'motivo_ingreso' => 'Revisión general',
                'tipo'           => 'servicio',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('ordenes_servicio', [
            'vehiculo_id'    => $vehiculo->id,
            'departamento_id' => $depto->id,
        ]);
    }

    public function test_abrir_orden_sin_departamento_tambien_funciona(): void
    {
        $recepcion = $this->usuario(Rol::Recepcionista);
        $vehiculo  = $this->vehiculo();

        $this->actingAs($recepcion)
            ->post(route('ordenes.store'), [
                'vehiculo_id'    => $vehiculo->id,
                'cliente_id' => $this->persona()->id,
                'motivo_ingreso' => 'Sin departamento',
                'tipo'           => 'servicio',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('ordenes_servicio', [
            'vehiculo_id'    => $vehiculo->id,
            'departamento_id' => null,
        ]);
    }

    public function test_departamento_aparece_en_vista_de_orden(): void
    {
        $recepcion = $this->usuario(Rol::Recepcionista);
        $depto     = Departamento::first();
        $orden     = $this->ordenConRecepcion($recepcion);
        $orden->update(['departamento_id' => $depto->id]);

        $this->actingAs($recepcion)
            ->get(route('ordenes.show', $orden))
            ->assertOk()
            ->assertSee($depto->nombre);
    }
}
