<?php

namespace App\Http\Controllers;

use App\Support\AccessLogger;
use App\Support\AuditLogger;
use App\Support\Totp;
use App\Support\VerificacionDosPasos;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Activar y desactivar Google Authenticator desde Mi perfil.
 */
class DosPasosController extends Controller
{
    private const SESION_SECRETO = 'dos_pasos.secreto_nuevo';

    /**
     * Muestra el QR. Ver el QR no cambia nada en la cuenta: la clave se pide al confirmar.
     * El secreto queda en la sesión hasta comprobar que la app genera bien los códigos.
     */
    public function iniciar(Request $request): RedirectResponse
    {
        if ($request->user()->tieneDosPasos()) {
            return $this->volver()->with('error', 'Google Authenticator ya está activado.');
        }

        // Si ya había un QR a medias se conserva: el celular pudo haberlo escaneado
        if (! $request->session()->has(self::SESION_SECRETO)) {
            $request->session()->put(self::SESION_SECRETO, Totp::nuevoSecreto());
        }

        return $this->volver();
    }

    public function confirmar(Request $request): RedirectResponse
    {
        $this->pedirClave($request, ['codigo' => 'required|string|max:20'], [
            'codigo.required' => 'Escribe el código de 6 dígitos de la app.',
        ]);

        $user = $request->user();
        $secreto = (string) $request->session()->get(self::SESION_SECRETO);
        $paso = $secreto !== '' ? Totp::pasoDe($secreto, preg_replace('/\s+/', '', (string) $request->input('codigo'))) : null;

        if ($paso === null) {
            return $this->volver()->withErrors(['codigo' => 'El código no es correcto. Revisa que la hora de tu celular sea automática.'], 'dosPasos');
        }

        [$codigos, $huellas] = VerificacionDosPasos::nuevosCodigosRecuperacion();

        $user->forceFill([
            'two_factor_secret' => $secreto,
            'two_factor_recovery_codes' => $huellas,
            'two_factor_confirmed_at' => now('America/Lima'),
            'two_factor_last_step' => $paso,
        ])->save();

        $request->session()->forget(self::SESION_SECRETO);
        $this->registrar('account.two_factor.enabled', 'auth.two_factor.enabled', 'Activó Google Authenticator.', $request);

        return $this->volver()
            ->with('success', 'Google Authenticator quedó activado.')
            ->with('codigos_recuperacion', $codigos);
    }

    public function cancelar(Request $request): RedirectResponse
    {
        $request->session()->forget(self::SESION_SECRETO);

        return $this->volver();
    }

    public function desactivar(Request $request): RedirectResponse
    {
        $this->pedirClave($request, ['codigo' => 'required|string|max:20']);

        $user = $request->user();

        if (VerificacionDosPasos::bloqueado($user)) {
            return $this->volver()->withErrors(['codigo' => 'Demasiados intentos. Espera ' . VerificacionDosPasos::minutosDeEspera($user) . ' min.'], 'dosPasos');
        }

        if (! VerificacionDosPasos::comprobar($user, (string) $request->input('codigo'))) {
            return $this->volver()->withErrors(['codigo' => 'El código no es correcto.'], 'dosPasos');
        }

        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
            'two_factor_last_step' => null,
        ])->save();

        $this->registrar('account.two_factor.disabled', 'auth.two_factor.disabled', 'Desactivó Google Authenticator.', $request);

        return $this->volver()->with('success', 'Google Authenticator quedó desactivado.');
    }

    public function nuevosCodigos(Request $request): RedirectResponse
    {
        $this->pedirClave($request);

        $user = $request->user();

        if (! $user->tieneDosPasos()) {
            return $this->volver();
        }

        [$codigos, $huellas] = VerificacionDosPasos::nuevosCodigosRecuperacion();
        $user->forceFill(['two_factor_recovery_codes' => $huellas])->save();

        AuditLogger::log('auth.two_factor.recovery_regenerated', $user, ['user_id' => $user->id], 'Generó nuevos códigos de recuperación.');

        return $this->volver()
            ->with('success', 'Generamos códigos nuevos. Los anteriores ya no sirven.')
            ->with('codigos_recuperacion', $codigos);
    }

    private function pedirClave(Request $request, array $reglas = [], array $mensajes = []): void
    {
        $request->validateWithBag('dosPasos', ['clave_actual' => 'required|current_password'] + $reglas, $mensajes + [
            'clave_actual.required' => 'Escribe tu clave actual.',
            'clave_actual.current_password' => 'La clave actual no es correcta.',
            'codigo.required' => 'Escribe el código de la app o uno de recuperación.',
        ]);
    }

    private function registrar(string $evento, string $accion, string $descripcion, Request $request): void
    {
        $user = $request->user();

        AccessLogger::record($evento, ['email' => $user->email, 'username' => $user->username, 'status' => 'success'], $user, $user);
        AuditLogger::log($accion, $user, ['user_id' => $user->id], $descripcion);
    }

    private function volver(): RedirectResponse
    {
        return redirect()->to(route('profile.edit') . '#dos-pasos');
    }
}
