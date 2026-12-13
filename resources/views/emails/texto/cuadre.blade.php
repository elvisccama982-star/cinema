Cuadre de caja · {{ $reportDate }}
{{ $estado['titulo'] }}{{ $estado['detalle'] ? ' - ' . $estado['detalle'] : '' }}
@if (filled($observacion))

Nota: {{ $observacion }}
@endif

Ingresos: S/ {{ number_format((float) $summary['total_ingresos'], 2) }}
Efectivo: S/ {{ number_format((float) $summary['efectivo'], 2) }}
Yape: S/ {{ number_format((float) $summary['yape'], 2) }}
Plin y otros: S/ {{ number_format((float) $summary['otros'], 2) }}

@foreach ($rows as $row)
{{ $row['ticket_codigo'] }} · {{ $row['responsable_apertura'] }}
Ingresos S/ {{ number_format((float) $row['total_ingresos'], 2) }} · Esperado S/ {{ number_format((float) $row['saldo_esperado_efectivo'], 2) }} · {{ $row['monto_contado'] !== null ? 'Contado S/ ' . number_format((float) $row['monto_contado'], 2) . ' · Diferencia S/ ' . number_format((float) $row['diferencia'], 2) : 'Sin arqueo' }}
@endforeach

Enviado por {{ $sentBy }}

--
{{ \App\Models\CompanySetting::current()->display_name }} · Correo automático, no respondas a este mensaje.
