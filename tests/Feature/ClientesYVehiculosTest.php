<?php

namespace Tests\Feature;

use App\Enums\Rol;
use App\Models\Cliente;
use App\Models\Departamento;
use App\Models\ModeloVehiculo;
use App\Models\User;
use App\Models\Vehiculo;
use Database\Seeders\DepartamentosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\DatosDelTaller;
use Tests\TestCase;

class ClientesYVehiculosTest extends TestCase
{
    use DatosDelTaller, RefreshDatabase;

    private User $recepcion;

    protected function setUp(): void
    {
        parent::setUp();
        $this->cargarCatalogos();
        $this->recepcion = $this->usuario(Rol::Recepcionista);
    }

    public function test_registra_un_cliente_y_muestra_su_ficha(): void
    {
        $respuesta = $this->actingAs($this->recepcion)->post('/clientes', [
            'tipo_persona' => 'fisica', 'nombre' => 'María', 'apellidos' => 'Gómez', 'telefono' => '9612345678', 'rfc' => 'gomm850312ab1',
        ]);

        $cliente = Cliente::firstOrFail();
        $respuesta->assertRedirect(route('clientes.show', $cliente));
        $this->assertSame('GOMM850312AB1', $cliente->rfc);
    }

    public function test_valida_telefono_rfc_y_razon_social(): void
    {
        $this->actingAs($this->recepcion)
            ->post('/clientes', ['tipo_persona' => 'moral', 'nombre' => 'Flotilla', 'rfc' => 'NO-VALIDO'])
            ->assertSessionHasErrors(['telefono', 'rfc', 'razon_social']);

        $this->assertSame(0, Cliente::count());
    }

    public function test_busca_clientes_por_telefono(): void
    {
        Cliente::create(['nombre' => 'Ana', 'telefono' => '9610000001']);
        Cliente::create(['nombre' => 'Beto', 'telefono' => '9610000002']);

        $this->actingAs($this->recepcion)->get('/clientes?buscar=0001')
            ->assertSee('Ana')->assertDontSee('Beto');
    }

    public function test_no_borra_a_una_persona_que_ya_entrego_un_vehiculo(): void
    {
        $orden = $this->ordenConRecepcion($this->recepcion);

        $this->actingAs($this->recepcion)->delete(route('clientes.destroy', $orden->cliente))
            ->assertSessionHas('error');

        $this->assertNotNull($orden->cliente->fresh());
    }

    public function test_borra_a_una_persona_sin_ordenes(): void
    {
        $persona = $this->persona();

        $this->actingAs($this->recepcion)->delete(route('clientes.destroy', $persona))
            ->assertRedirect(route('clientes.index'));

        $this->assertSoftDeleted($persona);
    }

    public function test_registra_vehiculo_normalizando_placas_y_vin(): void
    {
        $aveo = ModeloVehiculo::where('nombre', 'Aveo')->firstOrFail();

        $this->actingAs($this->recepcion)->post('/vehiculos', [
            'modelo_vehiculo_id' => $aveo->id,
            'placas' => 'txz-45 67', 'vin' => '3g1ta5af4hl 234567', 'km_actual' => 112000,
        ])->assertRedirect();

        $v = Vehiculo::firstOrFail();
        $this->assertSame(0, $v->km_actual, 'El kilometraje se captura en la recepción, no al registrar');
        $this->assertSame('TXZ4567', $v->placas_normalizadas);
        $this->assertSame('3G1TA5AF4HL234567', $v->vin);
        $this->assertSame($aveo->marca_id, $v->marca_id, 'La marca debe salir del modelo');

        // Se encuentra escribiendo las placas de otra forma
        $this->get('/vehiculos?buscar=TXZ4567')->assertSee('Aveo');
    }

    public function test_el_registro_de_vehiculo_no_pide_kilometraje(): void
    {
        $this->actingAs($this->recepcion)->get(route('vehiculos.create'))
            ->assertOk()
            ->assertDontSee('name="km_actual"', false);
    }

    public function test_placas_no_encontradas_en_recepcion_se_prellenan_al_registrar(): void
    {
        $this->actingAs($this->recepcion)->get(route('ordenes.create', ['buscar' => 'abc-12-34']))
            ->assertSee('No encontramos ese vehículo.')
            ->assertSee(route('vehiculos.create', ['placas' => 'abc-12-34']), false);

        $this->get(route('vehiculos.create', ['placas' => 'abc-12-34']))
            ->assertSee('name="placas" value="ABC-12-34"', false);
    }

    public function test_un_vin_no_encontrado_en_recepcion_se_prellena_como_numero_de_serie(): void
    {
        $this->actingAs($this->recepcion)->get(route('ordenes.create', ['buscar' => '3N1CN7AD5KL123456']))
            ->assertSee(route('vehiculos.create', ['vin' => '3N1CN7AD5KL123456']), false);

        $this->get(route('vehiculos.create', ['vin' => '3n1cn7ad5kl123456']))
            ->assertSee('name="vin" value="3N1CN7AD5KL123456"', false)
            ->assertSee('name="placas" value=""', false);
    }

