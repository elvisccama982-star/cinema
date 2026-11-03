@component('pdf.partials.report-shell', ['branding' => $branding])
    <div class="pdf-section-title">Listado de salas</div>

    <table class="pdf-table">
        <thead>
            <tr>
                <th width="8%">ID</th>
                <th width="28%">Sala</th>
                <th width="18%">Tipo</th>
                <th width="18%">Capacidad</th>
                <th width="18%">Estado</th>
                <th width="10%">Uso</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($salas as $sala)
                <tr>
                    <td>{{ $sala->id }}</td>
                    <td><strong>{{ $sala->nombre }}</strong></td>
                    <td>{{ $sala->tipo ?: 'General' }}</td>
                    <td>{{ number_format((int) $sala->capacidad) }} asientos</td>
                    <td>{{ ucfirst($sala->estado ?? 'sin estado') }}</td>
                    <td>{{ $sala->tipo === 'VIP' ? 'Preferente' : 'Regular' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6">No hay salas registradas para mostrar.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
@endcomponent
