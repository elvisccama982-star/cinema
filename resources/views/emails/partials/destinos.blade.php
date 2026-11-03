{{-- Correos usados antes en este envío, como sugerencias del campo de destino --}}
<datalist id="destinos-correo">
    @foreach (\App\Support\MailDelivery::destinosRecientes($accion) as $destino)
        <option value="{{ $destino }}"></option>
    @endforeach
</datalist>
