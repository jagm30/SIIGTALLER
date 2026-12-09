@php
    $vehiculo = $orden->vehiculo;
    $recepcion = $orden->recepcion;
    $recibio = $inspeccion->firmante_nombre ?? $orden->cliente->nombre_completo;
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>VALE DE SALIDA VEHICULAR · {{ $orden->folio }}</title>
    <style>
        @page { size: letter; margin: 1.2cm 1.8cm; }
        body { font-family: Helvetica, Arial, sans-serif; font-size: 9.5pt; color: #000; margin: 0; }
        table { width: 100%; border-collapse: collapse; }
        td { vertical-align: bottom; padding: 0; }

        .encabezado td { vertical-align: middle; }
        .encabezado .costado { width: 4.6cm; }
        .encabezado .logo { max-width: 4.4cm; max-height: 1.4cm; }
        h1 { font-size: 13pt; margin: 0; text-align: center; }

        .datos { table-layout: fixed; margin-top: 10pt; }
        .datos td { height: 0.6cm; padding: 0 3pt 1pt; }
        .etq { font-weight: bold; white-space: nowrap; }
        .val { border-bottom: 1px solid #000; }
        .val.arriba { border-top: 1px solid #000; }
        .centro { text-align: center; }

        .seccion { font-weight: bold; margin: 14pt 0 2pt 3pt; }
        .caja td { border: 1px solid #000; vertical-align: top; padding: 4pt 6pt; }
        .caja ul { margin: 0; padding-left: 12pt; }
        .recomendaciones { min-height: 1.5cm; padding: 2pt 3pt 0; }

        .leyenda { border: 1px solid #000; padding: 2pt 4pt; margin-top: 18pt; font-weight: bold; font-size: 10pt; page-break-inside: avoid; }

        .firmas { margin-top: 18pt; page-break-inside: avoid; }
        .firmas td { vertical-align: bottom; }
        .firmas .espacio { height: 1.4cm; padding: 0 3pt 1pt; }
        .firmas img { max-width: 5cm; max-height: 1.4cm; }
        .firmas .linea { border-top: 1px solid #000; padding: 2pt 3pt 0; vertical-align: top; font-weight: bold; }
    </style>
</head>
<body>
    <table class="encabezado">
        <tr>
            <td class="costado">@if ($logoTaller)<img src="{{ $logoTaller }}" alt="" class="logo">@endif</td>
            <td><h1>VALE DE SALIDA VEHICULAR</h1></td>
            <td class="costado"></td>
        </tr>
    </table>

    <table class="datos">
        <colgroup>
            <col style="width: 11%"><col style="width: 11%"><col style="width: 5%"><col style="width: 17%">
            <col style="width: 6%"><col style="width: 16%"><col style="width: 10%"><col style="width: 24%">
        </colgroup>
        <tr>
            <td class="etq" colspan="4">TRABAJO REALIZADO POR EL TALLER:</td>
            <td class="val arriba centro" colspan="4"><strong>{{ Str::upper($nombreTaller) }}</strong></td>
        </tr>
        <tr>
            <td class="etq" colspan="2">VEHICULO ASIGNADO A:</td>
            <td class="val" colspan="6">{{ $orden->departamento?->nombre ?? $vehiculo->departamento?->nombre ?? $orden->cliente->nombre_completo }}</td>
        </tr>
        <tr>
            <td class="etq">PLACAS:</td>
            <td class="val">{{ $recepcion?->sin_placas ? 'Sin placas' : ($recepcion?->placas ?? $vehiculo->placas ?? '') }}</td>
            <td class="etq val">MAR:</td>
            <td class="val">{{ $vehiculo->marca->nombre }}</td>
            <td class="etq val">TIPO:</td>
            <td class="val">{{ ($recepcion?->tipo_carroceria ?? $vehiculo->modelo->tipo_carroceria)?->label() }}</td>
            <td class="etq val">MODELO:</td>
            <td class="val">{{ $vehiculo->modelo->nombre }} {{ $vehiculo->anio }}</td>
        </tr>
        <tr>
            <td class="etq">N° SERIE:</td>
            <td class="val" colspan="3">{{ $vehiculo->vin }}</td>
            <td class="etq val">KM:</td>
            <td class="val">{{ $recepcion?->km !== null ? number_format($recepcion->km) : '' }}</td>
            <td class="etq val">GASOLINA:</td>
            <td class="val">{{ $recepcion?->combustibleTexto() }}</td>
        </tr>
        <tr>
            <td class="etq" colspan="2">FECHA/HORA DE SALIDA:</td>
            <td class="val" colspan="6">{{ ($orden->fecha_entrega ?? $inspeccion->completada_at)->format('d/m/Y H:i') }}</td>
        </tr>
    </table>

    <div class="seccion">REPARACION EFECTUADA:</div>
    <table class="caja">
        <tr>
            <td style="height: 2.4cm;">
                @if ($orden->trabajos->isNotEmpty())
                    <ul>
                        @foreach ($orden->trabajos as $t)
                            <li>{{ $t->descripcion }}@if ($t->notas) — {{ $t->notas }}@endif</li>
                        @endforeach
                    </ul>
                @endif
            </td>
        </tr>
    </table>

    <div class="seccion">REFACCIONES CAMBIADAS:</div>
    <table class="caja">
        <tr>
            <td style="height: 4cm;">
                @if ($orden->refacciones->isNotEmpty())
                    <ul>
                        @foreach ($orden->refacciones as $r)
                            <li>{{ (float) $r->cantidad }} × {{ $r->descripcion }}@if ($r->numero_parte) ({{ $r->numero_parte }})@endif</li>
                        @endforeach
                    </ul>
                @endif
            </td>
        </tr>
    </table>

    <div class="seccion">RECOMENDACIONES DEL TALLER:</div>
    <div class="recomendaciones">{{ $inspeccion->observaciones }}</div>

    <div class="leyenda">Declaro bajo protesta a decir verdad que los servicios de Mantenimiento, si fueron realizados a la unidad vehicular a que se hace referencia, por lo tanto, los datos contenidos en este formato son verídicos y manifiesto tener conocimiento de las sanciones que se aplican en caso contrario.</div>

    <table class="firmas">
        <tr>
            <td class="espacio" style="width: 33%;">
                @if ($inspeccion->firma && ($firma = $inspeccion->firma->dataUri()))
                    <img src="{{ $firma }}" alt=""><br>
                @endif
                {{ $recibio }} · Orden {{ $orden->folio }}
            </td>
            <td style="width: 22%;"></td>
            <td class="espacio centro" style="width: 45%;">
                @if ($inspeccion->firmaTaller && ($firmaTaller = $inspeccion->firmaTaller->dataUri()))
                    <img src="{{ $firmaTaller }}" alt=""><br>
                @endif
                {{ $inspeccion->realizadaPor->name }}
            </td>
        </tr>
        <tr>
            <td class="linea">NOMBRE FIRMA N° ORDEN<br>RECIBE LA UNIDAD</td>
            <td></td>
            <td class="linea centro">NOMBRE DE QUIEN ENTREGA LA UNIDAD</td>
        </tr>
    </table>

    <table class="firmas" style="margin-top: 1cm;">
        <tr>
            <td style="width: 22%;"></td>
            <td class="linea centro" style="width: 45%;">SUPERVISOR/ ENCARGADO VEHICULAR</td>
            <td style="width: 33%;"></td>
        </tr>
    </table>
</body>
</html>