    public function test_el_formulario_de_vehiculo_carga_el_buscador_de_marca_y_modelo(): void
    {
        $vehiculo = $this->vehiculo();

        foreach ([route('vehiculos.create'), route('vehiculos.edit', $vehiculo)] as $url) {
            $this->actingAs($this->recepcion)->get($url)
                ->assertOk()
                ->assertSee('<optgroup label="Nissan">', false)
                ->assertSee('Nissan Versa')
                ->assertSeeInOrder(['vendor/jquery/jquery.min.js', 'vendor/select2/select2.min.js', "$('#modelo_vehiculo_id')"], false);
        }

        foreach (['jquery/jquery.min.js', 'select2/select2.min.js', 'select2/select2.min.css', 'select2/es.js'] as $archivo) {
            $this->assertFileExists(public_path("vendor/{$archivo}"));
        }
    }

    public function test_un_mecanico_no_entra_al_formulario_de_vehiculo(): void
    {
        $this->actingAs($this->usuario(Rol::Mecanico))->get(route('vehiculos.create'))->assertForbidden();
    }

    public function test_rechaza_vin_repetido_o_con_letras_invalidas(): void
    {
        $existente = $this->vehiculo(['vin' => '3N1CN7AD5KL123456']);

        $base = ['modelo_vehiculo_id' => $existente->modelo_vehiculo_id];

        $this->actingAs($this->recepcion)->post('/vehiculos', $base + ['vin' => '3n1cn7ad5kl123456'])
            ->assertSessionHasErrors(['vin' => 'Ya existe un vehículo con ese número de serie.']);

        $this->post('/vehiculos', $base + ['vin' => '3N1CN7AD5KL12345O']) // la O no existe en un VIN
            ->assertSessionHasErrors('vin');
    }

    public function test_alta_rapida_de_un_modelo_que_no_esta_en_el_catalogo(): void
    {
        $this->actingAs($this->recepcion)->post('/vehiculos', [
            'nueva_marca' => 'BYD', 'nuevo_modelo' => 'Dolphin', 'tipo_carroceria' => 'hatchback',
        ])->assertRedirect();

        $modelo = ModeloVehiculo::where('nombre', 'Dolphin')->firstOrFail();
        $this->assertFalse($modelo->verificado, 'Debe quedar por verificar');
        $this->assertFalse($modelo->marca->verificado);
        $this->assertSame($modelo->id, Vehiculo::firstOrFail()->modelo_vehiculo_id);

        // El administrador lo ve en pendientes
        $this->actingAs($this->usuario(Rol::Administrador))->get('/marcas')->assertSee('Por verificar')->assertSee('Dolphin');
    }

    public function test_el_vehiculo_se_registra_sin_titular_y_con_su_departamento(): void
    {
        $this->seed(DepartamentosSeeder::class);
        $aveo = ModeloVehiculo::where('nombre', 'Aveo')->firstOrFail();
        $depto = Departamento::first();

        $this->actingAs($this->recepcion)->post('/vehiculos', [
            'modelo_vehiculo_id' => $aveo->id,
            'departamento_id' => $depto->id,
            'placas' => 'ABC-12-34',
        ])->assertRedirect();

        $this->assertSame($depto->id, Vehiculo::firstOrFail()->departamento_id);
        $this->assertSame(0, Cliente::count(), 'Registrar un vehículo no crea personas');
    }

    public function test_el_formulario_de_vehiculo_ya_no_pide_titular(): void
    {
        $this->actingAs($this->recepcion)->get(route('vehiculos.create'))
            ->assertOk()
            ->assertDontSee('name="cliente_id"', false)
            ->assertDontSee('Titular');
    }

    public function test_editar_el_vehiculo_conserva_su_historial_y_kilometraje(): void
    {
        $vehiculo = $this->vehiculo();
        $orden = $this->ordenConRecepcion($this->recepcion, $vehiculo);

        $this->actingAs($this->recepcion)->put(route('vehiculos.update', $vehiculo), [
            'modelo_vehiculo_id' => $vehiculo->modelo_vehiculo_id, 'placas' => $vehiculo->placas, 'color' => 'Azul',
            'km_actual' => 0, // no debe bajar el kilometraje desde aquí
        ])->assertRedirect();

        $vehiculo->refresh();
        $this->assertSame('Azul', $vehiculo->color);
        $this->assertSame(1, $vehiculo->ordenes()->count(), 'Las órdenes siguen con el vehículo');
        $this->assertSame($orden->recepcion->km, $vehiculo->km_actual);
    }

    public function test_la_ficha_del_vehiculo_muestra_quien_lo_entrego_en_cada_orden(): void
    {
        $orden = $this->ordenConRecepcion($this->recepcion);

        $this->actingAs($this->recepcion)->get(route('vehiculos.show', $orden->vehiculo))
            ->assertOk()
            ->assertSee('Entregó: Juan Pérez');
    }

    public function test_marca_y_modelo_va_despues_de_placas_y_se_marca_como_obligatorio(): void
    {
        $this->actingAs($this->recepcion)->get(route('vehiculos.create'))
            ->assertOk()
            ->assertSeeInOrder(['Datos principales', 'name="placas"', 'Marca y modelo <span class="requerido"', 'Identificación del vehículo', 'name="vin"'], false)
            ->assertSee('<span class="requerido">*</span> obligatorio', false);
    }
}
