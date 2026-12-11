@extends('layouts.app')

@section('titulo', 'Departamentos')

@push('styles')
<style>
    /* ── Catálogo de departamentos ──────────────────────────────────── */
    .di-hero {
        background: var(--tarjeta);
        border: 1px solid var(--borde);
        border-radius: var(--radio);
        margin-bottom: 1rem;
        overflow: hidden;
        box-shadow: 0 1px 4px rgba(0,0,0,.06);
    }
    .di-hero-acento {
        height: 4px;
        background: linear-gradient(90deg, var(--primario) 0%, #5b9cf6 100%);
    }
    .di-hero-cuerpo {
        display: flex;
        align-items: center;
        gap: 1rem;
        padding: 1.1rem 1.2rem;
        flex-wrap: wrap;
    }
    .di-hero-icono {
        flex-shrink: 0;
        width: 52px; height: 52px;
        border-radius: 12px;
        background: linear-gradient(135deg, var(--primario) 0%, #3b82e0 100%);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
        line-height: 1;
        user-select: none;
    }
    .di-hero-cuerpo h1 { margin: 0 0 .15rem; font-size: 1.35rem; }
    .di-chip { font-size: .875rem; color: var(--tenue); }

    /* Fila del formulario de alta */
    .di-nueva {
        display: flex;
        gap: .6rem;
        align-items: flex-end;
    }
    .di-nueva .campo { flex: 1; margin: 0; }

    /* Tabla de departamentos: columna nombre ocupa todo el espacio disponible */
    .di-tabla td:nth-child(1) { width: 3rem; text-align: center; }   /* orden */
    .di-tabla td:nth-child(3) { width: 7rem; text-align: center; }   /* activo */
    .di-tabla td:last-child   { width: 10rem; white-space: nowrap; } /* acciones */
    .di-tabla input[type=text]   { min-height: 38px; padding: .35rem .6rem; font-size: .9rem; }
    .di-tabla input[type=number] { min-height: 38px; padding: .35rem .5rem; font-size: .9rem; text-align: center; width: 100%; }
    .di-inactivo td { opacity: .55; }
</style>
@endpush

@section('contenido')

{{-- ── Hero ──────────────────────────────────────────────────────────── --}}
<div class="di-hero">
    <div class="di-hero-acento"></div>
    <div class="di-hero-cuerpo">
        <span class="di-hero-icono">🏛️</span>
        <div>
            <h1>Departamentos</h1>
            <span class="di-chip">
                {{ $departamentos->count() }} registrado{{ $departamentos->count() === 1 ? '' : 's' }}
                · {{ $departamentos->where('activo', true)->count() }} activo{{ $departamentos->where('activo', true)->count() === 1 ? '' : 's' }}
            </span>
        </div>
    </div>
</div>

@include('layouts._subnav', ['seccion' => 'catalogos'])

{{-- ── Alta de nuevo departamento ─────────────────────────────────────── --}}
<div class="tarjeta">
    <h2>Agregar departamento</h2>
    <form method="POST" action="{{ route('departamentos.store') }}">
        @csrf
        <div class="di-nueva">
            <div class="campo">
                <label for="nombre-nuevo">Nombre del departamento</label>
                <input type="text" id="nombre-nuevo" name="nombre"
                       value="{{ old('nombre') }}"
                       placeholder="Ej. DIRECCIÓN DE TRÁNSITO"
                       autocomplete="off">
                @error('nombre')<span class="error-campo">{{ $message }}</span>@enderror
            </div>
            <button class="boton" style="margin-bottom:.05rem;">Agregar</button>
        </div>
    </form>
</div>

{{-- ── Lista de departamentos ──────────────────────────────────────────── --}}
<div class="tarjeta" style="padding: 0; overflow: hidden;">
    @if ($departamentos->isEmpty())
        <p class="tenue" style="text-align:center; padding: 2rem 1rem;">
            No hay departamentos registrados todavía.
        </p>
    @else
        <div class="tabla-scroll">
            <table class="di-tabla">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Nombre</th>
                        <th>Activo</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($departamentos as $depto)
                        {{-- Formulario oculto para borrar (evita anidamiento de forms) --}}
                        <form id="del-{{ $depto->id }}" method="POST"
                              action="{{ route('departamentos.destroy', $depto) }}" hidden>
                            @csrf @method('DELETE')
                        </form>

                        <tr @class(['di-inactivo' => ! $depto->activo])>
                            <form method="POST" action="{{ route('departamentos.update', $depto) }}">
                                @csrf @method('PATCH')

                                <td>
                                    <input type="number" name="orden" value="{{ $depto->orden }}"
                                           min="1" max="999">
                                </td>
                                <td>
                                    <input type="text" name="nombre" value="{{ $depto->nombre }}"
                                           required maxlength="150">
                                </td>
                                <td style="text-align:center;">
                                    <label class="casilla" style="justify-content:center;">
                                        <input type="checkbox" name="activo" value="1"
                                               @checked($depto->activo)>
                                    </label>
                                </td>
                                <td>
                                    <div class="fila" style="gap:.4rem; justify-content:flex-end;">
                                        <button class="boton chico">Guardar</button>
                                        <button type="submit" form="del-{{ $depto->id }}"
                                                class="boton chico peligro"
                                                onclick="return confirm('¿Eliminar «{{ addslashes($depto->nombre) }}»? Si ya se usó en órdenes, solo se desactivará.')">
                                            Eliminar
                                        </button>
                                    </div>
                                </td>
                            </form>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

@endsection
