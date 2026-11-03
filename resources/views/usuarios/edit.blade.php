@extends('layouts.admin')

@section('title', 'Editar usuario')

@section('content_header')
<div class="d-flex justify-content-between align-items-center flex-wrap">
    <div>
        <h1 class="mb-1" style="font-size:1.3rem;font-weight:600">Editar usuario</h1>
        <p class="text-muted mb-0" style="font-size:13px">Actualiza nombre, sucursal, roles y estado de la cuenta.</p>
    </div>
    <a href="{{ route('usuarios.index') }}" class="mt-2 mt-md-0"
       style="height:32px;padding:0 14px;border-radius:7px;font-size:13px;font-weight:500;border:0.5px solid var(--hp-border);background:var(--hp-surface);color:var(--hp-muted);display:inline-flex;align-items:center;gap:6px;text-decoration:none">
        <i class="fas fa-arrow-left"></i> Volver
    </a>
</div>
@stop

@section('content')
<style>
.u-layout { display: grid; grid-template-columns: 1fr 260px; gap: .75rem; }
@media (max-width: 768px) { .u-layout { grid-template-columns: 1fr; } }

.u-card { background: var(--hp-surface); border: 0.5px solid var(--hp-border); border-radius: 10px; padding: 1rem; margin-bottom: .75rem; }
.u-card-title { font-size: 10px; font-weight: 600; color: var(--hp-muted); text-transform: uppercase; letter-spacing: 0.07em; margin-bottom: .75rem; display: flex; align-items: center; gap: 5px; }

.u-field { display: flex; flex-direction: column; gap: 3px; margin-bottom: 8px; }
.u-field label { font-size: 11px; font-weight: 500; color: var(--hp-muted); }
.u-field small { font-size: 10px; color: var(--hp-muted); }

