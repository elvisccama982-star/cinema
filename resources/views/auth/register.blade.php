@extends('layouts.admin')

@section('title', 'Registrar Usuario - Horizontal Compacto')

@section('content')
@can('users.create')
<div class="container pt-5 pb-5">
    <div class="row justify-content-center"><div class="col-xl-10 col-lg-12"><div class="card shadow-lg border-0 rounded-xl"><div class="card-body p-4 p-md-5">
        <form method="POST" action="{{ route('register') }}" enctype="multipart/form-data" class="needs-validation" novalidate>@csrf
            @if ($errors->any())<div class="alert alert-danger alert-dismissible fade show shadow-sm"><button type="button" class="close" data-dismiss="alert">&times;</button><h5 class="alert-heading mb-2"><i class="fas fa-exclamation-triangle mr-2"></i>Por favor corrige los siguientes errores:</h5><ul class="mb-0 pl-3">@foreach ($errors->all() as $error)<li>{{ str_replace('validation.lowercase','El correo electrónico debe estar en minúsculas.',$error) }}</li>@endforeach</ul></div>@endif

            <div class="text-center mb-5"><div class="profile-upload-container-minimal mx-auto"><div id="profileImagePreview" class="profile-image-minimal mx-auto"><i class="fas fa-user profile-placeholder"></i><div class="profile-overlay-minimal"><i class="fas fa-camera"></i><div>Subir foto</div></div></div><input type="file" id="foto" name="foto" accept="image/*" class="d-none"></div><small class="text-muted mt-2 d-block">Haz clic para seleccionar (Máx. 2MB)</small></div>

            <div class="row"><div class="col-md-6 border-right pr-md-4"><h5 class="font-weight-bold text-muted-custom mb-4"><i class="fas fa-id-card mr-2 text-info"></i>Datos Personales</h5>
                <div class="form-group mb-4"><label for="name">Nombre Completo</label><input type="text" id="name" name="name" class="form-control form-control-minimal" value="{{ old('name') }}" required autofocus placeholder="Ingrese el nombre completo"><div class="invalid-feedback">Por favor, ingrese un nombre válido.</div></div>
                <div class="form-group mb-4 mb-md-0"><label for="email">Correo Electrónico</label><input type="email" id="email" name="email" class="form-control form-control-minimal" value="{{ old('email') }}" required placeholder="nombre@ejemplo.com"><div class="invalid-feedback">Por favor, ingrese un email válido.</div></div>
            </div><div class="col-md-6 pl-md-4 mt-4 mt-md-0"><h5 class="font-weight-bold text-muted-custom mb-4"><i class="fas fa-lock mr-2 text-info"></i>Credenciales</h5>
                <div class="form-group mb-4"><label for="password">Contraseña</label><div class="input-group"><input type="password" id="password" name="password" class="form-control form-control-minimal" required placeholder="Mínimo 8 caracteres"><div class="input-group-append"><button class="btn btn-light toggle-password" type="button"><i class="fas fa-eye text-info"></i></button></div></div></div>
                <div class="form-group"><label for="password_confirmation">Confirmar Contraseña</label><div class="input-group"><input type="password" id="password_confirmation" name="password_confirmation" class="form-control form-control-minimal" required placeholder="Repita la contraseña"><div class="input-group-append"><button class="btn btn-light toggle-password" type="button"><i class="fas fa-eye text-info"></i></button></div></div></div>
            </div></div>

            <hr class="my-5"><div class="form-group mb-5"><h5 class="font-weight-bold text-muted-custom mb-3 text-center"><i class="fas fa-user-shield text-success mr-2"></i>Seleccione el Rol</h5><div class="row justify-content-center">
                @foreach($roles as $role)<div class="col-md-5 col-sm-6 mb-3 mb-md-0"><div class="role-card-minimal {{ old('role','personal') === $role->name ? 'selected' : '' }}"><input type="radio" name="role" id="role-{{ $role->name }}" value="{{ $role->name }}" class="role-input-minimal" {{ old('role','personal') === $role->name ? 'checked' : '' }}><label for="role-{{ $role->name }}" class="role-label-minimal"><div><i class="fas {{ $role->name === 'super-admin' ? 'fa-crown text-warning' : 'fa-user-tie text-info' }} mr-2"></i><strong>{{ ucwords(str_replace(['-','_'],' ',$role->name)) }}</strong><small>{{ $roleDescriptions[$role->name] ?? 'Acceso según permisos.' }}</small></div><span class="role-check"><i class="fas fa-check-circle"></i></span></label></div></div>@endforeach
            </div></div>
            <div class="text-center mt-5"><button type="submit" class="btn btn-success btn-lg px-5 py-2 rounded-lg shadow submit-btn"><span class="btn-text"><i class="fas fa-save mr-2"></i>Guardar Usuario</span><span class="btn-spinner d-none"><i class="fas fa-circle-notch fa-spin"></i>Registrando...</span></button></div>
        </form>
    </div></div></div>
