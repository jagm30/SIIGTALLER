{{-- Formulario compartido por crear y editar vehículo --}}
@csrf

@push('styles')
<style>
    /* ── Grid del formulario de vehículo ──────────────────────────────── */
    .vf-grid {
        display: grid;
        gap: .9rem 1rem;
        grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
        margin-bottom: .9rem;
    }
    .vf-full  { grid-column: 1 / -1; }
    .vf-wide  { grid-column: span 2; }

    /* Sección asignación: Departamento y Titular anchos, Placas estrecho */
    .vf-asignacion {
        grid-template-columns: 2fr 2fr 1fr;
    }
    @media (max-width: 600px) {
        .vf-asignacion {
            grid-template-columns: 1fr 1fr;
        }
        .vf-asignacion .vf-placas {
            grid-column: 1 / -1;
        }
    }
    @media (max-width: 380px) {
        .vf-asignacion { grid-template-columns: 1fr; }
    }

    /* Separador de sección */
    .vf-sep {
        grid-column: 1 / -1;
        font-size: .72rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .06em;
        color: var(--tenue);
        border-bottom: 1px solid var(--borde);
        padding-bottom: .3rem;
        margin-top: .25rem;
        margin-bottom: -.1rem;
    }

    /* Panel "registrar cliente nuevo" */
    .vf-panel {
        grid-column: 1 / -1;
        border: 1px solid #c3d4f5;
        border-radius: var(--radio);
        background: #f4f8ff;
        overflow: hidden;
    }
    .vf-panel > summary {
        display: flex;
        align-items: center;
        gap: .5rem;
        padding: .7rem 1rem;
        font-weight: 600;
        font-size: .9rem;
        color: var(--primario);
        cursor: pointer;
        list-style: none;
        user-select: none;
    }
    .vf-panel > summary::-webkit-details-marker { display: none; }
    .vf-panel > summary::before {
        content: '▸';
        font-size: .8em;
        transition: transform .15s;
        display: inline-block;
        width: 1em;
    }
    .vf-panel[open] > summary::before { transform: rotate(90deg); }
    .vf-panel > summary:hover { background: #e8f0fb; }
    .vf-panel .vf-panel-cuerpo {
        padding: .75rem 1rem 1rem;
        border-top: 1px solid #c3d4f5;
    }
    .vf-panel .vf-panel-cuerpo .vf-grid { margin-bottom: 0; }

    /* Placas: fuente grande para identificación rápida */
    .vf-placas input {
        font-size: 1.25rem;
        font-weight: 700;
        letter-spacing: .12em;
        text-align: center;
        text-transform: uppercase;
    }

    /* Panel modelo nuevo */
    .vf-panel-modelo {
        border-color: var(--borde);
        background: #fafbfc;
    }
    .vf-panel-modelo > summary { color: var(--texto); font-size: .875rem; }
    .vf-panel-modelo > summary:hover { background: #f0f1f3; }
    .vf-panel-modelo .vf-panel-cuerpo { border-top-color: var(--borde); }

    /* Fila titular + botón añadir */
    .vf-titular-row {
        display: flex;
        gap: .4rem;
        align-items: stretch;
    }
    .vf-titular-row select { flex: 1; min-width: 0; }

    /* Botón icono "agregar titular" */
    .vf-btn-add {
        flex-shrink: 0;
        width: 44px;
        min-height: 44px;
        padding: 0;
        border: 1px solid var(--borde);
        border-radius: 6px;
        background: #fff;
        color: var(--primario);
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: background .15s, border-color .15s, color .15s;
    }
    .vf-btn-add:hover { background: #e8f0fb; border-color: var(--primario); }
    .vf-btn-add--activo {
        background: var(--primario);
        border-color: var(--primario);
        color: #fff;
    }
    .vf-btn-add--activo:hover { background: var(--primario-oscuro); }
</style>
@endpush

{{-- ── Sección 1: Asignación ───────────────────────────────────────── --}}
<div class="vf-grid vf-asignacion">
    <p class="vf-sep vf-full">Asignación</p>

    <div class="campo">
        <label for="departamento_id">Departamento</label>
        <select id="departamento_id" name="departamento_id">
            <option value="">— Sin departamento —</option>
            @foreach ($departamentos as $d)
                <option value="{{ $d->id }}" @selected((int) old('departamento_id', $vehiculo->departamento_id) === $d->id)>{{ $d->nombre }}</option>
            @endforeach
        </select>
    </div>

    <div class="campo vf-titular-wrap">
        <label for="cliente_id">Titular del vehículo</label>
        <div class="vf-titular-row">
            <select id="cliente_id" name="cliente_id"
                @unless ($vehiculo->exists) data-requerido-sin-nuevo @endunless
                @if ($vehiculo->exists) required @endif>
                <option value="">— Elige un cliente —</option>
                @foreach ($clientes as $c)
                    <option value="{{ $c->id }}" @selected((int) old('cliente_id', $vehiculo->cliente_id) === $c->id)>{{ $c->nombre_completo }}</option>
                @endforeach
            </select>
            @unless ($vehiculo->exists)
                <button type="button" id="btn-nuevo-titular" class="vf-btn-add"
                        title="Registrar titular nuevo" aria-label="Registrar titular nuevo" aria-expanded="false" aria-controls="nuevo-cliente-panel">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/>
                        <line x1="19" y1="8" x2="19" y2="14"/><line x1="16" y1="11" x2="22" y2="11"/>
                    </svg>
                </button>
            @endunless
        </div>
        @if ($vehiculo->exists)
            <p class="ayuda">Si cambias el titular, el historial de servicios se queda con el vehículo.</p>
        @endif
    </div>

    <div class="campo vf-placas">
        <label for="placas">Placas</label>
        <input type="text" id="placas" name="placas" value="{{ old('placas', $vehiculo->placas) }}" style="text-transform: uppercase;">
    </div>

    @unless ($vehiculo->exists)
        <div id="nuevo-cliente-panel" class="vf-panel vf-full" @unless(old('nuevo_cliente_nombre')) hidden @endunless>
            <div class="vf-panel-cuerpo">
                <div class="vf-grid">
                    <div class="campo">
                        <label for="nuevo_cliente_nombre">Nombre</label>
                        <input type="text" id="nuevo_cliente_nombre" name="nuevo_cliente_nombre" value="{{ old('nuevo_cliente_nombre') }}">
                    </div>
                    <div class="campo">
                        <label for="nuevo_cliente_apellidos">Apellidos</label>
                        <input type="text" id="nuevo_cliente_apellidos" name="nuevo_cliente_apellidos" value="{{ old('nuevo_cliente_apellidos') }}">
                    </div>
                    <div class="campo">
                        <label for="nuevo_cliente_telefono">Teléfono <span class="tenue">(requerido)</span></label>
                        <input type="tel" id="nuevo_cliente_telefono" name="nuevo_cliente_telefono" value="{{ old('nuevo_cliente_telefono') }}" inputmode="tel">
                    </div>
                </div>
                <p class="ayuda" style="margin-bottom: 0;">El titular quedará registrado automáticamente al guardar.</p>
            </div>
        </div>
        <script>
            (function () {
                const btn      = document.getElementById('btn-nuevo-titular');
                const panel    = document.getElementById('nuevo-cliente-panel');
                const select   = document.querySelector('[data-requerido-sin-nuevo]');
                const nombre   = document.getElementById('nuevo_cliente_nombre');
                const telefono = document.getElementById('nuevo_cliente_telefono');

                function sincronizar() {
                    const abierto = !panel.hidden;
                    btn.setAttribute('aria-expanded', abierto);
                    btn.classList.toggle('vf-btn-add--activo', abierto);
                    select.required   = !abierto;
                    nombre.required   = abierto;
                    telefono.required = abierto;
                }

                btn.addEventListener('click', function () {
                    panel.hidden = !panel.hidden;
                    sincronizar();
                    if (!panel.hidden) nombre.focus();
                });

                sincronizar();
            })();
        </script>
    @endunless
</div>

{{-- ── Sección 2: Identificación ───────────────────────────────────── --}}
<div class="vf-grid">
    <p class="vf-sep vf-full">Identificación del vehículo</p>

    <div class="campo">
        <label for="vin">Número de serie (VIN)</label>
        <input type="text" id="vin" name="vin" value="{{ old('vin', $vehiculo->vin) }}" maxlength="17" style="text-transform: uppercase;">
    </div>

    <div class="campo">
        <label for="anio">Año</label>
        <input type="number" id="anio" name="anio" value="{{ old('anio', $vehiculo->anio) }}" inputmode="numeric" min="1900" max="2099">
    </div>

    <div class="campo vf-titular-wrap">
        <label for="modelo_vehiculo_id">Marca y modelo</label>
        <div class="vf-titular-row">
            <select id="modelo_vehiculo_id" name="modelo_vehiculo_id">
                <option value="">— Elige el modelo —</option>
                @foreach ($marcas as $marca)
                    <optgroup label="{{ $marca->nombre }}">
                        @foreach ($marca->modelos as $modelo)
                            <option value="{{ $modelo->id }}" @selected((int) old('modelo_vehiculo_id', $vehiculo->modelo_vehiculo_id) === $modelo->id)>{{ $marca->nombre }} {{ $modelo->nombre }}</option>
                        @endforeach
                    </optgroup>
                @endforeach
            </select>
            @can('catalogos.alta_rapida')
                <button type="button" id="btn-nuevo-modelo" class="vf-btn-add"
                        title="Registrar modelo nuevo" aria-label="Registrar modelo nuevo"
                        aria-expanded="false" aria-controls="nuevo-modelo-panel">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3" y="3" width="18" height="18" rx="2"/><line x1="12" y1="8" x2="12" y2="16"/><line x1="8" y1="12" x2="16" y2="12"/>
                    </svg>
                </button>
            @endcan
        </div>
    </div>

    <div class="campo">
        <label for="version">Versión / Trim</label>
        <input type="text" id="version" name="version" value="{{ old('version', $vehiculo->version) }}" placeholder="Ej. Sense 1.6 TM">
    </div>

    @can('catalogos.alta_rapida')
        <div id="nuevo-modelo-panel" class="vf-panel vf-panel-modelo vf-full" @unless(old('nuevo_modelo')) hidden @endunless>
            <div class="vf-panel-cuerpo">
                <div class="vf-grid">
                    <div class="campo">
                        <label for="nueva_marca">Marca</label>
                        <input type="text" id="nueva_marca" name="nueva_marca" value="{{ old('nueva_marca') }}">
                    </div>
                    <div class="campo">
                        <label for="nuevo_modelo">Modelo</label>
                        <input type="text" id="nuevo_modelo" name="nuevo_modelo" value="{{ old('nuevo_modelo') }}">
                    </div>
                    <div class="campo">
                        <label for="tipo_carroceria">Tipo de vehículo</label>
                        <select id="tipo_carroceria" name="tipo_carroceria">
                            <option value="">—</option>
                            @foreach (\App\Enums\TipoCarroceria::opciones() as $valor => $texto)
                                <option value="{{ $valor }}" @selected(old('tipo_carroceria') === $valor)>{{ $texto }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <p class="ayuda" style="margin-bottom: 0;">Quedará marcado "por verificar" para que el administrador lo revise.</p>
            </div>
        </div>
        <script>
            (function () {
                const btn   = document.getElementById('btn-nuevo-modelo');
                const panel = document.getElementById('nuevo-modelo-panel');
                if (!btn) return;

                function sincronizar() {
                    const abierto = !panel.hidden;
                    btn.setAttribute('aria-expanded', abierto);
                    btn.classList.toggle('vf-btn-add--activo', abierto);
                }

                btn.addEventListener('click', function () {
                    panel.hidden = !panel.hidden;
                    sincronizar();
                    if (!panel.hidden) panel.querySelector('input').focus();
                });

                sincronizar();
            })();
        </script>
    @endcan
</div>

@include('vehiculos._select2_modelo')

{{-- ── Sección 3:Características ──────────────────────────────────── --}}
<div class="vf-grid">
    <p class="vf-sep vf-full">Características</p>

    <div class="campo">
        <label for="color">Color</label>
        <input type="text" id="color" name="color" value="{{ old('color', $vehiculo->color) }}">
    </div>
    <div class="campo">
        <label for="numero_motor">Número de motor</label>
        <input type="text" id="numero_motor" name="numero_motor"
               value="{{ old('numero_motor', $vehiculo->numero_motor) }}" maxlength="30">
    </div>
    <div class="campo">
        <label for="combustible">Combustible</label>
        <select id="combustible" name="combustible">
            <option value="">—</option>
            @foreach (\App\Enums\Combustible::opciones() as $valor => $texto)
                <option value="{{ $valor }}" @selected(old('combustible', $vehiculo->combustible?->value) === $valor)>{{ $texto }}</option>
            @endforeach
        </select>
    </div>
    <div class="campo">
        <label for="transmision">Transmisión</label>
        <select id="transmision" name="transmision">
            <option value="">—</option>
            @foreach (\App\Enums\Transmision::opciones() as $valor => $texto)
                <option value="{{ $valor }}" @selected(old('transmision', $vehiculo->transmision?->value) === $valor)>{{ $texto }}</option>
            @endforeach
        </select>
    </div>
</div>

{{-- ── Notas + guardar ─────────────────────────────────────────────── --}}
<div class="campo">
    <label for="notas">Notas</label>
    <textarea id="notas" name="notas">{{ old('notas', $vehiculo->notas) }}</textarea>
</div>

<button class="boton" style="min-width: 160px;">Guardar vehículo</button>
