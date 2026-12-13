Historial de accesos · {{ $rangeLabel }}
@if (filled($observacion))

Nota: {{ $observacion }}
@endif

Eventos: {{ $summary['eventos'] }}
Ingresos: {{ $summary['ingresos'] }}
Cierres: {{ $summary['cierres'] }}
Fallidos: {{ $summary['fallidos'] }}
Bloqueos: {{ $summary['bloqueos'] }}

@foreach ($rows as $row)
{{ $row['fecha'] }} · {{ $row['evento'] }} · {{ $row['usuario'] }} · {{ $row['estado'] }}
@endforeach

Enviado por {{ $sentBy }}

--
{{ \App\Models\CompanySetting::current()->display_name }} · Correo automático, no respondas a este mensaje.
