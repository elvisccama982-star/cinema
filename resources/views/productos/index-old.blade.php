@extends('layouts.admin')

@section('title', 'Gestión de Productos')

@section('head')
    <link rel="icon" href="{{ asset('icons/producto.png') }}" type="image/x-icon">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
    <style>
        /* Estilos personalizados para la paginación */
        .pagination {
            margin-bottom: 0;
        }
        .pagination .page-link {
            border-radius: 50px;
            margin: 0 2px;
            border: 1px solid #dee2e6;
            color: #007bff;
        }
        .pagination .page-item.active .page-link {
            background-color: #007bff;
            border-color: #007bff;
            border-radius: 50px;
        }
        .pagination .page-link:hover {
            background-color: #e9ecef;
            border-color: #dee2e6;
        }
        .pagination-info {
            color: #6c757d;
            font-size: 0.875rem;
        }
    </style>
@stop

@section('content_header')
<div class="d-flex justify-content-between align-items-center">
    <h1 class="m-0 text-dark">
        <i class="fas fa-boxes text-primary mr-2"></i>Gestión de Productos
    </h1>
    <div class="d-flex align-items-center">
        <div class="dropdown mr-3">
            <button class="btn btn-outline-primary dropdown-toggle" type="button" id="dropdownMenuButton" 
                    data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                <i class="fas fa-download mr-1"></i> Exportar
            </button>
            <div class="dropdown-menu" aria-labelledby="dropdownMenuButton">
                <a class="dropdown-item" href="{{ route('productos.ver-pdf') }}" target="_blank">
                    <i class="fas fa-file-pdf text-danger mr-1"></i> Ver PDF
                </a>
                <a class="dropdown-item" href="{{ route('productos.export-excel') }}">
                    <i class="fas fa-file-excel text-success mr-1"></i> Excel
                </a>
            </div>
        </div>
        <a href="{{ route('productos.create') }}" class="btn btn-primary shadow-sm" 
           style="border-radius: 50px; padding: 8px 20px;">
            <i class="fas fa-plus mr-1"></i> Nuevo Producto
        </a>
    </div>
</div>
@stop

@section('content')
<!-- Notificaciones -->
<div class="notification-container">
    @if (session('success'))
    <div class="alert alert-success alert-dismissible fade show animate__animated animate__fadeInDown" role="alert">
        <div class="d-flex align-items-center">
            <i class="fas fa-check-circle mr-2"></i>
            <strong>{{ session('success') }}</strong>
            <button type="button" class="close ml-auto" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    </div>
    @endif

    @if($productos->where('stock', '<', 5)->count() > 0)
    <div class="alert alert-warning alert-dismissible fade show animate__animated animate__shakeX" role="alert">
        <div class="d-flex align-items-center">
            <i class="fas fa-exclamation-triangle mr-2"></i>
            <strong>¡Atención!</strong> Tienes {{ $productos->where('stock', '<', 5)->count() }} productos con stock bajo.
            <button type="button" class="close ml-auto" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    </div>
    @endif
</div>

