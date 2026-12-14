<?php

namespace Tests\Feature;

use App\Enums\EstadoInspeccion;
use App\Enums\Rol;
use App\Enums\TipoInspeccion;
use App\Models\AnguloFoto;
use App\Models\ChecklistItem;
use App\Models\OrdenServicio;
use App\Models\User;
use App\Models\ZonaVehiculo;
use Database\Seeders\ChecklistRecepcionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Concerns\DatosDelTaller;
use Tests\TestCase;

/** La recepción completa en la tableta, paso a paso, como la haría recepción. */
class RecepcionTest extends TestCase
{
    use DatosDelTaller, RefreshDatabase;

    private User $recepcion;

    protected function setUp(): void
    {
        parent::setUp();
        $this->cargarCatalogos();
        Storage::fake('local');
        $this->recepcion = $this->usuario(Rol::Recepcionista);
    }

    public function test_recepcion_completa_desde_la_tableta(): void
    {
        $vehiculo = $this->vehiculo();

        // 1. Busca por placas escritas distinto y abre la orden
        $this->actingAs($this->recepcion)->get('/ordenes/nueva?buscar=dhx1234')->assertSee('Versa');

        $respuesta = $this->post('/ordenes', ['vehiculo_id' => $vehiculo->id, 'cliente_id' => $this->persona()->id, 'motivo_ingreso' => 'Ruido al frenar', 'tipo' => 'servicio']);
        $orden = OrdenServicio::firstOrFail();
        $respuesta->assertRedirect(route('inspecciones.edit', $orden->recepcion));
        $this->assertSame('MTZ-000001', $orden->folio);

        // 2. La pantalla de captura muestra checklist, fotos y lo que falta
        $this->get(route('inspecciones.edit', $orden->recepcion))
            ->assertOk()->assertSee('Revisión del vehículo')->assertSee('Llanta de refacción')->assertSee('Odómetro')->assertSee('Faltan');

        // 3. Guarda avance parcial: se puede salir y regresar
        $this->put(route('inspecciones.update', $orden->recepcion), ['km' => 85200, 'nivel_combustible' => 3])
            ->assertSessionHas('ok', 'Avance guardado.');
        $this->assertSame(85200, $orden->recepcion->fresh()->km);

        // 4. Intentar completar a medias regresa la lista exacta de lo que falta
        $this->post(route('inspecciones.completar', $orden->recepcion))
            ->assertSessionHasErrors('inspeccion');
        $this->assertSame(EstadoInspeccion::Borrador, $orden->recepcion->fresh()->estado);

        // 5. Checklist + declaraciones + términos
        $respuestas = ChecklistItem::aplicables(TipoInspeccion::Recepcion, 'sedan')
            ->mapWithKeys(fn ($i) => [$i->id => ['valor' => $this->respuestaValida($i)]])->all();

        $this->put(route('inspecciones.update', $orden->recepcion), [
            'km' => 85200, 'nivel_combustible' => 3, 'placas' => 'DHX-12-34',
            'sin_danios' => '0', 'cliente_retiro_valores' => '1', 'objetos_personales' => 'Silla de bebé',
            'acepta_terminos' => '1',
            'respuestas' => $respuestas,
        ])->assertSessionHasNoErrors();

        // 6. Fotos por ángulo con "Guardar avance" (se suben reales y se guardan con su huella)
        $fotos = AnguloFoto::obligatoriosPara('sedan')->mapWithKeys(fn ($a) => [$a->id => UploadedFile::fake()->image("{$a->clave}.jpg", 800, 600)])->all();
        $this->put(route('inspecciones.update', $orden->recepcion), ['fotos' => $fotos])->assertSessionHas('ok', 'Avance guardado.');

        $foto = $orden->recepcion->fotos()->firstOrFail();
        Storage::disk('local')->assertExists($foto->ruta);
        $this->assertSame(64, strlen($foto->hash_sha256));
        $this->assertSame('inspeccion', $foto->adjuntable_type, 'Usa el alias corto del morph map');

        // 7. Un rayón con su foto
        $zona = ZonaVehiculo::where('clave', 'puerta_del_izq')->firstOrFail();
        $this->post(route('danios.store', $orden->recepcion), [
            'zona_vehiculo_id' => $zona->id, 'vista' => 'izquierda', 'tipo' => 'rayon', 'severidad' => 'leve',
            'medida_cm' => 15, 'foto' => UploadedFile::fake()->image('rayon.jpg'),
        ])->assertSessionHas('ok', 'Daño registrado.');

        // 8. Firma dibujada en el canvas + "Guardar y completar" en el mismo envío: ya no falta nada
        $this->put(route('inspecciones.update', $orden->recepcion), ['firma' => $this->firmaPng(), 'acepta_terminos' => '1', 'completar' => '1'])
            ->assertRedirect(route('ordenes.qr', $orden))
            ->assertSessionHas('ok');

        $recepcion = $orden->recepcion->fresh();
        $this->assertTrue($recepcion->estaCompletada());
        $this->assertSame(85200, $vehiculo->fresh()->km_actual);
        $this->assertSame(1, $recepcion->danios()->count());

        // La orden muestra el resumen con las fotos
        $this->get(route('ordenes.show', $orden))->assertOk()->assertSee('Completada')->assertSee('1 registrados');
    }

