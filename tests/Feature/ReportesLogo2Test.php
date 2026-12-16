<?php

namespace Tests\Feature;

use App\Enums\EstadoOrden;
use App\Enums\Rol;
use App\Models\OrdenServicio;
use App\Models\PreferenciaOperacion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Concerns\DatosDelTaller;
use Tests\TestCase;

/** Cada reporte de la orden tiene su copia "2", idéntica pero con el logo 2 de Preferencias. */
class ReportesLogo2Test extends TestCase
{
    use DatosDelTaller, RefreshDatabase;

    private User $recepcion;

    private OrdenServicio $orden;

    protected function setUp(): void
    {
        parent::setUp();
        $this->cargarCatalogos();
        Storage::fake('local');
        Storage::disk('local')->put('pruebas/x.jpg', UploadedFile::fake()->image('x.jpg', 1600, 1200)->getContent());

        // Tamaños distintos para distinguir en el PDF cuál logo se incrustó.
        $this->actingAs($this->usuario(Rol::Administrador))->put(route('preferencias.taller'), [
            'nombre' => 'Taller Hércules',
            'logo' => UploadedFile::fake()->image('principal.png', 211, 70),
            'logo_2' => UploadedFile::fake()->image('logo2.png', 377, 90),
        ]);

        $this->recepcion = $this->usuario(Rol::Recepcionista);
        $this->orden = $this->ordenConRecepcion($this->recepcion);
        $this->orden->refacciones()->create(['descripcion' => 'Filtro de aceite', 'cantidad' => 1]);
    }

    private function assertLlevaLogo(string $pdf, int $ancho): void
    {
        $this->assertMatchesRegularExpression("#/Width\s+{$ancho}\b#", $pdf);
    }

    public function test_los_reportes_pdf_2_llevan_el_logo_2_y_los_normales_el_principal(): void
    {
        $rutas = [
            route('inspecciones.pdf', $this->orden->recepcion),
            route('inspecciones.pdf_formato2', $this->orden->recepcion),
            route('ordenes.piezas_usadas', $this->orden),
        ];

        foreach ($rutas as $ruta) {
            $normal = $this->actingAs($this->recepcion)->get($ruta)->assertOk()->getContent();
            $this->assertLlevaLogo($normal, 211);
            $this->assertDoesNotMatchRegularExpression('#/Width\s+377\b#', $normal);

            $copia = $this->get($ruta . '?logo=2')->assertOk()->getContent();
            $this->assertLlevaLogo($copia, 377);
            $this->assertDoesNotMatchRegularExpression('#/Width\s+211\b#', $copia);
        }
    }

    public function test_el_vale_de_salida_2_lleva_el_logo_2(): void
    {
        $mecanico = $this->usuario(Rol::Mecanico);
        $orden = $this->ordenEnReparacion($this->recepcion, $mecanico);
        $this->terminarOrden($orden, $mecanico);
        $orden->refresh();
        $orden->iniciarEntrega($this->recepcion);
        $this->completarEntrega($orden->fresh()->entrega);

        $pdf = $this->actingAs($this->recepcion)
            ->get(route('inspecciones.pdf', ['inspeccion' => $orden->fresh()->entrega, 'logo' => 2]))
            ->assertOk()->getContent();

        $this->assertLlevaLogo($pdf, 377);
    }

    public function test_la_hoja_del_qr_2_lleva_el_logo_2(): void
    {
        $this->actingAs($this->recepcion)->get(route('ordenes.qr', ['orden' => $this->orden, 'logo' => 2]))
            ->assertOk()
            ->assertSee(PreferenciaOperacion::urlLogoTaller(PreferenciaOperacion::LOGO_2), false);

        $this->get(route('ordenes.qr', $this->orden))
            ->assertOk()
            ->assertDontSee(PreferenciaOperacion::urlLogoTaller(PreferenciaOperacion::LOGO_2), false);
    }

    public function test_un_valor_distinto_de_2_usa_el_logo_principal(): void
    {
        $pdf = $this->actingAs($this->recepcion)
            ->get(route('ordenes.piezas_usadas', ['orden' => $this->orden, 'logo' => 'x']))
            ->assertOk()->getContent();

        $this->assertLlevaLogo($pdf, 211);
    }

    public function test_los_botones_2_estan_ocultos_tras_el_boton_reportes_2(): void
    {
        $html = $this->actingAs($this->recepcion)->get(route('ordenes.show', $this->orden))
            ->assertOk()
            ->assertSee('id="ver-reportes-2"', false)
            ->assertSee(route('ordenes.piezas_usadas', $this->orden), false)
            ->getContent();

        $this->assertSame(1, preg_match('#<div id="reportes-2" class="reportes-2" hidden>(.*?)</div>#s', $html, $oculto));
        foreach (['Acta de recepción 2', 'Inventario 2', 'Imprimir QR 2', 'Piezas usadas 2'] as $boton) {
            $this->assertStringContainsString($boton, $oculto[1]);
        }
        $this->assertStringContainsString(e(route('inspecciones.pdf', ['inspeccion' => $this->orden->recepcion, 'logo' => 2])), $oculto[1]);    }

    public function test_sin_reportes_no_aparece_el_boton_reportes_2(): void
    {
        $orden = OrdenServicio::abrir($this->vehiculo(['placas' => 'XYZ-99-11']), $this->recepcion, 'Revisión', $this->persona());

        $this->actingAs($this->recepcion)->get(route('ordenes.show', $orden))
            ->assertOk()
            ->assertDontSee('id="ver-reportes-2"', false);
    }

    public function test_un_mecanico_no_asignado_no_puede_ver_los_reportes_2(): void
    {
        $this->actingAs($this->usuario(Rol::Mecanico))
            ->get(route('ordenes.piezas_usadas', ['orden' => $this->orden, 'logo' => 2]))
            ->assertForbidden();
    }
}
