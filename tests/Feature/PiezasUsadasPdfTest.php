<?php

namespace Tests\Feature;

use App\Enums\Combustible;
use App\Enums\Rol;
use App\Models\OrdenServicio;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\DatosDelTaller;
use Tests\TestCase;

/** Hoja "Entrega de piezas usadas": lista las mismas refacciones usadas en la orden. */
class PiezasUsadasPdfTest extends TestCase
{
    use DatosDelTaller, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->cargarCatalogos();
    }

    private function ordenConPiezas(): OrdenServicio
    {
        $orden = $this->ordenConRecepcion($this->usuario(Rol::Recepcionista), $this->vehiculo(['combustible' => Combustible::Gasolina]));
        $orden->refacciones()->create(['descripcion' => 'Llantas medidas 185/60/R15', 'cantidad' => 2]);
        $orden->refacciones()->create(['descripcion' => 'Filtro de aceite', 'numero_parte' => 'FA-100', 'cantidad' => 1]);

        return $orden->refresh();
    }

    public function test_exporta_la_hoja_de_piezas_usadas_en_una_hoja_carta(): void
    {
        $orden = $this->ordenConPiezas();

        $respuesta = $this->actingAs($this->usuario(Rol::Recepcionista))->get(route('ordenes.piezas_usadas', $orden));

        $respuesta->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('piezas-usadas-' . $orden->folio . '.pdf', $respuesta->headers->get('Content-Disposition'));
        $this->assertSame(1, preg_match_all('#/Type\s*/Page\b(?!s)#', $respuesta->getContent()), 'Cabe en una hoja');
    }

    public function test_las_piezas_devueltas_son_las_refacciones_de_la_orden(): void
    {
        $orden = $this->ordenConPiezas()->load(['vehiculo.marca', 'vehiculo.modelo', 'refacciones']);

        $this->view('ordenes.pdf_piezas_usadas', ['orden' => $orden])
            ->assertSee('ENTREGA DE PIEZAS USADAS')
            ->assertSee('PIEZAS USADAS DEVUELTAS')
            ->assertSee('02 Llantas medidas 185/60/R15')
            ->assertSee('01 Filtro de aceite (FA-100)')
            ->assertSee($orden->vehiculo->marca->nombre)
            ->assertSee($orden->vehiculo->modelo->nombre . ' 2019')
            ->assertSee($orden->vehiculo->modelo->tipo_carroceria->label())
            ->assertSee('DHX-12-34')
            ->assertSee('Maritza Lopez Selvas');
    }

    public function test_marca_con_x_el_combustible_del_vehiculo(): void
    {
        $orden = $this->ordenConPiezas();
        $orden->vehiculo->update(['combustible' => Combustible::Diesel]);
        $orden->load(['vehiculo.marca', 'vehiculo.modelo', 'refacciones']);

        $html = (string) $this->view('ordenes.pdf_piezas_usadas', ['orden' => $orden]);

        $this->assertMatchesRegularExpression('#DIESEL:</td>\s*<td[^>]*>X</td>#', $html);
        $this->assertMatchesRegularExpression('#GASOLINA</td>\s*<td[^>]*></td>#', $html);
    }

    public function test_sin_refacciones_no_genera_la_hoja(): void
    {
        $recepcion = $this->usuario(Rol::Recepcionista);
        $orden = $this->ordenConRecepcion($recepcion);

        $this->actingAs($recepcion)
            ->from(route('ordenes.show', $orden))
            ->get(route('ordenes.piezas_usadas', $orden))
            ->assertRedirect(route('ordenes.show', $orden))
            ->assertSessionHas('error');
    }

    public function test_el_boton_aparece_solo_si_la_orden_tiene_refacciones(): void
    {
        $recepcion = $this->usuario(Rol::Recepcionista);
        $sinPiezas = $this->ordenConRecepcion($recepcion);
        $conPiezas = $this->ordenConPiezas();

        $this->actingAs($recepcion)->get(route('ordenes.show', $sinPiezas))
            ->assertOk()->assertDontSee(route('ordenes.piezas_usadas', $sinPiezas));
        $this->actingAs($recepcion)->get(route('ordenes.show', $conPiezas))
            ->assertOk()->assertSee(route('ordenes.piezas_usadas', $conPiezas));
    }

    public function test_un_mecanico_no_asignado_no_puede_ver_la_hoja(): void
    {
        $orden = $this->ordenConPiezas();

        $this->actingAs($this->usuario(Rol::Mecanico))
            ->get(route('ordenes.piezas_usadas', $orden))
            ->assertForbidden();
    }
}
