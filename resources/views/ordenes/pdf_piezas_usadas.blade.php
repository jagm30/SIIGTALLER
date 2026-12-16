@php
    $vehiculo = $orden->vehiculo;
    $fecha = ($orden->fecha_entrega ?? now())->locale('es');

    // "02 LLANTAS MEDIDAS 185/60/R15": la cantidad entera va con dos dígitos, como en el formato impreso.
    $cantidad = function ($valor) {
        $valor = (float) $valor;

        return floor($valor) === $valor ? str_pad((string) (int) $valor, 2, '0', STR_PAD_LEFT) : (string) $valor;
    };
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Entrega de piezas usadas · {{ $orden->folio }}</title>
    <style>
        @page { size: letter; margin: 1.5cm 1.8cm; }
        * { box-sizing: border-box; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 10.5pt; color: #000; margin: 0; }

        .enc { width: 100%; border-collapse: collapse; }
        .enc td { vertical-align: middle; }
        .enc .logo img { max-width: 5.5cm; max-height: 2.2cm; }
        .enc .titulo { text-align: center; font-size: 17pt; font-weight: bold; }

        .datos { width: 100%; border-collapse: collapse; margin-top: 10pt; }
        .datos td { padding: 8pt 3pt 1pt; vertical-align: bottom; white-space: nowrap; }
        .datos .etq { width: 1%; }
        .datos .val { border-bottom: 1px solid #000; text-transform: uppercase; }
        .datos .centro { text-align: center; }

        .subtitulo { display: inline-block; margin-top: 16pt; padding: 0 22pt 1pt 3pt; border-bottom: 1px solid #000; }
        .piezas { border: 1.5px solid #000; height: 10.5cm; margin-top: 6pt; padding: 12pt 8pt; }
        .piezas div { font-size: 12pt; text-transform: uppercase; margin-bottom: 4pt; }

        .lugar { margin-top: 10pt; text-transform: uppercase; }

        .firmas { width: 100%; border-collapse: collapse; margin-top: 1.4cm; }
        .firmas td { width: 50%; text-align: center; vertical-align: bottom; padding: 0 0.8cm; text-transform: uppercase; }
        .firmas .nombre { border-bottom: 1px solid #000; height: 0.6cm; }

        .vobo { width: 8cm; margin: 1.6cm auto 0; text-align: center; }
        .vobo .linea { border-top: 1px solid #000; padding-top: 3pt; }

        .pie { position: fixed; bottom: -0.6cm; left: 0; right: 0; text-align: center; font-size: 10pt; }
    </style>
</head>
<body>
    <div class="pie">Carretera a Juan Crispin Km 1.5 Col. Plan de Ayala S/N, Tuxtla Gutierrez, Chiapas</div>

    <table class="enc">
        <tr>
            <td class="logo" style="width: 40%;">
                @if ($logoTaller)
                    <img src="{{ $logoTaller }}" alt="{{ $nombreTaller }}">
                @endif
            </td>
            <td class="titulo">ENTREGA DE PIEZAS USADAS</td>
        </tr>
    </table>

    <table class="datos">
        <tr>
            <td class="etq">NOMBRE DEL TALLER:</td>
            <td class="val centro" colspan="7"><strong>{{ $nombreTaller }}</strong></td>
        </tr>
    </table>

    <table class="datos">
        <tr>
            <td class="etq">MARCA:</td>
            <td class="val">{{ $vehiculo->marca->nombre }}</td>
            <td class="etq">TIPO:</td>
            <td class="val">{{ $vehiculo->modelo->tipo_carroceria->label() }}</td>
            <td class="etq">MODELO:</td>
            <td class="val">{{ $vehiculo->modelo->nombre }} {{ $vehiculo->anio }}</td>
            <td class="etq">No.ECO.</td>
            <td class="val" style="width: 15%;"></td>
        </tr>
    </table>

    <table class="datos">
        <tr>
            <td class="etq">PLACAS:</td>
            <td class="val">{{ $vehiculo->placas }}</td>
            <td class="etq">DIESEL:</td>
            <td class="val centro" style="width: 15%;">{{ $vehiculo->combustible === \App\Enums\Combustible::Diesel ? 'X' : '' }}</td>
            <td class="etq">GASOLINA</td>
            <td class="val centro" style="width: 15%;">{{ $vehiculo->combustible === \App\Enums\Combustible::Gasolina ? 'X' : '' }}</td>
            <td style="width: 20%;"></td>
        </tr>
    </table>

    <div class="subtitulo">PIEZAS USADAS DEVUELTAS:</div>
    <div class="piezas">
        @foreach ($orden->refacciones as $pieza)
            <div>{{ $cantidad($pieza->cantidad) }} {{ $pieza->descripcion }}@if ($pieza->numero_parte) ({{ $pieza->numero_parte }})@endif</div>
        @endforeach
    </div>

    <div class="lugar">Tuxtla Gutierrez Chiapas; {{ $fecha->translatedFormat('d \d\e F \d\e\l Y') }}</div>

    <table class="firmas">
        <tr>
            <td><div class="nombre">Maritza Lopez Selvas</div></td>
            <td><div class="nombre"></div></td>
        </tr>
        <tr>
            <td>Nombre y firma<br>Taller externo</td>
            <td>Nombre y firma<br>Recibe piezas usadas en Fortaleza</td>
        </tr>
    </table>

    <div class="vobo">
        <div class="linea">
            Vo. Bo.<br>
            Ing. Marco Antonio Gonzalez Moreno<br>
            SUBDIRECTOR DE MANTENIMIENTO Y
        </div>
    </div>
</body>
</html>
