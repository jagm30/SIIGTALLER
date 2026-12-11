<?php

namespace Tests\Feature;

use App\Enums\Rol;
use App\Models\Departamento;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\DatosDelTaller;
use Tests\TestCase;

/** CRUD del catálogo de departamentos de gobierno. */
class DepartamentoCatalogoTest extends TestCase
{
    use RefreshDatabase, DatosDelTaller;

    protected function setUp(): void
    {
        parent::setUp();
        $this->cargarCatalogos();
    }

    public function test_el_administrador_ve_el_catalogo_de_departamentos(): void
    {
        $depto = Departamento::create(['nombre' => 'DIRECCIÓN DE TRÁNSITO', 'activo' => true, 'orden' => 1]);

        $this->actingAs($this->usuario(Rol::Administrador))
            ->get(route('departamentos.index'))
            ->assertOk()
            ->assertSee('DIRECCIÓN DE TRÁNSITO');
    }

    public function test_un_mecanico_no_entra_al_catalogo_de_departamentos(): void
    {
        $this->actingAs($this->usuario(Rol::Mecanico))
            ->get(route('departamentos.index'))
            ->assertForbidden();
    }

    public function test_crea_un_departamento_y_lo_convierte_a_mayusculas(): void
    {
        $admin = $this->usuario(Rol::Administrador);

        $this->actingAs($admin)
            ->post(route('departamentos.store'), ['nombre' => 'dirección de obras públicas'])
            ->assertRedirect();

        $this->assertDatabaseHas('departamentos', [
            'nombre' => 'DIRECCIÓN DE OBRAS PÚBLICAS',
            'activo' => true,
        ]);
    }

    public function test_no_permite_nombres_duplicados(): void
    {
        Departamento::create(['nombre' => 'SECRETARÍA DE SEGURIDAD', 'activo' => true, 'orden' => 1]);
        $admin = $this->usuario(Rol::Administrador);

        $this->actingAs($admin)
            ->post(route('departamentos.store'), ['nombre' => 'SECRETARÍA DE SEGURIDAD'])
            ->assertSessionHasErrors('nombre');
    }

    public function test_actualiza_nombre_orden_y_estado(): void
    {
        $depto = Departamento::create(['nombre' => 'NOMBRE VIEJO', 'activo' => true, 'orden' => 5]);
        $admin = $this->usuario(Rol::Administrador);

        $this->actingAs($admin)
            ->patch(route('departamentos.update', $depto), [
                'nombre' => 'nombre nuevo',
                'orden'  => 2,
                'activo' => '1',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('departamentos', [
            'id'     => $depto->id,
            'nombre' => 'NOMBRE NUEVO',
            'orden'  => 2,
            'activo' => true,
        ]);
    }

    public function test_desactiva_en_lugar_de_borrar_si_tiene_ordenes(): void
    {
        $depto = Departamento::create(['nombre' => 'CON HISTORIAL', 'activo' => true, 'orden' => 1]);
        $admin = $this->usuario(Rol::Administrador);
        $orden = $this->ordenConRecepcion($this->usuario(Rol::Recepcionista));
        $orden->update(['departamento_id' => $depto->id]);

        $this->actingAs($admin)
            ->delete(route('departamentos.destroy', $depto))
            ->assertRedirect()
            ->assertSessionHas('ok');

        $this->assertDatabaseHas('departamentos', ['id' => $depto->id, 'activo' => false]);
    }

    public function test_elimina_un_departamento_sin_historial(): void
    {
        $depto = Departamento::create(['nombre' => 'SIN USO', 'activo' => true, 'orden' => 1]);
        $admin = $this->usuario(Rol::Administrador);

        $this->actingAs($admin)
            ->delete(route('departamentos.destroy', $depto))
            ->assertRedirect()
            ->assertSessionHas('ok');

        $this->assertDatabaseMissing('departamentos', ['id' => $depto->id]);
    }

    public function test_la_pestana_departamentos_aparece_en_el_subnav_de_catalogos(): void
    {
        $this->actingAs($this->usuario(Rol::Administrador))
            ->get(route('servicios.index'))
            ->assertSee('Departamentos')
            ->assertSee(route('departamentos.index'));
    }
}
