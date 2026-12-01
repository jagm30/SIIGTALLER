{{-- Estilos sin librerías externas. Botones y campos grandes para usar con el dedo en tableta. --}}
<style>
    /* Lo que se oculta con el atributo hidden se oculta siempre, aunque su clase diga display: grid o flex. */
    [hidden] { display: none !important; }

    :root {
        --fondo: #f4f5f7; --tarjeta: #fff; --texto: #1f2933; --tenue: #66727f; --borde: #d9dde3;
        --primario: #1f5fbf; --primario-oscuro: #174a96; --exito: #1e7a46; --peligro: #b3261e; --alerta: #a86b00;
        --radio: 8px;
    }
    * { box-sizing: border-box; }
    body { margin: 0; font: 16px/1.5 system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; background: var(--fondo); color: var(--texto); }
    a { color: var(--primario); }
    h1 { font-size: 1.5rem; margin: 0 0 .25rem; }
    h2 { font-size: 1.15rem; margin: 0 0 .75rem; }
    h3 { font-size: 1rem; margin: 1rem 0 .5rem; }

    .barra { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem 1.25rem; padding: .6rem 1rem; background: #1f2933; color: #fff; }
    .barra a { color: #d6dde6; text-decoration: none; padding: .35rem .6rem; border-radius: 6px; transition: background .15s; }
    .barra a.activo, .barra a:hover { background: #34414f; color: #fff; }
    .barra .marca { display: inline-flex; align-items: center; gap: .45rem; font-weight: 700; color: #fff; }
    .marca-logo { height: 44px; width: auto; max-width: 160px; object-fit: contain; background: #fff; border-radius: 4px; padding: 2px; }
    .login-marca { display: flex; align-items: center; gap: .6rem; }
    .login-logo { height: 48px; width: auto; max-width: 160px; object-fit: contain; }
    .barra nav { display: flex; flex-wrap: wrap; gap: .25rem; flex: 1; }
    .barra .salir { display: flex; align-items: center; gap: .5rem; }
    .barra .tenue { color: #aab4bf; font-size: .875rem; }

    .contenido { max-width: 1180px; margin: 0 auto; padding: 1rem; }
    .encabezado { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: flex-start; gap: .75rem; margin-bottom: 1rem; }
    .tarjeta { background: var(--tarjeta); border: 1px solid var(--borde); border-radius: var(--radio); padding: 1rem; margin-bottom: 1rem; box-shadow: 0 1px 3px rgba(0,0,0,.05); }
    .rejilla { display: grid; gap: 1rem; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); }
    .rejilla-2 { display: grid; gap: 1rem; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); }
    .tenue { color: var(--tenue); }
    .chico { font-size: .875rem; }
    .derecha { text-align: right; }
    .fila { display: flex; flex-wrap: wrap; gap: .5rem; align-items: center; }

    .aviso { padding: .75rem 1rem; border-radius: var(--radio); margin-bottom: 1rem; border: 1px solid; }
    .aviso ul { margin: .25rem 0 0; padding-left: 1.25rem; }
    .aviso.exito { background: #e7f5ec; border-color: #b4dcc3; color: #155c34; }
    .aviso.error { background: #fdecea; border-color: #f2b8b3; color: #8c1d18; }
    .aviso.alerta { background: #fff6e0; border-color: #f0d48a; color: #6b4600; }

    label { display: block; font-weight: 600; font-size: .9rem; margin-bottom: .25rem; }
    .campo { margin-bottom: .9rem; }
    input[type=text], input[type=email], input[type=password], input[type=number], input[type=date], input[type=datetime-local], input[type=time], input[type=search], input[type=tel], select, textarea {
        width: 100%; padding: .65rem .75rem; font: inherit; border: 1px solid var(--borde); border-radius: 6px; background: #fff; min-height: 44px;
    }
    textarea { min-height: 80px; }
    input:focus, select:focus, textarea:focus { outline: 2px solid var(--primario); outline-offset: 1px; }
    input:disabled, select:disabled, textarea:disabled { background: #eef0f3; color: var(--tenue); cursor: not-allowed; }
    .casilla { display: flex; align-items: center; gap: .5rem; font-weight: 400; }
    .casilla input { flex-shrink: 0; }
    .casilla input { width: 22px; height: 22px; }
    .ayuda { font-size: .85rem; color: var(--tenue); margin-top: .2rem; }
    .error-campo { font-size: .85rem; color: var(--peligro); margin-top: .2rem; }

    .boton { display: inline-flex; align-items: center; justify-content: center; gap: .4rem; min-height: 44px; padding: .55rem 1.1rem;
        border: 1px solid var(--primario); border-radius: 6px; background: var(--primario); color: #fff; font: inherit; font-weight: 600; text-decoration: none; cursor: pointer;
        transition: background .15s, transform .1s; }
    .boton:hover { background: var(--primario-oscuro); }
    .boton:active { transform: scale(.97); }
    .boton.secundario { background: #fff; color: var(--primario); }
    .boton.peligro { background: var(--peligro); border-color: var(--peligro); }
    .boton.exito { background: var(--exito); border-color: var(--exito); }
    .boton.chico { min-height: 34px; padding: .3rem .7rem; font-size: .875rem; }
    .boton-link { background: none; border: 0; color: var(--peligro); cursor: pointer; font: inherit; padding: 0; text-decoration: underline; }

    table { width: 100%; border-collapse: collapse; }
    th, td { text-align: left; padding: .55rem .5rem; border-bottom: 1px solid var(--borde); vertical-align: top; }
    th { font-size: .8rem; text-transform: uppercase; letter-spacing: .02em; color: var(--tenue); background: #f7f8fa; border-bottom: 2px solid var(--borde); }
    tbody tr { transition: background .12s; }
    tbody tr:hover td { background: #f5f8fd; }
    tr[data-href] { cursor: pointer; }
    /* El checklist usa su propia lógica visual; anula el hover global */
    .matriz tr:hover td, .matriz tr:hover th { background: transparent; }
    .tabla-scroll { overflow-x: auto; }

    .etiqueta { display: inline-block; padding: .1rem .55rem; border-radius: 999px; font-size: .8rem; font-weight: 600; background: #e8ecf1; color: #34414f; white-space: nowrap; }
    .etiqueta.recibido { background: #e8ecf1; }
    .etiqueta.diagnostico, .etiqueta.por_autorizar { background: #fff1d1; color: #7a4f00; }
    .etiqueta.en_reparacion { background: #dce9fb; color: #174a96; }
    .etiqueta.espera_refacciones { background: #fde3d6; color: #8a3a10; }
    .etiqueta.terminado { background: #dff3e7; color: #155c34; }
    .etiqueta.entregado { background: #1e7a46; color: #fff; }
    .etiqueta.cancelado { background: #f3d6d4; color: #8c1d18; }

    .contador { text-align: center; }
    .contador strong { display: block; font-size: 1.8rem; }

    /* Opciones como botones grandes (fotos, daños) */
    .opciones { display: flex; flex-wrap: wrap; gap: .35rem; }
    .opciones label { margin: 0; font-weight: 500; }
    .opciones input { position: absolute; opacity: 0; }
    .opciones span { display: inline-block; padding: .45rem .8rem; border: 1px solid var(--borde); border-radius: 6px; background: #fff; cursor: pointer; min-width: 52px; text-align: center; }
    .opciones input:checked + span { background: var(--primario); border-color: var(--primario); color: #fff; }
    .opciones input:focus-visible + span { outline: 2px solid var(--primario); outline-offset: 2px; }

    /* Reporte de recepción en la pantalla de entrega */
    .reporte-checklist { display: grid; gap: .5rem 1rem; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); align-items: start; }
    .reporte-checklist table { width: 100%; border-collapse: collapse; font-size: .875rem; }
    .reporte-checklist th { text-align: left; background: #eef0f3; padding: .25rem .4rem; }
    .reporte-checklist td { padding: .2rem .4rem; border-bottom: 1px solid var(--borde); }
    .reporte-checklist .valor { text-align: right; font-weight: 600; white-space: nowrap; }
    .reporte-checklist .malo { color: var(--peligro); }
    .fotos { display: grid; gap: .5rem; grid-template-columns: repeat(auto-fill, minmax(165px, 1fr)); }
    .fotos figure { margin: 0; background: #fafbfc; border: 1px solid var(--borde); border-radius: 6px; padding: .4rem; transition: border-color .2s, background .2s; }
    .fotos figure.con-preview { border-color: var(--exito); background: #edf7f1; }
    .fotos figure.con-preview figcaption strong::after { content: ' ✓'; color: var(--exito); }
    .fotos figure.subiendo { opacity: .7; }
    .fotos figure.error-foto { border-color: var(--peligro); background: #fdeeee; }
    .fotos .estado-foto { display: block; font-weight: 600; }
    .fotos figure.con-preview .estado-foto { color: var(--exito); }
    .fotos figure.error-foto .estado-foto { color: var(--peligro); }
    .fotos img { width: 100%; height: 110px; object-fit: cover; border-radius: 4px; display: block; }
    .fotos figcaption { font-size: .8rem; margin-top: .25rem; }
    .fotos a.foto-lightbox { cursor: zoom-in; display: block; }

    /* ── Lightbox ─────────────────────────────────────────────────────── */
    #lightbox { position: fixed; inset: 0; z-index: 1000; background: rgba(0,0,0,.88);
        display: flex; align-items: center; justify-content: center; }
    #lightbox[hidden] { display: none; }
    #lb-img { max-width: calc(100vw - 120px); max-height: calc(100vh - 100px);
        object-fit: contain; border-radius: 6px; display: block; user-select: none; }
    #lb-cerrar { position: absolute; top: 1rem; right: 1rem; background: rgba(255,255,255,.15);
        border: none; color: #fff; font-size: 1.5rem; line-height: 1; width: 2.2rem; height: 2.2rem;
        border-radius: 50%; cursor: pointer; display: flex; align-items: center; justify-content: center; }
    #lb-cerrar:hover { background: rgba(255,255,255,.3); }
    .lb-nav { position: absolute; top: 50%; transform: translateY(-50%); background: rgba(255,255,255,.15);
        border: none; color: #fff; font-size: 2rem; line-height: 1; width: 2.8rem; height: 2.8rem;
        border-radius: 50%; cursor: pointer; display: flex; align-items: center; justify-content: center; }
    .lb-nav:hover { background: rgba(255,255,255,.3); }
    #lb-prev { left: 1rem; }
    #lb-next { right: 1rem; }
    #lb-pie { position: absolute; bottom: 1rem; left: 50%; transform: translateX(-50%);
        color: rgba(255,255,255,.85); font-size: .85rem; text-align: center;
        background: rgba(0,0,0,.4); padding: .3rem .8rem; border-radius: 20px; white-space: nowrap; }

    input[type=file] { font: inherit; font-size: .85rem; max-width: 100%; }
    input[type=file]::file-selector-button { min-height: 40px; padding: .4rem .8rem; margin-right: .5rem; border: 1px solid var(--primario);
        border-radius: 6px; background: #fff; color: var(--primario); font-weight: 600; cursor: pointer; white-space: nowrap; }
    /* Dentro de la cuadrícula de fotos, el nombre de archivo es ruido visual (hay preview y estado). */
    .fotos input[type=file] { color: transparent; width: 100%; }
    .fotos input[type=file]::file-selector-button { color: var(--primario); }
    .firma { width: 100%; max-width: 560px; height: 200px; border: 2px dashed var(--borde); border-radius: 6px; background: #fff; touch-action: none; }
    .paginacion { margin-top: 1rem; }
    .paginacion .pagination { display: flex; flex-wrap: wrap; gap: .25rem; list-style: none; padding: 0; margin: 0; }
    .paginacion .pagination a, .paginacion .pagination span { display: inline-block; min-width: 40px; padding: .4rem .6rem; text-align: center; border: 1px solid var(--borde); border-radius: 6px; background: #fff; text-decoration: none; }
    .paginacion .pagination .active span { background: var(--primario); border-color: var(--primario); color: #fff; }
    .paginacion .pagination .disabled span { color: var(--tenue); }

    /* h2 directo dentro de .tarjeta: separador visual entre título y contenido */
    .tarjeta > h2, form.tarjeta > h2 {
        padding-bottom: .55rem;
        border-bottom: 1px solid var(--borde);
        margin-bottom: .9rem;
    }

    /* Tarjeta de totales (alineada a la derecha en escritorio) */
    .tarjeta-totales { max-width: 360px; margin-left: auto; }

    @media (max-width: 640px) {
        th.ocultar-movil, td.ocultar-movil { display: none; }
    }
    @media (max-width: 540px) {
        .contenido { padding: .75rem .6rem; }
        .tarjeta { padding: .85rem; }
        h1 { font-size: 1.3rem; }
        .tarjeta-totales { max-width: 100%; margin-left: 0; }
        /* Encabezado de página: apila título y botón en columna */
        .encabezado { flex-direction: column; align-items: stretch; }
        .encabezado .boton { text-align: center; }
    }
    /* Checklist compacto (recepción y entrega): grupos en columnas, opciones como celdas para tocar */
    .progreso { font-size: .85rem; color: var(--tenue); white-space: nowrap; }
    .grupos-check { column-width: 340px; column-gap: 1rem; }
    .grupo-check { break-inside: avoid; border: 1px solid var(--borde); border-radius: var(--radio); padding: .5rem .6rem .4rem; margin-bottom: 1rem; }
    .grupo-check.completo { border-color: #b4dcc3; background: #f6fbf8; }
    .grupo-check header { display: flex; align-items: center; gap: .5rem; margin-bottom: .2rem; }
    .grupo-check h3 { margin: 0; font-size: 1rem; }
    .grupo-check header .progreso { margin-right: auto; }
    .grupo-check.completo [data-progreso] { color: var(--exito); font-weight: 600; }
    .matriz { width: 100%; border-collapse: collapse; }
    .matriz th, .matriz td { padding: 0; border: 0; vertical-align: middle; text-transform: none; letter-spacing: 0; color: inherit; }
    .matriz tr[data-item] { border-top: 1px solid #eef0f3; }
    .matriz tr[data-item] > th { font-weight: 400; text-align: left; font-size: .92rem; line-height: 1.2; padding: .2rem .4rem .2rem 0; }
    .matriz .requerido { color: var(--peligro); font-weight: 700; }
    .matriz tr.contestado .requerido { color: var(--tenue); font-weight: 400; }
    .matriz .cabecera th { padding-bottom: .1rem; }
    .matriz .cabecera button { width: 100%; min-height: 44px; padding: .3rem .4rem; border: 1px solid var(--borde); border-radius: 6px; background: #f4f5f7;
        font: inherit; font-size: .875rem; font-weight: 600; color: var(--texto); cursor: pointer; }
    .matriz .titulo-columna { display: block; text-align: center; font-size: .875rem; font-weight: 600; color: var(--tenue); }
    .matriz .cabecera button:active { background: var(--primario); color: #fff; }
    .matriz .celda { width: 60px; text-align: center; }
    .matriz .celda label { display: flex; align-items: center; justify-content: center; height: 52px; margin: 0; cursor: pointer; }
    .matriz .celda input { position: absolute; opacity: 0; }
    .matriz .marca { width: 32px; height: 32px; border: 2px solid #b8bfc8; border-radius: 50%; background: #fff; }
    .matriz .celda input:checked + .marca { border-color: var(--primario); background: var(--primario); box-shadow: inset 0 0 0 5px #fff; }
    .matriz .celda input:checked + .marca[data-valor="regular"] { border-color: var(--alerta); background: var(--alerta); }
    .matriz .celda input:checked + .marca[data-valor="malo"] { border-color: var(--peligro); background: var(--peligro); }
    .matriz .celda input:focus-visible + .marca { outline: 2px solid var(--primario); outline-offset: 2px; }
    .matriz input.valor { min-height: 36px; padding: .25rem .5rem; }
    .matriz .celda-nota { width: 36px; text-align: right; }
    .matriz .nota { width: 34px; height: 34px; border: 0; background: none; color: #b8bfc8; font-size: 1rem; cursor: pointer; border-radius: 6px; }
    .matriz .nota.tiene { color: var(--primario); background: #e8f0fb; }
    .matriz .renglon-nota input { min-height: 34px; padding: .25rem .5rem; margin: 0 0 .3rem; font-size: .9rem; }
    /* Hoja del QR para el cliente */
    .hoja-qr { max-width: 420px; margin: 0 auto; text-align: center; }
    .hoja-qr .marca-qr { font-weight: 700; font-size: 1.1rem; margin: 0 0 .5rem; }
    .hoja-qr .imagen-qr svg { width: 260px; height: 260px; }
    .hoja-qr .instruccion-qr { font-size: 1.05rem; }
    /* La dirección no tiene espacios: sin esto se sale de la tarjeta */
    .hoja-qr .enlace-qr { overflow-wrap: anywhere; color: var(--tenue); }
    @media print {
        .barra, .no-imprimir, .contenido > .aviso { display: none !important; }
        body { background: #fff; }
        .hoja-qr { border: 0; }
    }
</style>
