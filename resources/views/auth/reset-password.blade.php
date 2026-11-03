<x-guest-layout>
    <h1>Crea una nueva clave</h1>
    <p class="g-text">Usa al menos 8 caracteres.</p>

    <form method="POST" action="{{ route('password.store') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <label>
            Correo
            <input type="email" name="email" value="{{ old('email', $request->email) }}" required autocomplete="username" @error('email') aria-invalid="true" @enderror>
            @error('email')<span class="g-error">{{ $message }}</span>@enderror
        </label>
        <label>
            Nueva clave
            <input type="password" name="password" required autofocus autocomplete="new-password" @error('password') aria-invalid="true" @enderror>
            @error('password')<span class="g-error">{{ $message }}</span>@enderror
        </label>
        <label>
            Confirmar clave
            <input type="password" name="password_confirmation" required autocomplete="new-password" @error('password_confirmation') aria-invalid="true" @enderror>
            @error('password_confirmation')<span class="g-error">{{ $message }}</span>@enderror
        </label>
        <button type="submit" class="g-btn">Guardar clave</button>
    </form>
</x-guest-layout>
