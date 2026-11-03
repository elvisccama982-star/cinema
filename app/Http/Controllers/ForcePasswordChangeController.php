<?php

namespace App\Http\Controllers;

use App\Support\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ForcePasswordChangeController extends Controller
{
    public function edit(Request $request): View
    {
        return view('auth.force-password', [
            'user' => $request->user(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'password' => ['required', Password::defaults(), 'confirmed'],
        ]);

        $user = $request->user();

        $user->forceFill([
            'password' => Hash::make($validated['password']),
            'force_password_change' => false,
            'password_changed_at' => now('America/Lima'),
            'temporary_password_assigned_at' => null,
            'failed_login_attempts' => 0,
            'locked_at' => null,
        ])->save();

        AuditLogger::log(
            'auth.password.changed',
            $user,
            [
                'user_id' => $user->id,
            ],
            'Cambio su clave obligatoria de primer ingreso.'
        );

        return redirect()->route('dashboard')
            ->with('success', 'Clave actualizada correctamente. Ya puedes continuar.');
    }
}
