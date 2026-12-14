<?php

namespace Tests\Feature;

use App\Enums\EstadoOrden;
use App\Enums\Rol;
use App\Models\Cliente;
use App\Models\OrdenServicio;
use App\Models\User;
use App\Models\Vehiculo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\DatosDelTaller;
use Tests\TestCase;

/**
 * El vehículo no tiene titular: quién lo entrega se registra en cada orden.
 */
class QuienEntregoTest extends TestCase
{
    use DatosDelTaller, RefreshDatabase;

    private User $recepcion;

    private Vehiculo $vehiculo;

    protected function setUp(): void
    {
        parent::setUp();
        $this->cargarCatalogos();
        $this->recepcion = $this->usuario(Rol::Recepcionista);
        $this->vehiculo = $this->vehiculo();
    }

    public function test_abrir_orden_guarda_a_la_persona_que_entrego(): void
    {
        $persona = $this->persona(['nombre' => 'Laura', 'apellidos' => 'Torres']);

        $this->abrirOrden(['cliente_id' => $persona->id])->assertRedirect();

        $this->assertSame($persona->id, OrdenServicio::firstOrFail()->cliente_id);
    }

    public function test_abrir_orden_registra_a_una_persona_nueva(): void
    {
        $this->abrirOrden([
            'nueva_persona_nombre' => 'Laura',
            'nueva_persona_apellidos' => 'Torres',
            'nueva_persona_telefono' => '9610000099',
        ])->assertRedirect();

        $persona = Cliente::sole();
        $this->assertSame('Laura Torres', $persona->nombre_completo);
        $this->assertSame('9610000099', $persona->telefono);
        $this->assertSame($persona->id, OrdenServicio::firstOrFail()->cliente_id);
    }

    public function test_la_persona_nueva_requiere_telefono(): void
    {
        $this->abrirOrden(['nueva_persona_nombre' => 'Sin Teléfono'])
            ->assertSessionHasErrors('nueva_persona_telefono');

        $this->assertSame(0, Cliente::count());
        $this->assertSame(0, OrdenServicio::count());
    }

    public function test_sin_indicar_quien_entrego_no_se_abre_la_orden(): void
    {
        $this->abrirOrden()->assertSessionHasErrors('cliente_id');

        $this->assertSame(0, OrdenServicio::count());
    }

    public function test_si_la_orden_no_se_abre_la_persona_nueva_no_queda_registrada(): void
    {
        $this->ordenConRecepcion($this->recepcion, $this->vehiculo);
        $antes = Cliente::count();

        $this->abrirOrden(['nueva_persona_nombre' => 'Laura', 'nueva_persona_telefono' => '9610000099'])
            ->assertSessionHasErrors('vehiculo_id');

        $this->assertSame($antes, Cliente::count());
    }

    public function test_el_mismo_vehiculo_lo_pueden_entregar_personas_distintas(): void
    {
        $manana = $this->persona(['nombre' => 'Ana']);
        $tarde = $this->persona(['nombre' => 'Beto']);

        $primera = OrdenServicio::abrir($this->vehiculo, $this->recepcion, 'Revisión', $manana);
        $primera->cambiarEstado(EstadoOrden::Cancelado, $this->recepcion, 'Prueba');
        $segunda = OrdenServicio::abrir($this->vehiculo, $this->recepcion, 'Revisión', $tarde);

        $this->assertSame($manana->id, $primera->cliente_id);
        $this->assertSame($tarde->id, $segunda->cliente_id);
    }

    public function test_el_formulario_propone_a_quien_lo_entrego_la_ultima_vez(): void
    {
        $orden = $this->ordenConRecepcion($this->recepcion, $this->vehiculo);
        $orden->cambiarEstado(EstadoOrden::Cancelado, $this->recepcion, 'Prueba');
        $this->persona(['nombre' => 'Zoe']);

        $this->actingAs($this->recepcion)->get(route('ordenes.create', ['vehiculo_id' => $this->vehiculo->id]))
            ->assertOk()
            ->assertSee('Quién entregó')
            ->assertSee('id="btn-nueva-persona"', false)
            ->assertSee('name="nueva_persona_telefono"', false)
            ->assertSee('<option value="' . $orden->cliente_id . '" selected', false);
    }

    public function test_un_mecanico_no_puede_registrar_quien_entrego(): void
    {
        $this->actingAs($this->usuario(Rol::Mecanico))
            ->post(route('ordenes.store'), [
                'vehiculo_id' => $this->vehiculo->id,
                'nueva_persona_nombre' => 'Laura', 'nueva_persona_telefono' => '9610000099',
                'motivo_ingreso' => 'Revisión', 'tipo' => 'servicio',
            ])
            ->assertForbidden();

        $this->assertSame(0, Cliente::count());
    }

    public function test_la_inspeccion_de_recepcion_muestra_quien_entrego_sin_pedirlo_otra_vez(): void
    {
        $orden = OrdenServicio::abrir($this->vehiculo, $this->recepcion, 'Revisión', $this->persona(['nombre' => 'Laura', 'apellidos' => 'Torres', 'telefono' => '9610000099']));

        $this->actingAs($this->recepcion)->get(route('inspecciones.edit', $orden->recepcion))
            ->assertOk()
            ->assertSee('Quién entregó:')
            ->assertSee('Laura Torres · 9610000099')
            ->assertDontSee('name="persona_nombre"', false)
            ->assertDontSee('Es el cliente')
            ->assertDontSee('Indica quién entrega el vehículo.');
    }

    public function test_al_completar_la_recepcion_el_acta_toma_los_datos_de_quien_entrego(): void
    {
        $orden = OrdenServicio::abrir($this->vehiculo, $this->recepcion, 'Revisión', $this->persona(['nombre' => 'Laura', 'apellidos' => 'Torres', 'telefono' => '9610000099']));
        $this->llenarInspeccion($orden->recepcion, 90000);
        $orden->recepcion->update(['persona_nombre' => 'Otro nombre', 'firmante_nombre' => 'Otro nombre']);

        $recepcion = $orden->recepcion->completar()->fresh();

        $this->assertSame('Laura Torres', $recepcion->persona_nombre);
        $this->assertSame('9610000099', $recepcion->persona_telefono);
        $this->assertSame('Laura Torres', $recepcion->firmante_nombre);
    }

    private function abrirOrden(array $datos = [])
    {
        return $this->actingAs($this->recepcion)->post(route('ordenes.store'), $datos + [
            'vehiculo_id' => $this->vehiculo->id,
            'motivo_ingreso' => 'Revisión general',
            'tipo' => 'servicio',
        ]);
    }
}
