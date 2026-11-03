<x-guest-layout>
    <h1>Confirma tu clave</h1>
    <p class="g-text">Esta es una sección protegida. Ingresa tu clave para continuar.</p>

    <form method="POST" action="{{ route('password.confirm') }}">
        @csrf
        <label>
            Clave
            <input type="password" name="password" required autofocus autocomplete="current-password" @error('password') aria-invalid="true" @enderror>
            @error('password')<span class="g-error">{{ $message }}</span>@enderror
        </label>
        <button type="submit" class="g-btn">Confirmar</button>
    </form>
</x-guest-layout>