    public function test_el_guardado_automatico_responde_json_sin_redirigir(): void
    {
        // La pantalla guarda el avance así antes de subir fotos, para no perder respuestas.
        $orden = OrdenServicio::abrir($this->vehiculo(), $this->recepcion, 'Revisión', $this->persona());
        $gato = ChecklistItem::where('nombre', 'Gato')->firstOrFail();

        $this->actingAs($this->recepcion)
            ->putJson(route('inspecciones.update', $orden->recepcion), ['respuestas' => [$gato->id => ['valor' => 'no', 'comentario' => 'no trae']]])
            ->assertOk()->assertJson(['guardado' => true]);

        $respuesta = $orden->recepcion->respuestas()->where('checklist_item_id', $gato->id)->firstOrFail();
        $this->assertSame('no', $respuesta->valor);
        $this->assertSame('Gato', $respuesta->item_nombre);
    }

    public function test_la_recepcion_propone_una_llave_entregada_por_defecto(): void
    {
        $orden = OrdenServicio::abrir($this->vehiculo(), $this->recepcion, 'Revisión', $this->persona());
        $llaves = ChecklistItem::where('nombre', 'Llaves entregadas (cantidad)')->firstOrFail();

        $this->actingAs($this->recepcion)->get(route('inspecciones.edit', $orden->recepcion))
            ->assertOk()
            ->assertSee('name="respuestas[' . $llaves->id . '][valor]" value="1"', false);
    }

    public function test_el_checklist_compacto_trae_marcar_todos_por_grupo(): void
    {
        $orden = OrdenServicio::abrir($this->vehiculo(), $this->recepcion, 'Revisión', $this->persona());

        $pagina = $this->actingAs($this->recepcion)->get(route('inspecciones.edit', $orden->recepcion))->assertOk();

        // Botones para marcar toda una columna (ej. "Bueno" en Exterior) y para limpiar el grupo
        $pagina->assertSee('data-marcar="bueno"', false)->assertSee('data-marcar="no"', false)->assertSee('data-limpiar', false);
        // Cada punto de opciones lleva un campo vacío antes, para que "Limpiar" sí borre al guardar
        $gato = ChecklistItem::where('nombre', 'Gato')->firstOrFail();
        $pagina->assertSee('<input type="hidden" name="respuestas[' . $gato->id . '][valor]" value="">', false);
    }

