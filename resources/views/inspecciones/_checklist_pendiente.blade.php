{{-- Puntos obligatorios sin responder: un renglón por apartado del checklist, con liga para ir a él --}}
@foreach ($pendiente as $grupo => $puntos)
    <li><a href="#grupo-{{ Str::slug($grupo) }}"><strong>{{ $grupo }}</strong></a>: {{ $puntos->count() === 1 ? 'falta' : 'faltan' }} {{ $puntos->map(fn ($punto) => "«{$punto}»")->join(', ', ' y ') }}.</li>
@endforeach
