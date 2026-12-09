@extends('layouts.app')

@section('titulo', 'QR ' . $orden->folio)

{{-- Hoja que se imprime y se entrega al cliente. Sin datos personales: cualquiera puede escanearla. --}}
@section('contenido')
<style>
/* ── Pantalla: barra de acciones ───────────────────────────────── */
.qr-imprimir-barra {
    max-width: 480px; margin: 0 auto 1.5rem;
    display: flex; flex-wrap: wrap; align-items: center;
    justify-content: space-between; gap: .75rem;
}
.qr-imprimir-barra h1 {
    font-size: 1.1rem; font-weight: 700; margin: 0;
}
.qr-imprimir-barra p {
    font-size: .875rem; color: var(--tenue); margin: .15rem 0 0;
}
.qr-imprimir-acciones {
    display: flex; flex-wrap: wrap; gap: .5rem;
}

/* ── Etiquetas para recortar: dos por renglón, en medidas reales ── */
.qr-etiquetas {
    display: flex; flex-wrap: wrap; justify-content: center; gap: .6cm;
}
.qr-ticket {
    box-sizing: border-box;
    width: 9.2cm; min-height: 4.2cm; padding: .35cm;
    display: flex; align-items: center; gap: .35cm;
    background: #fff; border: 1px dashed #8a94a0;
}
.qr-ticket-qr { flex-shrink: 0; }
.qr-ticket-qr svg { width: 3.2cm; height: 3.2cm; display: block; }
.qr-ticket-texto { min-width: 0; overflow-wrap: anywhere; font-size: 6.5pt; line-height: 1.25; color: #34414f; }
.qr-ticket-texto p { margin: 0 0 .1cm; }
.qr-ticket-marca { font-size: 8pt; font-weight: 800; text-transform: uppercase; }
.qr-ticket-logo { display: block; max-width: 100%; max-height: 1.8cm; margin-bottom: .1cm; object-fit: contain; }
.qr-ticket-vehiculo { font-size: 8pt; font-weight: 800; color: var(--texto); }

.qr-imprimir-nota { text-align: center; margin: 1rem 0 0; font-size: .85rem; color: var(--tenue); }
.qr-ticket-url { font-size: .75rem; color: var(--tenue); overflow-wrap: anywhere; }

/* ── Print ─────────────────────────────────────────────────────── */
@page { margin: 1cm; }
@media print {
    .qr-imprimir-barra, .qr-imprimir-nota { display: none !important; }
    body { background: #fff; }
    .contenido { padding: 0; max-width: 100%; }
    .qr-etiquetas { justify-content: flex-start; flex-wrap: nowrap; }
    .qr-ticket { flex-shrink: 0; break-inside: avoid; }
}
</style>

{{-- Barra de acciones (solo en pantalla) --}}
<div class="qr-imprimir-barra no-imprimir">
    <div>
        <h1>QR para el cliente</h1>
        <p>Orden {{ $orden->folio }} · {{ $orden->vehiculo->marca->nombre }} {{ $orden->vehiculo->modelo->nombre }}</p>
    </div>
    <div class="qr-imprimir-acciones">
        <button type="button" class="boton" onclick="window.print()">Imprimir QR</button>
        @if ($orden->recepcion?->estaCompletada())
            <a href="{{ route('inspecciones.pdf', $orden->recepcion) }}" class="boton secundario" target="_blank">Acta PDF</a>
        @endif
        <a href="{{ route('ordenes.show', $orden) }}" class="boton secundario">← Orden</a>
    </div>
</div>

@if ($vehiculo->qr_activo)
    <div class="qr-etiquetas">
        {{-- Dos copias iguales a la misma altura --}}
        @foreach (range(1, 2) as $copia)
            <div class="qr-ticket">
                <div class="qr-ticket-qr">{!! $vehiculo->qrSvg() !!}</div>
                <div class="qr-ticket-texto">
                    @if ($logoTaller)
                        <img src="{{ $logoTaller }}" alt="{{ $nombreTaller }}" class="qr-ticket-logo">
                    @else
                        <p class="qr-ticket-marca">{{ $nombreTaller }}</p>
                    @endif
                    <p class="qr-ticket-vehiculo">{{ $vehiculo->marca->nombre }} {{ $vehiculo->modelo->nombre }} {{ $vehiculo->anio }}</p>
                    <p>{{ $vehiculo->placas ?? 'Sin placas' }}</p>
                    <p>Orden {{ $orden->folio }} · {{ $orden->fecha_ingreso->format('d/m/Y') }}</p>
                    <p>Escanea para ver el estado y el historial de tu vehículo.</p>
                </div>
            </div>
        @endforeach
    </div>
    <p class="qr-imprimir-nota">
        Imprime al 100 % (sin «Ajustar a la página») y recorta por la línea punteada.<br>
        <a href="{{ $vehiculo->urlPublica() }}#historial" class="qr-ticket-url" target="_blank">{{ $vehiculo->urlPublica() }}</a>
    </p>
@else
    <div class="aviso alerta" style="max-width:480px; margin:0 auto;">
        El QR de este vehículo está desactivado, no hay nada que imprimir.
    </div>
@endif

@endsection
