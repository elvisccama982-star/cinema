<?php

namespace App\Http\Controllers;

use App\Models\AdminCode;
use App\Support\AdminCodeGuard;
use App\Support\AuditLogger;
use Illuminate\Http\Request;

class AdminCodeController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        if (! $user) {
            abort(403, 'Debe iniciar sesion para acceder a esta seccion.');
        }

        if (! $user->hasAnyRole(['admin', 'super-admin']) && ! $user->can('admin_code.view')) {
            return view('errors.access-denied');
        }

        $adminCode = AdminCode::first();

        return view('admin_codes.index', compact('adminCode'));
    }

    public function store(Request $request)
    {
        $user = auth()->user();

        if (! $user || ! $user->hasAnyRole(['admin', 'super-admin'])) {
            abort(403, 'No autorizado para realizar esta accion.');
        }

        $request->validate([
            'code' => ['required', 'string', 'min:6', 'max:50', 'regex:/^\S+$/'],
        ], [
            'code.regex' => 'El código no puede contener espacios.',
            'code.min' => 'El código debe tener al menos 6 caracteres.',
        ]);

        $adminCode = AdminCode::first();

        // Un super-admin puede reponerlo si se olvidó; los demás deben conocer el actual
        if ($adminCode && ! $user->hasRole('super-admin') && ! AdminCodeGuard::validate($request->input('codigo_actual'))) {
            return back()->withErrors(['codigo_actual' => AdminCodeGuard::errorMessage()]);
        }

        if ($adminCode) {
            $adminCode->update(['code' => $request->code]);
        } else {
            $adminCode = AdminCode::create(['code' => $request->code]);
        }

        AuditLogger::log(
            'security.admin_code.updated',
            $adminCode,
            [],
            'Actualizó el código de administrador.'
        );

        return redirect()->back()->with('success', 'Código de administrador actualizado correctamente.');
    }
}
