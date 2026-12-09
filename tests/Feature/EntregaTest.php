<?php

namespace Tests\Feature;

use App\Enums\EstadoOrden;
use App\Enums\Rol;
use App\Enums\TipoAdjunto;
use App\Models\Departamento;
use App\Models\OrdenServicio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Concerns\DatosDelTaller;
use Tests\TestCase;

/** La entrega no repite el checklist: se revisa el reporte de recepción y se anotan observaciones finales. */
class EntregaTest extends TestCase
{
    use DatosDelTaller, RefreshDatabase;

    private User $recepcion;

    private OrdenServicio $orden;

    protected function setUp(): void
    {
        parent::setUp();
        $this->cargarCatalogos();
        Storage::fake('local');
        $this->recepcion = $this->usuario(Rol::Recepcionista);
        $mecanico = $this->usuario(Rol::Mecanico);
        $this->orden = $this->ordenEnReparacion($this->recepcion, $mecanico);
        $this->orden->recepcion->update(['objetos_personales' => 'Lentes en la guantera']);
        $this->orden->cambiarEstado(EstadoOrden::Terminado, $mecanico);
    }

    public function test_la_pantalla_de_entrega_muestra_el_reporte_de_recepcion_sin_volver_a_pedir_el_checklist(): void
    {
        $entrega = $this->orden->iniciarEntrega($this->recepcion);
        $punto = $this->orden->recepcion->respuestas()->first();

        $this->actingAs($this->recepcion)->get(route('inspecciones.edit', $entrega))
            ->assertOk()
            ->assertSeeInOrder(['Reporte de recepción', 'Acta PDF', 'Lentes en la guantera', 'Checklist', $punto->item_nombre,
                'RECOMENDACIONES DEL TALLER:', 'Firma de conformidad', 'Completar entrega'])
            ->assertSee(route('inspecciones.pdf', $this->orden->recepcion))
            // Nada de volver a capturar el checklist ni el kilometraje
            ->assertDontSee('name="respuestas[', false)
            ->assertDontSee('Marcar todos')
            ->assertDontSee('name="km"', false);
    }

    public function test_la_entrega_requiere_firma_y_completa_la_orden_automaticamente(): void
    {
        $entrega = $this->orden->iniciarEntrega($this->recepcion);

        // Sin firma ni firmante: no se puede completar
        $this->actingAs($this->recepcion)
            ->put(route('inspecciones.update', $entrega), ['completar' => '1'])
            ->assertSessionHasErrors();
        $this->assertFalse($entrega->fresh()->estaCompletada());

        // Con firma y firmante: se completa y la orden queda entregada automáticamente
        $this->put(route('inspecciones.update', $entrega), [
            'observaciones'   => 'Se explicó el cambio de balatas; regresar en 10,000 km.',
            'firmante_nombre' => 'Juan Pérez',
            'firma'           => $this->firmaPng(),
            'km'              => 999999, // campo de recepción: se ignora en la entrega
            'completar'       => '1',
        ])
        ->assertRedirect(route('ordenes.show', $this->orden))
        ->assertSessionHas('ok', 'Entrega completada. La orden ha sido marcada como entregada.');

        $entrega->refresh();
        $this->assertTrue($entrega->estaCompletada());
        $this->assertSame('Se explicó el cambio de balatas; regresar en 10,000 km.', $entrega->observaciones);
        $this->assertSame('Juan Pérez', $entrega->firmante_nombre);
        $this->assertNull($entrega->km, 'El km de la entrega no se guarda');
        $this->assertSame(0, $entrega->respuestas()->count(), 'La entrega no repite el checklist');
        $this->assertNull($entrega->firmado_at, 'firmado_at es exclusivo de la recepción');
        $this->assertSame(EstadoOrden::Entregado, $this->orden->fresh()->estado);
    }

    public function test_la_orden_y_el_acta_muestran_las_recomendaciones_del_taller(): void
    {
        $entrega = $this->orden->iniciarEntrega($this->recepcion);

        $this->actingAs($this->recepcion)->put(route('inspecciones.update', $entrega), [
            'observaciones'   => 'Regresar en 10,000 km.',
            'firmante_nombre' => 'Juan Pérez',
            'firma'           => $this->firmaPng(),
            'completar'       => '1',
        ])->assertSessionHasNoErrors();

        $this->get(route('ordenes.show', $this->orden))
            ->assertOk()
            ->assertSeeInOrder(['RECOMENDACIONES DEL TALLER:', 'Regresar en 10,000 km.']);

        $inspeccion = $entrega->fresh();
        $this->view('inspecciones.pdf_entrega', ['inspeccion' => $inspeccion, 'orden' => $inspeccion->orden])
            ->assertSeeInOrder(['RECOMENDACIONES DEL TALLER:', 'Regresar en 10,000 km.'])
            ->assertDontSee('Observaciones finales');
    }

    public function test_las_observaciones_son_opcionales_y_se_puede_guardar_avance_sin_completar(): void
    {
        $entrega = $this->orden->iniciarEntrega($this->recepcion);

        // Guardar avance sin completar: solo guarda observaciones, no cambia estado
        $this->actingAs($this->recepcion)->from(route('inspecciones.edit', $entrega))
            ->put(route('inspecciones.update', $entrega), ['observaciones' => 'Borrador', 'completar' => '0'])
            ->assertRedirect(route('inspecciones.edit', $entrega))
            ->assertSessionHas('ok', 'Entrega guardada.');
        $this->assertFalse($entrega->fresh()->estaCompletada());

        // Completar con firma sí funciona aunque las observaciones estén vacías
        $this->put(route('inspecciones.update', $entrega), [
            'observaciones'   => '',
            'firmante_nombre' => 'Juan Pérez',
            'firma'           => $this->firmaPng(),
            'completar'       => '1',
        ])
        ->assertRedirect(route('ordenes.show', $this->orden));

        $this->assertTrue($entrega->fresh()->estaCompletada());
    }

