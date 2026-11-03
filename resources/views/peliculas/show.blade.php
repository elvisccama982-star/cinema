@extends('layouts.admin')

@section('title', 'Ficha Técnica: ' . $pelicula->titulo)

@section('content')
{{-- Contenedor Full Width para efecto inmersivo --}}
<div class="movie-pro-container animate__animated animate__fadeIn">
    
    {{-- 1. HERO SECTION (Encabezado con imagen de fondo) --}}
    <div class="movie-backdrop" style="background-image: url('{{ $pelicula->imagen_estreno_url ?: asset('imagenes/default-backdrop.jpg') }}')">
        <div class="backdrop-overlay"></div>
        
        <div class="backdrop-content container-fluid">
            <div class="row align-items-end">
                {{-- Póster --}}
                <div class="col-md-3 col-lg-2 mb-n5 d-none d-md-block">
                    <div class="poster-wrapper-pro shadow-lg">
                        <img src="{{ $pelicula->imagen_estreno_url ?: asset('imagenes/logo3.png') }}" 
                             alt="{{ $pelicula->titulo }}" class="img-fluid rounded">
                    </div>
                </div>
                
                {{-- Información Principal sobre el Backdrop --}}
                <div class="col-md-9 col-lg-10 text-white pb-3 pl-md-5">
                    <div class="d-flex align-items-center mb-2 flex-wrap gap-2">
                        <span class="badge-category">{{ optional($pelicula->categoria)->nombre ?? 'Sin categoria' }}</span>
                        <span class="meta-item"><i class="far fa-clock"></i> {{ floor($pelicula->duracion / 60) }}h {{ $pelicula->duracion % 60 }}min</span>
                        <span class="badge-apt-pro">APT</span>
                    </div>
                    <h1 class="movie-title-pro">{{ strtoupper($pelicula->titulo) }}</h1>
                    <div class="price-tag-pro mt-2 shadow-sm">
                        <span class="label">CATALOGO</span>
                        <span class="value" style="font-size: 1.1rem;">{{ strtoupper($pelicula->estado_operativo_label) }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- 2. CUERPO DE DETALLES --}}
    <div class="container-fluid movie-content-wrapper pt-5 pb-5">
        <div class="row">
            
            {{-- Columna Izquierda: Sinopsis y Especificaciones --}}
            <div class="col-lg-8 pr-lg-5">
                {{-- Sinopsis --}}
                <div class="content-block mb-5">
                    <h3 class="section-title-pro">Sinopsis</h3>
                    <p class="synopsis-text-pro">
                        {{ $pelicula->sinopsis ?: 'Disfruta esta pelicula en nuestra cartelera con una experiencia pensada para una funcion comoda y envolvente.' }}
                    </p>
                </div>

                {{-- Especificaciones Técnicas (Grid de 2x2 optimizado) --}}
                <div class="content-block mt-4">
                    <h4 class="section-title-sm-pro mb-4">Especificaciones Técnicas</h4>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <div class="tech-item-pro">
                                <div class="icon-circle"><i class="fas fa-language"></i></div>
                                <div class="tech-data">
                                    <span class="tech-label">IDIOMA</span>
                                    <span class="tech-value">Espanol (Latino)</span>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <div class="tech-item-pro">
                                <div class="icon-circle"><i class="fas fa-tv"></i></div>
                                <div class="tech-data">
                                    <span class="tech-label">RESOLUCION</span>
                                    <span class="tech-value">4K Ultra HD</span>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <div class="tech-item-pro">
                                <div class="icon-circle"><i class="fas fa-closed-captioning"></i></div>
                                <div class="tech-data">
                                    <span class="tech-label">SUBTITULOS</span>
                                    <span class="tech-value">Ingles disponible</span>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <div class="tech-item-pro">
                                <div class="icon-circle"><i class="fas fa-compact-disc"></i></div>
                                <div class="tech-data">
                                    <span class="tech-label">FORMATO BASE</span>
                                    <span class="tech-value"><span class="badge-format">{{ strtoupper($pelicula->formato) }}</span></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Columna Derecha: Sidebar de Disponibilidad y Acciones --}}
            <div class="col-lg-4 mt-5 mt-lg-0">
                <div class="sidebar-block-pro shadow-sm">
                    <h5 class="label-green-pro mb-3 text-uppercase">Disponible en salas</h5>
                    <div class="d-flex flex-wrap gap-2 mb-4">
                        @foreach (['REGULAR', '3D', '2D', 'PRIME', 'XTREME'] as $etiquetaSala)
                            <span class="tag-sala">{{ $etiquetaSala }}</span>
                        @endforeach
                    </div>

                    <div class="audit-info-pro">
                        <div class="d-flex justify-content-between">
                            <span>REGISTRADO:</span>
                            <strong>{{ $pelicula->created_at->format('d/m/Y') }}</strong>
                        </div>
                        <div class="d-flex justify-content-between mt-1">
                            <span>ÚLT. MODIF:</span>
                            <strong>{{ $pelicula->updated_at->diffForHumans() }}</strong>
                        </div>
                    </div>

                    @if ($pelicula->alquilerActivo)
                        <div class="movie-active-rental mt-3 p-3">
                            <div class="d-flex align-items-center justify-content-between mb-2 movie-active-rental__heading">
                                <strong>
                                    <i class="fas fa-door-open mr-1"></i> Servicio activo
                                </strong>
                                <span class="movie-active-rental__id">
                                    #{{ $pelicula->alquilerActivo->id }}
                                </span>
                            </div>
                            <div class="movie-active-rental__room">
                                Sala {{ $pelicula->alquilerActivo->sala?->nombre ?: $pelicula->alquilerActivo->sala?->id ?: 'sin sala' }}
                            </div>
                            <div class="movie-active-rental__meta">
                                Cliente: {{ $pelicula->alquilerActivo->clienteRegistro?->nombre_completo ?: $pelicula->alquilerActivo->cliente ?: 'Sin cliente' }}
                            </div>
                            <div class="movie-active-rental__meta">
                                Horario: {{ $pelicula->alquilerActivo->hora_entrada }} - {{ $pelicula->alquilerActivo->hora_salida }}
                            </div>
                            <div class="movie-active-rental__meta">
                                Responsable: {{ $pelicula->alquilerActivo->registradoPor?->name ?: 'Sistema' }}
                            </div>
                            @php($consumoActivo = $pelicula->alquilerActivo->consumoProductos())
                            @if ($consumoActivo->isNotEmpty())
                                <div class="movie-active-rental__meta">
                                    Productos:
                                    {{ $consumoActivo->pluck('nombre')->take(3)->implode(', ') }}
                                    @if ($consumoActivo->count() > 3)
                                        +{{ $consumoActivo->count() - 3 }} más
                                    @endif
                                    · S/ {{ number_format($consumoActivo->sum('subtotal'), 2) }}
                                </div>
                            @endif
                        </div>
                    @endif

                    {{-- Panel de Botones --}}
                    <div class="action-panel-pro mt-4">
                        <a href="{{ route('peliculas.edit', $pelicula) }}" class="btn btn-green-main btn-block btn-lg mb-3 shadow-sm">
                            <i class="fas fa-edit mr-2"></i> EDITAR PELÍCULA
                        </a>
                        <div class="row no-gutters">
                            <div class="col-6 pr-1">
                                <a href="{{ route('peliculas.index') }}" class="btn btn-outline-secondary btn-block">
                                    <i class="fas fa-list mr-1"></i> Listado
                                </a>
                            </div>
                            <div class="col-6 pl-1">
                                <button id="deleteBtn" class="btn btn-outline-danger btn-block">
                                    <i class="fas fa-trash-alt mr-1"></i> Eliminar
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@stop

