<?php

namespace Tests\Feature;

use App\Enums\EstadoOrden;
use App\Enums\Rol;
use App\Models\Inspeccion;
use App\Models\OrdenServicio;
use App\Models\User;
use App\Models\Vehiculo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\Feature\Concerns\DatosDelTaller;
use Tests\TestCase;

class HoraRecepcionEntregaTest extends TestCase
{
    use DatosDelTaller, RefreshDatabase;

    private User $recepcion;

    private Vehiculo $vehiculo;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-01 10:00:30');
        $this->cargarCatalogos();
        Storage::fake('local');
        $this->recepcion = $this->usuario(Rol::Recepcionista);
        $this->vehiculo = $this->vehiculo();
    }

    public function test_la_aplicacion_usa_la_hora_del_taller(): void
    {
        $this->assertSame('-06:00', now()->format('P'));
    }

    public function test_la_recepcion_propone_la_hora_actual(): void
    {
        $this->actingAs($this->recepcion)
            ->get(route('ordenes.create', ['vehiculo_id' => $this->vehiculo->id]))
            ->assertOk()
            ->assertSee('name="hora_recepcion" value="10:00"', false);
    }

    public function test_la_recepcion_guarda_y_muestra_la_hora_capturada(): void
    {
        $this->abrirOrden('09:15')->assertSessionHasNoErrors();

        $orden = OrdenServicio::firstOrFail();
        $this->assertSame('2026-12-01 09:15:00', $orden->fecha_ingreso->toDateTimeString());
        $this->get(route('ordenes.show', $orden))->assertSee('01/12/2026 09:15');
    }

    public function test_sin_hora_de_recepcion_se_usa_la_actual(): void
    {
        $this->abrirOrden('')->assertSessionHasNoErrors();

        $this->assertSame('2026-12-01 10:00:30', OrdenServicio::firstOrFail()->fecha_ingreso->toDateTimeString());
    }

    public function test_la_recepcion_rechaza_una_hora_futura_o_mal_escrita(): void
    {
        foreach (['10:30', '25:00', 'abc'] as $hora) {
            $this->abrirOrden($hora)->assertSessionHasErrors('hora_recepcion');
        }

        $this->assertSame(0, OrdenServicio::count());
    }

    public function test_la_orden_abierta_se_reconoce_aunque_su_hora_sea_anterior_a_otra_ya_cerrada(): void
    {
        $primera = OrdenServicio::abrir($this->vehiculo, $this->recepcion, 'Primera visita', $this->persona());
        $primera->cambiarEstado(EstadoOrden::Cancelado, $this->recepcion, 'El cliente desistió');

        $this->abrirOrden('09:15')->assertSessionHasNoErrors();

        $this->assertSame('2026-12-01 09:15:00', $this->vehiculo->fresh()->ordenAbierta?->fecha_ingreso->toDateTimeString());
        $this->abrirOrden('09:30')->assertSessionHasErrors('vehiculo_id');
        $this->assertSame(1, OrdenServicio::abiertas()->count());
    }

    public function test_la_entrega_propone_la_hora_actual_y_muestra_la_de_recepcion(): void
    {
        $entrega = $this->entregaPendiente();

        $this->actingAs($this->recepcion)->get(route('inspecciones.edit', $entrega))
            ->assertOk()
            ->assertSee('name="hora_entrega" value="16:00"', false)
            ->assertSee('01/12/2026 10:00');
    }

    public function test_la_entrega_guarda_y_muestra_la_hora_capturada(): void
    {
        $entrega = $this->entregaPendiente();

        $this->completar($entrega, '15:40')->assertSessionHasNoErrors();

        $orden = $entrega->orden->fresh();
        $this->assertSame('2026-12-01 15:40:00', $orden->fecha_entrega->toDateTimeString());
        $this->get(route('ordenes.show', $orden))->assertSee('01/12/2026 15:40');
        $this->get(route('inspecciones.pdf', $entrega))->assertOk();
    }

    public function test_las_actas_en_pdf_llevan_la_hora_de_recepcion_y_de_entrega(): void
    {
        $entrega = $this->entregaPendiente();
        $this->completar($entrega, '15:40')->assertSessionHasNoErrors();
        $orden = $entrega->orden->fresh();

        $this->view('inspecciones.pdf_entrega', ['inspeccion' => $entrega->fresh(), 'orden' => $orden])
            ->assertSeeInOrder(['FECHA/HORA DE SALIDA:', '01/12/2026 15:40']);
        $this->view('inspecciones.pdf', [
            'inspeccion' => $orden->recepcion, 'orden' => $orden,
            'checklist' => $orden->recepcion->checklistPorGrupo(), 'terminos' => null,
        ])->assertSee('Recibido: 01/12/2026 10:00');
    }

    public function test_sin_hora_de_entrega_se_usa_la_actual(): void
    {
        $entrega = $this->entregaPendiente();

        $this->completar($entrega, '')->assertSessionHasNoErrors();

        $this->assertSame('2026-12-01 16:00:00', $entrega->orden->fresh()->fecha_entrega->toDateTimeString());
    }

    public function test_se_puede_entregar_en_el_mismo_minuto_de_la_recepcion(): void
    {
        $this->completar($this->entregaPendiente(), '10:00')->assertSessionHasNoErrors();
    }

    public function test_una_hora_de_entrega_invalida_no_completa_el_acta_ni_la_orden(): void
    {
        $entrega = $this->entregaPendiente();

        // Futura, anterior a la recepción y mal escrita
        foreach (['16:30', '09:00', 'abc'] as $hora) {
            $this->completar($entrega, $hora)->assertSessionHasErrors('hora_entrega');
        }

        $this->assertFalse($entrega->fresh()->estaCompletada());
        $this->assertSame(EstadoOrden::Terminado, $entrega->orden->fresh()->estado);
    }

    public function test_un_mecanico_no_puede_capturar_la_hora_de_recepcion_ni_de_entrega(): void
    {
        $entrega = $this->entregaPendiente();
        $mecanico = $entrega->orden->mecanicoResponsable;

        $this->actingAs($mecanico)
            ->post(route('ordenes.store'), ['hora_recepcion' => '09:00'])
            ->assertForbidden();
        $this->actingAs($mecanico)
            ->put(route('inspecciones.update', $entrega), ['hora_entrega' => '15:40', 'completar' => '1'])
            ->assertForbidden();

        $this->assertNull($entrega->orden->fresh()->fecha_entrega);
    }

    private function abrirOrden(string $hora): TestResponse
    {
        return $this->actingAs($this->recepcion)->post(route('ordenes.store'), [
            'vehiculo_id' => $this->vehiculo->id,
            'cliente_id' => $this->persona()->id,
            'motivo_ingreso' => 'Revisión general',
            'tipo' => 'servicio',
            'hora_recepcion' => $hora,
        ]);
    }

    /** Orden recibida a las 10:00:30 y lista para entregarse a las 16:00. */
    private function entregaPendiente(): Inspeccion
    {
        $mecanico = $this->usuario(Rol::Mecanico);
        $orden = $this->ordenEnReparacion($this->recepcion, $mecanico);
        $orden->cambiarEstado(EstadoOrden::Terminado, $mecanico);
        $this->travelTo('2026-12-01 16:00:00');

        return $orden->iniciarEntrega($this->recepcion);
    }

    private function completar(Inspeccion $entrega, string $hora): TestResponse
    {
        return $this->actingAs($this->recepcion)->put(route('inspecciones.update', $entrega), [
            'firmante_nombre' => 'Juan Pérez',
            'firma' => $this->firmaPng(),
            'hora_entrega' => $hora,
            'completar' => '1',
        ]);
    }
}