    public function test_las_preguntas_de_si_no_de_funcionamiento_tienen_su_propio_marcar_todos(): void
    {
        // "El vehículo enciende" y "Llegó en grúa" van en Funcionamiento, fuera del Tablero:
        // "Marcar todos: No" del Tablero (ningún testigo encendido) no debe decir que el auto no enciende.
        $this->assertSame('funcionamiento', ChecklistItem::where('nombre', 'El vehículo enciende')->firstOrFail()->grupo->value);
        $this->assertFalse(ChecklistItem::where('grupo', 'tablero')->where('nombre', 'Llegó en grúa')->exists());

        // Su bloque de Sí/No lleva sus propios botones (solo afectan a ese bloque, no al Tablero).
        $orden = OrdenServicio::abrir($this->vehiculo(), $this->recepcion, 'Revisión', $this->persona());
        $this->actingAs($this->recepcion)->get(route('inspecciones.edit', $orden->recepcion))
            ->assertSeeInOrder(['Funcionamiento', 'data-marcar="si" data-tipo="si_no"', 'data-marcar="no" data-tipo="si_no"', 'El vehículo enciende', 'Llegó en grúa', 'data-marcar="bueno"'], false);
    }

    public function test_el_checklist_incluye_equipo_policial_y_espejos(): void
    {
        $nuevos = ['Radio policial', 'Sirena', 'Torreta', 'Espejo lateral derecho', 'Espejo lateral izquierdo', 'Espejo retrovisor'];
        $orden = OrdenServicio::abrir($this->vehiculo(), $this->recepcion, 'Revisión', $this->persona());
        $items = ChecklistItem::whereIn('nombre', $nuevos)->get();
        $this->assertCount(6, $items);

        $this->actingAs($this->recepcion)->get(route('inspecciones.edit', $orden->recepcion))
            ->assertSeeInOrder(['Accesorios', 'Equipo policial', 'Radio policial', 'Sirena', 'Torreta', 'Pintura en general', 'Espejo lateral derecho', 'Espejo lateral izquierdo', 'Espejo retrovisor']);
        // Solo los espejos laterales son obligatorios, uno por lado
        $this->assertSame(
            ['Espejo lateral derecho', 'Espejo lateral izquierdo'],
            $orden->recepcion->checklistPendiente()->flatten()->intersect($nuevos)->values()->all(),
        );

        $radio = $items->firstWhere('nombre', 'Radio policial');
        $this->put(route('inspecciones.update', $orden->recepcion), ['respuestas' => [$radio->id => ['valor' => 'si']]])->assertSessionHasNoErrors();
        $this->assertSame('si', $orden->recepcion->respuestas()->where('checklist_item_id', $radio->id)->value('valor'));

        $this->put(route('inspecciones.update', $orden->recepcion), ['respuestas' => [$radio->id => ['valor' => 'bueno']]]);
        $this->assertContains('Checklist: «Radio policial» tiene un valor no válido (bueno).', $orden->recepcion->fresh()->faltantes());
    }

    public function test_la_migracion_retira_espejos_laterales_y_conserva_las_respuestas_anteriores(): void
    {
        $this->assertFalse(ChecklistItem::where('nombre', 'Espejos laterales')->exists());

        // Base anterior: el punto único y los nuevos todavía opcionales
        $anterior = ChecklistItem::create(['grupo' => 'exterior', 'nombre' => 'Espejos laterales', 'tipo_respuesta' => 'estado', 'orden' => 40]);
        $porLado = ChecklistItem::where('nombre', 'like', 'Espejo lateral %');
        $porLado->update(['obligatorio' => false]);
        $inspeccion = OrdenServicio::abrir($this->vehiculo(), $this->recepcion, 'Revisión', $this->persona())->recepcion;
        $inspeccion->respuestas()->create(['checklist_item_id' => $anterior->id, 'valor' => 'regular']);
        $migracion = require database_path('migrations/2026_12_01_000001_reemplazar_espejos_laterales_por_derecho_e_izquierdo.php');

        $migracion->up();

        $this->seed(ChecklistRecepcionSeeder::class);
        $this->assertSoftDeleted($anterior);
        $this->assertSame(2, $porLado->clone()->where('obligatorio', true)->count());
        $this->assertSame('Espejos laterales', $inspeccion->fresh()->checklistPorGrupo()['Exterior']->first()->item_nombre);

        $migracion->down();

        $this->assertNotSoftDeleted($anterior);
        $this->assertSame(0, $porLado->clone()->where('obligatorio', true)->count());
    }