@section('css')
<style>
    /* Reset de márgenes de AdminLTE para Full Width */
    .content-wrapper { background: var(--hp-surface-2) !important; }
    .content { padding: 0 !important; }
    
    :root {
        --green-cine: #28a745;
        --blue-dark: #003366;
    }

    .movie-pro-container { font-family: 'Segoe UI', Roboto, sans-serif; }

    /* Hero Section */
    .movie-backdrop {
        position: relative;
        height: 48vh;
        background-size: cover;
        background-position: center;
        display: flex;
        align-items: flex-end;
    }
    .backdrop-overlay {
        position: absolute;
        top: 0; left: 0; right: 0; bottom: 0;
        background: linear-gradient(to top, rgba(0,0,0,1) 5%, rgba(0,0,0,0.4) 100%);
    }
    .backdrop-content { position: relative; z-index: 2; width: 100%; padding-bottom: 30px; }

    .movie-title-pro { font-size: 3.8rem; font-weight: 900; color: #fff; line-height: 1; letter-spacing: -1px; }
    .badge-category { background: var(--green-cine); color: #fff; padding: 5px 14px; border-radius: 4px; font-weight: bold; font-size: 0.85rem; }
    .meta-item { color: rgba(255,255,255,0.8); margin: 0 10px; font-size: 0.95rem; }
    .badge-apt-pro { border: 1px solid rgba(255,255,255,0.5); padding: 2px 8px; border-radius: 4px; color: #fff; font-size: 0.8rem; }

    .price-tag-pro { display: inline-flex; align-items: center; background: rgba(255,255,255,0.15); padding: 8px 18px; border-radius: 10px; border: 1px solid rgba(255,255,255,0.2); backdrop-filter: blur(5px); }
    .price-tag-pro .label { color: var(--green-cine); font-weight: 900; margin-right: 12px; font-size: 0.85rem; }
    .price-tag-pro .value { color: #fff; font-size: 1.8rem; font-weight: 800; }

    /* Especificaciones Técnicas */
    .section-title-sm-pro { color: var(--green-cine); font-weight: 800; font-size: 1.2rem; letter-spacing: 0.5px; }
    .tech-item-pro {
        display: flex;
        align-items: center;
        background: var(--hp-surface);
        padding: 18px;
        border-radius: 12px;
        border: 1px solid #edf2f7;
        height: 100%;
        transition: all 0.3s ease;
    }
    .tech-item-pro:hover { box-shadow: 0 5px 15px rgba(0,0,0,0.05); transform: translateY(-2px); }
    .icon-circle {
        width: 48px; height: 48px;
        background: #eafaf1; color: var(--green-cine);
        border-radius: 50%;
        display: flex; align-items: center; justify-content: center;
        font-size: 1.3rem; margin-right: 15px; flex-shrink: 0;
    }
    .tech-data { display: flex; flex-direction: column; }
    .tech-label { font-size: 0.7rem; font-weight: 800; color: #a0aec0; letter-spacing: 0.8px; margin-bottom: 2px; }
    .tech-value { font-size: 1rem; font-weight: 700; color: var(--hp-ink); }
    .badge-format { background: var(--green-cine); color: #fff; padding: 2px 8px; border-radius: 4px; font-size: 0.8rem; }

    /* Sinopsis */
    .section-title-pro { font-weight: 800; color: var(--blue-dark); font-size: 1.8rem; }
    .synopsis-text-pro { font-size: 1.05rem; color: #4a5568; line-height: 1.7; text-align: justify; }

    /* Sidebar */
    .sidebar-block-pro { background: var(--hp-surface); padding: 30px; border-radius: 16px; border: 1px solid #edf2f7; }
    .label-green-pro { color: var(--green-cine); font-weight: 900; font-size: 0.85rem; letter-spacing: 1px; }
    .tag-sala { border: 1.5px solid var(--hp-border); padding: 5px 12px; border-radius: 6px; font-size: 0.8rem; font-weight: 800; color: var(--blue-dark); margin-right: 5px; margin-bottom: 5px; }
    .audit-info-pro { font-size: 0.85rem; color: var(--hp-muted); border-top: 1px solid #edf2f7; padding-top: 20px; }

    /* Botones */
    .btn-green-main { background-color: var(--green-cine); color: #fff; border: none; font-weight: bold; }
    .btn-green-main:hover { background-color: #218838; color: #fff; }

    .poster-wrapper-pro { border: 5px solid #fff; border-radius: 12px; overflow: hidden; }
    .gap-2 { gap: 0.5rem; }

    @media (max-width: 768px) {
        .movie-title-pro { font-size: 2.5rem; }
    }
</style>
@endsection

@section('js')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    const hpMovieColor = (name, fallback) => getComputedStyle(document.documentElement).getPropertyValue(name).trim() || fallback;

    document.getElementById('deleteBtn').addEventListener('click', function() {
        Swal.fire({
            title: '¿ELIMINAR PELÍCULA?',
            text: "Esta acción no se puede deshacer y retirará la película del inventario.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: hpMovieColor('--hp-danger', '#dc4c5d'),
            cancelButtonColor: hpMovieColor('--hp-muted', '#64748b'),
            confirmButtonText: 'SÍ, ELIMINAR',
            cancelButtonText: 'CANCELAR'
        }).then((result) => {
            if (result.isConfirmed) {
                const codigo = prompt('Ingresa el codigo de administrador:');
                if (!codigo) {
                    Swal.fire('Codigo requerido', 'Debes ingresar el codigo admin.', 'warning');
                    return;
                }

                fetch('{{ route('peliculas.eliminar', $pelicula->id) }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ codigo_admin: codigo })
                })
                .then(async response => {
                    const data = await response.json();
                    if (!response.ok) {
                        throw new Error(data.error || 'Error al eliminar.');
                    }

                    Swal.fire('Eliminado', data.success, 'success').then(() => {
                        window.location.href = '{{ route('peliculas.index') }}';
                    });
                })
                .catch(error => {
                    Swal.fire('Error', error.message || 'Error en la peticion.', 'error');
                });
            }
        });
    });
</script>
@stop
