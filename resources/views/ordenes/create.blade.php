@extends('layouts.app')

@section('titulo', 'Recibir vehículo')

@section('contenido')
    <div class="encabezado">
        <h1>Recibir vehículo</h1>
        <a href="{{ route('ordenes.index') }}">← Órdenes</a>
    </div>

    @if (! $vehiculo)
        {{-- Paso 1: buscar vehículo por placas o VIN --}}
        <form method="GET" class="tarjeta">
            <h2>1. Busca el vehículo</h2>
            <div class="fila">
                <input type="search" name="buscar" value="{{ $buscar }}" placeholder="Placas o número de serie" style="flex: 1;" autofocus>
                <button class="boton">Buscar</button>
            </div>
        </form>

        @if ($buscar !== '')
            <div class="tarjeta">
                @forelse ($encontrados as $v)
                    <p class="fila" style="justify-content: space-between;">
                        <span><strong>{{ $v->marca->nombre }} {{ $v->modelo->nombre }} {{ $v->anio }}</strong> · {{ $v->placas ?? 'Sin placas' }}<br>
                            <span class="tenue chico">{{ $v->departamento?->nombre ?? 'Sin departamento' }}</span></span>
                        <a href="{{ route('ordenes.create', ['vehiculo_id' => $v->id, 'departamento_id' => $departamentoId]) }}" class="boton chico">Elegir</a>
                    </p>
                @empty
                    <p>No encontramos ese vehículo.</p>
                @endforelse
                {{-- Lo buscado pasa al registro: 17 caracteres es un número de serie (VIN); lo demás, placas --}}
                @php($campo = strlen(\App\Models\Vehiculo::normalizarPlacas($buscar)) === 17 ? 'vin' : 'placas')
                <p class="fila">
                    <a href="{{ route('vehiculos.create', [$campo => $buscar]) }}" class="boton secundario chico">Registrar vehículo nuevo con {{ $campo === 'vin' ? 'número de serie' : 'placas' }} {{ strtoupper($buscar) }}</a>
                    <span class="tenue chico">Quién lo entrega se registra al abrir la orden.</span>
                </p>
            </div>
        @endif
    @elseif ($vehiculo->ordenAbierta)
        <div class="aviso alerta">
            Este vehículo ya está en el taller con la orden
            <a href="{{ route('ordenes.show', $vehiculo->ordenAbierta) }}">{{ $vehiculo->ordenAbierta->folio }}</a>.
        </div>
    @else
        {{-- Paso 2: abrir la orden --}}
        <form method="POST" action="{{ route('ordenes.store') }}" class="tarjeta">
            @csrf
            <input type="hidden" name="vehiculo_id" value="{{ $vehiculo->id }}">
            <h2>2. Motivo de ingreso</h2>
            <p><strong>{{ $vehiculo->marca->nombre }} {{ $vehiculo->modelo->nombre }} {{ $vehiculo->anio }}</strong> · {{ $vehiculo->placas ?? 'Sin placas' }}<br>
                <span class="tenue">{{ $vehiculo->departamento?->nombre ?? 'Sin departamento' }}</span>
                · <a href="{{ route('ordenes.create') }}" class="chico">cambiar</a></p>

            <div class="campo">
                <label for="departamento_id">Departamento</label>
                <select id="departamento_id" name="departamento_id">
                    <option value="">— Sin departamento —</option>
                    @foreach ($departamentos as $d)
                        <option value="{{ $d->id }}" @selected((int) old('departamento_id', $departamentoId) === $d->id)>{{ $d->nombre }}</option>
                    @endforeach
                </select>
            </div>

            <div class="campo">
                <label for="cliente_id">Quién entregó</label>
                <div class="fila" style="flex-wrap: nowrap; align-items: stretch;">
                    <select id="cliente_id" name="cliente_id" style="flex: 1; min-width: 0;">
                        <option value="">— Elige a la persona —</option>
                        @foreach ($personas as $p)
                            <option value="{{ $p->id }}" @selected((int) old('cliente_id', $entregoId) === $p->id)>{{ $p->nombre_completo }} · {{ $p->telefono }}</option>
                        @endforeach
                    </select>
                    @can('clientes.gestionar')
                        <button type="button" id="btn-nueva-persona" class="boton secundario" style="white-space: nowrap;"
                                aria-expanded="false" aria-controls="nueva-persona-panel">+ Nueva persona</button>
                    @endcan
                </div>
                @can('clientes.gestionar')
                    {{-- Oculto va deshabilitado: así sus campos no se envían si no se usa. --}}
                    <fieldset id="nueva-persona-panel" style="border: 1px solid var(--borde); border-radius: var(--radio); margin: .6rem 0 0; padding: .75rem 1rem;"
                              @unless (old('nueva_persona_nombre')) hidden disabled @endunless>
                        <legend class="chico" style="padding: 0 .3rem;">Registrar a quien entregó</legend>
                        <div class="rejilla">
                            <div class="campo">
                                <label for="nueva_persona_nombre">Nombre</label>
                                <input type="text" id="nueva_persona_nombre" name="nueva_persona_nombre" value="{{ old('nueva_persona_nombre') }}">
                            </div>
                            <div class="campo">
                                <label for="nueva_persona_apellidos">Apellidos</label>
                                <input type="text" id="nueva_persona_apellidos" name="nueva_persona_apellidos" value="{{ old('nueva_persona_apellidos') }}">
                            </div>
                            <div class="campo">
                                <label for="nueva_persona_telefono">Teléfono</label>
                                <input type="tel" id="nueva_persona_telefono" name="nueva_persona_telefono" value="{{ old('nueva_persona_telefono') }}" inputmode="tel">
                            </div>
                        </div>
                        <p class="ayuda" style="margin-bottom: 0;">Se registra al abrir la orden y queda como quien entregó.</p>
                    </fieldset>
                    <script>
                        (function () {
                            const btn    = document.getElementById('btn-nueva-persona');
                            const panel  = document.getElementById('nueva-persona-panel');
                            const select = document.getElementById('cliente_id');

                            function sincronizar() {
                                const abierto = !panel.hidden;
                                panel.disabled = !abierto;
                                select.disabled = abierto;
                                btn.textContent = abierto ? 'Cancelar' : '+ Nueva persona';
                                btn.setAttribute('aria-expanded', abierto);
                                document.getElementById('nueva_persona_nombre').required = abierto;
                                document.getElementById('nueva_persona_telefono').required = abierto;
                            }

                            btn.addEventListener('click', function () {
                                panel.hidden = !panel.hidden;
                                sincronizar();
                                if (!panel.hidden) document.getElementById('nueva_persona_nombre').focus();
                            });

                            sincronizar();
                        })();
                    </script>
                @endcan
            </div>

            <div class="campo">
                <label for="motivo_ingreso">¿Qué reporta el cliente? <span class="tenue">(con sus palabras)</span></label>
                <textarea id="motivo_ingreso" name="motivo_ingreso" required>{{ old('motivo_ingreso') }}</textarea>
            </div>
            <div class="rejilla">
                <div class="campo">
                    <label for="hora_recepcion">Hora de recepción <span class="tenue">(hoy)</span></label>
                    <input type="time" id="hora_recepcion" name="hora_recepcion" value="{{ old('hora_recepcion', now()->format('H:i')) }}">
                </div>
                <div class="campo">
                    <label for="tipo">Tipo de orden</label>
                    <select id="tipo" name="tipo">
                        @foreach (\App\Enums\TipoOrden::opciones() as $valor => $texto)
                            <option value="{{ $valor }}" @selected(old('tipo', 'servicio') === $valor)>{{ $texto }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="campo">
                    <label for="orden_garantia_de_id">Orden original <span class="tenue">(solo garantía)</span></label>
                    <select id="orden_garantia_de_id" name="orden_garantia_de_id">
                        <option value="">—</option>
                        @foreach ($anteriores as $anterior)
                            <option value="{{ $anterior->id }}" @selected((int) old('orden_garantia_de_id') === $anterior->id)>{{ $anterior->folio }} · {{ $anterior->fecha_ingreso->format('d/m/Y') }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="campo">
                    <label for="fecha_promesa">Fecha promesa de entrega</label>
                    <input type="date" id="fecha_promesa" name="fecha_promesa" value="{{ old('fecha_promesa') }}">
                </div>
            </div>
            <button class="boton">Abrir orden y capturar recepción →</button>
        </form>
    @endif
@endsection