    public function test_volver_a_cargar_el_checklist_no_duplica_puntos(): void
    {
        $antes = ChecklistItem::count();

        $this->seed(ChecklistRecepcionSeeder::class);

        $this->assertSame($antes, ChecklistItem::count());
    }

    public function test_limpiar_un_punto_borra_su_respuesta_al_guardar(): void
    {
        $orden = OrdenServicio::abrir($this->vehiculo(), $this->recepcion, 'Revisión', $this->persona());
        $gato = ChecklistItem::where('nombre', 'Gato')->firstOrFail();

        $this->actingAs($this->recepcion)->put(route('inspecciones.update', $orden->recepcion), ['respuestas' => [$gato->id => ['valor' => 'si']]]);
        $this->assertSame(1, $orden->recepcion->respuestas()->count());

        // Así llega del formulario cuando se limpió: solo el campo vacío, sin opción marcada
        $this->put(route('inspecciones.update', $orden->recepcion), ['respuestas' => [$gato->id => ['valor' => '', 'comentario' => '']]]);
        $this->assertSame(0, $orden->recepcion->respuestas()->count());
    }

    public function test_ignora_respuestas_de_puntos_que_no_aplican(): void
    {
        // Un punto exclusivo de motocicleta no se guarda en la recepción de un sedán.
        $orden = OrdenServicio::abrir($this->vehiculo(), $this->recepcion, 'Revisión', $this->persona());
        $soloMoto = ChecklistItem::where('nombre', 'Delantera')->firstOrFail();

        $this->actingAs($this->recepcion)->put(route('inspecciones.update', $orden->recepcion), ['respuestas' => [$soloMoto->id => ['valor' => 'bueno'], 99999 => ['valor' => 'si']]]);

        $this->assertSame(0, $orden->recepcion->respuestas()->count());
    }

    public function test_una_inspeccion_completada_ya_no_se_puede_modificar(): void
    {
        $orden = $this->ordenConRecepcion($this->recepcion);
        $insp = $orden->recepcion;

        $this->actingAs($this->recepcion);
        $this->put(route('inspecciones.update', $insp), ['km' => 1])->assertStatus(409);
        $this->put(route('inspecciones.update', $insp), ['fotos' => [1 => UploadedFile::fake()->image('x.jpg')]])->assertStatus(409);
        $this->post(route('danios.store', $insp), ['vista' => 'frontal', 'tipo' => 'golpe', 'severidad' => 'leve'])->assertStatus(409);
        $this->put(route('inspecciones.update', $insp), ['firma' => $this->firmaPng()])->assertStatus(409);

        // Abrir la captura de nuevo solo redirige a la orden
        $this->get(route('inspecciones.edit', $insp))->assertRedirect(route('ordenes.show', $orden));
        $this->assertNotSame(1, $insp->fresh()->km);
    }

    public function test_la_seccion_de_danios_solo_aparece_si_marcan_que_tiene_danios(): void
    {
        $orden = OrdenServicio::abrir($this->vehiculo(), $this->recepcion, 'Revisión', $this->persona());
        $insp = $orden->recepcion;
        $this->actingAs($this->recepcion);

        $oculta = function () use ($insp): bool {
            preg_match('/<div[^>]*id="seccion-danios"[^>]*>/', $this->get(route('inspecciones.edit', $insp))->getContent(), $etiqueta);

            return (bool) preg_match('/\shidden\b/', $etiqueta[0]);
        };

        // Sin contestar o «sin daños»: oculta
        $this->assertTrue($oculta());
        $insp->update(['sin_danios' => true]);
        $this->assertTrue($oculta());

        // «Sí, tiene daños»: visible
        $insp->update(['sin_danios' => false]);
        $this->assertFalse($oculta());

        // Con daños registrados nunca se oculta, aunque marquen «sin daños», para poder eliminarlos
        $insp->danios()->create(['vista' => 'frontal', 'pos_x' => 50, 'pos_y' => 50, 'tipo' => 'golpe', 'severidad' => 'leve']);
        $insp->update(['sin_danios' => true]);
        $this->assertFalse($oculta());
    }

