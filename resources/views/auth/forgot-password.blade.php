<x-guest-layout>
    <h1>¿Olvidaste tu clave?</h1>
    <p class="g-text">Escribe tu correo y te enviaremos un enlace para crear una nueva.</p>

    @if (session('status'))
        <p class="g-status" role="status">{{ session('status') }}</p>
    @endif

    <form method="POST" action="{{ route('password.email') }}">
        @csrf
        <label>
            Correo
            <input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" @error('email') aria-invalid="true" @enderror>
            @error('email')<span class="g-error">{{ $message }}</span>@enderror
        </label>
        <button type="submit" class="g-btn">Enviar enlace</button>
    </form>

    <div class="g-foot"><a href="{{ route('login') }}">Volver a iniciar sesión</a></div>
</x-guest-layout>