.u-control {
    height: 32px; width: 100%; padding: 0 9px;
    border: 0.5px solid var(--hp-border); border-radius: 7px;
    font-size: 13px; color: var(--hp-ink); background: var(--hp-surface);
    transition: border-color .15s, box-shadow .15s;
}
.u-control:focus { outline: none; border-color: #22c55e; box-shadow: 0 0 0 3px rgba(34,197,94,.15); }
.u-control.is-invalid { border-color: #E24B4A; }

.u-field-row { display: grid; gap: 10px; }
.u-field-row.cols-2 { grid-template-columns: 1fr 1fr; }

.u-divider { border: none; border-top: 0.5px solid var(--hp-border); margin: .75rem 0; }

.u-toggle-row { display: flex; align-items: center; gap: 9px; padding: 4px 0; }
.u-toggle-wrap { position: relative; width: 36px; height: 20px; flex-shrink: 0; }
.u-toggle-wrap input { opacity: 0; width: 0; height: 0; position: absolute; }
.u-toggle-track { position: absolute; inset: 0; background: #D3D1C7; border-radius: 10px; cursor: pointer; transition: background .2s; }
.u-toggle-track::after { content: ''; position: absolute; left: 3px; top: 3px; width: 14px; height: 14px; border-radius: 50%; background: var(--hp-surface); transition: transform .2s; }
.u-toggle-wrap input:checked + .u-toggle-track { background: #22c55e; }
.u-toggle-wrap input:checked + .u-toggle-track::after { transform: translateX(16px); }
.u-toggle-label { font-size: 13px; color: var(--hp-ink); }
.u-toggle-sub { font-size: 11px; color: var(--hp-muted); }

.u-role-card { border: 0.5px solid var(--hp-border); border-radius: 8px; padding: 10px 12px; cursor: pointer; transition: all .15s; display: flex; flex-direction: column; gap: 4px; height: 100%; }
.u-role-card:hover { border-color: #22c55e; background: var(--hp-success-soft); }
.u-role-card.selected { background: var(--hp-success-soft); border-color: #22c55e; }
.u-role-card .role-name { font-size: 12px; font-weight: 600; color: var(--hp-ink); display: flex; align-items: center; gap: 6px; }
.u-role-card .role-name .dot { width: 8px; height: 8px; border-radius: 50%; background: #c8c6be; flex-shrink: 0; transition: background .15s; }
.u-role-card.selected .role-name .dot { background: #22c55e; }
.u-role-card .role-desc { font-size: 11px; color: var(--hp-muted); line-height: 1.4; }

.u-check-pill { display: inline-flex; align-items: center; gap: 6px; padding: 5px 11px; border: 0.5px solid var(--hp-border); border-radius: 20px; cursor: pointer; font-size: 12px; color: var(--hp-muted); background: var(--hp-surface); transition: all .15s; margin: 0 4px 6px 0; }
.u-check-pill input { display: none; }
.u-check-pill.checked { background: var(--hp-success-soft); border-color: #22c55e; color: var(--hp-success); font-weight: 500; }

.u-footer { display: flex; justify-content: flex-end; gap: 8px; padding-top: .4rem; margin-bottom: 1rem; }
.btn-u-cancel { height: 32px; padding: 0 14px; border-radius: 7px; font-size: 13px; font-weight: 500; cursor: pointer; border: 0.5px solid var(--hp-border); background: var(--hp-surface); color: var(--hp-muted); text-decoration: none; display: inline-flex; align-items: center; transition: background .15s; }
.btn-u-cancel:hover { background: var(--hp-success-soft); color: var(--hp-muted); text-decoration: none; }
.btn-u-save { height: 32px; padding: 0 14px; border-radius: 7px; font-size: 13px; font-weight: 500; cursor: pointer; border: 0.5px solid #22c55e; background: #22c55e; color: #fff; display: inline-flex; align-items: center; gap: 5px; transition: background .15s; }
.btn-u-save:hover { background: #16a34a; border-color: #16a34a; }
</style>

<form action="{{ route('usuarios.update', $usuario->id) }}" method="POST" enctype="multipart/form-data">
    @csrf
    @method('PUT')

    @if ($errors->any())
        <div style="background:var(--hp-danger-soft);border:0.5px solid #fca5a5;border-radius:8px;padding:10px 14px;margin-bottom:.75rem;font-size:13px;color:var(--hp-danger)">
            <i class="fas fa-exclamation-circle mr-1"></i> Corrige los campos marcados.
        </div>
    @endif

    <div class="u-layout">

        <div>
            {{-- Datos de acceso --}}
            <div class="u-card">
                <div class="u-card-title"><i class="fas fa-user"></i> Datos de acceso</div>
                <div class="u-field-row cols-2" style="margin-bottom:8px">
                    <div class="u-field">
                        <label for="name">Nombre completo</label>
                        <input id="name" name="name" type="text"
                               class="u-control @error('name') is-invalid @enderror"
                               value="{{ old('name', $usuario->name) }}" required>
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="u-field">
                        <label for="username">Usuario</label>
                        <input id="username" name="username" type="text"
                               class="u-control @error('username') is-invalid @enderror"
                               value="{{ old('username', $usuario->username) }}" required>
                        @error('username')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
                <div class="u-field-row cols-2">
                    <div class="u-field" style="margin-bottom:0">
                        <label for="email">Correo electrónico</label>
                        <input id="email" name="email" type="email"
                               class="u-control @error('email') is-invalid @enderror"
                               value="{{ old('email', $usuario->email) }}" required>
                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="u-field" style="margin-bottom:0">
                        <label for="sucursal_id">Sucursal</label>
                        <select id="sucursal_id" name="sucursal_id"
                                class="u-control @error('sucursal_id') is-invalid @enderror" required>
                            <option value="">Selecciona una sucursal</option>
                            @foreach ($sucursales as $sucursal)
                                <option value="{{ $sucursal->id }}"
                                    {{ (string) old('sucursal_id', $usuario->sucursal_id) === (string) $sucursal->id ? 'selected' : '' }}>
                                    {{ $sucursal->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('sucursal_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
            </div>

            {{-- Contraseña --}}
            <div class="u-card">
                <div class="u-card-title"><i class="fas fa-lock"></i> Contraseña</div>
                <div class="u-field-row cols-2">
                    <div class="u-field" style="margin-bottom:0">
                        <label for="password">Nueva contraseña</label>
                        <input id="password" name="password" type="password"
                               class="u-control @error('password') is-invalid @enderror">
                        <small>Déjala vacía si no quieres cambiarla.</small>
                        @error('password')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                    <div class="u-field" style="margin-bottom:0">
                        <label for="password_confirmation">Confirmar contraseña</label>
                        <input id="password_confirmation" name="password_confirmation" type="password"
                               class="u-control">
                    </div>
                </div>
            </div>

            {{-- Roles --}}
            <div class="u-card">
                <div class="u-card-title"><i class="fas fa-shield-alt"></i> Rol principal</div>
                <div class="row" style="margin:0 -4px">
                    @foreach ($roles as $role)
                        <div class="col-lg-4 col-md-6 mb-2" style="padding:0 4px">
                            <label class="u-role-card {{ old('role', $rolActual) === $role->name ? 'selected' : '' }}"
                                   for="role_{{ $role->id }}">
                                <input type="radio" id="role_{{ $role->id }}" name="role"
                                       value="{{ $role->name }}" style="display:none"
                                       {{ old('role', $rolActual) === $role->name ? 'checked' : '' }} required>
                                <div class="role-name">
                                    <span class="dot"></span>
                                    {{ \App\Support\RoleCatalog::displayRoleName($role->name) }}
                                </div>
                                <div class="role-desc">{{ $roleDescriptions[$role->name] ?? 'Rol personalizado.' }}</div>
                            </label>
                        </div>
                    @endforeach
                </div>

                <hr class="u-divider">
                <div class="u-card-title" style="margin-bottom:.5rem"><i class="fas fa-plus-circle"></i> Roles extra</div>
                <div style="display:flex;flex-wrap:wrap">
                    @foreach ($roles as $role)
                        <label class="u-check-pill {{ in_array($role->name, old('extra_roles', $rolesExtraActuales), true) ? 'checked' : '' }}"
                               for="extra_role_{{ $role->id }}">
                            <input type="checkbox" id="extra_role_{{ $role->id }}"
                                   name="extra_roles[]" value="{{ $role->name }}"
                                   {{ in_array($role->name, old('extra_roles', $rolesExtraActuales), true) ? 'checked' : '' }}>
                            {{ \App\Support\RoleCatalog::displayRoleName($role->name) }}
                        </label>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Sidebar --}}
        <div>
            <div class="u-card">
                <div class="u-card-title"><i class="fas fa-image"></i> Foto de perfil</div>
                <div style="margin-bottom:10px">
                    @if ($usuario->foto)
                        <img src="{{ $usuario->foto_url }}" alt="Foto"
                             style="width:56px;height:56px;border-radius:10px;object-fit:cover;border:0.5px solid var(--hp-border)">
                    @endif
                </div>
                <div class="u-field" style="margin-bottom:0">
                    <label for="foto">Subir imagen</label>
                    <input id="foto" name="foto" type="file" accept="image/*"
                           class="u-control @error('foto') is-invalid @enderror"
                           style="height:auto;padding:4px 9px;font-size:12px">
                    @error('foto')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                </div>
            </div>

            <div class="u-card">
                <div class="u-card-title"><i class="fas fa-toggle-on"></i> Estado</div>
                <div class="u-toggle-row">
                    <div class="u-toggle-wrap">
                        <input type="checkbox" id="activo" name="activo" value="1"
                               {{ old('activo', $usuario->activo) ? 'checked' : '' }}>
                        <div class="u-toggle-track"></div>
                    </div>
                    <div>
                        <div class="u-toggle-label">Usuario activo</div>
                        <div class="u-toggle-sub">Puede iniciar sesión</div>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <div class="u-footer">
        <a href="{{ route('usuarios.index') }}" class="btn-u-cancel">Cancelar</a>
        <button type="submit" class="btn-u-save">
            <i class="fas fa-save"></i> Guardar cambios
        </button>
    </div>
</form>

<script>
document.querySelectorAll('.u-role-card').forEach(card => {
    card.addEventListener('click', () => {
        document.querySelectorAll('.u-role-card').forEach(c => c.classList.remove('selected'));
        card.classList.add('selected');
    });
});
document.querySelectorAll('.u-check-pill').forEach(pill => {
    pill.addEventListener('click', () => pill.classList.toggle('checked'));
});
</script>
@stop