    public function test_la_entrega_completada_genera_acta_en_pdf(): void
    {
        $entrega = $this->orden->iniciarEntrega($this->recepcion);
        $entrega->update(['firmante_nombre' => 'Juan Pérez']);
        $this->adjuntoFalso($entrega, TipoAdjunto::Firma);
        $entrega->completar();

        $pdf = $this->actingAs($this->recepcion)
            ->get(route('inspecciones.pdf', $entrega))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->getContent();
        $this->assertSame(1, preg_match_all('#/Type\s*/Page\b(?!s)#', $pdf), 'El vale de salida cabe en una hoja');
    }

    public function test_el_acta_de_entrega_muestra_las_dos_firmas_capturadas(): void
    {
        $entrega = $this->orden->iniciarEntrega($this->recepcion);

        $this->actingAs($this->recepcion)->put(route('inspecciones.update', $entrega), [
            'firmante_nombre' => 'Juan Pérez',
            'firma' => $this->firmaPng(),
            'firma_taller' => $this->firmaPng(),
            'completar' => '1',
        ])->assertSessionHasNoErrors();

        $inspeccion = $entrega->fresh(['firma', 'firmaTaller']);
        $this->assertSame(TipoAdjunto::Firma, $inspeccion->firma->tipo);
        $this->assertSame(TipoAdjunto::FirmaTaller, $inspeccion->firmaTaller->tipo);

        $html = (string) $this->view('inspecciones.pdf_entrega', ['inspeccion' => $inspeccion, 'orden' => $inspeccion->orden]);
        $this->assertSame(2, substr_count($html, 'src="data:image/'));
    }

    public function test_el_vale_de_salida_sigue_el_formato_del_taller(): void
    {
        $this->orden->vehiculo->update(['vin' => '3N1CN7AD5KL812345']);
        $entrega = $this->orden->iniciarEntrega($this->recepcion);
        $this->completarEntrega($entrega);
        $entrega->update(['firmante_nombre' => 'María Gómez', 'observaciones' => 'Rotar llantas en 5,000 km.']);
        $inspeccion = $entrega->fresh();

        $this->view('inspecciones.pdf_entrega', ['inspeccion' => $inspeccion, 'orden' => $inspeccion->orden])
            ->assertSee('<h1>VALE DE SALIDA VEHICULAR</h1>', false)
            ->assertSeeInOrder([
                'TRABAJO REALIZADO POR EL TALLER:', 'VEHICULO ASIGNADO A:', 'Juan Pérez',
                'PLACAS:', 'DHX-12-34', 'MAR:', 'Nissan', 'TIPO:', 'MODELO:', 'Versa 2019',
                'N° SERIE:', '3N1CN7AD5KL812345', 'KM:', '85,100', 'GASOLINA:', '4/8',
                'FECHA/HORA DE SALIDA:',
                'REPARACION EFECTUADA:', 'REFACCIONES CAMBIADAS:',
                'RECOMENDACIONES DEL TALLER:', 'Rotar llantas en 5,000 km.',
                'Declaro bajo protesta a decir verdad',
                'María Gómez · Orden ' . $this->orden->folio, $this->recepcion->name,
                'NOMBRE FIRMA N° ORDEN', 'RECIBE LA UNIDAD', 'NOMBRE DE QUIEN ENTREGA LA UNIDAD',
                'SUPERVISOR/ ENCARGADO VEHICULAR',
            ]);
    }

    public function test_el_vehiculo_del_vale_se_asigna_al_departamento_de_la_orden_o_del_vehiculo(): void
    {
        $entrega = $this->orden->iniciarEntrega($this->recepcion);
        $this->completarEntrega($entrega);
        $vale = fn () => $this->view('inspecciones.pdf_entrega', ['inspeccion' => $entrega->fresh(), 'orden' => $this->orden->fresh()]);

        $this->orden->vehiculo->update(['departamento_id' => Departamento::create(['nombre' => 'Tesorería'])->id]);
        $vale()->assertSeeInOrder(['VEHICULO ASIGNADO A:', 'Tesorería']);

        $this->orden->update(['departamento_id' => Departamento::create(['nombre' => 'Obras Públicas'])->id]);
        $vale()->assertSeeInOrder(['VEHICULO ASIGNADO A:', 'Obras Públicas'])->assertDontSee('Tesorería');
    }

    public function test_un_mecanico_no_hace_la_entrega(): void
    {
        $entrega = $this->orden->iniciarEntrega($this->recepcion);
        $mecanico = $this->orden->mecanicoResponsable;

        $this->actingAs($mecanico)->get(route('inspecciones.edit', $entrega))->assertForbidden();
        $this->actingAs($mecanico)->put(route('inspecciones.update', $entrega), ['observaciones' => 'x', 'completar' => '1'])->assertForbidden();
        $this->assertFalse($entrega->fresh()->estaCompletada());
    }
}
