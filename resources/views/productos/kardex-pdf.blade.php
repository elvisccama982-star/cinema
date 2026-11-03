<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Kardex de Inventario</title>
    <style>
        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 11px;
            color: #1f2937;
        }

        h1 {
            margin: 0 0 6px;
            font-size: 20px;
        }

        .subtitle {
            margin-bottom: 16px;
            color: #6b7280;
        }

        .filters {
            margin-bottom: 16px;
            padding: 10px 12px;
            background: #f8fafc;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
        }

        .filters strong {
            color: #111827;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            border: 1px solid #d1d5db;
            padding: 6px 7px;
            text-align: left;
            vertical-align: top;
        }

        th {
            background: #eef2ff;
            font-size: 10px;
            text-transform: uppercase;
        }

        .text-success { color: #15803d; }
        .text-danger { color: #b91c1c; }
        .text-warning { color: #b45309; }
        .muted { color: #6b7280; }
    </style>
</head>
<body>
    <h1>Kardex de Inventario</h1>
    <div class="subtitle">Historial exportado de movimientos de stock.</div>

    <div class="filters">
        <div><strong>Producto:</strong> {{ $productoSeleccionado->nombre ?? 'Todos' }}</div>
        <div><strong>Responsable:</strong> {{ $responsableSeleccionado->name ?? 'Todos' }}</div>
        <div><strong>Tipo:</strong> {{ $filters['tipo'] ? ucfirst($filters['tipo']) : 'Todos' }}</div>
        <div><strong>Desde:</strong> {{ $filters['fechaDesde'] ?: 'Sin limite' }}</div>
        <div><strong>Hasta:</strong> {{ $filters['fechaHasta'] ?: 'Sin limite' }}</div>
        @if ($productoSeleccionado)
            <div><strong>Stock actual:</strong> {{ $productoSeleccionado->stock }}</div>
        @endif
    </div>

    <table>
        <thead>
            <tr>
                <th>Fecha</th>
                <th>Producto</th>
                <th>Movimiento</th>
                <th>Cantidad</th>
                <th>Antes</th>
                <th>Ahora</th>
                <th>Motivo</th>
                <th>Responsable</th>
                <th>Origen</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($movimientos as $movimiento)
                <tr>
                    <td>{{ $movimiento->created_at->format('d/m/Y h:i A') }}</td>
                    <td>{{ $movimiento->producto_nombre }}</td>
                    <td>{{ $movimiento->tipo_legible }}</td>
                    <td class="{{ $movimiento->cantidad > 0 ? 'text-success' : ($movimiento->cantidad < 0 ? 'text-danger' : 'text-warning') }}">
                        {{ $movimiento->cantidad > 0 ? '+' : '' }}{{ $movimiento->cantidad }}
                    </td>
                    <td>{{ $movimiento->stock_anterior }}</td>
                    <td>{{ $movimiento->stock_nuevo }}</td>
                    <td>
                        <strong>{{ $movimiento->motivo ?? 'Sin motivo' }}</strong><br>
                        <span class="muted">{{ $movimiento->detalle ?: 'Sin detalle adicional.' }}</span>
                    </td>
                    <td>{{ $movimiento->responsable->name ?? 'Sistema' }}</td>
                    <td>{{ ucfirst(str_replace('_', ' ', $movimiento->origen)) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" style="text-align: center;">No hay movimientos para exportar con esos filtros.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
