@extends('layouts.admin')

@section('title', 'Usuarios Registrados')

@section('css')
<style>
    :root {
        --primary-color: #4e73df;
        --primary-light: #e8f0fe;
        --text-muted: #858796;
        --text-dark: #3a3b45;
        --bg-light: #f8f9fc;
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
    }

    .page-title {
        font-size: 1.5rem;
        font-weight: 700;
        color: var(--text-dark);
        margin: 0;
    }

    /* --- Filtros visuales --- */
    .filters-container {
        padding: 15px 30px;
        display: flex;
        gap: 15px;
        flex-wrap: wrap;
        border-bottom: 1px dashed #f0f2f5;
    }

    .filter-pill {
        display: inline-flex;
        align-items: center;
        padding: 8px 16px;
        border-radius: 50px;
        font-size: 0.85rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.2s;
        border: 1px solid #e3e6f0;
        background: white;
        color: var(--text-muted);
    }

    .filter-pill.active {
        background: var(--primary-light);
        color: var(--primary-color);
        border-color: var(--primary-light);
    }

    .filter-pill .badge-count {
        background: var(--primary-color);
        color: white;
        border-radius: 50%;
        padding: 2px 6px;
        font-size: 10px;
        margin-left: 8px;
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
    }

    .table-modern tbody td {
        padding: 20px 15px;
        vertical-align: middle;
        color: var(--text-dark);
        border-bottom: 1px solid #f8f9fc;
        font-size: 0.95rem;
    }

    /* --- Imagen de Perfil --- */
    .profile-image {
        width: 45px;
        height: 45px;
        border-radius: 12px;
        object-fit: cover;
        box-shadow: 0 4px 10px rgba(0,0,0,0.1);
    }

    .profile-image-placeholder {
        width: 45px;
        height: 45px;
        border-radius: 12px;
        background-color: var(--primary-light);
        color: var(--primary-color);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.2rem;
    }

    /* --- BOTONES DE ACCIÓN VIVOS --- */
    .actions-cell {
        display: flex;
        gap: 10px;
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
    }

    .btn-action-vivid:hover { transform: translateY(-3px) scale(1.1); }
    .btn-edit-vivid { background-color: #f6c23e; box-shadow: 0 4px 10px rgba(246, 194, 62, 0.3); }
    .btn-delete-vivid { background-color: #c52323; box-shadow: 0 4px 10px rgba(231, 74, 59, 0.3); }
    .btn-whatsapp-vivid { background-color: #25D366; box-shadow: 0 4px 10px rgba(37, 211, 102, 0.3); }

    /* --- Toggles --- */
    .toggle-switch { position: relative; display: inline-block; width: 40px; height: 22px; }
    .toggle-switch input { opacity: 0; width: 0; height: 0; }
    .toggle-slider { position: absolute; cursor: pointer; top: 0; left: 0; right: 0; bottom: 0; background-color: #e3e6f0; transition: .4s; border-radius: 34px; }
    .toggle-slider:before { position: absolute; content: ""; height: 16px; width: 16px; left: 3px; bottom: 3px; background-color: white; transition: .4s; border-radius: 50%; box-shadow: 0 2px 4px rgba(0,0,0,0.2); }
    input:checked + .toggle-slider { background-color: #25D366; }
    input:checked + .toggle-slider:before { transform: translateX(18px); }

    .status-badge { padding: 5px 12px; border-radius: 30px; font-size: 0.75rem; font-weight: 700; display: inline-flex; align-items: center; gap: 5px; }
    .status-active { background-color: #d1e7dd; color: #0f5132; }
    .status-inactive { background-color: #f8d7da; color: #721c24; }
    .status-super { background-color: #e2d9f3; color: #6f42c1; }

    /* Modal Styling */
    .modal-content { border: none; border-radius: 20px; box-shadow: 0 10px 40px rgba(0,0,0,0.1); }
    .modal-header { background: var(--primary-color); color: white; border-radius: 20px 20px 0 0; border: none; }
</style>
@stop

@section('content')
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<div class="container-fluid pt-4">
    @can('crear peliculas')
    <div class="card card-modern">
        <div class="card-header-modern">
            <h1 class="page-title">Usuarios Registrados</h1>
        </div>

        <div class="filters-container">
            <div class="filter-pill active">
                Todos <span class="badge-count">{{ $usuarios->count() }}</span>
            </div>
            <div class="filter-pill">Activos</div>
            <div class="filter-pill">Inactivos</div>
            <div class="filter-pill">Super Admins</div>
        </div>

        <div class="card-body p-0">
            {{-- ALERTAS DE ÉXITO --}}
            @if (session('success'))
                <div class="alert alert-success alert-dismissible fade show m-4" style="border-radius: 15px; border:none; background: #d1e7dd; color: #0f5132;">
                    <i class="fas fa-check-circle mr-2"></i> {{ session('success') }}
                    <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
                </div>
            @endif

            {{-- ALERTAS DE ERROR (CÓDIGO INCORRECTO / PERMISOS) --}}
            @if ($errors->any())
                <div class="alert alert-danger alert-dismissible fade show m-4" style="border-radius: 15px; border:none; background: #f8d7da; color: #721c24;">
                    <i class="fas fa-exclamation-triangle mr-2"></i> {{ $errors->first() }}
                    <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
                </div>
            @endif

            <div class="table-responsive">
                <table class="table table-modern">
                    <thead>
                        <tr>
                            <th class="text-center" style="width: 80px;">ID</th>
                            <th class="text-center" style="width: 100px;">Perfil</th>
                            <th>Información de Usuario</th>
                            <th>Fecha Registro</th>
                            <th class="text-center">Estado</th>
                            <th class="text-center">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($usuarios as $usuario)
                            <tr>
                                <td class="text-center text-muted font-weight-bold">{{ $usuario->id }}</td>
                                <td class="text-center">
                                    @if($usuario->foto)
                                        <img src="{{ asset('storage/' . $usuario->foto) }}" class="profile-image" alt="Foto">
                                    @else
                                        <div class="profile-image-placeholder mx-auto"><i class="fas fa-user"></i></div>
                                    @endif
                                </td>
                                <td>
                                    <div style="font-weight: 700; font-size: 1rem;">{{ $usuario->name }}</div>
                                    <div style="color: var(--text-muted); font-size: 0.85rem;">{{ $usuario->email }}</div>
                                </td>
                                <td style="color: var(--text-muted);">
                                    <i class="far fa-calendar-alt mr-1"></i> {{ $usuario->created_at->format('d/m/Y') }}
                                </td>
                                <td class="text-center">
                                    <div class="d-flex flex-column align-items-center">
                                        @if($usuario->hasRole('super-admin'))
                                            <span class="status-badge status-super">Super Admin</span>
                                        @else
                                            <div class="toggle-container mb-1">
                                                <label class="toggle-switch">
                                                    <input type="checkbox" id="switch-{{ $usuario->id }}" onchange="cambiarEstadoUsuario({{ $usuario->id }})" {{ $usuario->activo ? 'checked' : '' }}>
                                                    <span class="toggle-slider"></span>
                                                </label>
                                            </div>
                                            <span class="toggle-status {{ $usuario->activo ? 'status-active' : 'status-inactive' }} status-badge">
                                                {{ $usuario->activo ? 'Activo' : 'Inactivo' }}
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    <div class="actions-cell">
                                        <a href="{{ route('usuarios.edit', $usuario->id) }}" class="btn-action-vivid btn-edit-vivid" title="Editar">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        
                                      @if(!$usuario->hasRole('super-admin'))
<form action="{{ route('usuarios.destroy', $usuario->id) }}" method="POST" class="d-inline">
    @csrf
    @method('DELETE')

    <button 
        type="button" 
        class="btn-action-vivid btn-delete-vivid" 
        onclick="confirmarEliminacion(this)"
        data-name="{{ $usuario->name }}"
        title="Eliminar usuario"
    >
        <i class="fas fa-trash"></i>
    </button>

</form>
@endif
                                        
                                        <button class="btn-action-vivid btn-whatsapp-vivid" data-toggle="modal" data-target="#whatsappModal" 
                                                data-username="{{ $usuario->name }}" data-useremail="{{ $usuario->email }}" 
                                                data-userdate="{{ $usuario->created_at->format('d/m/Y') }}"
                                                data-userpassword="{{ $usuario->password_temp ?? 'P@ssw0rdT3mp' }}" title="WhatsApp">
                                            <i class="fab fa-whatsapp"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="d-flex justify-content-center py-4">
                {{ $usuarios->links('pagination::bootstrap-4') }}
            </div>
        </div>
    </div>
    @endcan
</div>

{{-- MODAL WHATSAPP --}}
<div class="modal fade" id="whatsappModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title font-weight-bold"><i class="fab fa-whatsapp mr-2"></i> Enviar Credenciales</h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body p-4">
                <div class="form-group">
                    <label class="font-weight-bold text-dark">Número de WhatsApp</label>
                    <div class="input-group">
                        <div class="input-group-prepend"><span class="input-group-text border-0 bg-light font-weight-bold">+51</span></div>
                        <input type="text" class="form-control bg-light" id="phoneNumber" placeholder="987654321" maxlength="9">
                    </div>
                </div>
                <div class="form-group">
                    <label class="font-weight-bold text-dark">Mensaje</label>
                    <textarea class="form-control" id="messageText" rows="6" style="background: #f8f9fc;"></textarea>
                </div>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-light" data-dismiss="modal" style="border-radius: 20px;">Cancelar</button>
                <button type="button" class="btn btn-success" onclick="enviarWhatsApp()" style="border-radius: 20px; background: #25D366; border: none;">Enviar Mensaje</button>
            </div>
        </div>
    </div>
</div>
@stop

@section('js')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
    /**
     * CONFIRMACIÓN DE ELIMINACIÓN CON CÓDIGO ADMIN
     */
   function confirmarEliminacion(button) {
    const form = button.closest('form');
    const nombre = button.getAttribute('data-name') || 'este usuario';

    Swal.fire({
        html: `
            <div style="text-align:center; padding:10px 20px;">
                
                <div style="
                    width:80px;
                    height:80px;
                    background:linear-gradient(135deg,#ff6b6b,#e74a3b);
                    border-radius:50%;
                    display:flex;
                    align-items:center;
                    justify-content:center;
                    margin:0 auto 20px auto;
                    box-shadow:0 10px 25px rgba(199, 182, 180, 0.3);
                ">
                    <i class="fas fa-trash" style="color:white; font-size:32px;"></i>
                </div>

                <h3 style="font-weight:700; color:#2d3436; margin-bottom:10px;">
                    Eliminar usuario
                </h3>

                <p style="color:#636e72; font-size:0.95rem;">
                    ¿Seguro que deseas eliminar a 
                    <strong>${nombre}</strong>?
                </p>

                <p style="color:#b2bec3; font-size:0.85rem; margin-bottom:20px;">
                    Esta acción no se puede deshacer
                </p>

                <input type="password" id="codigoAdmin" 
                    placeholder="🔐 Código de administrador"
                    style="
                        width:100%;
                        padding:12px;
                        border-radius:12px;
                        border:1px solid #dfe6e9;
                        outline:none;
                        text-align:center;
                        font-size:14px;
                        margin-top:10px;
                    ">
            </div>
        `,
        showCancelButton: true,
        confirmButtonText: 'Eliminar',
        cancelButtonText: 'Cancelar',
        focusConfirm: false,
        buttonsStyling: false,

        customClass: {
            popup: 'shadow-lg',
            confirmButton: 'btn btn-danger px-4 py-2 mx-2',
            cancelButton: 'btn btn-light px-4 py-2 mx-2'
        },

        preConfirm: () => {
            const codigo = document.getElementById('codigoAdmin').value;
            if (!codigo) {
                Swal.showValidationMessage('Ingresa el código 🔐');
            }
            return codigo;
        }

    }).then((result) => {
        if (result.isConfirmed) {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'codigo_admin';
            input.value = result.value;

            form.appendChild(input);
            form.submit();
        }
    });
}
    /**
     * CAMBIO DE ESTADO (TOGGLE)
     */
    function cambiarEstadoUsuario(id) {
        let switchElement = document.getElementById(`switch-${id}`);
        let estado = switchElement.checked ? 1 : 0;
        let statusElement = switchElement.closest('.d-flex').querySelector('.toggle-status');

        fetch(`/usuarios/${id}/estado`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ activo: estado })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                statusElement.textContent = estado ? 'Activo' : 'Inactivo';
                statusElement.className = `toggle-status ${estado ? 'status-active' : 'status-inactive'} status-badge`;
                Swal.mixin({toast: true, position: 'top-end', showConfirmButton: false, timer: 3000})
                    .fire({icon: 'success', title: 'Estado actualizado correctamente'});
            } else {
                Swal.fire('Error', data.message || 'No se pudo cambiar el estado', 'error');
                switchElement.checked = !estado;
            }
        })
        .catch(() => {
            Swal.fire('Error', 'Error de red', 'error');
            switchElement.checked = !estado;
        });
    }

    /**
     * WHATSAPP LOGIC
     */
   /**
 * WHATSAPP LOGIC
 */
$('#whatsappModal').on('show.bs.modal', function (event) {
    var button = $(event.relatedTarget);

    var msg = `Hola ${button.data('username')} 👋,

Te damos la bienvenida a *Cinestación* 🎬

📦 Tus datos de acceso han sido generados correctamente:

👤 Usuario: ${button.data('useremail')}
🔑 Contraseña: ${button.data('userpassword')}
📅 Fecha de registro: ${button.data('userdate')}

⚠️ Por seguridad, te recomendamos cambiar tu contraseña después de iniciar sesión.

¡Gracias por confiar en nosotros! 🚀`;

    $('#messageText').val(msg);
});

    function enviarWhatsApp() {
        var phone = $('#phoneNumber').val();
        var msg = encodeURIComponent($('#messageText').val());
        if (phone.length === 9) {
            window.open(`https://wa.me/51${phone}?text=${msg}`, '_blank');
            $('#whatsappModal').modal('hide');
        } else {
            Swal.fire('Error', 'Ingrese un número de 9 dígitos', 'error');
        }
    }
</script>
@stop