</div>
@endcan
@endsection

@section('css')
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"><style>
.rounded-xl{border-radius:1.5rem!important}.text-muted-custom{color:#555!important;font-size:.95rem}@media(min-width:768px){.border-right{border-right:1px solid #e9ecef!important}}.profile-upload-container-minimal{width:120px;height:120px;position:relative}.profile-image-minimal{width:100%;height:100%;border-radius:50%;background:#f8f9fa;display:flex;align-items:center;justify-content:center;overflow:hidden;border:4px solid #e9ecef;transition:.3s}.profile-image-minimal:hover{border-color:#28a745;transform:scale(1.05)}.profile-image-minimal img{width:100%;height:100%;object-fit:cover}.profile-placeholder{font-size:4rem;color:#adb5bd}.profile-overlay-minimal{position:absolute;inset:0;border-radius:50%;background:rgba(40,167,69,.7);color:#fff;display:flex;flex-direction:column;align-items:center;justify-content:center;opacity:0;transition:opacity .3s;cursor:pointer}.profile-image-minimal:hover .profile-overlay-minimal{opacity:1}.form-control-minimal{border:none;border-bottom:2px solid #e9ecef;border-radius:0;padding-left:0;transition:border-color .3s}.form-control-minimal:focus{border-color:#17a2b8;box-shadow:none}.role-card-minimal{background:#f8f9fa;border:2px solid #e9ecef;border-radius:.75rem;padding:.75rem;transition:.3s;cursor:pointer}.role-card-minimal:hover,.role-card-minimal.selected{border-color:#28a745;background:#f1fff5}.role-input-minimal{position:absolute;opacity:0}.role-label-minimal{display:flex;align-items:center;justify-content:space-between;width:100%;cursor:pointer;margin:0}.role-label-minimal strong{font-size:1rem;color:#333}.role-label-minimal small{display:block;margin:.35rem 0 0 1.5rem;color:#6c757d;font-size:.8rem}.role-check{color:#28a745;opacity:0}.selected .role-check{opacity:1}.submit-btn{transition:.2s}.submit-btn:hover{transform:translateY(-2px)}
</style>
@endsection

@section('js')
<script>$(function(){const form=document.querySelector('.needs-validation');$('#profileImagePreview').click(()=>$('#foto').click());$('#foto').change(function(){const f=this.files[0];if(!f)return;if(f.size>2*1024*1024){alert('La imagen no debe exceder los 2MB.');this.value='';return}const r=new FileReader();r.onload=e=>$('#profileImagePreview').html('<img src="'+e.target.result+'" alt="Vista previa"><div class="profile-overlay-minimal"><i class="fas fa-edit"></i><div>Cambiar foto</div></div>');r.readAsDataURL(f)});$('.role-card-minimal').click(function(){$('.role-card-minimal').removeClass('selected');$(this).addClass('selected').find('input').prop('checked',true)});$('.toggle-password').click(function(){const input=$(this).closest('.input-group').find('input')[0],icon=$(this).find('i');input.type=input.type==='password'?'text':'password';icon.toggleClass('fa-eye fa-eye-slash')});form.addEventListener('submit',function(e){if(!form.checkValidity()){e.preventDefault();e.stopPropagation()}else{$('.btn-text').addClass('d-none');$('.btn-spinner').removeClass('d-none');$('.submit-btn').prop('disabled',true)}form.classList.add('was-validated')})});</script>
@endsection
