<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\AccessLog;
use App\Models\Alquiler;
use App\Models\Caja;
use App\Models\Cobro;
use App\Models\Venta;
use App\Models\CompanySetting;
use App\Support\AuditLogger;
use App\Support\Totp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class ProfileController extends Controller
{
    /**
     * Perfil del usuario: datos, actividad del mes y seguridad.
     */
    public function edit(Request $request): View
    {
        $user = $request->user()->loadMissing(['roles', 'sucursal']);
        $inicioMes = now('America/Lima')->startOfMonth();

        $actividad = [
            'servicios' => Alquiler::where('user_id', $user->id)->where('created_at', '>=', $inicioMes)->count(),
            'ventas' => Venta::where('user_id', $user->id)->where('created_at', '>=', $inicioMes)->count(),
            'cobrado' => (float) Cobro::where('user_id', $user->id)->where('created_at', '>=', $inicioMes)->sum('monto'),
            'cajas' => Caja::where('user_id', $user->id)->where('created_at', '>=', $inicioMes)->count(),
        ];

        $accesos = AccessLog::where('user_id', $user->id)
            ->latest('happened_at')
            ->limit(5)
            ->get(['event', 'status', 'ip_address', 'user_agent', 'happened_at']);

        // Solo mientras se está activando: el secreto vive en la sesión hasta confirmarlo
        $secreto = $user->tieneDosPasos() ? null : $request->session()->get('dos_pasos.secreto_nuevo');
        $dosPasosQr = $secreto
            ? (string) QrCode::format('svg')->size(190)->margin(1)->generate(Totp::uri($secreto, $user->username ?: $user->email, CompanySetting::current()->display_name))
            : null;
        $dosPasosClave = $secreto ? trim(chunk_split($secreto, 4, ' ')) : null;
        $dosPasosRestantes = count($user->two_factor_recovery_codes ?? []);

        return view('profile.edit', compact('user', 'actividad', 'accesos', 'dosPasosQr', 'dosPasosClave', 'dosPasosRestantes'));
    }

    /**
     * Actualiza nombre, correo y foto.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->safe()->only(['name', 'email']);
        $fotoAnterior = $user->foto;

        if ($request->hasFile('foto')) {
            $data['foto'] = $request->file('foto')->store('profile-photos', 'public');
        } elseif ($request->boolean('quitar_foto')) {
            $data['foto'] = null;
        }

        $user->fill($data);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        // La foto anterior se borra solo cuando la nueva ya quedó guardada.
        if ($fotoAnterior && $user->wasChanged('foto') && Storage::disk('public')->exists($fotoAnterior)) {
            Storage::disk('public')->delete($fotoAnterior);
        }

        return Redirect::route('profile.edit')->with('success', 'Tus datos se actualizaron.');
    }

    /**
     * Cambio de clave pidiendo la actual.
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validateWithBag('updatePassword', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', Password::defaults(), 'confirmed', 'different:current_password'],
        ], [
            'current_password.required' => 'Ingresa tu clave actual.',
            'current_password.current_password' => 'La clave actual no es correcta.',
            'password.required' => 'Ingresa la nueva clave.',
            'password.confirmed' => 'La confirmación no coincide.',
            'password.different' => 'La nueva clave debe ser distinta a la actual.',
            'password.min' => 'La nueva clave debe tener al menos :min caracteres.',
        ]);

        $user = $request->user();
        $user->forceFill([
            'password' => Hash::make($validated['password']),
            'force_password_change' => false,
            'password_changed_at' => now('America/Lima'),
            'temporary_password_assigned_at' => null,
        ])->save();

        AuditLogger::log('auth.password.changed', $user, ['user_id' => $user->id], 'Cambió su clave desde el perfil.');

        return Redirect::route('profile.edit')->with('success', 'Tu clave se cambió correctamente.');
    }

    /**
     * Un usuario no puede eliminarse a sí mismo: se perdería quién registró
     * servicios, ventas y cajas. La baja la hace un administrador desde Usuarios.
     */
    public function destroy(Request $request): RedirectResponse
    {
        return Redirect::route('profile.edit')
            ->with('error', 'No puedes eliminar tu propia cuenta. Pide a un administrador que la desactive.');
    }
}
