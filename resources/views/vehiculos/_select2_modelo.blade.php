{{-- Buscador (Select2) del catálogo de marcas y modelos. Sin JavaScript queda el select normal. --}}
@push('styles')
<link rel="stylesheet" href="{{ asset('vendor/select2/select2.min.css') }}">
<style>
    /* Mismo tamaño y colores que los demás campos */
    .vf-titular-row .select2-container { flex: 1; min-width: 0; }
    .select2-container--default .select2-selection--single { height: 100%; min-height: 44px; border-color: var(--borde); border-radius: 6px; }
    .select2-container--default .select2-selection--single .select2-selection__rendered { padding-left: .75rem; padding-right: 2.25rem; line-height: 42px; color: var(--texto); }
    .select2-container--default .select2-selection--single .select2-selection__placeholder { color: var(--tenue); }
    .select2-container--default .select2-selection--single .select2-selection__arrow { height: 100%; width: 32px; }
    .select2-container--default.select2-container--focus .select2-selection--single,
    .select2-container--default.select2-container--open .select2-selection--single { outline: 2px solid var(--primario); outline-offset: 1px; }
    .select2-dropdown { border-color: var(--borde); }
    .select2-container--default .select2-search--dropdown .select2-search__field { min-height: 44px; padding: .5rem .75rem; border-color: var(--borde); border-radius: 6px; }
    .select2-results__option { padding: .6rem .75rem; }
    .select2-container--default .select2-results > .select2-results__options { max-height: 300px; }
    .select2-container--default .select2-results__option--highlighted[aria-selected] { background: var(--primario); }
</style>
@endpush

@push('scripts')
<script src="{{ asset('vendor/jquery/jquery.min.js') }}"></script>
<script src="{{ asset('vendor/select2/select2.min.js') }}"></script>
<script src="{{ asset('vendor/select2/es.js') }}"></script>
<script>
    $('#modelo_vehiculo_id')
        .select2({ language: 'es', width: '100%', placeholder: '— Elige el modelo —', allowClear: true })
        // Con jQuery 3.6+ Select2 4.0 no enfoca el buscador al abrir.
        .on('select2:open', () => document.querySelector('.select2-container--open .select2-search__field').focus());
</script>
@endpush