<!-- Filtros y Búsqueda -->
<div class="card shadow-sm mb-4">
    <div class="card-body py-3">
        <form method="GET" action="{{ route('productos.index') }}">
            <div class="row">
                <div class="col-md-3">
                    <div class="form-group mb-0">
                        <label class="small text-muted">Estado Stock</label>
                        <select id="stock-filter" name="stock" class="form-control form-control-sm" onchange="this.form.submit()">
                            <option value="">Todos</option>
                            <option value="bajo" {{ request('stock') == 'bajo' ? 'selected' : '' }}>Stock Bajo</option>
                            <option value="normal" {{ request('stock') == 'normal' ? 'selected' : '' }}>Stock Normal</option>
                            <option value="agotado" {{ request('stock') == 'agotado' ? 'selected' : '' }}>Agotados</option>
                        </select>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group mb-0">
                        <label for="search" class="small text-muted">Buscar Producto</label>
                        <div class="input-group">
                            <input type="text" id="search" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Nombre, código, descripción...">
                            <div class="input-group-append">
                                <button class="btn btn-sm btn-primary" type="submit"><i class="fas fa-search"></i></button>
                                <a href="{{ route('productos.index') }}" class="btn btn-sm btn-outline-secondary">
                                    <i class="fas fa-undo"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group mb-0">
                        <label class="small text-muted">Mostrar</label>
                        <select name="per_page" class="form-control form-control-sm" onchange="this.form.submit()">
                            <option value="10" {{ request('per_page', 15) == 10 ? 'selected' : '' }}>10 por página</option>
                            <option value="15" {{ request('per_page', 15) == 15 ? 'selected' : '' }}>15 por página</option>
                            <option value="25" {{ request('per_page', 15) == 25 ? 'selected' : '' }}>25 por página</option>
                            <option value="50" {{ request('per_page', 15) == 50 ? 'selected' : '' }}>50 por página</option>
                        </select>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Tarjeta de Resumen -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card bg-primary text-white shadow-sm">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="mb-0">Total Productos</h6>
                        <h3 class="mb-0">{{ $productos->total() }}</h3>
                    </div>
                    <i class="fas fa-boxes fa-2x opacity-50"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-warning text-dark shadow-sm">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="mb-0">Stock Bajo</h6>
                        <h3 class="mb-0">{{ $productos->where('stock', '<', 5)->count() }}</h3>
                    </div>
                    <i class="fas fa-exclamation-triangle fa-2x opacity-50"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-danger text-white shadow-sm">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="mb-0">Agotados</h6>
                        <h3 class="mb-0">{{ $productos->where('stock', 0)->count() }}</h3>
                    </div>
                    <i class="fas fa-times-circle fa-2x opacity-50"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-info text-white shadow-sm">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="mb-0">Mostrando</h6>
                        <h3 class="mb-0">{{ $productos->count() }}</h3>
                        <small>de {{ $productos->total() }}</small>
                    </div>
                    <i class="fas fa-list fa-2x opacity-50"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Tabla de productos -->
