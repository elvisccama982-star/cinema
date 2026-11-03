@extends('layouts.admin')

@section('title', 'Lista de Películas')

@section('css')
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<style>
    :root {
        --primary-color: #4e73df;
        --primary-light: #e8f0fe;
        --text-muted: #858796;
        --text-dark: #3a3b45;
        --bg-light: #f8f9fc;
        --success-vivid: #1cc88a;
        --info-vivid: #36b9cc;
        --warning-vivid: #f6c23e;
        --danger-vivid: #e74a3b;
    }

    body {
        background-color: var(--bg-light);
        font-family: 'Nunito', sans-serif;
    }

    /* --- Estilo Tarjeta Principal --- */
    .card-modern {
        border: none;
        border-radius: 20px;
        box-shadow: 0 0 35px rgba(0, 0, 0, 0.03);
        background: white;
        margin-bottom: 30px;
    }

    .card-header-modern {
        padding: 25px 30px;
        background: white;
        border-bottom: 1px solid #f0f2f5;
        display: flex;
        justify-content: space-between;
        align-items: center;
        border-radius: 20px 20px 0 0;
        flex-wrap: wrap;
        gap: 15px;
    }

    .page-title {
        font-size: 1.5rem;
        font-weight: 700;
        color: var(--text-dark);
        margin: 0;
    }

    .page-subtitle {
        font-size: 0.9rem;
        color: var(--text-muted);
        margin-top: 5px;
    }

    /* --- Botones de Cabecera (Exportar/Nuevo) --- */
    .header-actions {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
    }

    .btn-header {
        border-radius: 50px;
        padding: 8px 20px;
        font-weight: 600;
        font-size: 0.85rem;
        border: none;
        transition: all 0.2s;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        text-decoration: none;
        box-shadow: 0 2px 5px rgba(0,0,0,0.05);
    }

    .btn-header-primary { background: var(--primary-color); color: white; }
    .btn-header-primary:hover { background: #2e59d9; color: white; transform: translateY(-2px); }

    .btn-header-excel { background: #1D6F42; color: white; }
    .btn-header-excel:hover { background: #145231; color: white; transform: translateY(-2px); }

    .btn-header-pdf { background: #c0392b; color: white; }
    .btn-header-pdf:hover { background: #a93226; color: white; transform: translateY(-2px); }
    
    .btn-header-import { background: #36b9cc; color: white; }
    .btn-header-import:hover { background: #2c9faf; color: white; transform: translateY(-2px); }

    /* --- Barra de Filtros --- */
    .filters-container {
        padding: 15px 30px;
        display: flex;
        gap: 15px;
        flex-wrap: wrap;
        border-bottom: 1px dashed #f0f2f5;
        align-items: center;
        background: #fafbfc;
    }

    .filter-input-group {
        display: flex;
        align-items: center;
        background: white;
        border: 1px solid #e3e6f0;
        border-radius: 50px;
        padding: 5px 15px;
        transition: all 0.2s;
    }

    .filter-input-group:focus-within {
        border-color: var(--primary-color);
        box-shadow: 0 0 0 3px rgba(78, 115, 223, 0.1);
    }

    .filter-input-group i { color: var(--text-muted); margin-right: 10px; }
    
    .filter-select, .filter-input {
        border: none;
        outline: none;
        background: transparent;
        color: var(--text-dark);
        font-size: 0.9rem;
        padding: 5px 0;
    }

    /* --- Tabla Minimalista --- */
    .table-responsive { padding: 0; }
    .table-modern { width: 100%; margin-bottom: 0; }
    
    .table-modern thead th {
        background-color: white;
        color: var(--text-muted);
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 1px;
        font-weight: 700;
        border-bottom: 2px solid #f0f2f5;
        padding: 20px 15px;
        border-top: none;
        text-align: center;
    }

    .table-modern tbody td {
        padding: 20px 15px;
        vertical-align: middle;
        color: var(--text-dark);
        border-bottom: 1px solid #f8f9fc;
        font-size: 0.95rem;
        text-align: center;
    }

    .table-modern tbody tr:hover { background-color: #fcfcfd; }

    /* --- Badges de Estado --- */
    .status-badge {
        padding: 6px 15px;
        border-radius: 30px;
        font-size: 0.75rem;
        font-weight: 800;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .status-disponible { background-color: #d1e7dd; color: #0f5132; }
    .status-alquilada { background-color: #f8d7da; color: #721c24; }
    .status-mantenimiento { background-color: #e2e3e5; color: #383d41; }

    /* --- BOTONES DE ACCIÓN VIVOS (Vivid) --- */
    .actions-cell {
        display: flex;
        gap: 8px;
        justify-content: center;
        align-items: center;
    }

    .btn-action-vivid {
        width: 35px;
        height: 35px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        border: none;
        color: white !important;
        transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        cursor: pointer;
        text-decoration: none;
    }

    .btn-action-vivid:hover { transform: translateY(-3px) scale(1.1); }

    /* VER (Info/Cyan) */
    .btn-view-vivid {
        background-color: var(--info-vivid);
        box-shadow: 0 4px 10px rgba(54, 185, 204, 0.3);
    }
    .btn-view-vivid:hover { background-color: #2c9faf; box-shadow: 0 8px 15px rgba(54, 185, 204, 0.4); }

    /* EDITAR (Amarillo) */
    .btn-edit-vivid {
        background-color: var(--warning-vivid);
        box-shadow: 0 4px 10px rgba(246, 194, 62, 0.3);
    }
    .btn-edit-vivid:hover { background-color: #dfa10d; box-shadow: 0 8px 15px rgba(246, 194, 62, 0.4); }

    /* ELIMINAR (Rojo) */
    .btn-delete-vivid {
        background-color: var(--danger-vivid);
        box-shadow: 0 4px 10px rgba(231, 74, 59, 0.3);
    }
    .btn-delete-vivid:hover { background-color: #be2617; box-shadow: 0 8px 15px rgba(231, 74, 59, 0.4); }


    /* --- Modals Modernos --- */
    .modal-content { border: none; border-radius: 20px; box-shadow: 0 10px 40px rgba(0,0,0,0.1); }
    .modal-header { border-bottom: 1px solid #f0f2f5; border-radius: 20px 20px 0 0; padding: 20px 30px; background: white; }
    .modal-title { font-weight: 700; color: var(--text-dark); font-size: 1.25rem; }
    .modal-body { padding: 30px; }
    .form-label { font-weight: 700; color: var(--text-dark); font-size: 0.9rem; margin-bottom: 8px; }
    .form-control, .form-select { border-radius: 10px; padding: 12px; border: 1px solid #e3e6f0; font-size: 0.95rem; }
    .form-control:focus, .form-select:focus { border-color: var(--primary-color); box-shadow: 0 0 0 0.2rem rgba(78, 115, 223, 0.15); }
    .input-group-text { border-radius: 10px 0 0 10px; border: 1px solid #e3e6f0; background: #f8f9fc; }
    
</style>
@stop

@section('content')
<div class="container-fluid pt-4">
    @can('crear peliculas')
    <div class="card card-modern">
        <div class="card-header-modern">
            <div>
                <h1 class="page-title">Lista de Películas</h1>
                <p class="page-subtitle">Gestión del catálogo cinematográfico</p>
            </div>
            
            <div class="header-actions">
                <button class="btn-header btn-header-primary" data-bs-toggle="modal" data-bs-target="#addMovieModal">
                    <i class="fas fa-plus-circle"></i> Nueva Película
                </button>

                <a href="{{ route('peliculas.export-excel') }}" class="btn-header btn-header-excel" title="Excel">
                    <i class="fas fa-file-excel"></i> <span class="d-none d-md-inline">Excel</span>
                </a>
                
                @can('crear peliculas')
                <a href="{{ route('peliculas.export-pdf') }}" class="btn-header btn-header-pdf" target="_blank" title="PDF">
                    <i class="fas fa-file-pdf"></i> <span class="d-none d-md-inline">PDF</span>
                </a>
                @endcan

                <button class="btn-header btn-header-import" data-bs-toggle="modal" data-bs-target="#importModal">
                    <i class="fas fa-file-import"></i> <span class="d-none d-md-inline">Importar</span>
                </button>
            </div>
        </div>

        <div class="filters-container">
            <form action="{{ route('peliculas.index') }}" method="GET" class="d-flex align-items-center">
                <div class="filter-input-group">
                    <i class="fas fa-filter"></i>
                    <select name="categoria_id" class="filter-select" onchange="this.form.submit()" style="min-width: 150px;">
                        <option value="">Todas las Categorías</option>
                        @foreach($categorias as $categoria)
                            <option value="{{ $categoria->id }}" {{ request('categoria_id') == $categoria->id ? 'selected' : '' }}>
                                {{ $categoria->nombre }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </form>

            <form action="{{ route('peliculas.index') }}" method="GET" class="d-flex align-items-center flex-grow-1">
                <div class="filter-input-group w-100">
                    <i class="fas fa-search"></i>
                    <input type="text" name="search" id="search" value="{{ request()->search }}" 
                           class="filter-input w-100" placeholder="Buscar película por título...">
                </div>
            </form>
        </div>

        <div class="card-body p-0">
            @if (session('success'))
                <div class="alert alert-success alert-dismissible fade show m-4" style="border-radius: 15px; border-left: 5px solid #1cc88a;">
                    {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif
            @if ($errors->any())
                <div class="alert alert-danger alert-dismissible fade show m-4" style="border-radius: 15px; border-left: 5px solid #e74a3b;">
                    <ul class="mb-0 ps-3">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            <div class="table-responsive">
                <table class="table table-modern">
                    <thead>
                        <tr>
                            <th style="width: 60px;">ID</th>
                            <th>Título</th>
                            <th>Duración</th>
                            <th>Formato</th>
                            <th>Categoría</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($peliculas as $pelicula)
                            <tr>
                                <td class="text-muted font-weight-bold">{{ $pelicula->id }}</td>
                                <td class="font-weight-bold text-start">{{ $pelicula->titulo }}</td>
                                <td style="color: var(--text-muted);">
                                    <i class="far fa-clock mr-1" style="font-size: 0.8rem;"></i> 
                                    {{ floor($pelicula->duracion / 60) }}h {{ $pelicula->duracion % 60 }}min
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border">{{ $pelicula->formato }}</span>
                                </td>
                                <td>{{ optional($pelicula->categoria)->nombre ?? 'Sin categoría' }}</td>
                                <td>
                                    @php
                                        $estadoClass = match($pelicula->estado) {
                                            'disponible' => 'status-disponible',
                                            'alquilada' => 'status-alquilada',
                                            'mantenimiento' => 'status-mantenimiento',
                                            default => 'status-disponible',
                                        };
                                    @endphp
                                    <span class="status-badge {{ $estadoClass }}">
                                        {{ ucfirst($pelicula->estado) }}
                                    </span>
                                </td>
                                <td>
                                    <div class="actions-cell">
                                        <a href="{{ route('peliculas.show', $pelicula) }}" 
                                           class="btn-action-vivid btn-view-vivid" title="Ver Detalles">
                                            <i class="fas fa-eye"></i>
                                        </a>

                                        <a href="{{ route('peliculas.edit', $pelicula) }}" 
                                           class="btn-action-vivid btn-edit-vivid" title="Editar">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        
                                        <form action="{{ route('peliculas.destroy', $pelicula) }}" method="POST" class="d-inline delete-form">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn-action-vivid btn-delete-vivid" title="Eliminar">
                                                <i class="fas fa-trash-alt"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="d-flex justify-content-center py-4">
                <ul class="pagination pagination-sm m-0">
                    @if ($peliculas->currentPage() > 5)
                        <li class="page-item">
                            <a class="page-link border-0 text-secondary" href="{{ $peliculas->url($peliculas->currentPage() - 5) }}">&laquo;</a>
                        </li>
                    @endif

                    @php
                        $currentBlock = floor(($peliculas->currentPage() - 1) / 5);
                        $startPage = $currentBlock * 5 + 1;
                        $endPage = min($startPage + 4, $peliculas->lastPage());
                    @endphp

                    @for ($i = $startPage; $i <= $endPage; $i++)
                        <li class="page-item {{ $peliculas->currentPage() == $i ? 'active' : '' }}">
                            <a class="page-link border-0 rounded-circle mx-1 {{ $peliculas->currentPage() == $i ? 'bg-primary text-white shadow-sm' : 'text-secondary' }}" 
                               href="{{ $peliculas->url($i) }}">{{ $i }}</a>
                        </li>
                    @endfor

                    @if ($endPage < $peliculas->lastPage())
                        <li class="page-item">
                            <a class="page-link border-0 text-secondary" href="{{ $peliculas->url($endPage + 1) }}">&raquo;</a>
                        </li>
                    @endif
                </ul>
            </div>
        </div>
    </div>
    @endcan
</div>

<div class="modal fade" id="addMovieModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <div class="d-flex align-items-center">
                    <div class="bg-primary bg-opacity-10 p-2 rounded-circle me-3 text-primary">
                        <i class="fas fa-film fs-4"></i>
                    </div>
                    <h5 class="modal-title">Agregar Nueva Película</h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            
            <div class="modal-body">
                <form action="{{ route('peliculas.store') }}" method="POST" enctype="multipart/form-data" class="needs-validation" novalidate>
                    @csrf
                    
                    <div class="row g-4">
                        <div class="col-12">
                            <label for="titulo" class="form-label">Título de la Película <span class="text-danger">*</span></label>
                            <input type="text" name="titulo" id="titulo" class="form-control" placeholder="Ej: El Padrino" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Duración <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="number" name="horas" class="form-control" placeholder="Horas" min="0" required>
                                <span class="input-group-text">h</span>
                                <input type="number" name="minutos" class="form-control border-start-0" placeholder="Min" min="0" max="59" required>
                                <span class="input-group-text">min</span>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label for="formato" class="form-label">Formato <span class="text-danger">*</span></label>
                            <select name="formato" id="formato" class="form-select" required>
                                <option value="" selected disabled>Seleccionar...</option>
                                <option value="Blu-ray">BLU-RAY</option>
                                <option value="DVD">DVD</option>
                                <option value="4K UHD">4K UHD</option>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label for="categoria_id" class="form-label">Categoría <span class="text-danger">*</span></label>
                            <select name="categoria_id" id="categoria_id" class="form-select" required>
                                <option value="" selected disabled>Cargando...</option>
                                </select>
                        </div>

                        <div class="col-md-6">
                            <label for="estado" class="form-label">Estado <span class="text-danger">*</span></label>
                            <select name="estado" id="estado" class="form-select" required>
                                <option value="disponible">Disponible</option>
                                <option value="alquilada">Alquilada</option>
                                <option value="mantenimiento">En mantenimiento</option>
                            </select>
                        </div>
                    </div>
                
                    <div class="d-flex justify-content-end pt-4 mt-3 border-top">
                        <button type="button" class="btn btn-light me-2" data-bs-dismiss="modal" style="border-radius: 50px; padding: 10px 25px;">Cancelar</button>
                        <button type="submit" class="btn btn-primary shadow" style="border-radius: 50px; padding: 10px 30px;">
                            <i class="fas fa-save me-2"></i> Guardar
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="importModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <div class="d-flex align-items-center">
                    <div class="bg-success bg-opacity-10 p-2 rounded-circle me-3 text-success">
                        <i class="fas fa-file-excel fs-4"></i>
                    </div>
                    <h5 class="modal-title">Importar Películas</h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-light border d-flex align-items-center mb-4">
                    <i class="fas fa-info-circle text-primary me-3 fs-4"></i>
                    <div>
                        <strong>Instrucciones:</strong> Sube un archivo Excel (.xlsx) con las columnas: 
                        Title, Duration, Format, Category, Status.
                        <a href="{{ asset('plantillas/plantilla_peliculas.xlsx') }}" class="text-decoration-none fw-bold ms-1">
                            Descargar plantilla
                        </a>
                    </div>
                </div>
                
                <form action="{{ route('peliculas.import') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="mb-4 text-center p-5 border-2 border-dashed rounded-3 bg-light">
                        <i class="fas fa-cloud-upload-alt fs-1 text-muted mb-3"></i>
                        <br>
                        <label for="file" class="btn btn-outline-primary rounded-pill">Seleccionar Archivo</label>
                        <input type="file" id="file" name="file" class="d-none" required accept=".xlsx, .xls, .csv" onchange="document.getElementById('fileName').textContent = this.files[0].name">
                        <p id="fileName" class="mt-2 text-muted fst-italic">Ningún archivo seleccionado</p>
                    </div>
                    
                    <div class="d-flex justify-content-end border-top pt-3">
                        <button type="button" class="btn btn-light me-2" data-bs-dismiss="modal" style="border-radius: 50px;">Cancelar</button>
                        <button type="submit" class="btn btn-success shadow" style="border-radius: 50px; padding: 8px 30px;">
                            <i class="fas fa-upload me-2"></i> Importar
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@stop

@section('footer')
    <div class="text-center text-muted">
        <small>Sistema de Gestión de Películas © {{ date('Y') }}</small>
    </div>
@stop

@section('js')
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
    // Cargar categorías en el modal
    $('#addMovieModal').on('show.bs.modal', function (event) {
        $.ajax({
            url: '{{ route('categorias.json') }}',
            type: 'GET',
            success: function(response) {
                var select = $('#categoria_id');
                select.empty();
                select.append('<option value="">Selecciona una categoría</option>');
                response.forEach(function(categoria) {
                    select.append('<option value="' + categoria.id + '">' + categoria.nombre + '</option>');
                });
            },
            error: function() {
                // Silencioso o alerta suave
                console.log('Error cargando categorías');
            }
        });
    });

    // Búsqueda en tiempo real (Console log según tu código original)
    $(document).ready(function() {
        $('#search').on('input', function() {
            var searchTerm = $(this).val();
            // Aquí puedes implementar lógica para filtrar la tabla vía JS o Ajax si lo deseas
            // Por ahora mantenemos tu lógica
            if (searchTerm.length >= 3) {
                 $.ajax({
                    url: '{{ route('peliculas.search') }}',
                    type: 'GET',
                    data: { term: searchTerm },
                    success: function(response) {
                        console.log(response.peliculas);
                    }
                });
            }
        });

        // SweetAlert para eliminar
        $('.delete-form').on('submit', function(e) {
            e.preventDefault();
            Swal.fire({
                title: '¿Estás seguro?',
                text: "¡No podrás revertir esta acción!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#e74a3b', // Rojo vivido
                cancelButtonColor: '#858796',
                confirmButtonText: 'Sí, eliminar',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    this.submit();
                }
            });
        });
    });
</script>
@stop
