@extends('layouts.admin')

@section('title', 'Respaldos')

@section('content')
<style>
    .backup-shell { padding: 10px 5px 24px; }
    .backup-card { background: var(--hp-surface); border: 1px solid var(--hp-border); border-radius: 18px; box-shadow: 0 14px 32px rgba(15,23,42,.05); padding: 22px; margin-bottom: 18px; }
    .backup-title { font-size: 1.5rem; font-weight: 800; color: var(--hp-ink); margin: 0; }
    .backup-subtitle { color: var(--hp-muted); margin: 6px 0 0; }
    .backup-form-grid { display: grid; grid-template-columns: 1.4fr 1fr 1fr auto; gap: 12px; align-items: end; }
    .backup-label { display: block; font-size: .78rem; font-weight: 700; color: var(--hp-ink); margin-bottom: 6px; }
    .backup-input { width: 100%; border: 1px solid var(--hp-border); border-radius: 10px; padding: 10px 12px; }
    .backup-btn { border: 0; border-radius: 12px; background: #0f172a; color: #fff; font-weight: 700; padding: 11px 18px; }
    @media (max-width: 900px) { .backup-form-grid { grid-template-columns: 1fr; } }
</style>

<div class="container-fluid backup-shell">
    <div class="backup-card">
        <div class="d-flex justify-content-between align-items-start flex-wrap" style="gap: 12px;">
            <div>
                <h1 class="backup-title"><i class="fas fa-database mr-2 text-primary"></i>Respaldos del sistema</h1>
                <p class="backup-subtitle">Copia completa de la base de datos. Se conservan {{ \App\Support\RespaldoBaseDatos::DIAS_A_CONSERVAR }} días; guarda una copia fuera de este equipo.</p>
            </div>
        </div>

        @if (session('success'))
            <div class="alert alert-success mt-3 mb-0">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="alert alert-danger mt-3 mb-0">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger mt-3 mb-0">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('backups.store') }}" class="mt-4">
            @csrf
            <div class="backup-form-grid">
                <div>
                    <label class="backup-label">Nota (opcional)</label>
                    <input type="text" name="observacion" value="{{ old('observacion') }}" class="backup-input" placeholder="Ej. antes de actualizar el sistema">
                </div>
                <div>
                    <label class="backup-label">Código admin</label>
                    <input type="password" name="codigo_admin" class="backup-input" placeholder="Código admin" autocomplete="off" required>
                </div>
                <div class="text-muted small d-flex align-items-center">Incluye todas las tablas del sistema.</div>
                <div>
                    <button type="submit" class="backup-btn"><i class="fas fa-save mr-2"></i>Generar respaldo</button>
                </div>
            </div>
        </form>
    </div>

    <div class="backup-card p-0 overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Archivo</th>
                        <th>Tamaño</th>
                        <th>Fecha</th>
                        <th>Acción</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($files as $file)
                        <tr>
                            <td><strong>{{ $file['name'] }}</strong></td>
                            <td>{{ number_format($file['size'] / 1024, 1) }} KB</td>
                            <td>{{ $file['last_modified']->format('d/m/Y h:i A') }}</td>
                            <td>
                                <a href="{{ route('backups.download', ['file' => $file['name']]) }}" class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-download mr-1"></i>Descargar
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center py-5 text-muted">Todavía no hay respaldos generados.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@stop
