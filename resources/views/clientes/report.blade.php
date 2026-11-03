@extends('layouts.admin')

@section('title', 'Reporte de clientes')

@section('content_header')
<div class="d-flex justify-content-between align-items-center flex-wrap" style="gap:12px">
    <div>
        <h1 class="mb-1" style="font-size:1.3rem;font-weight:600">Reporte de clientes</h1>
        <p class="text-muted mb-0" style="font-size:13px">Ranking, cumpleaños, duplicados e inactividad.</p>
    </div>
    <a href="{{ route('clientes.index') }}"
       style="height:32px;padding:0 14px;border-radius:7px;font-size:13px;font-weight:500;border:0.5px solid var(--hp-border);background:var(--hp-surface);color:var(--hp-muted);display:inline-flex;align-items:center;gap:6px;text-decoration:none">
        <i class="fas fa-address-book"></i> Ir a clientes
    </a>
</div>
@stop

@section('content')
<style>
.r-stat-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: .75rem; margin-bottom: .75rem; }
@media (max-width: 768px) { .r-stat-grid { grid-template-columns: repeat(2, 1fr); } }

.r-stat { border-radius: 10px; padding: 14px 16px; border: 0.5px solid var(--hp-border); background: var(--hp-surface); }
.r-stat .r-stat-val { font-size: 28px; font-weight: 600; line-height: 1; margin-bottom: 4px; }
.r-stat .r-stat-label { font-size: 11px; color: var(--hp-muted); }
.r-stat .r-stat-icon { font-size: 20px; margin-bottom: 8px; }
.r-stat.green .r-stat-icon, .r-stat.green .r-stat-val { color: #22c55e; }
.r-stat.amber .r-stat-icon, .r-stat.amber .r-stat-val { color: #f59e0b; }
.r-stat.red .r-stat-icon, .r-stat.red .r-stat-val { color: #ef4444; }
.r-stat.gray .r-stat-icon, .r-stat.gray .r-stat-val { color: var(--hp-muted); }

.r-layout { display: grid; grid-template-columns: 1fr 280px; gap: .75rem; }
@media (max-width: 992px) { .r-layout { grid-template-columns: 1fr; } }

.r-card { background: var(--hp-surface); border: 0.5px solid var(--hp-border); border-radius: 10px; margin-bottom: .75rem; overflow: hidden; }
.r-card-header { padding: .75rem 1rem; border-bottom: 0.5px solid var(--hp-border); }
.r-card-title { font-size: 10px; font-weight: 600; color: var(--hp-muted); text-transform: uppercase; letter-spacing: 0.07em; display: flex; align-items: center; gap: 5px; margin: 0; }
.r-card-body { padding: 1rem; }

.r-table { width: 100%; border-collapse: collapse; font-size: 13px; }
.r-table thead th { font-size: 10px; font-weight: 600; color: var(--hp-muted); text-transform: uppercase; letter-spacing: 0.06em; padding: 8px 12px; border-bottom: 0.5px solid var(--hp-border); white-space: nowrap; }
.r-table tbody td { padding: 9px 12px; border-bottom: 0.5px solid #f0ede8; vertical-align: middle; }
.r-table tbody tr:last-child td { border-bottom: none; }
.r-table tbody tr:hover td { background: var(--hp-surface-2); }
.r-table .client-name { font-weight: 500; color: var(--hp-ink); font-size: 13px; text-decoration: none; }
.r-table .client-name:hover { color: #22c55e; }
.r-table .client-sub { font-size: 11px; color: var(--hp-muted); margin-top: 1px; }

.r-badge { display: inline-block; padding: 3px 8px; border-radius: 20px; font-size: 11px; font-weight: 600; }
.r-badge.green { background: var(--hp-success-soft); color: var(--hp-success); }
.r-badge.amber { background: var(--hp-warning-soft); color: var(--hp-warning); }
.r-badge.red { background: var(--hp-danger-soft); color: var(--hp-danger); }

.r-dup-group { border: 0.5px solid var(--hp-border); border-radius: 8px; padding: 10px 12px; margin-bottom: 8px; }
.r-dup-group:last-child { margin-bottom: 0; }
.r-dup-label { font-size: 11px; font-weight: 600; color: var(--hp-muted); margin-bottom: 7px; }
.r-dup-pills { display: flex; flex-wrap: wrap; gap: 6px; }
.r-dup-pill { display: inline-flex; padding: 4px 10px; border: 0.5px solid var(--hp-border); border-radius: 20px; font-size: 12px; color: var(--hp-muted); text-decoration: none; transition: all .15s; }
.r-dup-pill:hover { background: var(--hp-success-soft); border-color: #22c55e; color: var(--hp-success); text-decoration: none; }

.r-bday-item { display: flex; justify-content: space-between; align-items: center; padding: 9px 12px; border-bottom: 0.5px solid #f0ede8; text-decoration: none; transition: background .15s; }
.r-bday-item:last-child { border-bottom: none; }
.r-bday-item:hover { background: var(--hp-surface-2); }
.r-bday-name { font-size: 13px; font-weight: 500; color: var(--hp-ink); }
.r-bday-sub { font-size: 11px; color: var(--hp-muted); }
.r-bday-date { font-size: 12px; font-weight: 600; color: #f59e0b; background: var(--hp-warning-soft); padding: 3px 8px; border-radius: 20px; }

.r-empty { padding: 2rem 1rem; text-align: center; font-size: 13px; color: var(--hp-muted); }
</style>

{{-- Stats --}}
<div class="r-stat-grid">
    <div class="r-stat green">
        <div class="r-stat-icon"><i class="fas fa-calendar-alt"></i></div>
        <div class="r-stat-val">{{ $summary['cumple_mes'] }}</div>
        <div class="r-stat-label">Cumpleaños del mes</div>
    </div>
    <div class="r-stat amber">
        <div class="r-stat-icon"><i class="fas fa-birthday-cake"></i></div>
        <div class="r-stat-val">{{ $summary['cumple_hoy'] }}</div>
        <div class="r-stat-label">Cumpleaños hoy</div>
    </div>
    <div class="r-stat red">
        <div class="r-stat-icon"><i class="fas fa-copy"></i></div>
        <div class="r-stat-val">{{ $summary['duplicados'] }}</div>
        <div class="r-stat-label">Grupos duplicados</div>
    </div>
    <div class="r-stat gray">
        <div class="r-stat-icon"><i class="fas fa-user-clock"></i></div>
        <div class="r-stat-val">{{ $summary['clientes_inactivos'] }}</div>
        <div class="r-stat-label">Inactivos 60 días</div>
    </div>
</div>

<div class="r-layout">

    <div>
        {{-- Ranking --}}
        <div class="r-card">
            <div class="r-card-header">
                <div class="r-card-title"><i class="fas fa-trophy"></i> Ranking de clientes</div>
            </div>
            <div class="table-responsive">
                <table class="r-table">
                    <thead>
                        <tr>
                            <th>Cliente</th>
                            <th>Servicios</th>
                            <th>Ventas</th>
                            <th>Pendientes</th>
                            <th>Gasto</th>
                            <th>Última visita</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($ranking as $item)
                            <tr>
                                <td>
                                    <a href="{{ route('clientes.show', $item['cliente']) }}" class="client-name">
                                        {{ $item['cliente']->nombre_completo ?: $item['cliente']->nombre }}
                                    </a>
                                    <div class="client-sub">{{ $item['cliente']->dni ?: 'Sin DNI' }}</div>
                                </td>
                                <td><span class="r-badge green">{{ $item['servicios_total'] }}</span></td>
                                <td><span class="r-badge green">{{ $item['ventas_total'] }}</span></td>
                                <td>
                                    @if($item['servicios_pendientes'] > 0)
                                        <span class="r-badge amber">{{ $item['servicios_pendientes'] }}</span>
                                    @else
                                        <span style="color:#c8c6be;font-size:13px">—</span>
                                    @endif
                                </td>
                                <td style="font-weight:500;color:var(--hp-ink)">S/{{ number_format($item['gasto_total'], 2) }}</td>
                                <td style="font-size:12px;color:var(--hp-muted)">
                                    {{ $item['ultima_visita_at'] ? $item['ultima_visita_at']->diffForHumans() : 'Sin actividad' }}
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="r-empty">Aún no hay suficiente historial.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Duplicados --}}
        <div class="r-card">
            <div class="r-card-header">
                <div class="r-card-title"><i class="fas fa-copy"></i> Clientes con posible duplicidad</div>
            </div>
            <div class="r-card-body">
                @forelse ($duplicateGroups as $group)
                    <div class="r-dup-group">
                        <div class="r-dup-label">{{ $group['label'] }}</div>
                        <div class="r-dup-pills">
                            @foreach ($group['members'] as $member)
                                <a href="{{ route('clientes.show', $member) }}" class="r-dup-pill">
                                    {{ $member->nombre_completo ?: $member->nombre }}
                                </a>
                            @endforeach
                        </div>
                    </div>
                @empty
                    <div class="r-empty">No hay duplicados detectados.</div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Sidebar cumpleaños --}}
    <div>
        <div class="r-card">
            <div class="r-card-header">
                <div class="r-card-title"><i class="fas fa-birthday-cake"></i> Cumpleaños del mes</div>
            </div>
            @forelse ($cumpleanerosMes as $cliente)
                <a href="{{ route('clientes.show', $cliente) }}" class="r-bday-item">
                    <div>
                        <div class="r-bday-name">{{ $cliente->nombre_completo ?: $cliente->nombre }}</div>
                        <div class="r-bday-sub">{{ $cliente->dni ?: 'Sin DNI' }}</div>
                    </div>
                    <span class="r-bday-date">{{ optional($cliente->fecha_nacimiento)->format('d/m') }}</span>
                </a>
            @empty
                <div class="r-empty">No hay cumpleaños este mes.</div>
            @endforelse
        </div>
    </div>

</div>
@stop
