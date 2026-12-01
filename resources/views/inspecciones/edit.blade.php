@extends('layouts.app')

@php
    $titulo = $inspeccion->esRecepcion() ? 'Recepción del vehículo' : 'Entrega del vehículo';
    $orden = $inspeccion->orden;
    // Opciones de respuesta según el tipo de punto del checklist
    $opciones = collect(\App\Enums\TipoRespuesta::cases())
        ->mapWithKeys(fn ($t) => [$t->value => $t->valores()])->filter()->all();
    $fotosPorAngulo = $inspeccion->fotos->groupBy('angulo_foto_id');
    // Los puntos del checklist pendientes se agrupan por apartado para que la lista no sea enorme.
    $sinChecklistPendiente = fn (array $mensajes) => collect($mensajes)->reject(fn ($m) => str_starts_with($m, 'Checklist: falta'));
@endphp

@section('titulo', $titulo . ' · ' . $orden->folio)

@push('styles')
<style>
    /* ── Inspección: hero ──────────────────────────────────────────────── */
    .ie-hero {
        background: var(--tarjeta);
        border: 1px solid var(--borde);
        border-radius: var(--radio);
        margin-bottom: 1rem;
        overflow: hidden;
        box-shadow: 0 1px 4px rgba(0,0,0,.06);
    }
    .ie-hero-acento {
        height: 4px;
    }
    .ie-hero-cuerpo {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        padding: 1.1rem 1.2rem;
        flex-wrap: wrap;
    }
    .ie-hero-izq {
        display: flex;
        align-items: center;
        gap: 1rem;
        min-width: 0;
    }
    .ie-hero-icono {
        flex-shrink: 0;
        width: 52px; height: 52px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
        line-height: 1;
        user-select: none;
    }
    .ie-hero-cuerpo h1 { margin: 0 0 .35rem; font-size: 1.35rem; }
    .ie-chips {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: .3rem .5rem;
    }
    .ie-chip {
        display: inline-flex;
        align-items: center;
        gap: .25rem;
        font-size: .78rem;
        font-weight: 600;
        padding: .15rem .55rem;
        border-radius: 999px;
        background: #e8f0fb;
        color: var(--primario);
    }
    .ie-chip-folio {
        font-family: ui-monospace, monospace;
        background: #f1f3f5;
        color: var(--texto);
        font-weight: 700;
    }
    .ie-chip-tenue {
        background: transparent;
        color: var(--tenue);
        font-weight: 400;
        padding-left: 0;
    }
    @media (max-width: 540px) {
        .ie-hero-icono { width: 44px; height: 44px; font-size: 1.3rem; border-radius: 9px; }
        .ie-hero-cuerpo h1 { font-size: 1.15rem; }
    }
</style>
@endpush