    public function test_marcar_sin_danios_y_registrar_uno_no_se_contradice(): void
    {
        $orden = OrdenServicio::abrir($this->vehiculo(), $this->recepcion, 'Revisión', $this->persona());
        $orden->recepcion->update(['sin_danios' => true]);

        $this->actingAs($this->recepcion)->post(route('danios.store', $orden->recepcion), ['vista' => 'frontal', 'tipo' => 'golpe', 'severidad' => 'moderado']);

        $this->assertFalse($orden->recepcion->fresh()->sin_danios, 'Al registrar un daño deja de estar "sin daños"');
    }

    public function test_km_menor_al_anterior_exige_justificacion(): void
    {
        $orden = OrdenServicio::abrir($this->vehiculo(['km_actual' => 90000]), $this->recepcion, 'Revisión', $this->persona());

        $this->actingAs($this->recepcion)->put(route('inspecciones.update', $orden->recepcion), ['km' => 1200]);

        $this->assertContains('El kilometraje es menor al anterior (90000); escribe la justificación.', $orden->recepcion->fresh()->faltantes());
    }

    public function test_rechaza_archivos_que_no_son_imagenes_y_firmas_falsas(): void
    {
        $orden = OrdenServicio::abrir($this->vehiculo(), $this->recepcion, 'Revisión', $this->persona());
        $angulo = AnguloFoto::firstOrFail();

        $this->actingAs($this->recepcion)
            ->put(route('inspecciones.update', $orden->recepcion), ['fotos' => [$angulo->id => UploadedFile::fake()->create('virus.pdf', 10, 'application/pdf')]])
            ->assertSessionHasErrors('fotos.' . $angulo->id);

        $this->put(route('inspecciones.update', $orden->recepcion), ['firma' => 'data:image/png;base64,' . base64_encode('no soy png'), 'km' => 99999])
            ->assertSessionHasErrors('firma');

        $this->assertNull($orden->recepcion->fresh()->km, 'Si la firma no se pudo leer, no se guarda nada del envío');

        $this->assertSame(0, $orden->recepcion->adjuntos()->count());
    }

    public function test_fotos_y_firma_se_guardan_con_los_botones_del_formulario_general(): void
    {
        $orden = OrdenServicio::abrir($this->vehiculo(), $this->recepcion, 'Revisión', $this->persona());
        $angulo = AnguloFoto::firstOrFail();

        // Ya no hay botones aparte: los campos pertenecen al formulario principal
        $this->actingAs($this->recepcion)->get(route('inspecciones.edit', $orden->recepcion))
            ->assertSee('id="principal" enctype="multipart/form-data"', false)
            ->assertSee('name="fotos[' . $angulo->id . ']" form="principal"', false)
            ->assertSee('name="firma" id="firma" form="principal"', false)
            ->assertDontSee('Subir fotos seleccionadas')
            ->assertDontSee('Guardar firma');

        // Un solo "Guardar avance" guarda datos, foto y firma
        $this->put(route('inspecciones.update', $orden->recepcion), [
            'km' => 85200,
            'fotos' => [$angulo->id => UploadedFile::fake()->image('frente.jpg')],
            'firma' => $this->firmaPng(),
        ])->assertSessionHas('ok', 'Avance guardado.');

        $recepcion = $orden->recepcion->fresh();
        $this->assertSame(85200, $recepcion->km);
        $this->assertSame(1, $recepcion->fotos()->count());
        $this->assertNotNull($recepcion->firma);
    }

