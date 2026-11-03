<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\RoleCatalog;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        if (! Auth::user() || ! Auth::user()->can('users.create')) {
            return view('errors.access-denied');
        }

        $roles = Role::query()
            ->whereIn('name', RoleCatalog::manageableRoleOptions(Auth::user()->hasRole('super-admin')))
            ->orderBy('name')
            ->get();

        return view('auth.register', [
            'roles' => $roles,
            'roleDescriptions' => RoleCatalog::roleDescriptions(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if (! Auth::user() || ! Auth::user()->can('users.create')) {
            return redirect()->route('dashboard')->with('error', 'No tienes permiso para crear usuarios.');
        }

        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:' . User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'foto' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif', 'max:2048'],
            'role' => ['required', 'exists:roles,name'],
        ]);

        if (! Auth::user()->hasRole('super-admin') && $request->role === 'super-admin') {
            return redirect()->back()
                ->withErrors(['role' => 'Solo un super-admin puede asignar ese rol.'])
                ->withInput();
        }

        $userData = [
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ];

        if ($request->hasFile('foto')) {
            $userData['foto'] = $request->file('foto')->store('profile-photos', 'public');
        }

        $user = User::create($userData);
        $user->assignRole($request->role);

        event(new Registered($user));

        return redirect()->route('usuarios.index')->with([
            'success' => 'Usuario registrado correctamente.',
            'registered_email' => $user->email,
        ]);
    }
}