<div class="card shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table id="productos-table" class="table table-hover table-striped mb-0">
                <thead class="bg-primary text-white">
                    <tr>
                        <th width="5%">ID</th>
                        <th width="20%">Producto</th>
                        <th width="15%">Categoría</th>
                        <th width="10%">Precio</th>
                        <th width="10%">Stock</th>
                        <th width="15%">Vencimiento</th>
                        <th width="15%">Estado</th>
                        <th width="25%">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($productos as $producto)
                    <tr class="{{ $producto->stock < 5 ? 'table-warning' : '' }} {{ $producto->stock == 0 ? 'table-danger' : '' }}">
                        <td>{{ $producto->id }}</td>
                        <td>
                            <div class="d-flex align-items-center">
                                <div class="mr-3">
                                    <img src="{{ asset('storage/' . $producto->imagen) }}" alt="{{ $producto->nombre }}" 
                                         class="img-thumbnail" style="width: 50px; height: 50px; object-fit: cover;">
                                </div>
                                <div>
                                    <h6 class="mb-0">{{ $producto->nombre }}</h6>
                                    <small class="text-muted">{{ Str::limit($producto->descripcion, 30) }}</small>
                                </div>
                            </div>
                        </td>
                        <td>{{ optional($producto->categoria)->nombre ?? 'Sin categoría' }}</td>
                        <td class="font-weight-bold">S/ {{ number_format($producto->precio, 2) }}</td>
                        <td>
                            <div class="progress" style="height: 20px;">
                                @php
                                    $porcentaje = ($producto->stock / ($producto->stock_maximo ?: 100)) * 100;
                                    $color = $porcentaje < 20 ? 'bg-danger' : ($porcentaje < 50 ? 'bg-warning' : 'bg-success');
                                @endphp
                                <div class="progress-bar {{ $color }}" role="progressbar" 
                                     style="width: {{ $porcentaje }}%;" 
                                     aria-valuenow="{{ $porcentaje }}" 
                                     aria-valuemin="0" 
                                     aria-valuemax="100">
                                    {{ $producto->stock }}
                                </div>
                            </div>
                        </td>
                        <td>
                            @if($producto->fecha_vencimiento)
                                <span class="badge bg-secondary">{{ \Carbon\Carbon::parse($producto->fecha_vencimiento)->format('d/m/Y') }}</span>
                            @else
                                <span class="text-muted">Sin fecha</span>
                            @endif
                        </td>
                        <td>
                            @if($producto->stock == 0)
                                <span class="badge badge-danger p-2"><i class="fas fa-times-circle mr-1"></i> Agotado</span>
                            @elseif($producto->stock < 5)
                                <span class="badge badge-warning p-2"><i class="fas fa-exclamation-triangle mr-1"></i> Stock Bajo</span>
                            @else
                                <span class="badge badge-success p-2"><i class="fas fa-check-circle mr-1"></i> Disponible</span>
                            @endif
                        </td>
                        <td>
                            <div class="d-flex justify-content-center">
                                <a href="{{ route('productos.show', $producto->id) }}" 
                                   class="btn btn-sm btn-info mr-2 rounded-circle shadow-sm" 
                                   data-toggle="tooltip" title="Ver Detalles">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="{{ route('productos.edit', $producto->id) }}" 
                                   class="btn btn-sm btn-warning mr-2 rounded-circle shadow-sm" 
                                   data-toggle="tooltip" title="Editar">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <button type="button" 
                                        class="btn btn-sm btn-danger rounded-circle shadow-sm delete-button" 
                                        data-id="{{ $producto->id }}"
                                        data-toggle="tooltip" title="Eliminar">
                                    <i class="fas fa-trash-alt"></i>
                                </button>
                                <form id="delete-form-{{ $producto->id }}" 
                                      action="{{ route('productos.destroy', $producto->id) }}" 
                                      method="POST" style="display: none;">
                                    @csrf
                                    @method('DELETE')
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="text-center py-4">
                            <div class="d-flex flex-column align-items-center">
                                <i class="fas fa-box-open fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">No se encontraron productos</h5>
                                <p class="text-muted">
                                    @if(request('search') || request('stock'))
                                        No hay productos que coincidan con los filtros aplicados.
                                    @else
                                        Aún no has agregado productos a tu inventario.
                                    @endif
                                </p>
                                @if(!request('search') && !request('stock'))
                                <a href="{{ route('productos.create') }}" class="btn btn-primary">
                                    <i class="fas fa-plus mr-1"></i> Agregar Primer Producto
                                </a>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Paginación -->
    @if($productos->hasPages())
    <div class="card-footer bg-white">
        <div class="d-flex justify-content-between align-items-center">
            <div class="pagination-info">
                Mostrando {{ $productos->firstItem() }} a {{ $productos->lastItem() }} 
                de {{ $productos->total() }} resultados
            </div>
            <div>
                {{ $productos->appends(request()->query())->links('pagination::bootstrap-4') }}
            </div>
        </div>
    </div>
    @endif
</div>

<!-- Modal de confirmación para eliminar -->
<div class="modal fade" id="deleteModal" tabindex="-1" role="dialog" aria-labelledby="deleteModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title" id="deleteModalLabel">
                    <i class="fas fa-exclamation-triangle mr-2"></i>Confirmar Eliminación
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body text-center">
                <i class="fas fa-trash-alt fa-3x text-danger mb-3"></i>
                <h5>¿Estás seguro de eliminar este producto?</h5>
                <p class="text-muted">Esta acción no se puede deshacer.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">
                    <i class="fas fa-times mr-1"></i>Cancelar
                </button>
                <button type="button" class="btn btn-danger" id="confirmDelete">
                    <i class="fas fa-trash-alt mr-1"></i>Eliminar
                </button>
            </div>
        </div>
    </div>
</div>
@stop

@section('js')
<script>
$(document).ready(function() {
    // Inicializar tooltips
    $('[data-toggle="tooltip"]').tooltip();
    
    // Manejar eliminación de productos
    let deleteId = null;
    
    $('.delete-button').click(function() {
        deleteId = $(this).data('id');
        $('#deleteModal').modal('show');
    });
    
    $('#confirmDelete').click(function() {
        if(deleteId) {
            $('#delete-form-' + deleteId).submit();
        }
    });
    
    // Auto-ocultar alertas después de 5 segundos
    setTimeout(function() {
        $('.alert').fadeOut('slow');
    }, 5000);
    
    // Prevenir doble click en botones de filtro
    $('select[onchange]').change(function() {
        $(this).prop('disabled', true);
        setTimeout(() => {
            $(this).prop('disabled', false);
        }, 1000);
    });
});
</script>
@stop
