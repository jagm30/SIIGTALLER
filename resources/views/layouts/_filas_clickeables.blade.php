{{-- Tablas: un <tr data-href="…"> abre su registro al hacer clic en cualquier parte.
     La liga de la fila se conserva para el teclado y el menú contextual. --}}
<script>
(function () {
    function abrir(e, enPestana) {
        const fila = e.target.closest('tr[data-href]');
        if (!fila || e.target.closest('a, button, input, select, label')) return;
        if (enPestana) window.open(fila.dataset.href, '_blank', 'noopener');
        else location.href = fila.dataset.href;
    }

    document.addEventListener('click', function (e) {
        // Si está seleccionando texto (por ejemplo, para copiar las placas) no navega.
        if (String(getSelection())) return;
        abrir(e, e.ctrlKey || e.metaKey);
    });
    document.addEventListener('auxclick', (e) => { if (e.button === 1) abrir(e, true); });
})();
</script>