    public function test_la_foto_se_sube_sola_sin_tocar_el_resto_del_formulario(): void
    {
        $orden = OrdenServicio::abrir($this->vehiculo(), $this->recepcion, 'Revisión', $this->persona());
        $orden->recepcion->update(['acepta_terminos' => true, 'sin_placas' => true]);
        $angulo = AnguloFoto::firstOrFail();

        // La pantalla sabe a dónde subir cada foto
        $this->actingAs($this->recepcion)->get(route('inspecciones.edit', $orden->recepcion))
            ->assertSee('data-subir="' . route('inspecciones.fotos', $orden->recepcion) . '"', false);

        // JavaScript manda solo la foto y recibe la dirección para mostrarla
        $respuesta = $this->postJson(route('inspecciones.fotos', $orden->recepcion), ['fotos' => [$angulo->id => UploadedFile::fake()->image('frente.jpg')]])
            ->assertOk()
            ->assertJsonPath('fotos.0.angulo_foto_id', $angulo->id);

        $foto = $orden->recepcion->fotos()->firstOrFail();
        $this->assertSame(route('adjuntos.show', $foto), $respuesta->json('fotos.0.url'));
        Storage::disk('local')->assertExists($foto->ruta);

        // Lo demás capturado no se toca (las casillas no se apagan)
        $recepcion = $orden->recepcion->fresh();
        $this->assertTrue($recepcion->acepta_terminos);
        $this->assertTrue($recepcion->sin_placas);
    }

    public function test_la_subida_automatica_de_fotos_respeta_las_reglas(): void
    {
        $orden = OrdenServicio::abrir($this->vehiculo(), $this->recepcion, 'Revisión', $this->persona());
        $angulo = AnguloFoto::firstOrFail();
        $url = route('inspecciones.fotos', $orden->recepcion);

        // Solo imágenes
        $this->actingAs($this->recepcion)
            ->postJson($url, ['fotos' => [$angulo->id => UploadedFile::fake()->create('virus.pdf', 10, 'application/pdf')]])
            ->assertStatus(422)->assertJsonValidationErrors('fotos.' . $angulo->id);

        // El mecánico no captura la recepción
        $this->actingAs($this->usuario(Rol::Mecanico))
            ->postJson($url, ['fotos' => [$angulo->id => UploadedFile::fake()->image('f.jpg')]])
            ->assertForbidden();

        // Después de la firma sí se aceptan fotos faltantes (la inspección sigue en borrador)
        $this->adjuntoFalso($orden->recepcion, \App\Enums\TipoAdjunto::Firma);
        $this->actingAs($this->recepcion)
            ->postJson($url, ['fotos' => [$angulo->id => UploadedFile::fake()->image('f.jpg')]])
            ->assertOk();

        $this->assertSame(1, $orden->recepcion->fotos()->count());

        // Completada: es evidencia, no se modifica
        $completada = $this->ordenConRecepcion($this->usuario(Rol::Recepcionista), $this->vehiculo(['placas' => 'XYZ-99-99']))->recepcion;
        $this->postJson(route('inspecciones.fotos', $completada), ['fotos' => [$angulo->id => UploadedFile::fake()->image('f.jpg')]])
            ->assertStatus(409);
    }

    public function test_los_errores_de_la_foto_se_explican_en_espanol(): void
    {
        $orden = OrdenServicio::abrir($this->vehiculo(), $this->recepcion, 'Revisión', $this->persona());
        $angulo = AnguloFoto::firstOrFail();
        $url = route('inspecciones.fotos', $orden->recepcion);

        $this->actingAs($this->recepcion)
            ->postJson($url, ['fotos' => [$angulo->id => UploadedFile::fake()->create('virus.pdf', 10, 'application/pdf')]])
            ->assertJsonValidationErrors(['fotos.' . $angulo->id => 'Foto debe ser una imagen.']);

        // PHP descarta la foto si pesa más que upload_max_filesize (lo que pasaba con la cámara del iPad)
        $demasiadoPesada = new UploadedFile(UploadedFile::fake()->image('camara.jpg')->getPathname(), 'camara.jpg', 'image/jpeg', UPLOAD_ERR_INI_SIZE, true);
        $this->postJson($url, ['fotos' => [$angulo->id => $demasiadoPesada]])
            ->assertJsonValidationErrors(['fotos.' . $angulo->id => 'pesa más de lo que permite el servidor']);

        $this->assertSame(0, $orden->recepcion->fotos()->count());
    }

    public function test_la_pantalla_reduce_las_fotos_antes_de_subirlas(): void
    {
        $orden = OrdenServicio::abrir($this->vehiculo(), $this->recepcion, 'Revisión', $this->persona());

        $this->actingAs($this->recepcion)->get(route('inspecciones.edit', $orden->recepcion))
            ->assertSee('function reducirFoto', false)
            ->assertSee("'image/jpeg', 0.85", false);
    }

