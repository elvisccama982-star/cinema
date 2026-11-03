@component('pdf.partials.report-shell', ['branding' => $branding])
    <div class="pdf-section-title">Inventario de productos</div>

    <table class="pdf-table">
        <thead>
            <tr>
                <th width="7%">ID</th>
                <th width="25%">Producto</th>
                <th width="18%">Categoria</th>
                <th width="20%">Descripcion</th>
                <th width="12%">Precio</th>
                <th width="9%">Stock</th>
                <th width="9%">Estado</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($productos as $producto)
                <tr>
                    <td>{{ $producto->id }}</td>
                    <td><strong>{{ $producto->nombre }}</strong></td>
                    <td>{{ $producto->categoria->nombre ?? 'Sin categoria' }}</td>
                    <td>{{ $producto->descripcion ?: 'Sin descripcion' }}</td>
                    <td>S/ {{ number_format((float) $producto->precio, 2) }}</td>
                    <td>{{ (int) $producto->stock }}</td>
                    <td>{{ ucfirst($producto->estado ?? 'activo') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7">No hay productos registrados para mostrar.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
@endcomponent
