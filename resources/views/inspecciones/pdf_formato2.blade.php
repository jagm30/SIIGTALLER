@php
    $vehiculo = $orden->vehiculo;
    $recepcion = $inspeccion->esRecepcion() ? $inspeccion : $orden->recepcion;

    // Lista fija de artículos del inventario
    $articulosInventario = [
        'RADIO POLICIAL', 'SIRENA', 'GORRITA',
        'ESPEJO RETROVISOR', 'ESPEJO LATERAL DER.', 'ESPEJO LATERAL IZQ.',
        'LIMPADORES', 'WICAS DELANTERAS', 'WICAS TRASERAS',
        'LLANTA DE REFACCION', 'EXTINGUIDOR', 'REFLECTOR',
        'MALLA', 'GATO', 'CRUCETA', 'HERRAMIENTA',
        'ACUMULADOR DE MARCA', 'TAPON DE GASOLINA',
        'ENCENDEDOR', 'ANTENA', 'RADIO AM-FM', 'PLACAS',
    ];

    // Índice del checklist por nombre de ítem (en mayúsculas)
    $checklistItems = $checklist->flatMap(fn ($respuestas) => $respuestas)
        ->keyBy(fn ($r) => mb_strtoupper($r->item_nombre));

    $checklistPorNombre = $checklistItems
        ->map(fn ($r) => $r->checklistItem?->tipo_respuesta->valores()[$r->valor] ?? $r->valor);

    $checklistComentarios = $checklistItems
        ->map(fn ($r) => $r->comentario);

    // Daños agrupados por vista para mostrar bajo cada silueta
    $danosPorVista = $recepcion && $recepcion->danios->isNotEmpty()
        ? $recepcion->danios->groupBy(fn ($d) => $d->vista->value)
        : collect();

    // ── Siluetas de vehículos como data URIs (DomPDF no renderiza SVG inline en tablas) ──
    $svgUri = fn(string $svg) => 'data:image/svg+xml;base64,' . base64_encode($svg);

    // Patrulla – frente (barra de luces sobre el techo)
    $imgSedanFrente = $svgUri('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 90 58"><rect x="6" y="21" width="78" height="22" rx="2" fill="none" stroke="#000" stroke-width="1.5"/><path d="M19,21 L27,7 L63,7 L71,21" fill="none" stroke="#000" stroke-width="1.5"/><path d="M22,21 L30,10 L60,10 L68,21" fill="none" stroke="#000" stroke-width="0.8"/><rect x="8" y="26" width="13" height="7" rx="1" fill="none" stroke="#000" stroke-width="1"/><rect x="69" y="26" width="13" height="7" rx="1" fill="none" stroke="#000" stroke-width="1"/><rect x="30" y="36" width="30" height="5" rx="1" fill="none" stroke="#000" stroke-width="1"/><rect x="8" y="42" width="74" height="3" rx="1" fill="none" stroke="#000" stroke-width="1"/><ellipse cx="17" cy="45" rx="8" ry="3" fill="none" stroke="#000" stroke-width="1.5"/><ellipse cx="73" cy="45" rx="8" ry="3" fill="none" stroke="#000" stroke-width="1.5"/><rect x="32" y="2" width="26" height="5" rx="1" fill="#000" stroke="#000" stroke-width="0.5"/></svg>');

    // Patrulla – trasero (barra de luces visible desde atrás)
    $imgSedanTrasero = $svgUri('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 90 58"><rect x="6" y="21" width="78" height="22" rx="2" fill="none" stroke="#000" stroke-width="1.5"/><path d="M19,21 L27,7 L63,7 L71,21" fill="none" stroke="#000" stroke-width="1.5"/><path d="M22,21 L30,10 L60,10 L68,21" fill="none" stroke="#000" stroke-width="0.8"/><line x1="6" y1="21" x2="84" y2="21" stroke="#000" stroke-width="0.5"/><rect x="8" y="24" width="11" height="10" rx="1" fill="none" stroke="#000" stroke-width="1"/><rect x="71" y="24" width="11" height="10" rx="1" fill="none" stroke="#000" stroke-width="1"/><rect x="34" y="34" width="22" height="6" rx="1" fill="none" stroke="#000" stroke-width="0.8"/><rect x="8" y="42" width="74" height="3" rx="1" fill="none" stroke="#000" stroke-width="1"/><ellipse cx="17" cy="45" rx="8" ry="3" fill="none" stroke="#000" stroke-width="1.5"/><ellipse cx="73" cy="45" rx="8" ry="3" fill="none" stroke="#000" stroke-width="1.5"/><rect x="32" y="2" width="26" height="5" rx="1" fill="#000" stroke="#000" stroke-width="0.5"/></svg>');

    // Patrulla – lateral izquierdo (barra de luces sobre techo, entre x=38 y x=76)
    $imgSedanLatIzq = $svgUri('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 130 58"><path d="M5,43 L5,30 L9,24 L22,24 L35,10 L80,10 L92,18 L118,20 L124,26 L124,43 Z" fill="none" stroke="#000" stroke-width="1.5"/><line x1="22" y1="24" x2="35" y2="10" stroke="#000" stroke-width="1"/><line x1="80" y1="10" x2="92" y2="18" stroke="#000" stroke-width="1"/><line x1="92" y1="18" x2="118" y2="20" stroke="#000" stroke-width="0.8"/><line x1="60" y1="10" x2="60" y2="43" stroke="#000" stroke-width="0.5" stroke-dasharray="2,2"/><path d="M14,43 Q26,36 38,43" fill="none" stroke="#000" stroke-width="1.5"/><path d="M86,43 Q98,36 110,43" fill="none" stroke="#000" stroke-width="1.5"/><circle cx="26" cy="49" r="7" fill="none" stroke="#000" stroke-width="1.5"/><circle cx="98" cy="49" r="7" fill="none" stroke="#000" stroke-width="1.5"/><rect x="38" y="4" width="38" height="6" rx="1" fill="#000" stroke="#000" stroke-width="0.5"/></svg>');

    // Patrulla – lateral derecho (espejo: new_x = 130 - old_x; barra en x=54)
    $imgSedanLatDer = $svgUri('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 130 58"><path d="M125,43 L125,30 L121,24 L108,24 L95,10 L50,10 L38,18 L12,20 L6,26 L6,43 Z" fill="none" stroke="#000" stroke-width="1.5"/><line x1="108" y1="24" x2="95" y2="10" stroke="#000" stroke-width="1"/><line x1="50" y1="10" x2="38" y2="18" stroke="#000" stroke-width="1"/><line x1="38" y1="18" x2="12" y2="20" stroke="#000" stroke-width="0.8"/><line x1="70" y1="10" x2="70" y2="43" stroke="#000" stroke-width="0.5" stroke-dasharray="2,2"/><path d="M116,43 Q104,36 92,43" fill="none" stroke="#000" stroke-width="1.5"/><path d="M44,43 Q32,36 20,43" fill="none" stroke="#000" stroke-width="1.5"/><circle cx="104" cy="49" r="7" fill="none" stroke="#000" stroke-width="1.5"/><circle cx="32" cy="49" r="7" fill="none" stroke="#000" stroke-width="1.5"/><rect x="54" y="4" width="38" height="6" rx="1" fill="#000" stroke="#000" stroke-width="0.5"/></svg>');

    // Pickup 1 cabina – frente (cabina cuadrada, sin carga visible desde adelante)
    $imgPickupFrente = $svgUri('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 90 55"><rect x="4" y="17" width="82" height="28" rx="1" fill="none" stroke="#000" stroke-width="1.5"/><rect x="10" y="5" width="70" height="13" rx="1" fill="none" stroke="#000" stroke-width="1.5"/><rect x="13" y="7" width="64" height="10" rx="1" fill="none" stroke="#000" stroke-width="0.8"/><rect x="6" y="21" width="16" height="9" rx="1" fill="none" stroke="#000" stroke-width="1"/><rect x="68" y="21" width="16" height="9" rx="1" fill="none" stroke="#000" stroke-width="1"/><rect x="18" y="32" width="54" height="11" rx="1" fill="none" stroke="#000" stroke-width="1"/><line x1="18" y1="37" x2="72" y2="37" stroke="#000" stroke-width="0.5"/><rect x="4" y="44" width="82" height="4" rx="1" fill="none" stroke="#000" stroke-width="1.5"/><ellipse cx="15" cy="45" rx="9" ry="4" fill="none" stroke="#000" stroke-width="1.5"/><ellipse cx="75" cy="45" rx="9" ry="4" fill="none" stroke="#000" stroke-width="1.5"/></svg>');

    // Pickup 1 cabina – trasero (redilas cerradas: líneas verticales en la caja)
    $imgPickupTrasero = $svgUri('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 90 55"><rect x="4" y="17" width="82" height="28" rx="1" fill="none" stroke="#000" stroke-width="1.5"/><rect x="10" y="5" width="70" height="13" rx="1" fill="none" stroke="#000" stroke-width="1.5"/><rect x="13" y="7" width="64" height="10" rx="1" fill="none" stroke="#000" stroke-width="0.8"/><line x1="4" y1="27" x2="86" y2="27" stroke="#000" stroke-width="0.8"/><line x1="18" y1="17" x2="18" y2="27" stroke="#000" stroke-width="0.8"/><line x1="28" y1="17" x2="28" y2="27" stroke="#000" stroke-width="0.8"/><line x1="38" y1="17" x2="38" y2="27" stroke="#000" stroke-width="0.8"/><line x1="48" y1="17" x2="48" y2="27" stroke="#000" stroke-width="0.8"/><line x1="58" y1="17" x2="58" y2="27" stroke="#000" stroke-width="0.8"/><line x1="68" y1="17" x2="68" y2="27" stroke="#000" stroke-width="0.8"/><line x1="78" y1="17" x2="78" y2="27" stroke="#000" stroke-width="0.8"/><rect x="6" y="29" width="12" height="8" rx="1" fill="none" stroke="#000" stroke-width="1"/><rect x="72" y="29" width="12" height="8" rx="1" fill="none" stroke="#000" stroke-width="1"/><rect x="33" y="37" width="24" height="6" rx="1" fill="none" stroke="#000" stroke-width="0.8"/><rect x="4" y="44" width="82" height="4" rx="1" fill="none" stroke="#000" stroke-width="1.5"/><ellipse cx="15" cy="45" rx="9" ry="4" fill="none" stroke="#000" stroke-width="1.5"/><ellipse cx="75" cy="45" rx="9" ry="4" fill="none" stroke="#000" stroke-width="1.5"/></svg>');

    // Pickup 1 cabina – lateral izquierdo (cabina corta + redilas cerradas con líneas verticales)
    $imgPickupLatIzq = $svgUri('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 155 60"><path d="M5,46 L5,36 L10,32 L22,30 L22,46 Z" fill="none" stroke="#000" stroke-width="1.5"/><rect x="22" y="14" width="44" height="32" rx="1" fill="none" stroke="#000" stroke-width="1.5"/><line x1="28" y1="14" x2="24" y2="24" stroke="#000" stroke-width="1"/><line x1="62" y1="14" x2="66" y2="24" stroke="#000" stroke-width="1"/><rect x="66" y="18" width="80" height="28" rx="1" fill="none" stroke="#000" stroke-width="1.5"/><line x1="80" y1="18" x2="80" y2="38" stroke="#000" stroke-width="0.8"/><line x1="94" y1="18" x2="94" y2="38" stroke="#000" stroke-width="0.8"/><line x1="108" y1="18" x2="108" y2="38" stroke="#000" stroke-width="0.8"/><line x1="122" y1="18" x2="122" y2="38" stroke="#000" stroke-width="0.8"/><line x1="136" y1="18" x2="136" y2="38" stroke="#000" stroke-width="0.8"/><rect x="2" y="38" width="4" height="8" rx="1" fill="none" stroke="#000" stroke-width="1"/><path d="M12,46 Q24,38 36,46" fill="none" stroke="#000" stroke-width="1.5"/><path d="M108,46 Q120,38 132,46" fill="none" stroke="#000" stroke-width="1.5"/><circle cx="24" cy="52" r="9" fill="none" stroke="#000" stroke-width="1.5"/><circle cx="120" cy="52" r="9" fill="none" stroke="#000" stroke-width="1.5"/></svg>');

    // Pickup 1 cabina – lateral derecho (espejo: new_x = 155 - old_x)
    $imgPickupLatDer = $svgUri('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 155 60"><path d="M150,46 L150,36 L145,32 L133,30 L133,46 Z" fill="none" stroke="#000" stroke-width="1.5"/><rect x="89" y="14" width="44" height="32" rx="1" fill="none" stroke="#000" stroke-width="1.5"/><line x1="127" y1="14" x2="131" y2="24" stroke="#000" stroke-width="1"/><line x1="93" y1="14" x2="89" y2="24" stroke="#000" stroke-width="1"/><rect x="9" y="18" width="80" height="28" rx="1" fill="none" stroke="#000" stroke-width="1.5"/><line x1="19" y1="18" x2="19" y2="38" stroke="#000" stroke-width="0.8"/><line x1="33" y1="18" x2="33" y2="38" stroke="#000" stroke-width="0.8"/><line x1="47" y1="18" x2="47" y2="38" stroke="#000" stroke-width="0.8"/><line x1="61" y1="18" x2="61" y2="38" stroke="#000" stroke-width="0.8"/><line x1="75" y1="18" x2="75" y2="38" stroke="#000" stroke-width="0.8"/><rect x="149" y="38" width="4" height="8" rx="1" fill="none" stroke="#000" stroke-width="1"/><path d="M143,46 Q131,38 119,46" fill="none" stroke="#000" stroke-width="1.5"/><path d="M47,46 Q35,38 23,46" fill="none" stroke="#000" stroke-width="1.5"/><circle cx="131" cy="52" r="9" fill="none" stroke="#000" stroke-width="1.5"/><circle cx="35" cy="52" r="9" fill="none" stroke="#000" stroke-width="1.5"/></svg>');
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
        .enc { width: 100%; border-collapse: collapse; border: 1.5px solid #000; }
        .enc td { padding: 2pt 4pt; vertical-align: middle; }
        .enc .logo-celda { width: 3.2cm; border-right: 1.5px solid #000; text-align: center; padding: 4pt; }
        .enc .logo-celda img { max-width: 2.8cm; max-height: 1.8cm; }
        .enc .datos-principales { padding: 0; }
        .datos-cabecera { width: 100%; border-collapse: collapse; }
        .datos-cabecera td { border: 1px solid #000; padding: 1.5pt 4pt; font-size: 7.5pt; }
        .datos-cabecera .etq { font-weight: bold; white-space: nowrap; padding-right: 2pt; }
        .datos-cabecera .val { min-width: 3cm; border-bottom: 1px solid #666; }

        /* ── Título inventario ── */
        .titulo-inv { text-align: center; font-size: 10pt; font-weight: bold; border: 1.5px solid #000;
                      border-top: none; padding: 2pt 0; letter-spacing: 1pt; }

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
        .danos-wrap { border: 1.5px solid #000; border-top: none; padding: 4pt 2pt 2pt; }
        .danos-vistas { width: 100%; border-collapse: collapse; }
        .danos-vistas td { text-align: center; vertical-align: top; padding: 0 3pt; }
        .danos-vistas .vista-etq { font-size: 6pt; font-weight: bold; text-transform: uppercase;
                                   letter-spacing: .3pt; padding-top: 2pt; color: #333; }
        .danos-vistas svg { display: block; margin: 0 auto; }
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
    <table class="enc">
        <tr>
            <td class="logo-celda">
                @if ($logoTaller)
                    <img src="{{ $logoTaller }}" alt="{{ $nombreTaller }}">
                @else
                    <strong style="font-size:9pt;">{{ $nombreTaller }}</strong>
                @endif
            </td>
            <td class="datos-principales">
                <table class="datos-cabecera">
                    <tr>
                        <td><span class="etq">FECHA:</span></td>
                        <td class="val">{{ $orden->fecha_ingreso->format('d/m/Y') }}</td>
                        <td><span class="etq">MARCA:</span></td>
                        <td class="val">{{ $vehiculo->marca->nombre }}</td>
                    </tr>
                    <tr>
                        <td><span class="etq">HORA:</span></td>
                        <td class="val">{{ $orden->fecha_ingreso->format('H:i') }}</td>
                        <td><span class="etq">MODELO:</span></td>
                        <td class="val">{{ $vehiculo->modelo->nombre }}</td>
                    </tr>
                    <tr>
                        <td><span class="etq">KMS:</span></td>
                        <td class="val">{{ $recepcion ? number_format($recepcion->km) : '—' }}</td>
                        <td><span class="etq">TIPO:</span></td>
                        <td class="val">{{ $vehiculo->anio }}{{ $vehiculo->color ? ' · ' . $vehiculo->color : '' }}</td>
                    </tr>
                    <tr>
                        <td><span class="etq">DEPARTAMENTO:</span></td>
                        <td class="val">{{ $orden->departamento?->nombre ?? $vehiculo->departamento?->nombre ?? '—' }}</td>
                        <td><span class="etq">PLACAS:</span></td>
                        <td class="val">{{ $recepcion && $recepcion->sin_placas ? 'Sin placas' : ($recepcion?->placas ?? $vehiculo->placas ?? '—') }}</td>
                    </tr>
                    <tr>
                        <td><span class="etq">SERIE:</span></td>
                        <td class="val" colspan="3">{{ $vehiculo->vin ?? '—' }}</td>
                    </tr>
                </table>
            </td>
        </tr>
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
                        @foreach ($articulosInventario as $articulo)
                            @php
                                $key         = mb_strtoupper($articulo);
                                $valorCheck  = $checklistPorNombre->get($key);
                                $comentario  = $checklistComentarios->get($key);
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

    {{-- ── Daños exteriores con siluetas ── --}}
    <div class="danos-titulo">DAÑOS EXTERIORES</div>
    <div class="danos-wrap" style="padding:2pt;">

        {{-- ── FILA 1: PATRULLA ── --}}
        <table class="danos-vistas" style="border-bottom:1px solid #ccc; margin-bottom:2pt;">
            <tr>
                <td style="width:25%;">
                    <img src="{{ $imgSedanFrente }}" width="88" height="54" alt="">
                    <div class="vista-etq">FRENTE</div>
                    @if ($danosPorVista->has('frontal'))
                        <div class="danos-lista">@foreach ($danosPorVista['frontal'] as $d)· {{ $d->tipo->label() }}{{ $d->zona ? ' '.$d->zona->nombre : '' }}<br>@endforeach</div>
                    @endif
                </td>
                <td style="width:25%;">
                    <img src="{{ $imgSedanTrasero }}" width="88" height="54" alt="">
                    <div class="vista-etq">TRASERO</div>
                    @if ($danosPorVista->has('trasera'))
                        <div class="danos-lista">@foreach ($danosPorVista['trasera'] as $d)· {{ $d->tipo->label() }}{{ $d->zona ? ' '.$d->zona->nombre : '' }}<br>@endforeach</div>
                    @endif
                </td>
                <td style="width:25%;">
                    <img src="{{ $imgSedanLatIzq }}" width="128" height="54" alt="">
                    <div class="vista-etq">LAT. IZQ.</div>
                    @if ($danosPorVista->has('izquierda'))
                        <div class="danos-lista">@foreach ($danosPorVista['izquierda'] as $d)· {{ $d->tipo->label() }}{{ $d->zona ? ' '.$d->zona->nombre : '' }}<br>@endforeach</div>
                    @endif
                </td>
                <td style="width:25%;">
                    <img src="{{ $imgSedanLatDer }}" width="128" height="54" alt="">
                    <div class="vista-etq">LAT. DER.</div>
                    @if ($danosPorVista->has('derecha'))
                        <div class="danos-lista">@foreach ($danosPorVista['derecha'] as $d)· {{ $d->tipo->label() }}{{ $d->zona ? ' '.$d->zona->nombre : '' }}<br>@endforeach</div>
                    @endif
                </td>
            </tr>
        </table>

        {{-- ── FILA 2: CAMIONETA ── --}}
        <div style="font-size:6pt; font-weight:bold; color:#555; padding:1pt 2pt; letter-spacing:.4pt;">CAMIONETA</div>
        <table class="danos-vistas">
            <tr>
                <td style="width:25%;">
                    <img src="{{ $imgPickupFrente }}" width="88" height="54" alt="">
                    <div class="vista-etq">FRENTE</div>
                </td>
                <td style="width:25%;">
                    <img src="{{ $imgPickupTrasero }}" width="88" height="54" alt="">
                    <div class="vista-etq">TRASERO</div>
                </td>
                <td style="width:25%;">
                    <img src="{{ $imgPickupLatIzq }}" width="148" height="54" alt="">
                    <div class="vista-etq">LAT. IZQ.</div>
                </td>
                <td style="width:25%;">
                    <img src="{{ $imgPickupLatDer }}" width="148" height="54" alt="">
                    <div class="vista-etq">LAT. DER.</div>
                </td>
            </tr>
        </table>

        @if ($recepcion && $recepcion->danios->isEmpty())
            <div style="font-size:6pt; color:#666; padding:2pt 2pt;">
                {{ $recepcion->sin_danios ? 'Sin daños visibles al momento de la recepción.' : 'No se registraron daños.' }}
            </div>
        @endif
    </div>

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