    public function test_los_errores_de_validacion_salen_debajo_de_los_botones_de_guardar(): void
    {
        $orden = OrdenServicio::abrir($this->vehiculo(), $this->recepcion, 'Revisión', $this->persona());
        $pantalla = route('inspecciones.edit', $orden->recepcion);

        // Dato inválido al guardar avance
        $this->actingAs($this->recepcion)->from($pantalla)
            ->put(route('inspecciones.update', $orden->recepcion), ['nivel_combustible' => 20])
            ->assertRedirect($pantalla);
        $html = $this->get($pantalla)
            ->assertSeeInOrder(['Guardar y completar', 'Revisa lo siguiente:', 'Nivel de gasolina debe estar entre 0 y 8.'])
            ->getContent();
        $this->assertSame(1, substr_count($html, 'Revisa lo siguiente:'), 'El error ya no se repite arriba de la pantalla');

        // Completar a medias: lo que falta también aparece junto a los botones
        $this->from($pantalla)->put(route('inspecciones.update', $orden->recepcion), ['completar' => '1']);
        $this->get($pantalla)->assertSeeInOrder(['Guardar y completar', 'Todavía no se puede completar.', 'Accesorios', 'faltan', '«Gato»']);
    }

    public function test_los_objetos_que_se_quedan_dependen_de_los_valores_y_no_de_los_danios(): void
    {
        $insp = OrdenServicio::abrir($this->vehiculo(), $this->recepcion, 'Revisión', $this->persona())->recepcion;
        $oculto = function () use ($insp): bool {
            preg_match('/<div[^>]*id="objetos-captura"[^>]*>/', $this->get(route('inspecciones.edit', $insp))->getContent(), $etiqueta);

            return str_contains($etiqueta[0], 'hidden');
        };
        $this->actingAs($this->recepcion);

        $this->assertTrue($oculto(), 'Sin responder');

        $this->put(route('inspecciones.update', $insp), ['sin_danios' => '0']);
        $this->assertTrue($oculto(), 'Tener daños no lo muestra');

        $this->put(route('inspecciones.update', $insp), ['sin_danios' => '1', 'cliente_retiro_valores' => '0']);
        $this->assertFalse($oculto(), 'No retiró sus objetos');

        $this->put(route('inspecciones.update', $insp), ['cliente_retiro_valores' => '1']);
        $this->assertTrue($oculto(), 'Sí los retiró');

        $this->put(route('inspecciones.update', $insp), ['cliente_retiro_valores' => '1', 'objetos_personales' => 'Silla de bebé']);
        $this->assertFalse($oculto(), 'Lo ya capturado no se esconde');
    }

    public function test_al_fallar_la_validacion_conserva_visible_el_campo_de_objetos(): void
    {
        $insp = OrdenServicio::abrir($this->vehiculo(), $this->recepcion, 'Revisión', $this->persona())->recepcion;
        $pantalla = route('inspecciones.edit', $insp);

        $this->actingAs($this->recepcion)->from($pantalla)
            ->put(route('inspecciones.update', $insp), ['cliente_retiro_valores' => '0', 'objetos_personales' => str_repeat('x', 2001)])
            ->assertSessionHasErrors('objetos_personales');
        $this->get($pantalla)->assertSee('id="objetos-captura" >', false);
    }

    public function test_al_completar_se_indica_el_apartado_y_el_punto_del_checklist_que_falta(): void
    {
        $orden = OrdenServicio::abrir($this->vehiculo(), $this->recepcion, 'Revisión', $this->persona());
        $inspeccion = $orden->recepcion;
        $this->llenarInspeccion($inspeccion, 85100);
        // «Tablero» también es el nombre de otro apartado: por eso importa decir en cuál falta.
        $punto = ChecklistItem::where('grupo', 'interior')->where('nombre', 'Tablero')->firstOrFail();
        $inspeccion->respuestas()->where('checklist_item_id', $punto->id)->delete();
        $pantalla = route('inspecciones.edit', $inspeccion);

        $this->actingAs($this->recepcion)->from($pantalla)
            ->post(route('inspecciones.completar', $inspeccion))
            ->assertSessionHasErrors(['inspeccion' => 'Checklist: falta «Tablero» en Interior.']);

        $this->get($pantalla)
            ->assertSee('id="grupo-interior"', false)
            ->assertSeeInOrder(['Todavía no se puede completar.', '<a href="#grupo-interior"><strong>Interior</strong></a>: falta «Tablero».'], false)
            ->assertDontSee('Checklist: falta')
            ->assertDontSee('<a href="#grupo-accesorios">', false);
    }

