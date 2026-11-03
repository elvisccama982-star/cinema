@extends('layouts.admin')

@section('title', 'Reservas de clientes')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h1 class="m-0">Reservas de clientes</h1>
            <p class="text-muted mb-0">Solicitudes enviadas desde el portal público para aprobación o validación.</p>
        </div>
        <form method="GET" class="d-flex gap-2">
            <select name="estado" class="form-control" style="min-width:220px;">
                <option value="">Todas las reservas</option>
                <option value="pendiente_aprobacion" {{ $estado === 'pendiente_aprobacion' ? 'selected' : '' }}>Pendiente de aprobación</option>
                <option value="pendiente_validacion" {{ $estado === 'pendiente_validacion' ? 'selected' : '' }}>Pendiente de validación</option>
                <option value="aprobada" {{ $estado === 'aprobada' ? 'selected' : '' }}>Aprobadas</option>
                <option value="pagada" {{ $estado === 'pagada' ? 'selected' : '' }}>Pagadas</option>
                <option value="rechazada" {{ $estado === 'rechazada' ? 'selected' : '' }}>Rechazadas</option>
            </select>
            <button class="btn btn-primary" type="submit">Filtrar</button>
        </form>
    </div>
@stop

@section('content')
    <div class="row">
        <div class="col-md-3">
            <div class="small-box bg-info">
                <div class="inner">
                    <h3>{{ $stats['solicitadas'] }}</h3>
                    <p>Pendientes aprobación</p>
                </div>
                <div class="icon"><i class="fas fa-hourglass-half"></i></div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="small-box bg-primary">
                <div class="inner">
                    <h3>{{ $stats['validacion'] }}</h3>
                    <p>Pendientes validación</p>
                </div>
                <div class="icon"><i class="fas fa-receipt"></i></div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="small-box bg-success">
                <div class="inner">
                    <h3>{{ $stats['aprobadas'] }}</h3>
                    <p>Confirmadas</p>
                </div>
                <div class="icon"><i class="fas fa-check-circle"></i></div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="small-box bg-danger">
                <div class="inner">
                    <h3>{{ $stats['rechazadas'] }}</h3>
                    <p>Rechazadas</p>
                </div>
                <div class="icon"><i class="fas fa-times-circle"></i></div>
            </div>
        </div>
    </div>

    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if (session('info'))
        <div class="alert alert-info">{{ session('info') }}</div>
    @endif

    <div class="card">
        <div class="card-body table-responsive p-0">
            <table class="table table-striped table-hover mb-0">
                <thead>
                    <tr>
                        <th>Código</th>
                        <th>Cliente</th>
                        <th>DNI</th>
                        <th>Película</th>
                        <th>Sala</th>
                        <th>Fecha</th>
                        <th>Total</th>
                        <th>Estado</th>
                        <th class="text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($reservas as $reserva)
                        @php
                            $badge = match($reserva->estado) {
                                'pendiente_aprobacion' => 'warning',
                                'pendiente_validacion' => 'info',
                                'aprobada', 'pagada' => 'success',
                                'rechazada', 'cancelada' => 'danger',
                                default => 'secondary',
                            };
                        @endphp
                        <tr>
                            <td><strong>{{ $reserva->codigo }}</strong></td>
                            <td>{{ $reserva->nombre_cliente }}</td>
                            <td>{{ $reserva->dni }}</td>
                            <td>{{ $reserva->pelicula->titulo ?? 'Sin película' }}</td>
                            <td>{{ $reserva->sala->nombre ?? 'Sin sala' }}</td>
                            <td>{{ $reserva->fecha_funcion ? \Carbon\Carbon::parse($reserva->fecha_funcion)->format('d/m/Y') : 'Sin fecha' }} {{ $reserva->hora_funcion ? $reserva->hora_funcion : '' }}</td>
                            <td>S/ {{ number_format((float) $reserva->monto_total, 2) }}</td>
                            <td><span class="badge badge-{{ $badge }}">{{ ucfirst(str_replace('_', ' ', $reserva->estado)) }}</span></td>
                            <td class="text-right">
                                @if (in_array($reserva->estado, ['pendiente_aprobacion', 'pendiente_validacion'], true))
                                    <div class="btn-group btn-group-sm">
                                        <form action="{{ route('reservas-clientes.approve', $reserva) }}" method="POST" class="d-inline">
                                            @csrf
                                            <button class="btn btn-success" type="submit">Aprobar y pasar a alquileres</button>
                                        </form>
                                        <form action="{{ route('reservas-clientes.reject', $reserva) }}" method="POST" class="d-inline">
                                            @csrf
                                            <button class="btn btn-danger" type="submit">Rechazar</button>
                                        </form>
                                    </div>
                                @else
                                    <small class="text-muted">
                                        Procesada por {{ $reserva->respondedBy->name ?? 'sistema' }}
                                        @if ($reserva->alquiler_id)
                                            <br><a href="{{ route('alquileres.index') }}" class="text-primary">Ver en alquileres</a>
                                        @endif
                                    </small>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center py-4 text-muted">No hay reservas para mostrar.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">
        {{ $reservas->links() }}
    </div>
@stop
