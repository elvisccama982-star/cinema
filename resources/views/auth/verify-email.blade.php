<x-guest-layout>
    <h1>Verifica tu correo</h1>
    <p class="g-text">Toca el enlace que te enviamos por correo. Si no te llegó, podemos enviarte otro.</p>

    @if (session('status') == 'verification-link-sent')
        <p class="g-status" role="status">Te enviamos un nuevo enlace de verificación.</p>
    @endif

    <form method="POST" action="{{ route('verification.send') }}">
        @csrf
        <button type="submit" class="g-btn">Reenviar correo</button>
    </form>

    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="g-btn g-btn--plain">Cerrar sesión</button>
    </form>
</x-guest-layout>