@section('contenido')
    @php
        $esRecepcion = $inspeccion->esRecepcion();
        $acentoGrad  = $esRecepcion
            ? 'linear-gradient(90deg,#1f5fbf 0%,#5b9cf6 100%)'
            : 'linear-gradient(90deg,#1e7a46 0%,#38a169 100%)';
        $iconoBg     = $esRecepcion
            ? 'linear-gradient(135deg,#1f5fbf 0%,#3b82e0 100%)'
            : 'linear-gradient(135deg,#1e7a46 0%,#38a169 100%)';
        $icono       = $esRecepcion ? '📋' : '🔑';
    @endphp
    <div class="ie-hero">
        <div class="ie-hero-acento" style="background: {{ $acentoGrad }};"></div>
        <div class="ie-hero-cuerpo">
            <div class="ie-hero-izq">
                <div class="ie-hero-icono" style="background: {{ $iconoBg }};">{{ $icono }}</div>
                <div>
                    <h1>{{ $titulo }}</h1>
                    <div class="ie-chips">
                        <span class="ie-chip ie-chip-folio">{{ $orden->folio }}</span>
                        <span class="ie-chip">{{ $orden->vehiculo->marca->nombre }} {{ $orden->vehiculo->modelo->nombre }}</span>
                        @if ($orden->vehiculo->placas)
                            <span class="ie-chip">{{ $orden->vehiculo->placas }}</span>
                        @endif
                        <span class="ie-chip ie-chip-tenue">{{ $orden->cliente->nombre_completo }}</span>
                        <span class="ie-chip ie-chip-tenue">Recibido: {{ $orden->fecha_ingreso->format('d/m/Y H:i') }}</span>
                    </div>
                </div>
            </div>
            <a href="{{ route('ordenes.show', $orden) }}" class="boton secundario">Ver orden</a>
        </div>
    </div>

    {{-- Lo que falta: se actualiza cada vez que se guarda. Los errores al guardar salen abajo, junto a los botones. --}}
    @if ($faltantes)
        <details class="aviso alerta" @if (count($faltantes) <= 8) open @endif>
            <summary><strong>Faltan {{ count($faltantes) }} datos para completar</strong></summary>
            <ul>
                @include('inspecciones._checklist_pendiente', ['pendiente' => $checklistPendiente])
                @foreach ($sinChecklistPendiente($faltantes) as $f)<li>{{ $f }}</li>@endforeach
            </ul>
        </details>
    @else
        <div class="aviso exito">Todo está capturado. Ya puedes completar {{ $inspeccion->esRecepcion() ? 'la recepción' : 'la entrega' }}.</div>
    @endif

    {{--
        El formulario principal se llama "principal". Algunos de sus campos están más abajo
        (fotos, firma, términos y botones finales) usando el atributo form="principal", porque
        entre ellos está el formulario de daños y HTML no permite formularios anidados.
    --}}
    <form method="POST" action="{{ route('inspecciones.update', $inspeccion) }}" id="principal" enctype="multipart/form-data">
        @csrf @method('PUT')

        <div class="tarjeta">
            <h2>1. Datos de llegada</h2>
            <div class="rejilla">
                <div class="campo">
                    <label for="km">Kilometraje</label>
                    <input type="number" id="km" name="km" value="{{ old('km', $inspeccion->km) }}" inputmode="numeric" min="0">
                    <p class="ayuda">Último registrado: {{ number_format($kmAnterior) }} km</p>
                </div>
                <div class="campo">
                    <label for="nivel_combustible">Nivel de gasolina</label>
                    <div style="display:flex; align-items:center; gap:.75rem;">
                        <select id="nivel_combustible" name="nivel_combustible" style="flex:1;">
                            <option value="">—</option>
                            @for ($i = 0; $i <= 8; $i++)
                                <option value="{{ $i }}" @selected((string) old('nivel_combustible', $inspeccion->nivel_combustible) === (string) $i)>
                                    {{ ['Vacío', '1/8', '1/4', '3/8', '1/2', '5/8', '3/4', '7/8', 'Lleno'][$i] }}
                                </option>
                            @endfor
                        </select>
                        {{-- Indicador visual del nivel de gasolina --}}
                        <svg id="gasolina-gauge" width="28" height="52" viewBox="0 0 28 52" aria-hidden="true" style="flex-shrink:0;">
                            <text x="1" y="8" font-size="7" font-weight="700" fill="#66727f" font-family="system-ui,sans-serif">F</text>
                            <rect x="2" y="10" width="20" height="32" rx="3" fill="none" stroke="#b8bfc8" stroke-width="1.5"/>
                            <rect id="gasolina-fill-rect" x="3.5" y="41" width="17" height="0" rx="2" fill="#1e7a46" style="transition:height .25s,y .25s,fill .25s;"/>
                            <text x="1" y="50" font-size="7" font-weight="700" fill="#66727f" font-family="system-ui,sans-serif">E</text>
                        </svg>
                    </div>
                </div>
                <div class="campo">
                    <label for="placas">Placas con las que llegó</label>
                    <input type="text" id="placas" name="placas" value="{{ old('placas', $inspeccion->placas) }}" style="text-transform: uppercase;">
                    <label class="casilla" style="margin-top: .35rem;"><input type="checkbox" name="sin_placas" value="1" @checked(old('sin_placas', $inspeccion->sin_placas))> Llegó sin placas</label>
                </div>
            </div>
            <div class="campo">
                <label for="km_justificacion">Justificación del kilometraje <span class="tenue">(solo si es menor al anterior: tablero cambiado, error de captura…)</span></label>
                <input type="text" id="km_justificacion" name="km_justificacion" value="{{ old('km_justificacion', $inspeccion->km_justificacion) }}">
            </div>
            <div class="rejilla">
                <div class="campo">
                    <label for="persona_nombre">{{ $inspeccion->esRecepcion() ? '¿Quién entrega el vehículo?' : '¿Quién recoge el vehículo?' }}</label>
                    <input type="text" id="persona_nombre" name="persona_nombre" value="{{ old('persona_nombre', $inspeccion->persona_nombre ?? $orden->cliente->nombre_completo) }}">
                    <label class="casilla" style="margin-top: .35rem;"><input type="checkbox" name="persona_es_cliente" value="1" @checked(old('persona_es_cliente', $inspeccion->persona_es_cliente))> Es el cliente</label>
                </div>
                <div class="campo">
                    <label for="persona_telefono">Teléfono de esa persona</label>
                    <input type="text" id="persona_telefono" name="persona_telefono" value="{{ old('persona_telefono', $inspeccion->persona_telefono ?? $orden->cliente->telefono) }}" inputmode="tel">
                </div>
            </div>
        </div>

        {{-- Checklist compacto: cada grupo es una tabla con las opciones como columnas.
             Tocar el título de una columna marca esa opción en todos los puntos que falten del grupo. --}}
        <div class="tarjeta">
            <div class="encabezado" style="margin-bottom: .25rem;">
                <h2 style="margin: 0;">2. Revisión del vehículo</h2>
                <span class="progreso" id="progreso-total"></span>
            </div>
            <p class="ayuda">Toca el título de una columna (<strong>Sí</strong>, <strong>Bueno</strong>…) para marcar todo el bloque (puedes cambiarlo las veces que quieras mientras no guardes; lo ya guardado se respeta) y luego corrige solo las excepciones. ✎ agrega un comentario. * obligatorio.</p>

            <div class="grupos-check">
                @foreach ($grupos as $grupo => $items)
                    @php($porTipo = $items->groupBy(fn ($i) => $i->tipo_respuesta->value))
                    {{-- Número de columnas de opciones del grupo (para que los campos de texto ocupen el mismo ancho) --}}
                    @php($columnas = max(1, $porTipo->keys()->map(fn ($t) => count($opciones[$t] ?? []))->max()))
                    <section class="grupo-check" id="grupo-{{ Str::slug($grupo) }}" data-grupo>
                        <header>
                            <h3>{{ $grupo }}</h3>
                            <span class="progreso" data-progreso></span>
                            <button type="button" class="boton-link chico" data-limpiar>Limpiar</button>
                        </header>
                        @if ($grupo === 'Tablero')
                            <p class="ayuda" style="margin: 0 0 .25rem;"><strong>Sí</strong> = el testigo enciende con el motor en marcha.</p>
                        @endif
                        <table class="matriz">
                            @foreach ($porTipo as $tipo => $puntos)
                                @if (isset($opciones[$tipo]))
                                    {{-- "Marcar todos" en bloques de 2 o más puntos; con uno solo, las columnas solo llevan su nombre --}}
                                    @php($masivo = $puntos->count() >= 2)
                                    <tr class="cabecera">
                                        <td class="tenue chico">{{ $masivo ? 'Marcar todos:' : '' }}</td>
                                        @foreach ($opciones[$tipo] as $valor => $texto)
                                            <th>
                                                @if ($masivo)
                                                    <button type="button" data-marcar="{{ $valor }}" data-tipo="{{ $tipo }}" title="Marcar «{{ $texto }}» en todos los que no estén guardados">{{ $texto }}</button>
                                                @else
                                                    <span class="titulo-columna">{{ $texto }}</span>
                                                @endif
                                            </th>
                                        @endforeach
                                        @for ($i = count($opciones[$tipo]); $i < $columnas; $i++)<td></td>@endfor
                                        <td></td>
                                    </tr>
                                @endif
                                @foreach ($puntos as $item)
                                    @php($actual = old("respuestas.{$item->id}.valor", $respuestas[$item->id]->valor ?? $item->valor_defecto))
                                    @php($comentario = old("respuestas.{$item->id}.comentario", $respuestas[$item->id]->comentario ?? null))
                                    <tr data-item data-tipo="{{ $tipo }}" @class(['obligatorio' => $item->obligatorio])>
                                        <th scope="row">
                                            {{ $item->nombre }}@if ($item->obligatorio)<span class="requerido"> *</span>@endif
                                            {{-- Va antes de las opciones: si se limpia el punto se envía "" y la respuesta se borra al guardar --}}
                                            @isset($opciones[$tipo])<input type="hidden" name="respuestas[{{ $item->id }}][valor]" value="">@endisset
                                        </th>
                                        @if (isset($opciones[$tipo]))
                                            @foreach ($opciones[$tipo] as $valor => $texto)
                                                <td class="celda">
                                                    <label title="{{ $texto }}">
                                                        <input type="radio" name="respuestas[{{ $item->id }}][valor]" value="{{ $valor }}" @checked($actual === $valor) aria-label="{{ $item->nombre }}: {{ $texto }}">
                                                        <span class="marca" data-valor="{{ $valor }}"></span>
                                                    </label>
                                                </td>
                                            @endforeach
                                            @for ($i = count($opciones[$tipo]); $i < $columnas; $i++)<td></td>@endfor
                                        @else
                                            <td colspan="{{ $columnas }}">
                                                <input type="{{ $tipo === 'numero' ? 'number' : 'text' }}" class="valor" name="respuestas[{{ $item->id }}][valor]" value="{{ $actual }}"
                                                       @if ($tipo === 'numero') min="0" inputmode="numeric" @endif aria-label="{{ $item->nombre }}">
                                            </td>
                                        @endif
                                        <td class="celda-nota">
                                            <button type="button" data-nota @class(['nota', 'tiene' => $comentario]) aria-label="Comentario de {{ $item->nombre }}">✎</button>
                                        </td>
                                    </tr>
                                    <tr class="renglon-nota" @unless ($comentario) hidden @endunless>
                                        <td colspan="{{ $columnas + 2 }}">
                                            <input type="text" name="respuestas[{{ $item->id }}][comentario]" value="{{ $comentario }}" placeholder="Comentario: {{ $item->nombre }}">
                                        </td>
                                    </tr>
                                @endforeach
                            @endforeach
                        </table>
                    </section>
                @endforeach
            </div>
        </div>

        <div class="tarjeta">
            <h2>3. Daños y objetos de valor</h2>
            <div class="campo">
                <label>¿El vehículo tiene daños visibles?</label>
                <div class="opciones">
                    <label><input type="radio" name="sin_danios" value="1" @checked(old('sin_danios', $inspeccion->sin_danios) === true || old('sin_danios') === '1')><span>No, sin daños</span></label>
                    <label><input type="radio" name="sin_danios" value="0" @checked(old('sin_danios', $inspeccion->sin_danios) === false || old('sin_danios') === '0')><span>Sí, tiene daños</span></label>
                </div>
                <p class="ayuda">Si tiene daños, regístralos abajo con su foto.</p>
            </div>
            <div class="campo">
                <label>¿El cliente retiró sus objetos de valor?</label>
                <div class="opciones">
                    <label><input type="radio" name="cliente_retiro_valores" value="1" @checked(old('cliente_retiro_valores', $inspeccion->cliente_retiro_valores) === true || old('cliente_retiro_valores') === '1')><span>Sí</span></label>
                    <label><input type="radio" name="cliente_retiro_valores" value="0" @checked(old('cliente_retiro_valores', $inspeccion->cliente_retiro_valores) === false || old('cliente_retiro_valores') === '0')><span>No</span></label>
                </div>
            </div>
            {{-- Aparece al marcar «No». Si ya hay objetos capturados no se oculta, para poder verlos o borrarlos. --}}
            @php($objetos = old('objetos_personales', $inspeccion->objetos_personales))
            @php($dejaValores = old('cliente_retiro_valores') !== null ? old('cliente_retiro_valores') === '0' : $inspeccion->cliente_retiro_valores === false)
            <div class="campo" id="objetos-captura" @unless ($dejaValores || filled($objetos)) hidden @endunless>
                <label for="objetos_personales">Objetos que se quedan en el vehículo</label>
                <textarea id="objetos_personales" name="objetos_personales" placeholder="Ej. silla para bebé en asiento trasero">{{ $objetos }}</textarea>
            </div>
            @php($mostrarCaptura = old('sin_danios') !== null ? old('sin_danios') === '0' : $inspeccion->sin_danios === false)
            <div id="danios-captura" @unless($mostrarCaptura) hidden @endunless>
                <div class="campo">
                    <label for="observaciones">Observaciones generales</label>
                    <textarea id="observaciones" name="observaciones">{{ old('observaciones', $inspeccion->observaciones) }}</textarea>
                </div>
            </div>
            <button class="boton secundario">Guardar avance</button>
        </div>
    </form>

    {{-- Fotos por ángulo --}}
    <div class="tarjeta">
        <h2>4. Fotos del vehículo</h2>
        <p class="ayuda">En la tableta, cada botón abre la cámara. La foto se guarda sola en cuanto la tomas.</p>
        {{-- Cada foto se sube al elegirla (JavaScript). Si la subida falla, el campo conserva el archivo
             y se vuelve a enviar con «Guardar avance» o «Guardar y completar». --}}
        <div class="fotos" data-subir="{{ route('inspecciones.fotos', $inspeccion) }}">
            @foreach ($angulos as $angulo)
                <figure>
                    @if ($foto = $fotosPorAngulo->get($angulo->id)?->last())
                        <a href="{{ route('adjuntos.show', $foto) }}" target="_blank"><img src="{{ route('adjuntos.show', $foto) }}" alt="{{ $angulo->nombre }}"></a>
                    @endif
                    <figcaption><strong>{{ $angulo->nombre }}</strong>@if ($angulo->obligatorio) <span class="tenue">*</span>@endif
                        <br><span class="tenue">{{ $angulo->descripcion }}</span>
                        <span class="estado-foto" aria-live="polite"></span></figcaption>
                    <input type="file" name="fotos[{{ $angulo->id }}]" form="principal" accept="image/*" capture="environment" style="width: 100%; margin-top: .35rem;">
                </figure>
            @endforeach
        </div>
    </div>

    {{-- Daños: solo se muestra si marcaron «Sí, tiene daños». Si ya hay daños registrados no se oculta,
         para que se puedan ver o eliminar (marcar «sin daños» con daños registrados sale en los faltantes). --}}
    @php($tieneDanios = old('sin_danios') !== null ? old('sin_danios') === '0' : $inspeccion->sin_danios === false)
    <div class="tarjeta" id="seccion-danios" data-registrados="{{ $inspeccion->danios->count() }}"
         @unless ($tieneDanios || $inspeccion->danios->isNotEmpty()) hidden @endunless>
        <h2>5. Daños registrados</h2>
        @forelse ($inspeccion->danios as $d)
            <div class="fila" style="justify-content: space-between; border-bottom: 1px solid var(--borde); padding: .4rem 0;">
                <span>
                    <strong>{{ $d->tipo->label() }}</strong> {{ strtolower($d->severidad->label()) }}
                    · {{ $d->zona?->nombre ?? $d->vista->label() }}
                    @if ($d->medida_cm) · {{ $d->medida_cm }} cm @endif
                    @if ($d->descripcion)<br><span class="tenue chico">{{ $d->descripcion }}</span>@endif
                    @if ($d->fotos->isEmpty())<br><span class="error-campo">Falta la foto de este daño</span>@endif
                </span>
                <span class="fila">
                    @foreach ($d->fotos as $f)
                        <a href="{{ route('adjuntos.show', $f) }}" target="_blank"><img src="{{ route('adjuntos.show', $f) }}" alt="Foto del daño" style="width: 64px; height: 48px; object-fit: cover; border-radius: 4px;"></a>
                    @endforeach
                    <form method="POST" action="{{ route('danios.destroy', $d) }}" onsubmit="return confirm('¿Eliminar este daño?')">
                        @csrf @method('DELETE')
                        <button class="boton-link">Eliminar</button>
                    </form>
                </span>
            </div>
        @empty
            <p class="tenue">Sin daños registrados.</p>
        @endforelse

        <form method="POST" action="{{ route('danios.store', $inspeccion) }}" enctype="multipart/form-data" style="margin-top: 1rem;" data-guarda-avance>
            @csrf
            <h3>Agregar daño</h3>
            <div class="rejilla">
                <div class="campo">
                    <label for="zona_vehiculo_id">Zona</label>
                    <select id="zona_vehiculo_id" name="zona_vehiculo_id">
                        <option value="">—</option>
                        @foreach ($zonas->groupBy(fn ($z) => $z->vista->label()) as $vista => $lista)
                            <optgroup label="{{ $vista }}">
                                @foreach ($lista as $z)
                                    <option value="{{ $z->id }}" data-vista="{{ $z->vista->value }}">{{ $z->nombre }}</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                </div>
                <div class="campo">
                    <label for="vista">Vista</label>
                    <select id="vista" name="vista" required>
                        @foreach (\App\Enums\VistaVehiculo::opciones() as $valor => $texto)
                            <option value="{{ $valor }}">{{ $texto }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="campo">
                    <label for="tipo">Tipo de daño</label>
                    <select id="tipo" name="tipo" required>
                        @foreach (\App\Enums\TipoDanio::opciones() as $valor => $texto)
                            <option value="{{ $valor }}">{{ $texto }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="campo">
                    <label for="severidad">Severidad</label>
                    <select id="severidad" name="severidad" required>
                        @foreach (\App\Enums\SeveridadDanio::opciones() as $valor => $texto)
                            <option value="{{ $valor }}">{{ $texto }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="campo">
                    <label for="medida_cm">Medida aproximada (cm)</label>
                    <input type="number" id="medida_cm" name="medida_cm" min="1" inputmode="numeric">
                </div>
                <div class="campo">
                    <label for="foto">Foto del daño</label>
                    <input type="file" id="foto" name="foto" accept="image/*" capture="environment">
                </div>
            </div>
            <div class="campo">
                <label for="danio_descripcion">Descripción</label>
                <input type="text" id="danio_descripcion" name="descripcion" placeholder="Ej. rayón horizontal cerca de la manija">
            </div>
            <button class="boton">Agregar daño</button>
        </form>
    </div>

    {{-- Firma --}}
    <div class="tarjeta">
        <h2>6. Conformidad y firma</h2>
        @if ($terminos)
            <p class="chico" style="background: #fafbfc; border: 1px solid var(--borde); border-radius: 6px; padding: .75rem;">{{ $terminos }}</p>
        @endif
        <div class="campo">
            <label class="casilla"><input type="checkbox" name="acepta_terminos" value="1" form="principal" @checked(old('acepta_terminos', $inspeccion->acepta_terminos))> El cliente acepta los términos</label>
        </div>

        @if ($inspeccion->firma)
            <p><img src="{{ route('adjuntos.show', $inspeccion->firma) }}" alt="Firma" style="max-width: 280px; border: 1px solid var(--borde); border-radius: 6px;"><br>
                <span class="tenue chico">Firma guardada. Si vuelven a firmar, se reemplaza.</span></p>
        @endif

        <canvas id="lienzo-firma" class="firma"></canvas>
        {{-- Se llena al terminar cada trazo; viaja con el formulario principal --}}
        <input type="hidden" name="firma" id="firma" form="principal">
        <div class="fila" style="margin-top: .5rem;">
            <button type="button" class="boton secundario chico" id="limpiar-firma">Borrar</button>
            <span class="ayuda" style="margin: 0;">La firma se guarda con los botones de abajo.</span>
        </div>
    </div>

    {{-- Botones finales del formulario principal --}}
    <div class="tarjeta">
        <div class="fila" style="justify-content: flex-end;">
            <button class="boton secundario" form="principal">Guardar avance</button>
            <button class="boton exito" form="principal" name="completar" value="1">Guardar y completar {{ $inspeccion->esRecepcion() ? 'recepción' : 'entrega' }}</button>
        </div>

        {{-- Errores al guardar o al completar: aquí, donde se presionó el botón --}}
        @if ($errors->any())
            <div class="aviso error" style="margin: .75rem 0 0;" id="errores-guardado">
                <strong>{{ $errors->has('inspeccion') ? 'Todavía no se puede completar.' : 'Revisa lo siguiente:' }}</strong>
                <ul>
                    @if ($errors->has('inspeccion'))
                        @include('inspecciones._checklist_pendiente', ['pendiente' => $checklistPendiente])
                    @endif
                    @foreach ($sinChecklistPendiente($errors->all()) as $mensaje)
                        <li>{{ $mensaje }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>
@endsection

{{-- Esta pantalla muestra sus errores junto a los botones de guardar, no arriba --}}
@section('errores_en_pagina', '1')

@push('scripts')
<script>
    // Restaura la posición de scroll después de cualquier guardado de avance.
    (function () {
        const CLAVE = 'scroll:' + location.pathname;

        const y = sessionStorage.getItem(CLAVE);
        sessionStorage.removeItem(CLAVE);
        // requestAnimationFrame espera a que el DOM esté pintado antes de desplazarse.
        // Si el guardado trajo errores, se muestran junto a los botones; si no, regresa a donde estaba.
        const errores = document.getElementById('errores-guardado');
        if (errores) {
            requestAnimationFrame(() => errores.scrollIntoView({ block: 'center' }));
        } else if (y !== null) {
            requestAnimationFrame(() => window.scrollTo(0, +y));
        }

        // Formularios normales (Guardar avance, Guardar y completar).
        document.addEventListener('submit', function () {
            sessionStorage.setItem(CLAVE, window.scrollY);
        });

        // form.submit() no dispara el evento submit; se expone esta función
        // para que el manejador de guarda-avance la llame antes de form.submit().
        window.__scrollGuardar = function () {
            sessionStorage.setItem(CLAVE, window.scrollY);
        };
    })();

    // Firma con el dedo o el mouse, sin librerías: dibuja en un <canvas> y, al terminar cada trazo,
    // la deja como imagen PNG en el campo oculto que viaja con el formulario principal.
    (function () {
        const lienzo = document.getElementById('lienzo-firma');
        const ctx = lienzo.getContext('2d');
        const campo = document.getElementById('firma');
        let dibujando = false;
        let trazando = false; // hubo movimiento en el trazo actual

        // Cambiar el tamaño del canvas lo borra; el campo se vacía para no guardar una firma que ya no se ve.
        // Solo si cambió el ancho: en la tableta, al hacer scroll la barra del navegador cambia el alto y dispara "resize".
        function ajustarTamano() {
            const r = lienzo.getBoundingClientRect();
            if (Math.round(r.width) === lienzo.width) return;
            campo.value = '';
            lienzo.width = Math.round(r.width);
            lienzo.height = r.height;
            ctx.lineWidth = 2.5;
            ctx.lineCap = 'round';
            ctx.strokeStyle = '#111';
        }

        function punto(e) {
            const r = lienzo.getBoundingClientRect();
            return { x: e.clientX - r.left, y: e.clientY - r.top };
        }

        lienzo.addEventListener('pointerdown', (e) => {
            dibujando = true;
            const p = punto(e);
            ctx.beginPath();
            ctx.moveTo(p.x, p.y);
        });
        lienzo.addEventListener('pointermove', (e) => {
            if (!dibujando) return;
            const p = punto(e);
            ctx.lineTo(p.x, p.y);
            ctx.stroke();
            trazando = true;
        });
        ['pointerup', 'pointerleave'].forEach((ev) => lienzo.addEventListener(ev, () => {
            dibujando = false;
            if (trazando) campo.value = lienzo.toDataURL('image/png');
            trazando = false;
        }));

        document.getElementById('limpiar-firma').addEventListener('click', () => {
            ctx.clearRect(0, 0, lienzo.width, lienzo.height);
            campo.value = '';
        });

        // Los objetos que se quedan aparecen al marcar que el cliente no retiró sus objetos de valor.
        const objetosCaptura = document.getElementById('objetos-captura');
        const objetos        = document.getElementById('objetos_personales');
        document.querySelectorAll('input[name=cliente_retiro_valores]').forEach((radio) => {
            radio.addEventListener('change', () => {
                const dejaValores = document.querySelector('input[name=cliente_retiro_valores][value="0"]').checked;
                objetosCaptura.hidden = ! dejaValores && objetos.value.trim() === '';
            });
        });

        // La sección de daños y las observaciones aparecen al marcar «Sí, tiene daños».
        const seccionDanios  = document.getElementById('seccion-danios');
        const daniosCaptura  = document.getElementById('danios-captura');
        document.querySelectorAll('input[name=sin_danios]').forEach((radio) => {
            radio.addEventListener('change', () => {
                const conDanios = document.querySelector('input[name=sin_danios][value="0"]').checked;
                seccionDanios.hidden = ! conDanios && seccionDanios.dataset.registrados === '0';
                daniosCaptura.hidden = ! conDanios;
            });
        });

        // Al elegir una zona, la vista se ajusta sola.
        document.getElementById('zona_vehiculo_id').addEventListener('change', (e) => {
            const vista = e.target.selectedOptions[0]?.dataset.vista;
            if (vista) document.getElementById('vista').value = vista;
        });

        ajustarTamano();
        window.addEventListener('resize', ajustarTamano);

        // Antes de registrar un daño, guarda todo lo capturado (incluidas fotos y firma).
        // Si no, al recargar la página se perdería lo que no se había guardado.
        const principal = document.getElementById('principal');
        document.querySelectorAll('form[data-guarda-avance]').forEach((form) => {
            form.addEventListener('submit', async (e) => {
                if (e.defaultPrevented) return; // por ejemplo, la firma vacía
                e.preventDefault();
                try {
                    await fetch(principal.action, {
                        method: 'POST',
                        body: new FormData(principal),
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    });
                } finally {
                    window.__scrollGuardar(); // submit() no vuelve a disparar el evento submit
                    form.submit();
                }
            });
        });
    })();
    // ── Indicador de gasolina ────────────────────────────────────
    (function () {
        const sel  = document.getElementById('nivel_combustible');
        const fill = document.getElementById('gasolina-fill-rect');
        if (!sel || !fill) return;

        // Interior del tanque: y va de 11 a 41 → 30 px de altura total.
        const TANK_INTERIOR_H  = 30;
        const TANK_BOTTOM_Y    = 41; // y del borde inferior interior

        function actualizar(val) {
            const nivel = val === '' ? NaN : parseInt(val, 10);
            if (isNaN(nivel)) { fill.setAttribute('height', '0'); return; }
            const h = Math.round((nivel / 8) * TANK_INTERIOR_H);
            fill.setAttribute('height', h);
            fill.setAttribute('y', TANK_BOTTOM_Y - h);
            fill.setAttribute('fill', nivel <= 2 ? '#b3261e' : nivel <= 4 ? '#a86b00' : '#1e7a46');
        }

        sel.addEventListener('change', (e) => actualizar(e.target.value));
        actualizar(sel.value);
    })();
    // ── Checklist compacto ──────────────────────────────────────
    (function () {
        const grupos = document.querySelectorAll('[data-grupo]');
        if (! grupos.length) return;

        function estaContestado(renglon) {
            const radio = renglon.querySelector('input[type=radio]:checked');
            const campo = renglon.querySelector('input.valor');
            return radio !== null || (campo !== null && campo.value.trim() !== '');
        }

        // Cuenta lo contestado por grupo y en total, y marca los renglones pendientes.
        function contar() {
            let total = 0, hechos = 0;
            grupos.forEach(function (grupo) {
                const renglones = grupo.querySelectorAll('[data-item]');
                let contestados = 0;
                renglones.forEach(function (r) {
                    const listo = estaContestado(r);
                    r.classList.toggle('contestado', listo);
                    if (listo) contestados++;
                });
                grupo.querySelector('[data-progreso]').textContent = contestados + '/' + renglones.length;
                grupo.classList.toggle('completo', contestados === renglones.length);
                total += renglones.length;
                hechos += contestados;
            });
            document.getElementById('progreso-total').textContent = hechos + ' de ' + total + ' contestados';
        }

        document.addEventListener('click', function (e) {
            // Título de columna: marca esa opción en todos los puntos del bloque. Solo se respetan
            // las respuestas ya guardadas (defaultChecked = venía marcada al cargar la página);
            // lo que se marcó sin guardar se puede volver a cambiar en general.
            const marcar = e.target.closest('[data-marcar]');
            if (marcar) {
                const grupo = marcar.closest('[data-grupo]');
                grupo.querySelectorAll('[data-item][data-tipo="' + marcar.dataset.tipo + '"]').forEach(function (r) {
                    const actual = r.querySelector('input[type=radio]:checked');
                    if (actual && actual.defaultChecked) return;
                    const opcion = r.querySelector('input[type=radio][value="' + marcar.dataset.marcar + '"]');
                    if (opcion) opcion.checked = true;
                });
                contar();
                return;
            }

            // Limpiar: quita las respuestas del grupo (al guardar se borran).
            const limpiar = e.target.closest('[data-limpiar]');
            if (limpiar) {
                const grupo = limpiar.closest('[data-grupo]');
                grupo.querySelectorAll('input[type=radio]').forEach(function (i) { i.checked = false; });
                grupo.querySelectorAll('input.valor').forEach(function (i) { i.value = ''; });
                contar();
                return;
            }

            // ✎: muestra u oculta el comentario del punto.
            const nota = e.target.closest('[data-nota]');
            if (nota) {
                const renglon = nota.closest('tr').nextElementSibling;
                renglon.hidden = ! renglon.hidden;
                if (! renglon.hidden) renglon.querySelector('input').focus();
            }
        });

        document.addEventListener('change', function (e) { if (e.target.closest('[data-grupo]')) contar(); });
        document.addEventListener('input', function (e) {
            if (e.target.matches('.renglon-nota input')) {
                const boton = e.target.closest('tr').previousElementSibling.querySelector('[data-nota]');
                boton.classList.toggle('tiene', e.target.value.trim() !== '');
            }
            if (e.target.matches('[data-grupo] input.valor')) contar();
        });

        contar();
    })();
    // ── Fotos: reducir antes de subir ────────────────────────────
    // La cámara del iPad entrega fotos de varios MB y a veces en HEIC, que el servidor rechaza.
    // Antes de subirlas se redimensionan y se convierten a JPEG. Si el navegador no puede
    // leer la imagen, se manda el archivo original y el servidor decide.
    const LADO_MAXIMO_FOTO = 1920;

    function reducirFoto(archivo) {
        return new Promise(function (resolve) {
            const url = URL.createObjectURL(archivo);
            const img = new Image();
            img.onerror = function () { URL.revokeObjectURL(url); resolve(archivo); };
            img.onload = function () {
                URL.revokeObjectURL(url);
                const escala = Math.min(1, LADO_MAXIMO_FOTO / Math.max(img.naturalWidth, img.naturalHeight));
                const canvas = document.createElement('canvas');
                canvas.width = Math.round(img.naturalWidth * escala);
                canvas.height = Math.round(img.naturalHeight * escala);
                canvas.getContext('2d').drawImage(img, 0, 0, canvas.width, canvas.height);
                canvas.toBlob(function (blob) {
                    if (! blob) return resolve(archivo);
                    const nombre = (archivo.name || 'foto').replace(/\.[^.]+$/, '') + '.jpg';
                    resolve(new File([blob], nombre, { type: 'image/jpeg', lastModified: archivo.lastModified }));
                }, 'image/jpeg', 0.85);
            };
            img.src = url;
        });
    }

    // Deja la foto reducida en el campo, para que «Guardar» mande esa y no la original.
    function ponerEnCampo(input, archivo) {
        if (typeof DataTransfer !== 'function') return;
        const dt = new DataTransfer();
        dt.items.add(archivo);
        input.files = dt.files;
    }

    // Foto del daño: viaja con su formulario normal, así que se reduce en el campo mismo.
    (function () {
        const input = document.getElementById('foto');
        if (! input) return;
        const boton = input.form.querySelector('button');

        input.addEventListener('change', async function () {
            const original = input.files && input.files[0];
            if (! original) return;
            boton.disabled = true;
            ponerEnCampo(input, await reducirFoto(original));
            boton.disabled = false;
        });
    })();
    // ── Fotos: se suben solas al tomarlas ────────────────────────
    // Al elegir una foto (cámara o galería) se muestra de inmediato y se sube en segundo plano.
    // Si se sube bien, el campo se vacía para que «Guardar» no la mande otra vez; si falla,
    // el archivo se queda en el campo y viaja con «Guardar avance» o «Guardar y completar».
    (function () {
        const contenedor = document.querySelector('.fotos[data-subir]');
        if (! contenedor) return;
        const token = document.querySelector('#principal input[name=_token]').value;

        contenedor.querySelectorAll('input[type=file]').forEach(function (input) {
            let envio = 0; // si eligen otra foto antes de que termine la anterior, solo cuenta la última

            input.addEventListener('change', async function () {
                const fig = input.closest('figure');
                const estado = fig.querySelector('.estado-foto');
                const original = input.files && input.files[0];
                let guardada = fig.querySelector('a');
                let preview = fig.querySelector('.foto-preview');

                fig.classList.remove('con-preview', 'subiendo', 'error-foto');
                estado.textContent = '';

                if (! original) {
                    // Canceló la cámara: vuelve a mostrar la foto que ya estaba
                    if (preview) preview.remove();
                    if (guardada) guardada.hidden = false;
                    return;
                }

                if (! preview) {
                    preview = document.createElement('img');
                    preview.className = 'foto-preview';
                    preview.alt = 'Vista previa';
                    fig.prepend(preview);
                }
                preview.src = URL.createObjectURL(original);
                if (guardada) guardada.hidden = true;

                const miEnvio = ++envio;
                fig.classList.add('subiendo');
                estado.textContent = 'Preparando…';

                const archivo = await reducirFoto(original);
                if (miEnvio !== envio) return;
                ponerEnCampo(input, archivo);
                estado.textContent = 'Subiendo…';

                const datos = new FormData();
                datos.append('_token', token);
                datos.append(input.name, archivo);

                let mensaje = null;
                try {
                    const r = await fetch(contenedor.dataset.subir, {
                        method: 'POST',
                        body: datos,
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    });
                    const json = await r.json().catch(() => ({}));
                    if (miEnvio !== envio) return;

                    if (r.ok) {
                        // La foto subida reemplaza a la vista previa como foto guardada
                        if (! guardada) {
                            guardada = document.createElement('a');
                            guardada.target = '_blank';
                            guardada.appendChild(document.createElement('img'));
                            fig.prepend(guardada);
                        }
                        guardada.href = json.fotos[0].url;
                        guardada.querySelector('img').src = json.fotos[0].url;
                        guardada.querySelector('img').alt = fig.querySelector('strong').textContent;
                        guardada.hidden = false;
                        preview.remove();
                        input.value = '';
                    } else if (r.status === 422) {
                        // Foto rechazada (no es imagen, ya firmó…): reenviarla haría fallar todo el guardado
                        mensaje = (Object.values(json.errors || {})[0]?.[0] || json.message) + ' Toma otra foto.';
                        input.value = '';
                    } else if (r.status === 413) {
                        mensaje = 'La foto pesa más de lo que permite el servidor. Toma otra foto.';
                        input.value = '';
                    } else if (r.status === 419) {
                        mensaje = 'La sesión expiró. Recarga la página y vuelve a tomar la foto.';
                    } else {
                        mensaje = 'No se pudo subir (error ' + r.status + '). Se intentará de nuevo al guardar.';
                    }
                } catch (e) {
                    if (miEnvio !== envio) return;
                    mensaje = 'Sin conexión. Se intentará de nuevo al guardar.';
                }

                fig.classList.remove('subiendo');
                if (mensaje) {
                    fig.classList.add('error-foto');
                    estado.textContent = mensaje;
                } else {
                    fig.classList.add('con-preview');
                    estado.textContent = 'Guardada';
                }
            });
        });
    })();
</script>
@endpush