    public function test_el_checklist_pendiente_omite_lo_respondido_y_lo_opcional(): void
    {
        $orden = OrdenServicio::abrir($this->vehiculo(), $this->recepcion, 'Revisión', $this->persona());
        $this->llenarInspeccion($orden->recepcion, 85100);
        $this->assertTrue($orden->recepcion->checklistPendiente()->isEmpty());

        $orden->recepcion->respuestas()->delete();
        $pendiente = $orden->recepcion->checklistPendiente();

        $this->assertContains('Gato', $pendiente['Accesorios']);
        $this->assertNotContains('Extintor', $pendiente['Accesorios'], 'Es opcional');
        $this->assertFalse($pendiente->has('Niveles del motor'), 'Todos sus puntos son opcionales');
    }

    public function test_volver_a_firmar_reemplaza_la_firma_anterior(): void
    {
        $orden = OrdenServicio::abrir($this->vehiculo(), $this->recepcion, 'Revisión', $this->persona());
        $this->actingAs($this->recepcion);

        $this->put(route('inspecciones.update', $orden->recepcion), ['firma' => $this->firmaPng()]);
        $primera = $orden->recepcion->firma()->first()->ruta;
        $this->put(route('inspecciones.update', $orden->recepcion), ['firma' => $this->firmaPng()]);

        $this->assertSame(1, $orden->recepcion->adjuntos()->where('tipo', 'firma')->count());
        Storage::disk('local')->assertMissing($primera);
    }

    public function test_se_pueden_subir_fotos_faltantes_despues_de_que_el_cliente_firmo(): void
    {
        $orden = OrdenServicio::abrir($this->vehiculo(), $this->recepcion, 'Revisión', $this->persona());
        $inspeccion = $orden->recepcion;
        $angulos = AnguloFoto::take(2)->get();

        $this->actingAs($this->recepcion);

        // El cliente firma con solo una foto tomada
        $this->put(route('inspecciones.update', $inspeccion), ['fotos' => [$angulos[0]->id => UploadedFile::fake()->image('antes.jpg')]])
            ->assertSessionHas('ok');
        $this->adjuntoFalso($inspeccion, \App\Enums\TipoAdjunto::Firma);

        // Aunque el cliente ya firmó, se puede agregar la foto faltante (la inspección sigue en borrador)
        $this->put(route('inspecciones.update', $inspeccion), ['fotos' => [$angulos[1]->id => UploadedFile::fake()->image('despues.jpg')]])
            ->assertSessionHas('ok');

        $this->assertSame(2, $inspeccion->fresh()->fotos()->count(), 'Debe existir la foto previa y la recién agregada');
    }

    public function test_las_fotos_solo_las_ve_quien_puede_ver_la_orden(): void
    {
        $orden = OrdenServicio::abrir($this->vehiculo(), $this->recepcion, 'Revisión', $this->persona());
        $angulo = AnguloFoto::firstOrFail();
        $this->actingAs($this->recepcion)->put(route('inspecciones.update', $orden->recepcion), ['fotos' => [$angulo->id => UploadedFile::fake()->image('f.jpg')]]);
        $foto = $orden->recepcion->fotos()->firstOrFail();

        $this->get(route('adjuntos.show', $foto))->assertOk();
        $this->actingAs($this->usuario(Rol::Mecanico))->get(route('adjuntos.show', $foto))->assertForbidden();
        auth()->logout();
        $this->get(route('adjuntos.show', $foto))->assertRedirect('/login');
    }
}
