@php
    $vehiculo = $orden->vehiculo;
    $recepcion = $inspeccion->esRecepcion() ? $inspeccion : $orden->recepcion;

    // Artículo impreso => punto del checklist de recepción que lo responde (null: no se captura)
    $articulosInventario = [
        'RADIO POLICIAL'      => 'Radio policial',
        'SIRENA'              => 'Sirena',
        'TORRETA'             => 'Torreta',
        'ESPEJO RETROVISOR'   => 'Espejo retrovisor',
        'ESPEJO LATERAL DER.' => 'Espejo lateral derecho',
        'ESPEJO LATERAL IZQ.' => 'Espejo lateral izquierdo',
        'LIMPIADORES'         => 'Limpiaparabrisas',
        'MICAS DELANTERAS'    => 'Micas delanteras',
        'MICAS TRASERAS'      => 'Micas traseras',
        'LLANTA DE REFACCIÓN' => 'Llanta de refacción',
        'EXTINGUIDOR'         => 'Extintor',
        'REFLECTOR'           => 'Reflector',
        'MALLA'               => 'Malla divisoria',
        'GATO'                => 'Gato',
        'CRUCETA'             => 'Llave de cruz o de birlos',
        'HERRAMIENTA'         => 'Herramienta',
        'ACUMULADOR DE MARCA' => 'Acumulador',
        'TAPÓN DE GASOLINA'   => 'Tapón de gasolina',
        'ENCENDEDOR'          => 'Encendedor',
        'ANTENA'              => 'Antena',
        'RADIO AM-FM'         => 'Radio AM-FM',
        'PLACAS'              => 'Placas',
    ];

    $checklistItems = $checklist->flatMap(fn ($respuestas) => $respuestas)->keyBy('item_nombre');

    $checklistPorNombre = $checklistItems
        ->map(fn ($r) => $r->checklistItem?->tipo_respuesta->valores()[$r->valor] ?? $r->valor);

    $checklistComentarios = $checklistItems
        ->map(fn ($r) => $r->comentario);

    // Daños agrupados por vista para mostrar bajo cada silueta
    $danosPorVista = $recepcion && $recepcion->danios->isNotEmpty()
        ? $recepcion->danios->groupBy(fn ($d) => $d->vista->value)
        : collect();

    // Dibujos del vehículo (public/image/acta), en base64 porque dompdf no carga archivos sueltos.
    // Cada celda: [imagen, vista de los daños que se anotan debajo]. Los daños se marcan sobre la patrulla.
    $dibujo = fn (string $nombre) => 'data:image/png;base64,' . base64_encode(file_get_contents(public_path("image/acta/{$nombre}.png")));
    $filasVehiculo = [
        [['patrulla_trasero', 'trasera'], ['patrulla_frente', 'frontal'], ['patrulla_izquierda', 'izquierda'], ['patrulla_derecha', 'derecha']],
        [['camioneta_trasero', null], ['camioneta_frente', null], ['camioneta_derecha', null], ['camioneta_izquierda', null]],
    ];
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Acta de Entrada · {{ $orden->folio }}</title>
    <style>
        @page { size: letter; margin: 0.8cm 1cm; }
        * { box-sizing: border-box; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 7.5pt; color: #000; margin: 0; }

        /* ── Encabezado ── */
        .logo { margin: 0 0 2pt 0.3cm; }
        .logo img { max-width: 6cm; max-height: 1.3cm; }
        .enc { width: 100%; border-collapse: collapse; border: 2px solid #000; table-layout: fixed; }
        .enc td { padding: 1.5pt 4pt 0.5pt; font-size: 8pt; vertical-align: bottom; }
        .enc .etq { font-size: 8.5pt; font-weight: bold; white-space: nowrap; }
        .enc .etq-izq { width: 17%; }
        .enc .etq-der { width: 13%; text-align: right; }
        .enc .val { border-bottom: 1px solid #000; }
        .enc .alta td { height: 0.6cm; }
        .enc .cierre td { height: 0.2cm; padding: 0; }

        /* ── Título inventario ── */
        .titulo-inv { text-align: center; font-size: 11pt; font-weight: bold; border: 2px solid #000;
                      margin-top: 2pt; padding: 0; letter-spacing: 1pt; }

        /* ── Tabla de inventario ── */
        .inv-wrap { width: 100%; border-collapse: collapse; border: 1.5px solid #000; border-top: none; table-layout: fixed; }
        .inv-wrap > tbody > tr > td { vertical-align: top; padding: 0; }

        .col-items { width: 100%; border-collapse: collapse; }
        .col-items th { border-bottom: 1px solid #000; border-right: 1px solid #000; padding: 1.5pt 3pt;
                        font-size: 7pt; background: #fff; text-align: left; }
        .col-items td { border-bottom: 1px solid #ccc; border-right: 1px solid #ddd; padding: 1.5pt 3pt; font-size: 7pt; }
        .col-items .item-nombre { }
        .col-items .item-check  { width: 1.5cm; }
        .col-items .item-obs   { width: 4cm; }
        .col-items .malo { color: #c00; }

        /* ── Combustible visual ── */
        .combustible { display: inline-block; }
        .combustible span { display: inline-block; width: 7pt; height: 7pt; border: 1px solid #000;
                            margin-right: 1pt; vertical-align: middle; font-size: 6pt; line-height: 7pt;
                            text-align: center; }
        .combustible span.lleno { background: #000; color: #fff; }

        /* ── Trabajo a realizar (columna derecha del inventario) ── */
        .col-trabajo { width: 50%; border-left: 1.5px solid #000; vertical-align: top; padding: 0; }
        .trabajo-titulo { font-weight: bold; font-size: 7.5pt; border-bottom: 1px solid #000;
                          padding: 2pt 4pt; text-align: center; background: #eee; }
        .trabajo-lista { padding: 2pt 4pt; }
        .trabajo-lista .trabajo-item { border-bottom: 1px dashed #bbb; padding: 2pt 0; font-size: 7pt; }
        .trabajo-lista .sin-trabajos { color: #888; font-style: italic; font-size: 7pt; padding-top: 4pt; }

        /* ── Daños exteriores ── */
        .danos-titulo { text-align: center; font-weight: bold; font-size: 7.5pt;
                        border: 1.5px solid #000; border-top: none; padding: 2pt 0;
                        background: #f0f0f0; letter-spacing: .5pt; }
        .danos-vistas { width: 100%; border-collapse: collapse; table-layout: fixed; }
        .danos-vistas td { width: 24%; border: 1.5px solid #000; border-top: none; text-align: center;
                           vertical-align: middle; padding: 3pt 4pt; }
        .danos-vistas td.lateral { width: 26%; }
        .danos-vistas img { height: 1.6cm; }
        .danos-nota { font-size: 6pt; color: #666; padding: 1pt 2pt; }
        .danos-lista { margin-top: 2pt; font-size: 6pt; color: #c00; text-align: left;
                       line-height: 1.3; max-width: 100%; word-break: break-word; }

        /* ── Firmas ── */
        .firmas { width: 100%; border-collapse: collapse; border: 1.5px solid #000; border-top: none; }
        .firmas td { width: 33.33%; text-align: center; border-right: 1px solid #000; padding: 2pt 4pt; vertical-align: bottom; }
        .firmas td:last-child { border-right: none; }
        .firmas .fila-etq td { font-weight: bold; font-size: 7pt; border-top: 1px solid #000;
                               border-bottom: none; padding: 2pt 4pt; vertical-align: top; }
        .firmas .fila-espacio td { height: 1.8cm; vertical-align: top; }
        .firmas .fila-espacio img { max-width: 4cm; max-height: 1.6cm; }
        .firmas .linea { border-top: 1px solid #000; padding-top: 1pt; font-size: 7pt; }
        .firmas .fila-nombre td { border-top: none; padding: 1pt 4pt; font-size: 7pt; vertical-align: top; }

        /* ── Pie de página ── */
        .pie { position: fixed; bottom: -0.4cm; left: 0; right: 0; font-size: 6pt;
               color: #555; text-align: center; border-top: 1px solid #ccc; padding-top: 1pt; }
    </style>
</head>
<body>
    <div class="pie">{{ $nombreTaller }} · Acta de Entrada · Orden {{ $orden->folio }} · {{ $orden->fecha_ingreso->format('d/m/Y') }}</div>

    {{-- ── Encabezado con logo y datos del vehículo ── --}}
    <div class="logo">
        @if ($logoTaller)
            <img src="{{ $logoTaller }}" alt="{{ $nombreTaller }}">
        @else
            <strong style="font-size:12pt;">{{ $nombreTaller }}</strong>
        @endif
    </div>

    <table class="enc">
        <tr>
            <td class="etq etq-izq">FECHA:</td>
            <td class="val">{{ $orden->fecha_ingreso->format('d/m/Y') }}</td>
            <td class="etq etq-der val">MARCA:</td>
            <td class="val">{{ $vehiculo->marca->nombre }}</td>
        </tr>
        <tr>
            <td class="etq etq-izq">HORA:</td>
            <td class="val">{{ $orden->fecha_ingreso->format('H:i') }}</td>
            <td class="etq etq-der val">MODELO:</td>
            <td class="val">{{ $vehiculo->modelo->nombre }}</td>
        </tr>
        <tr>
            <td class="etq etq-izq">KMS:</td>
            <td class="val">{{ $recepcion ? number_format($recepcion->km) : '—' }}</td>
            <td class="etq etq-der val">TIPO:</td>
            <td class="val">{{ $vehiculo->anio }}{{ $vehiculo->color ? ' · ' . $vehiculo->color : '' }}</td>
        </tr>
        <tr class="alta">
            <td class="etq etq-izq">DEPARTAMENTO:</td>
            <td class="val">{{ $orden->departamento?->nombre ?? $vehiculo->departamento?->nombre ?? '—' }}</td>
            <td class="etq etq-der val">PLACAS:</td>
            <td class="val">{{ $recepcion && $recepcion->sin_placas ? 'Sin placas' : ($recepcion?->placas ?? $vehiculo->placas ?? '—') }}</td>
        </tr>
        <tr>
            <td class="etq etq-izq">SERIE:</td>
            <td class="val" colspan="3">{{ $vehiculo->vin ?? '—' }}</td>
        </tr>
        <tr class="cierre"><td colspan="4"></td></tr>
    </table>

    {{-- ── Título de inventario ── --}}
    <div class="titulo-inv">INVENTARIO</div>

    {{-- ── Tabla inventario + trabajos a realizar ── --}}
    <table class="inv-wrap">
        <tr>
            {{-- columna única de artículos (50% restante) --}}
            <td style="width:50%; padding:0;">
                <table class="col-items" style="width:100%;">
                    <thead>
                        <tr>
                            <th class="item-nombre">GASOLINA
                                @if ($recepcion && $recepcion->nivel_combustible !== null)
                                    @php $niv = $recepcion->nivel_combustible; @endphp
                                    &nbsp;<span class="combustible">
                                        @foreach ([2,4,6,8] as $marca)
                                            <span @class(['lleno' => $niv >= $marca])>{{ $marca === 2 ? '¼' : ($marca === 4 ? '½' : ($marca === 6 ? '¾' : 'LL')) }}</span>
                                        @endforeach
                                    </span>
                                @endif
                            </th>
                            <th class="item-check"></th>
                            <th class="item-obs">OBSERVACIONES</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($articulosInventario as $articulo => $puntoChecklist)
                            @php
                                $valorCheck = $puntoChecklist ? $checklistPorNombre->get($puntoChecklist) : null;
                                $comentario = $puntoChecklist ? $checklistComentarios->get($puntoChecklist) : null;
                            @endphp
                            <tr>
                                <td class="item-nombre">{{ $articulo }}</td>
                                <td class="item-check" style="text-align:center;">{{ $valorCheck ? Str::upper($valorCheck) : '' }}</td>
                                <td class="item-obs">{{ $comentario ?? '' }}</td>
                            </tr>
                        @endforeach

                        {{-- OTROS ACCESORIOS --}}
                        <tr>
                            <td colspan="3" style="font-weight:bold; font-size:7pt; padding:2pt 3pt;
                                border-top:1px solid #000; border-right:none; background:#f5f5f5;
                                letter-spacing:.5pt;">OTROS ACCESORIOS</td>
                        </tr>
                        <tr>
                            <td colspan="3" style="font-size:7pt; padding:2pt 3pt; height:0.8cm;
                                border-right:none; vertical-align:top;">
                                {{ $recepcion?->objetos_personales }}
                                @if ($recepcion?->observaciones)
                                    &nbsp;· {{ $recepcion->observaciones }}
                                @endif
                            </td>
                        </tr>
                    </tbody>
                </table>
            </td>

            {{-- columna Trabajo a realizar --}}
            {{--
                18 filas antes de TAPON DE GASOLINA (header GASOLINA + 17 ítems).
                Cada fila ≈ 7pt fuente + 1.5pt padding×2 = ~10.5pt → 0.37cm.
                18 × 0.37cm ≈ 6.7cm → altura de la sección OBSERVACIONES.
            --}}
            <td class="col-trabajo" style="padding:0;">
                <table style="width:100%; border-collapse:collapse;">
                    <tr>
                        <td style="vertical-align:top; padding:0; height:6.7cm; border-bottom:1px solid #000;">
                            <div class="trabajo-titulo">OBSERVACIONES</div>
                        </td>
                    </tr>
                    <tr>
                        <td style="vertical-align:top; padding:0;">
                            <div class="trabajo-titulo">TRABAJO A REALIZAR</div>
                            <div class="trabajo-lista">
                                @if ($orden->trabajos->isEmpty())
                                    <div class="sin-trabajos">Sin trabajos registrados.</div>
                                @else
                                    @foreach ($orden->trabajos as $t)
                                        <div class="trabajo-item">
                                            {{ $t->descripcion }}
                                            @if ($t->notas)
                                                <br><span style="color:#666;">{{ $t->notas }}</span>
                                            @endif
                                        </div>
                                    @endforeach
                                @endif
                            </div>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    {{-- ── Daños exteriores: patrulla y camioneta desde cada lado ── --}}
    <div class="danos-titulo">DAÑOS EXTERIORES</div>
    <table class="danos-vistas">
        @foreach ($filasVehiculo as $fila)
            <tr>
                @foreach ($fila as [$imagen, $vista])
                    <td @class(['lateral' => $loop->index >= 2])>
                        <img src="{{ $dibujo($imagen) }}" alt="">
                        @if ($vista && $danosPorVista->has($vista))
                            <div class="danos-lista">@foreach ($danosPorVista[$vista] as $d)· {{ $d->tipo->label() }}{{ $d->zona ? ' '.$d->zona->nombre : '' }}<br>@endforeach</div>
                        @endif
                    </td>
                @endforeach
            </tr>
        @endforeach
    </table>

    @if ($recepcion && $recepcion->danios->isEmpty())
        <div class="danos-nota">
            {{ $recepcion->sin_danios ? 'Sin daños visibles al momento de la recepción.' : 'No se registraron daños.' }}
        </div>
    @endif

    {{-- ── Firmas ── --}}
    <table class="firmas">
        <thead>
            <tr class="fila-etq">
                <td>ENTREGÓ</td>
                <td>TALLER</td>
                <td>AUTORIZA</td>
            </tr>
        </thead>
        <tbody>
            <tr class="fila-espacio">
                <td>
                    @if ($recepcion?->firma && ($firma = $recepcion->firma->dataUri()))
                        <img src="{{ $firma }}" alt="">
                    @endif
                </td>
                <td></td>
                <td></td>
            </tr>
            <tr class="fila-nombre">
                <td>
                    <div class="linea">
                        <strong>CHOFER</strong><br>
                        {{ $recepcion?->firmante_nombre ?? $recepcion?->persona_nombre ?? $orden->cliente->nombre_completo }}
                        @if ($recepcion?->firmado_at)
                            <br><span style="color:#666;">{{ $recepcion->firmado_at->format('d/m/Y H:i') }}</span>
                        @endif
                    </div>
                </td>
                <td>
                    <div class="linea"><strong>EXTERNO MECÁNICO</strong></div>
                </td>
                <td>
                    <div class="linea"><strong>JEFE DE TALLER</strong></div>
                </td>
            </tr>
        </tbody>
    </table>
</body>
</html>
