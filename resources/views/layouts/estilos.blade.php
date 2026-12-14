{{-- ══════════════════════════════════════════════════════════════
     SIIGTALLER — Sistema de diseño v2
     Optimizado para tableta. Sin librerías externas.
     Clases existentes conservadas; sin cambios de comportamiento.
     ══════════════════════════════════════════════════════════════ --}}
<style>
    /* ── El atributo hidden siempre gana ─────────────────────────── */
    [hidden] { display: none !important; }

    /* ════════════════════════════════════════════════════════════════
       VARIABLES
       ════════════════════════════════════════════════════════════════ */
    :root {
        /* Superficies */
        --fondo:   #edf1f7;
        --tarjeta: #ffffff;
        --texto:   #0d1a2b;
        --tenue:   #5a6a7c;
        --borde:   #dde3ec;

        /* Marca */
        --primario:        #1a56db;
        --primario-oscuro: #1740a8;
        --primario-suave:  #eef3fd;

        /* Semánticos */
        --exito:  #15803d;
        --peligro:#b91c1c;
        --alerta: #b45309;

        /* Navegación */
        --nav-bg:   #0d1a2e;
        --nav-link: #8ba3bf;

        /* Geometría */
        --radio: 10px;

        /* Sombras */
        --s1: 0 1px 3px rgba(0,0,0,.07), 0 1px 2px rgba(0,0,0,.04);
        --s2: 0 4px 14px rgba(0,0,0,.09), 0 2px 4px rgba(0,0,0,.04);
        --sombra: var(--s1);   /* alias para views antiguas */

        /* Duración base de transiciones */
        --td: .14s;
    }

    /* ════════════════════════════════════════════════════════════════
       RESET & TIPOGRAFÍA
       ════════════════════════════════════════════════════════════════ */
    *, *::before, *::after { box-sizing: border-box; }
    body {
        margin: 0;
        font: 15px/1.6
            -apple-system, BlinkMacSystemFont, "Segoe UI", system-ui,
            "Helvetica Neue", Arial, sans-serif;
        background: var(--fondo);
        color: var(--texto);
        -webkit-font-smoothing: antialiased;
        -moz-osx-font-smoothing: grayscale;
    }
    a { color: var(--primario); text-underline-offset: 2px; text-decoration-thickness: 1px; }
    h1 { font-size: 1.5rem;  font-weight: 700; margin: 0 0 .2rem;  letter-spacing: -.015em; line-height: 1.25; }
    h2 { font-size: 1.1rem;  font-weight: 600; margin: 0 0 .75rem; }
    h3 { font-size: .95rem;  font-weight: 600; margin: 1rem 0 .4rem; }
    p  { margin: 0 0 .75rem; }

    /* ════════════════════════════════════════════════════════════════
       BARRA DE NAVEGACIÓN
       ════════════════════════════════════════════════════════════════ */
    .barra {
        display: flex;
        align-items: center;
        gap: .2rem;
        padding: 0 1.25rem;
        background: var(--nav-bg);
        min-height: 60px;
        position: sticky;
        top: 0;
        z-index: 200;
        box-shadow: 0 1px 0 rgba(255,255,255,.04), 0 4px 20px rgba(0,0,0,.22);
    }

    /* Separador vertical logo ↔ nav */
    .barra-div {
        width: 1px;
        height: 22px;
        background: rgba(255,255,255,.1);
        flex-shrink: 0;
        margin: 0 .4rem;
        border-radius: 1px;
    }

    /* Links genéricos de la barra */
    .barra a {
        color: var(--nav-link);
        text-decoration: none;
        padding: .4rem .75rem;
        border-radius: 8px;
        font-size: .875rem;
        font-weight: 500;
        transition: color var(--td), background var(--td);
        white-space: nowrap;
    }
    .barra a:hover {
        background: rgba(255,255,255,.07);
        color: #fff;
    }
    /* Ítem activo: fondo azul + indicador ámbar inferior */
    .barra a.activo {
        background: rgba(26,86,219,.22);
        color: #fff;
        font-weight: 600;
        box-shadow: inset 0 -2.5px 0 #f8b222;
    }

    /* Logo / nombre del taller */
    .barra .marca {
        display: inline-flex;
        align-items: center;
        gap: .5rem;
        color: #fff;
        font-weight: 700;
        font-size: .95rem;
        padding: .35rem .55rem;
        border-radius: 8px;
        flex-shrink: 0;
        margin-right: .15rem;
        transition: background var(--td);
        /* El logo no lleva indicador activo */
        box-shadow: none !important;
    }
    .barra .marca:hover { background: rgba(255,255,255,.07); }

    .marca-logo {
        height: 34px;
        width: auto;
        max-width: 130px;
        object-fit: contain;
        background: rgba(255,255,255,.9);
        border-radius: 5px;
        padding: 2px 5px;
    }

    /* Login */
    .login-marca { display: flex; align-items: center; gap: .6rem; }
    .login-logo  { height: 48px; width: auto; max-width: 160px; object-fit: contain; }

    /* Nav centrada */
    .barra nav { display: flex; flex-wrap: wrap; gap: .15rem; flex: 1; }

    /* Sección de usuario (derecha) */
    .barra .salir { display: flex; align-items: center; gap: .75rem; flex-shrink: 0; margin-left: .5rem; }

    /* Avatar circular con inicial */
    .barra-avatar {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 32px;
        height: 32px;
        border-radius: 50%;
        background: rgba(26,86,219,.5);
        border: 1.5px solid rgba(255,255,255,.18);
        color: #fff;
        font-size: .75rem;
        font-weight: 700;
        flex-shrink: 0;
        letter-spacing: .02em;
        user-select: none;
    }
    .barra-usuario {
        display: flex;
        align-items: center;
        gap: .5rem;
    }
    .barra-usuario-info {
        display: flex;
        flex-direction: column;
        line-height: 1.15;
    }
    .barra-usuario-nombre {
        color: #cdd9e9;
        font-size: .78rem;
        font-weight: 600;
    }
    .barra-usuario-rol {
        color: var(--nav-link);
        font-size: .68rem;
        text-transform: uppercase;
        letter-spacing: .05em;
    }
    /* Alias de compatibilidad: .tenue dentro de la barra */
    .barra .tenue { color: var(--nav-link); font-size: .78rem; white-space: nowrap; }

    /* ════════════════════════════════════════════════════════════════
       LAYOUT PRINCIPAL
       ════════════════════════════════════════════════════════════════ */
    .contenido {
        max-width: 1200px;
        margin: 0 auto;
        padding: 1.25rem;
        animation: s-entrada .22s ease both;
    }

    @keyframes s-entrada {
        from { opacity: 0; transform: translateY(7px); }
        to   { opacity: 1; transform: none; }
    }

    .encabezado {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: flex-start;
        gap: .75rem;
        margin-bottom: 1.1rem;
    }

    /* ════════════════════════════════════════════════════════════════
       TARJETAS
       ════════════════════════════════════════════════════════════════ */
    .tarjeta {
        background: var(--tarjeta);
        border: 1px solid var(--borde);
        border-radius: var(--radio);
        padding: 1.1rem 1.2rem;
        margin-bottom: 1rem;
        box-shadow: var(--s1);
    }

    /* Separador bajo el h2 de cabecera de tarjeta */
    .tarjeta > h2, form.tarjeta > h2 {
        padding-bottom: .6rem;
        border-bottom: 1px solid var(--borde);
        margin-bottom: 1rem;
    }

    .tarjeta-totales { max-width: 360px; margin-left: auto; }

    /* ── Rejillas ──────────────────────────────────────────────────── */
    .rejilla   { display: grid; gap: 1rem; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); }
    .rejilla-2 { display: grid; gap: 1rem; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); }

    /* ── Utilidades de texto ───────────────────────────────────────── */
    .tenue   { color: var(--tenue); }
    .chico   { font-size: .875rem; }
    .derecha { text-align: right; }
    .fila    { display: flex; flex-wrap: wrap; gap: .5rem; align-items: center; }

    /* ════════════════════════════════════════════════════════════════
       AVISOS / ALERTAS
       ════════════════════════════════════════════════════════════════ */
    .aviso {
        display: flex;
        align-items: flex-start;
        gap: .75rem;
        padding: .9rem 1.1rem;
        border-radius: var(--radio);
        margin-bottom: 1rem;
        border: 1px solid;
        font-size: .9rem;
        line-height: 1.5;
    }
    .aviso ul { margin: .2rem 0 0; padding-left: 1.25rem; }

    .aviso.exito  { background: #f0fdf6; border-color: #bbf7d0; color: #145032; }
    .aviso.error  { background: #fef2f2; border-color: #fecaca; color: #7f1d1d; }
    .aviso.alerta { background: #fffbeb; border-color: #fde68a; color: #78350f; }

    /* Icono semántico */
    .aviso.exito::before {
        content: '✓';
        font-weight: 800;
        color: #22c55e;
        flex-shrink: 0;
        line-height: 1.5;
    }
    .aviso.error::before {
        content: '!';
        font-weight: 800;
        color: #ef4444;
        flex-shrink: 0;
        line-height: 1.5;
    }
    .aviso.alerta::before {
        content: '⚠';
        flex-shrink: 0;
        line-height: 1.5;
    }

    /* ════════════════════════════════════════════════════════════════
       FORMULARIOS
       ════════════════════════════════════════════════════════════════ */
    label { display: block; font-weight: 600; font-size: .875rem; margin-bottom: .3rem; }
    .campo { margin-bottom: 1rem; }

    input[type=text], input[type=email], input[type=password],
    input[type=number], input[type=date], input[type=datetime-local],
    input[type=time], input[type=search], input[type=tel],
    select, textarea {
        width: 100%;
        padding: .6rem .8rem;
        font: inherit;
        font-size: .9375rem;
        border: 1.5px solid var(--borde);
        border-radius: 8px;
        background: #fff;
        color: var(--texto);
        min-height: 44px;
        transition: border-color var(--td), box-shadow var(--td);
    }
    textarea { min-height: 88px; resize: vertical; }

    input:focus, select:focus, textarea:focus {
        outline: none;
        border-color: var(--primario);
        box-shadow: 0 0 0 3px rgba(26,86,219,.13);
    }
    input:disabled, select:disabled, textarea:disabled {
        background: #f3f5f8;
        color: var(--tenue);
        cursor: not-allowed;
        border-color: #e5e9ef;
    }

    .casilla { display: flex; align-items: center; gap: .5rem; font-weight: 400; }
    .casilla input { flex-shrink: 0; width: 20px; height: 20px; }

    .ayuda       { font-size: .82rem; color: var(--tenue); margin-top: .2rem; }
    .error-campo { font-size: .82rem; color: var(--peligro); margin-top: .25rem; font-weight: 500; }

    /* ════════════════════════════════════════════════════════════════
       BOTONES
       ════════════════════════════════════════════════════════════════ */
    .boton {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: .4rem;
        min-height: 44px;
        padding: .5rem 1.1rem;
        border: 1.5px solid var(--primario);
        border-radius: 8px;
        background: var(--primario);
        color: #fff;
        font: inherit;
        font-size: .875rem;
        font-weight: 600;
        letter-spacing: .01em;
        text-decoration: none;
        cursor: pointer;
        white-space: nowrap;
        transition: background var(--td), border-color var(--td),
                    box-shadow var(--td), transform var(--td);
    }
    .boton:hover {
        background: var(--primario-oscuro);
        border-color: var(--primario-oscuro);
        box-shadow: 0 4px 14px rgba(26,86,219,.32);
        transform: translateY(-1px);
    }
    .boton:active  { transform: scale(.97); box-shadow: none; }
    .boton:focus-visible { outline: 3px solid rgba(26,86,219,.4); outline-offset: 2px; }

    .boton.secundario { background: #fff; color: var(--primario); }
    .boton.secundario:hover {
        background: var(--primario-suave);
        box-shadow: 0 4px 14px rgba(26,86,219,.14);
    }

    .boton.peligro { background: var(--peligro); border-color: var(--peligro); }
    .boton.peligro:hover { background: #991b1b; border-color: #991b1b; box-shadow: 0 4px 14px rgba(185,28,28,.32); }

    .boton.exito { background: var(--exito); border-color: var(--exito); }
    .boton.exito:hover { background: #15692e; border-color: #15692e; box-shadow: 0 4px 14px rgba(21,128,61,.32); }

    .boton.chico { min-height: 36px; padding: .3rem .75rem; font-size: .8125rem; border-radius: 7px; }

    .boton-link {
        background: none;
        border: 0;
        color: var(--peligro);
        cursor: pointer;
        font: inherit;
        padding: 0;
        text-decoration: underline;
        text-underline-offset: 2px;
        text-decoration-thickness: 1px;
    }

    /* ════════════════════════════════════════════════════════════════
       TABLAS
       ════════════════════════════════════════════════════════════════ */
    table { width: 100%; border-collapse: collapse; }

    th, td {
        text-align: left;
        padding: .6rem .65rem;
        border-bottom: 1px solid var(--borde);
        vertical-align: middle;
    }
    th {
        font-size: .74rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .055em;
        color: var(--tenue);
        background: #f4f7fb;
        border-bottom: 2px solid var(--borde);
        white-space: nowrap;
    }
    tbody tr { transition: background var(--td); }
    tbody tr:hover td { background: #f1f6ff; }
    tbody tr:last-child td { border-bottom: none; }
    tr[data-href] { cursor: pointer; }

    /* El checklist usa su propia lógica visual */
    .matriz tr:hover td, .matriz tr:hover th { background: transparent; }

    .tabla-scroll { overflow-x: auto; border-radius: var(--radio); }

    /* ════════════════════════════════════════════════════════════════
       ETIQUETAS DE ESTADO
       ════════════════════════════════════════════════════════════════ */
    .etiqueta {
        display: inline-flex;
        align-items: center;
        gap: .3rem;
        padding: .18rem .65rem;
        border-radius: 999px;
        font-size: .78rem;
        font-weight: 600;
        white-space: nowrap;
        letter-spacing: .01em;
        background: #eef1f5;
        color: #3d4f61;
    }
    /* Punto indicador de color */
    .etiqueta::before {
        content: '';
        display: inline-block;
        width: 6px;
        height: 6px;
        border-radius: 50%;
        background: currentColor;
        opacity: .65;
        flex-shrink: 0;
    }

    .etiqueta.recibido         { background: #eef1f5; color: #3d4f61; }
    .etiqueta.diagnostico,
    .etiqueta.por_autorizar    { background: #fef9e7; color: #7a4e00; }
    .etiqueta.diagnostico::before,
    .etiqueta.por_autorizar::before { background: #d97706; opacity: 1; }
    .etiqueta.en_reparacion    { background: #eff6ff; color: #1740a8; }
    .etiqueta.en_reparacion::before { background: var(--primario); opacity: 1; }
    .etiqueta.espera_refacciones { background: #fff4ed; color: #842e0e; }
    .etiqueta.espera_refacciones::before { background: #ea580c; opacity: 1; }
    .etiqueta.terminado        { background: #f0fdf4; color: #14532d; }
    .etiqueta.terminado::before { background: var(--exito); opacity: 1; }
    .etiqueta.entregado        { background: var(--exito); color: #fff; }
    .etiqueta.entregado::before { background: #bbf7d0; opacity: 1; }
    .etiqueta.cancelado        { background: #fef2f2; color: #7f1d1d; }
    .etiqueta.cancelado::before { background: var(--peligro); opacity: 1; }

    /* ════════════════════════════════════════════════════════════════
       KPI CONTADOR
       ════════════════════════════════════════════════════════════════ */
    .contador { text-align: center; }
    .contador strong {
        display: block;
        font-size: 1.9rem;
        font-weight: 800;
        letter-spacing: -.03em;
        line-height: 1;
    }

    /* ════════════════════════════════════════════════════════════════
       OPCIONES COMO BOTONES (checklist, fotos, daños)
       ════════════════════════════════════════════════════════════════ */
    .opciones { display: flex; flex-wrap: wrap; gap: .4rem; }
    .opciones label { margin: 0; font-weight: 500; }
    .opciones input { position: absolute; opacity: 0; }
    .opciones span {
        display: inline-block;
        padding: .5rem .9rem;
        border: 1.5px solid var(--borde);
        border-radius: 8px;
        background: #fff;
        cursor: pointer;
        min-width: 52px;
        text-align: center;
        font-size: .875rem;
        transition: border-color var(--td), background var(--td), color var(--td);
    }
    .opciones span:hover { border-color: #93b4f5; background: var(--primario-suave); }
    .opciones input:checked + span {
        background: var(--primario);
        border-color: var(--primario);
        color: #fff;
        box-shadow: 0 2px 7px rgba(26,86,219,.28);
    }
    .opciones input:focus-visible + span { outline: 2px solid var(--primario); outline-offset: 2px; }

    /* ════════════════════════════════════════════════════════════════
       REPORTE DE RECEPCIÓN (pantalla de entrega)
       ════════════════════════════════════════════════════════════════ */
    .reporte-checklist {
        display: grid;
        gap: .5rem 1rem;
        grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
        align-items: start;
    }
    .reporte-checklist table { width: 100%; border-collapse: collapse; font-size: .875rem; }
    .reporte-checklist th {
        text-align: left;
        background: #f2f5f9;
        padding: .3rem .5rem;
        border-bottom: 1px solid var(--borde);
    }
    .reporte-checklist td { padding: .22rem .4rem; border-bottom: 1px solid var(--borde); }
    .reporte-checklist .valor { text-align: right; font-weight: 600; white-space: nowrap; }
    .reporte-checklist .malo  { color: var(--peligro); }

    /* ════════════════════════════════════════════════════════════════
       GALERÍA DE FOTOS
       ════════════════════════════════════════════════════════════════ */
    .fotos {
        display: grid;
        gap: .6rem;
        grid-template-columns: repeat(auto-fill, minmax(165px, 1fr));
    }
    .fotos figure {
        margin: 0;
        background: #f6f8fc;
        border: 1.5px solid var(--borde);
        border-radius: 8px;
        padding: .4rem;
        transition: border-color var(--td), background var(--td), box-shadow var(--td);
    }
    .fotos figure:hover { box-shadow: var(--s1); }
    .fotos figure.con-preview  { border-color: #86efac; background: #f0fdf4; }
    .fotos figure.con-preview figcaption strong::after { content: ' ✓'; color: var(--exito); }
    .fotos figure.subiendo     { opacity: .65; }
    .fotos figure.error-foto   { border-color: #fca5a5; background: #fef2f2; }
    .fotos .estado-foto { display: block; font-weight: 600; }
    .fotos figure.con-preview .estado-foto { color: var(--exito); }
    .fotos figure.error-foto  .estado-foto { color: var(--peligro); }
    .fotos img { width: 100%; height: 110px; object-fit: cover; border-radius: 5px; display: block; }
    .fotos figcaption { font-size: .78rem; margin-top: .25rem; }
    .fotos a.foto-lightbox { cursor: zoom-in; display: block; }

    /* ════════════════════════════════════════════════════════════════
       LIGHTBOX
       ════════════════════════════════════════════════════════════════ */
    #lightbox {
        position: fixed; inset: 0; z-index: 1000;
        background: rgba(10,15,25,.92);
        display: flex; align-items: center; justify-content: center;
        backdrop-filter: blur(2px);
    }
    #lightbox[hidden] { display: none; }
    #lb-img {
        max-width: calc(100vw - 120px);
        max-height: calc(100vh - 100px);
        object-fit: contain;
        border-radius: 8px;
        display: block;
        user-select: none;
        box-shadow: 0 20px 60px rgba(0,0,0,.5);
    }
    #lb-cerrar {
        position: absolute; top: 1rem; right: 1rem;
        background: rgba(255,255,255,.12);
        border: 1px solid rgba(255,255,255,.18);
        color: #fff; font-size: 1.3rem; line-height: 1;
        width: 2.4rem; height: 2.4rem;
        border-radius: 50%; cursor: pointer;
        display: flex; align-items: center; justify-content: center;
        transition: background .15s;
    }
    #lb-cerrar:hover { background: rgba(255,255,255,.24); }
    .lb-nav {
        position: absolute; top: 50%; transform: translateY(-50%);
        background: rgba(255,255,255,.1);
        border: 1px solid rgba(255,255,255,.15);
        color: #fff; font-size: 1.8rem; line-height: 1;
        width: 3rem; height: 3rem;
        border-radius: 50%; cursor: pointer;
        display: flex; align-items: center; justify-content: center;
        transition: background .15s;
    }
    .lb-nav:hover { background: rgba(255,255,255,.22); }
    #lb-prev { left: 1rem; }
    #lb-next { right: 1rem; }
    #lb-pie {
        position: absolute; bottom: 1.2rem; left: 50%; transform: translateX(-50%);
        color: rgba(255,255,255,.8); font-size: .82rem; text-align: center;
        background: rgba(0,0,0,.45); padding: .3rem .9rem; border-radius: 20px;
        white-space: nowrap; backdrop-filter: blur(4px);
    }

    /* ════════════════════════════════════════════════════════════════
       ARCHIVOS ADJUNTOS & FIRMA
       ════════════════════════════════════════════════════════════════ */
    input[type=file] { font: inherit; font-size: .85rem; max-width: 100%; }
    input[type=file]::file-selector-button {
        min-height: 40px;
        padding: .4rem .8rem;
        margin-right: .5rem;
        border: 1.5px solid var(--primario);
        border-radius: 7px;
        background: #fff;
        color: var(--primario);
        font-weight: 600;
        cursor: pointer;
        white-space: nowrap;
        transition: background var(--td);
    }
    input[type=file]::file-selector-button:hover { background: var(--primario-suave); }
    .fotos input[type=file] { color: transparent; width: 100%; }
    .fotos input[type=file]::file-selector-button { color: var(--primario); }

    .firma {
        width: 100%; max-width: 560px; height: 200px;
        border: 2px dashed var(--borde);
        border-radius: 8px; background: #fff; touch-action: none;
    }

    /* ════════════════════════════════════════════════════════════════
       PAGINACIÓN
       ════════════════════════════════════════════════════════════════ */
    .paginacion { margin-top: 1rem; }
    .paginacion .pagination {
        display: flex; flex-wrap: wrap; gap: .3rem;
        list-style: none; padding: 0; margin: 0;
    }
    .paginacion .pagination a,
    .paginacion .pagination span {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 38px; height: 38px;
        padding: 0 .5rem;
        border: 1.5px solid var(--borde);
        border-radius: 8px;
        background: #fff;
        text-decoration: none;
        font-size: .875rem;
        font-weight: 500;
        transition: background var(--td), border-color var(--td);
    }
    .paginacion .pagination a:hover { background: var(--primario-suave); border-color: #93b4f5; }
    .paginacion .pagination .active span { background: var(--primario); border-color: var(--primario); color: #fff; }
    .paginacion .pagination .disabled span { color: var(--tenue); background: #f4f6f9; }

    /* ════════════════════════════════════════════════════════════════
       CHECKLIST COMPACTO (recepción y entrega)
       ════════════════════════════════════════════════════════════════ */
    .progreso { font-size: .82rem; color: var(--tenue); white-space: nowrap; }
    /* 400px: cabe el nombre del punto junto a 4 opciones (Bueno/Regular/Malo/N/A) sin cortar palabras */
    .grupos-check { column-width: 400px; column-gap: 1rem; }
    .grupo-check {
        break-inside: avoid;
        border: 1.5px solid var(--borde);
        border-radius: var(--radio);
        padding: .6rem .7rem .4rem;
        margin-bottom: 1rem;
        background: #fff;
        transition: border-color var(--td), background var(--td);
    }
    .grupo-check.completo { border-color: #86efac; background: #f8fefb; }
    .grupo-check header { display: flex; align-items: center; gap: .5rem; margin-bottom: .2rem; }
    .grupo-check h3 { margin: 0; font-size: .95rem; }
    .grupo-check header .progreso { margin-right: auto; }
    .grupo-check.completo [data-progreso] { color: var(--exito); font-weight: 600; }

    /* ── Matriz de respuestas ──────────────────────────────────────── */
    .matriz { width: 100%; border-collapse: collapse; }
    .matriz th, .matriz td {
        padding: 0; border: 0;
        vertical-align: middle;
        text-transform: none; letter-spacing: 0; color: inherit;
        /* Los th generales no parten renglón y llevan fondo: aquí el nombre del punto
           debe partirse para que la tabla no se salga de la tarjeta del grupo. */
        white-space: normal; overflow-wrap: anywhere; background: none;
    }
    .matriz tr[data-item]      { border-top: 1px solid #eef0f3; }
    .matriz tr[data-item] > th {
        font-weight: 400; text-align: left;
        font-size: .92rem; line-height: 1.2;
        padding: .2rem .4rem .2rem 0;
    }
    .matriz .requerido { color: var(--peligro); font-weight: 700; }
    .matriz tr.contestado .requerido { color: var(--tenue); font-weight: 400; }

    .matriz .cabecera th { padding-bottom: .1rem; }
    .matriz .cabecera button {
        width: 100%; min-height: 44px; padding: .3rem .15rem;
        border: 1.5px solid var(--borde);
        border-radius: 7px;
        background: #f4f7fb;
        font: inherit; font-size: .8rem; font-weight: 600; color: var(--texto);
        cursor: pointer;
        transition: background var(--td), border-color var(--td);
    }
    .matriz .titulo-columna {
        display: block; text-align: center;
        font-size: .875rem; font-weight: 600; color: var(--tenue);
    }
    .matriz .cabecera button:active {
        background: var(--primario); color: #fff; border-color: var(--primario);
    }

    .matriz .celda { width: 60px; text-align: center; }
    .matriz .celda label {
        display: flex; align-items: center; justify-content: center;
        height: 52px; margin: 0; cursor: pointer;
    }
    .matriz .celda input { position: absolute; opacity: 0; }
    .matriz .marca {
        width: 32px; height: 32px;
        border: 2px solid #c5cdd8;
        border-radius: 50%;
        background: #fff;
        transition: border-color var(--td), background var(--td), box-shadow var(--td);
    }
    .matriz .celda input:checked + .marca {
        border-color: var(--primario);
        background: var(--primario);
        box-shadow: inset 0 0 0 5px #fff;
    }
    .matriz .celda input:checked + .marca[data-valor="regular"] {
        border-color: var(--alerta); background: var(--alerta);
    }
    .matriz .celda input:checked + .marca[data-valor="malo"] {
        border-color: var(--peligro); background: var(--peligro);
    }
    .matriz .celda input:focus-visible + .marca { outline: 2px solid var(--primario); outline-offset: 2px; }
    .matriz input.valor { min-height: 36px; padding: .25rem .5rem; }
    .matriz .celda-nota { width: 36px; text-align: right; }
    .matriz .nota {
        width: 34px; height: 34px; border: 0;
        background: none; color: #c5cdd8;
        font-size: 1rem; cursor: pointer;
        border-radius: 7px;
        transition: color var(--td), background var(--td);
    }
    .matriz .nota.tiene { color: var(--primario); background: var(--primario-suave); }
    .matriz .renglon-nota input { min-height: 34px; padding: .25rem .5rem; margin: 0 0 .3rem; font-size: .9rem; }

    /* ════════════════════════════════════════════════════════════════
       QR DEL CLIENTE
       ════════════════════════════════════════════════════════════════ */
    .hoja-qr { max-width: 420px; margin: 0 auto; text-align: center; }
    .hoja-qr .marca-qr { font-weight: 700; font-size: 1.1rem; margin: 0 0 .5rem; }
    .hoja-qr .imagen-qr svg { width: 260px; height: 260px; }
    .hoja-qr .instruccion-qr { font-size: 1.05rem; }
    .hoja-qr .enlace-qr { overflow-wrap: anywhere; color: var(--tenue); }

    /* ════════════════════════════════════════════════════════════════
       RESPONSIVE
       ════════════════════════════════════════════════════════════════ */
    @media (max-width: 1024px) {
        .contenido { padding: 1rem; }
    }
    @media (max-width: 640px) {
        th.ocultar-movil, td.ocultar-movil { display: none; }
        .barra { gap: .15rem; padding: 0 .75rem; }
    }
    @media (max-width: 540px) {
        .contenido { padding: .75rem .6rem; }
        .tarjeta { padding: .9rem; }
        h1 { font-size: 1.3rem; }
        .tarjeta-totales { max-width: 100%; margin-left: 0; }
        .encabezado { flex-direction: column; align-items: stretch; }
        .encabezado .boton { text-align: center; }
        /* Ocultar info textual del usuario en móvil pequeño */
        .barra-usuario-info { display: none; }
        .barra .tenue { display: none; }
    }

    /* ════════════════════════════════════════════════════════════════
       IMPRESIÓN
       ════════════════════════════════════════════════════════════════ */
    @media print {
        .barra, .no-imprimir, .contenido > .aviso { display: none !important; }
        body { background: #fff; }
        .hoja-qr { border: 0; }
    }
</style>
