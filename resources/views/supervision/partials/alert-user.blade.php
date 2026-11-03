@php $puedeEditar = auth()->user()?->can('users.edit'); @endphp
<{{ $puedeEditar ? 'a href=' . route('usuarios.edit', $usuario->id) : 'div' }} class="al-row">
    <span class="al-thumb al-thumb--round">{{ mb_strtoupper(mb_substr($usuario->name, 0, 1)) }}</span>
    <span class="al-row__copy">
        <strong>{{ $usuario->name }}</strong>
        {{-- Hay cuentas con el mismo nombre: el correo es lo que las distingue --}}
        <small>{{ $detalle }}</small>
    </span>
    @if (! empty($etiqueta))
        <span class="al-pill al-pill--{{ $tono }}">{{ $etiqueta }}</span>
    @endif
    @if ($puedeEditar)<i class="bi bi-chevron-right al-row__go" aria-hidden="true"></i>@endif
</{{ $puedeEditar ? 'a' : 'div' }}>
