Alertas operativas
{{ $estado['titulo'] }}{{ $estado['detalle'] ? ' - ' . $estado['detalle'] : '' }}
@if (filled($observacion))

Nota: {{ $observacion }}
@endif

Vencidos: {{ $summary['vencidos'] }}
Por vencer: {{ $summary['por_vencer'] }}
Stock bajo: {{ $summary['stock_bajo'] }}
Cajas extendidas: {{ $summary['caja_extensa'] }}
Permisos altos: {{ $summary['permisos_altos'] }}
Usuarios inactivos: {{ $summary['inactivos'] }}

Enviado por {{ $sentBy }}

--
{{ \App\Models\CompanySetting::current()->display_name }} · Correo automático, no respondas a este mensaje.
