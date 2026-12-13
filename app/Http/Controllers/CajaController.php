<?php

namespace App\Http\Controllers;

use App\Mail\DailyCashReportMail;
use App\Models\Caja;
use App\Models\CompanySetting;
use App\Models\Cobro;
use App\Models\Venta;
use App\Support\AdminCodeGuard;
use App\Support\AuditLogger;
use App\Support\CajaGuard;
use App\Support\MailDelivery;
use App\Support\MailConfigurationGuard;
use App\Support\PdfBranding;
use App\Support\TicketCode;
use App\Support\TicketPdf;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use App\Support\ExcelConDiseno;

class CajaController extends Controller
{
    private const DIFFERENCE_REQUIRES_NOTE = 5.00;

    protected const DENOMINACIONES = [
        'billete_200' => ['label' => 'Billete S/ 200', 'value' => 200.00],
        'billete_100' => ['label' => 'Billete S/ 100', 'value' => 100.00],
        'billete_50' => ['label' => 'Billete S/ 50', 'value' => 50.00],
        'billete_20' => ['label' => 'Billete S/ 20', 'value' => 20.00],
        'billete_10' => ['label' => 'Billete S/ 10', 'value' => 10.00],
        'moneda_5' => ['label' => 'Moneda S/ 5', 'value' => 5.00],
        'moneda_2' => ['label' => 'Moneda S/ 2', 'value' => 2.00],
        'moneda_1' => ['label' => 'Moneda S/ 1', 'value' => 1.00],
        'moneda_050' => ['label' => 'Moneda S/ 0.50', 'value' => 0.50],
        'moneda_020' => ['label' => 'Moneda S/ 0.20', 'value' => 0.20],
        'moneda_010' => ['label' => 'Moneda S/ 0.10', 'value' => 0.10],
    ];

    public function apertura()
    {
        $this->requireAnyPermission(['cash.view', 'cash.open']);

        $cajaAbierta = CajaGuard::cajaAbierta();
        $historial = Caja::with(['usuarioApertura', 'usuarioCierre'])
            ->latest('fecha_apertura')
            ->take(15)
            ->get();

        $resumenAbierto = $cajaAbierta ? $this->calcularResumenCaja($cajaAbierta) : null;

        return view('caja.apertura', compact('cajaAbierta', 'historial', 'resumenAbierto'));
    }

    public function guardarApertura(Request $request)
    {
        $this->requireAnyPermission(['cash.open']);

        $rules = [
            'monto_apertura' => 'required|numeric|min:0',
            'observacion_apertura' => 'nullable|string|max:1000',
        ];

        if (auth()->user()?->hasRole('super-admin')) {
            $rules['codigo_admin'] = 'required|string';
        }

        $request->validate($rules);

        if (auth()->user()?->hasRole('super-admin') && ! AdminCodeGuard::validate($request->codigo_admin)) {
            return redirect()->route('caja.apertura')
                ->with('error', AdminCodeGuard::errorMessage())
                ->withInput();
        }

        $cajaAbierta = CajaGuard::cajaAbierta();
        if ($cajaAbierta) {
            return redirect()->route('caja.apertura')
                ->with('error', 'Ya tienes una caja abierta. Primero debes cerrarla antes de iniciar otra.');
        }

        $caja = $this->registrarApertura((float) $request->monto_apertura, $request->observacion_apertura);

        return redirect()->route('caja.cierre')
            ->with('success', 'Caja aperturada correctamente.')
            ->with('ticket_caja_id', $caja->id);
    }

    /** Crea la caja del usuario actual y deja constancia en la auditoría. */
    protected function registrarApertura(float $monto, ?string $observacion): Caja
    {
        $caja = Caja::create([
            'user_id' => auth()->id(),
            'monto_apertura' => $monto,
            'monto_cierre' => null,
            'total_cobros' => 0,
            'total_ventas' => 0,
            'total_ingresos' => 0,
            'ingresos_efectivo' => 0,
            'ingresos_yape' => 0,
            'ingresos_otros' => 0,
            'ingresos_sin_metodo' => 0,
            'diferencia' => 0,
            'saldo_esperado_efectivo' => $monto,
            'fecha_apertura' => Carbon::now('America/Lima'),
            'fecha_cierre' => null,
            'estado' => 'abierta',
            'observacion_apertura' => $observacion,
            'observacion_cierre' => null,
        ]);

        AuditLogger::log(
            'cash.opened',
            $caja,
            [
                'monto_apertura' => (float) $caja->monto_apertura,
                'override_super_admin' => (bool) auth()->user()?->hasRole('super-admin'),
            ],
            auth()->user()?->hasRole('super-admin')
                ? 'Aperturo una nueva caja con validacion excepcional.'
                : 'Aperturo una nueva caja.'
        );

        return $caja;
    }

    public function cierre()
    {
        $this->requireAnyPermission(['cash.close']);

        $cajaAbierta = CajaGuard::cajaAbierta();
        if (! $cajaAbierta) {
            return redirect()->route('caja.apertura')
                ->with('error', 'No tienes una caja abierta para cerrar.');
        }

        $resumen = $this->calcularResumenCaja($cajaAbierta);
        $puedeCerrarCaja = $this->puedeCerrarCaja($cajaAbierta);
        $historial = Caja::with(['usuarioApertura', 'usuarioCierre'])
            ->where('estado', 'cerrada')
            ->latest('fecha_cierre')
            ->take(15)
            ->get();

        $denominaciones = self::DENOMINACIONES;
        $arqueoDetalle = $this->normalizarArqueoDetalle($cajaAbierta->arqueo_detalle ?? null);

        return view('caja.cierre', compact('cajaAbierta', 'resumen', 'historial', 'denominaciones', 'arqueoDetalle', 'puedeCerrarCaja'));
    }

    public function guardarCierre(Request $request)
    {
        $this->requireAnyPermission(['cash.close']);

        $request->validate([
            'observacion_cierre' => 'nullable|string|max:1000',
            'arqueo' => 'required|array',
        ]);

        $request->validate($this->reglasArqueo());

        $cajaAbierta = CajaGuard::cajaAbierta();
        if (! $cajaAbierta) {
            return redirect()->route('caja.apertura')
                ->with('error', 'No tienes una caja abierta para cerrar.');
        }

        if (! $this->puedeCerrarCaja($cajaAbierta)) {
            return redirect()->route('caja.cierre')
                ->with('error', 'Solo el usuario que aperturó esta caja puede hacer el cuadre y cierre.');
        }

        $resumen = $this->calcularResumenCaja($cajaAbierta);
        $arqueoDetalle = $this->construirArqueoDetalle($request->input('arqueo', []));
        $montoCierre = (float) $arqueoDetalle['total'];
        $diferencia = $montoCierre - $resumen['saldo_esperado_efectivo'];

        if (round($diferencia, 2) !== 0.0) {
            return redirect()->route('caja.cierre')
                ->with('error', 'La caja no cuadra. Revisa el arqueo antes de cerrar.')
                ->withInput();
        }

        $this->registrarCierre($cajaAbierta, $resumen, $arqueoDetalle, $diferencia, $request->observacion_cierre);

        return redirect()->route('caja.apertura')
            ->with('success', 'Caja cerrada correctamente.')
            ->with('ticket_caja_id', $cajaAbierta->id);
    }

    /** Guarda el cierre con el resumen y el arqueo, y lo registra en la auditoría. */
    protected function registrarCierre(Caja $cajaAbierta, array $resumen, array $arqueoDetalle, float $diferencia, ?string $observacion): void
    {
        $montoCierre = (float) $arqueoDetalle['total'];

        $cajaAbierta->update([
            'closed_by' => auth()->id(),
            'monto_cierre' => $montoCierre,
            'arqueo_total' => $montoCierre,
            'arqueo_detalle' => $arqueoDetalle['items'],
            'total_cobros' => $resumen['total_cobros'],
            'total_ventas' => $resumen['total_ventas'],
            'total_ingresos' => $resumen['total_ingresos'],
            'ingresos_efectivo' => $resumen['ingresos_efectivo'],
            'ingresos_yape' => $resumen['ingresos_yape'],
            'ingresos_otros' => $resumen['ingresos_otros'],
            'ingresos_sin_metodo' => $resumen['ingresos_sin_metodo'],
            'saldo_esperado_efectivo' => $resumen['saldo_esperado_efectivo'],
            'diferencia' => $diferencia,
            'fecha_cierre' => Carbon::now('America/Lima'),
            'estado' => 'cerrada',
            'observacion_cierre' => $observacion,
        ]);

        AuditLogger::log(
            'cash.closed',
            $cajaAbierta,
            [
                'monto_cierre' => (float) $montoCierre,
                'diferencia' => (float) $diferencia,
                'arqueo_total' => (float) $montoCierre,
            ],
            'Cerro la caja del turno.'
        );
    }

    protected function puedeCerrarCaja(Caja $caja): bool
    {
        return (int) $caja->user_id === (int) auth()->id();
    }

    public function ticket(Caja $caja)
    {
        $this->requireAnyPermission(['cash.view', 'cash.open', 'cash.close']);

        $caja->loadMissing(['usuarioApertura', 'usuarioCierre']);

        $resumen = $this->resolverResumenTicket($caja);

        return view('caja.ticket', compact('caja', 'resumen'));
    }

    public function ticketPdf(Caja $caja)
    {
        $this->requireAnyPermission(['cash.view', 'cash.open', 'cash.close']);

        $caja->loadMissing(['usuarioApertura', 'usuarioCierre']);

        $resumen = $this->resolverResumenTicket($caja);
        $qrSrc = null;

        $qrData = CompanySetting::current()->display_name . "\n";
        $qrData .= 'Ticket: ' . $resumen['ticket_codigo'] . "\n";
        $qrData .= 'Estado: ' . strtoupper($caja->estado) . "\n";
        $qrData .= 'Apertura: ' . optional($caja->fecha_apertura)->format('d/m/Y H:i') . "\n";
        $qrData .= 'Cierre: ' . (optional($caja->fecha_cierre)->format('d/m/Y H:i') ?: 'Pendiente') . "\n";
        $qrData .= 'Responsable: ' . ($caja->usuarioApertura->name ?? 'Usuario') . "\n";
        $qrData .= 'Total ingresos: S/ ' . number_format((float) $resumen['total_ingresos'], 2) . "\n";
        $qrData .= 'Diferencia: S/ ' . number_format((float) ($resumen['diferencia'] ?? 0), 2);

        $qrSrc = TicketPdf::qr($qrData);

        $pdf = TicketPdf::crear('caja.ticket_pdf', compact('caja', 'resumen', 'qrSrc'), 720);

        return $pdf->stream('ticket_caja_' . $caja->id . '.pdf');
    }

    public function reporteDiario(Request $request)
    {
        $this->requireAnyPermission(['cash.view', 'reports.view']);

        $fecha = $this->resolveDailyReportDate($request);
        $reporte = $this->buildDailyCashReport($fecha->copy()->startOfDay(), $fecha->copy()->endOfDay());

        return view('caja.reporte-diario', [
            'fecha' => $fecha->format('Y-m-d'),
            'summary' => $reporte['summary'],
            'rows' => $reporte['rows'],
        ]);
    }

    public function exportarReporteDiarioExcel(Request $request)
    {
        $this->requireAnyPermission(['cash.view', 'reports.view']);

        $fecha = $this->resolveDailyReportDate($request);
        $reporte = $this->buildDailyCashReport($fecha->copy()->startOfDay(), $fecha->copy()->endOfDay());

        $rows = collect($reporte['rows'])->map(function (array $row) {
            return [
                'Ticket' => $row['ticket_codigo'],
                'Estado' => ucfirst($row['estado']),
                'Apertura' => $row['fecha_apertura'],
                'Cierre' => $row['fecha_cierre'],
                'Responsable apertura' => $row['responsable_apertura'],
                'Responsable cierre' => $row['responsable_cierre'],
                // Números reales (no texto) para que Excel pueda sumarlos
                'Monto apertura' => round((float) $row['monto_apertura'], 2),
                'Ingresos' => round((float) $row['total_ingresos'], 2),
                'Efectivo esperado' => round((float) $row['saldo_esperado_efectivo'], 2),
                'Contado' => $row['monto_contado'] !== null ? round((float) $row['monto_contado'], 2) : null,
                'Diferencia' => round((float) $row['diferencia'], 2),
                'Observación cierre' => $row['observacion_cierre'],
            ];
        });

        return ExcelConDiseno::desdeFilas('Reporte diario de caja', 'Del ' . $fecha->format('d/m/Y'), $rows, [
            'Apertura' => 'fechahora',
            'Cierre' => 'fechahora',
            'Monto apertura' => 'soles',
            'Ingresos' => 'soles',
            'Efectivo esperado' => 'soles',
            'Contado' => 'soles',
            'Diferencia' => 'soles',
        ])->descargar('reporte_caja_' . $fecha->format('Ymd') . '.xlsx');
    }

    public function exportarReporteDiarioPdf(Request $request)
    {
        $this->requireAnyPermission(['cash.view', 'reports.view']);

        $fecha = $this->resolveDailyReportDate($request);
        $reporte = $this->buildDailyCashReport($fecha->copy()->startOfDay(), $fecha->copy()->endOfDay());

        return $this->pdfReporteDiario($fecha, $reporte)->stream('reporte_caja_' . $fecha->format('Ymd') . '.pdf');
    }

    private function pdfReporteDiario(Carbon $fecha, array $reporte)
    {
        return Pdf::loadView('caja.reporte-diario-pdf', [
            'fecha' => $fecha,
            'summary' => $reporte['summary'],
            'rows' => $reporte['rows'],
            'branding' => PdfBranding::report('Reporte diario de caja', 'Consolidado diario de aperturas, cierres e ingresos.', [
                ['label' => 'Fecha consultada', 'value' => $fecha->format('d/m/Y')],
                ['label' => 'Ingresos', 'value' => 'S/ ' . number_format((float) $reporte['summary']['total_ingresos'], 2)],
                ['label' => 'Cierres', 'value' => (string) $reporte['summary']['cierres']],
            ]),
        ])->setPaper('a4', 'landscape');
    }

    /** Muestra el correo tal como llegará, sin enviarlo. */
    public function vistaCorreoReporteDiario(Request $request)
    {
        $this->requireAnyPermission(['cash.view', 'reports.view']);

        $fecha = $this->resolveDailyReportDate($request);
        $reporte = $this->buildDailyCashReport($fecha->copy()->startOfDay(), $fecha->copy()->endOfDay());

        return new DailyCashReportMail(
            $reporte['summary'],
            $reporte['rows'],
            $fecha->format('d/m/Y'),
            null,
            auth()->user()->name ?? 'Sistema'
        );
    }

    public function enviarReporteDiario(Request $request)
    {
        $this->requireAnyPermission(['cash.view', 'reports.view']);

        $validated = $request->validate([
            'fecha' => 'required|date',
            'destinatario' => 'required|email',
            'codigo_admin' => 'required|string',
            'observacion' => 'nullable|string|min:8|max:255',
        ], [], [
            'destinatario' => 'correo de destino',
            'codigo_admin' => 'código admin',
            'observacion' => 'nota',
        ]);

        // El formulario vuelve abierto y con lo escrito, salvo el código
        $volver = fn (string $mensaje) => back()->withInput($request->except('codigo_admin'))->with('error', $mensaje);

        if (! AdminCodeGuard::validate($validated['codigo_admin'])) {
            return $volver(AdminCodeGuard::errorMessage());
        }

        if ($error = MailConfigurationGuard::errorMessage()) {
            return $volver($error);
        }

        $fecha = Carbon::parse($validated['fecha'], 'America/Lima');
        $reporte = $this->buildDailyCashReport($fecha->copy()->startOfDay(), $fecha->copy()->endOfDay());

        // Sin el adjunto el correo sigue siendo útil: no impide el envío
        try {
            $pdf = $this->pdfReporteDiario($fecha, $reporte)->output();
        } catch (\Throwable $exception) {
            report($exception);
            $pdf = null;
        }

        try {
            MailDelivery::send(
                $validated['destinatario'],
                new DailyCashReportMail(
                    $reporte['summary'],
                    $reporte['rows'],
                    $fecha->format('d/m/Y'),
                    $validated['observacion'] ?? null,
                    auth()->user()->name ?? 'Sistema',
                    $pdf
                ),
                [
                    'action' => 'cash.daily_report_emailed',
                    'fecha' => $fecha->format('Y-m-d'),
                ]
            );
        } catch (\Throwable $exception) {
            return $volver(MailDelivery::motivo($exception));
        }

        AuditLogger::log(
            'cash.daily_report_emailed',
            null,
            [
                'fecha' => $fecha->format('Y-m-d'),
                'destinatario' => $validated['destinatario'],
                'observacion' => $validated['observacion'] ?? null,
            ],
            'Envió el cuadre de caja por correo.'
        );

        return back()->with('success', 'Cuadre enviado correctamente a ' . $validated['destinatario'] . '.');
    }

    /**
     * Ingresos del turno hasta este momento, con el mismo cálculo del cierre de caja.
     */
    public function resumenEnVivo(Caja $caja): array
    {
        return $this->calcularResumenCaja($caja);
    }

    protected function calcularResumenCaja(Caja $caja, ?Carbon $hasta = null): array
    {
        $desde = Carbon::parse($caja->fecha_apertura)->timezone('America/Lima');
        $hasta = $hasta ? $hasta->copy()->timezone('America/Lima') : Carbon::now('America/Lima');
        $responsableId = (int) $caja->user_id;

        $desglose = [
            'cobros' => [
                'efectivo' => 0.0,
                'yape' => 0.0,
                'otros' => 0.0,
                'sin_metodo' => 0.0,
                'cantidad' => 0,
            ],
            'ventas' => [
                'efectivo' => 0.0,
                'yape' => 0.0,
                'otros' => 0.0,
                'sin_metodo' => 0.0,
                'cantidad' => 0,
            ],
        ];

        $cobros = Cobro::with('alquiler')
            ->where('user_id', $responsableId)
            ->whereBetween('fecha_cobro', [
                $desde->toDateTimeString(),
                $hasta->toDateTimeString(),
            ])->get();

        foreach ($cobros as $cobro) {
            $montoCobrado = $this->resolverMontoCobro($cobro);
            $categoria = $this->clasificarMetodoPago(optional($cobro->alquiler)->metodo_pago);
            $this->acumularMonto($desglose['cobros'], $categoria, $montoCobrado);
        }

        $ventas = Venta::where('estado', 'pagado')
            ->whereNull('alquiler_id')
            ->where(function ($query) use ($responsableId) {
                $query->where('charged_by', $responsableId)
                    ->orWhere(function ($subQuery) use ($responsableId) {
                        $subQuery->whereNull('charged_by')
                            ->where('user_id', $responsableId);
                    });
            })
            ->whereBetween('updated_at', [
                $desde->toDateTimeString(),
                $hasta->toDateTimeString(),
            ])->get();

        foreach ($ventas as $venta) {
            $categoria = $this->clasificarMetodoPago(
                $venta->metodo_pago,
                (float) $venta->monto_pagado > 0
            );

            $this->acumularMonto($desglose['ventas'], $categoria, (float) $venta->total);
        }

        $totalCobros = $this->sumarGrupo($desglose['cobros']);
        $totalVentas = $this->sumarGrupo($desglose['ventas']);
        $ingresosEfectivo = $desglose['cobros']['efectivo'] + $desglose['ventas']['efectivo'];
        $ingresosYape = $desglose['cobros']['yape'] + $desglose['ventas']['yape'];
        $ingresosOtros = $desglose['cobros']['otros'] + $desglose['ventas']['otros'];
        $ingresosSinMetodo = $desglose['cobros']['sin_metodo'] + $desglose['ventas']['sin_metodo'];
        $totalIngresos = $totalCobros + $totalVentas;
        $saldoEsperadoEfectivo = (float) $caja->monto_apertura + $ingresosEfectivo;
        $saldoSistema = (float) $caja->monto_apertura + $totalIngresos;
        $montoContado = $caja->monto_cierre !== null ? (float) $caja->monto_cierre : null;
        $diferenciaEnVivo = $montoContado !== null ? $montoContado - $saldoEsperadoEfectivo : null;

        return [
            'desde' => $desde,
            'hasta' => $hasta,
            'duracion_humana' => $this->formatearDuracion($desde, $hasta),
            'ticket_codigo' => TicketCode::forCaja($caja),
            'cobros' => $desglose['cobros'],
            'ventas' => $desglose['ventas'],
            'total_cobros' => $totalCobros,
            'total_ventas' => $totalVentas,
            'ingresos_efectivo' => $ingresosEfectivo,
            'ingresos_yape' => $ingresosYape,
            'ingresos_otros' => $ingresosOtros,
            'ingresos_sin_metodo' => $ingresosSinMetodo,
            'total_ingresos' => $totalIngresos,
            'saldo_esperado_efectivo' => $saldoEsperadoEfectivo,
            'saldo_sistema' => $saldoSistema,
            'monto_contado' => $montoContado,
            'diferencia' => $diferenciaEnVivo,
            'arqueo' => $this->normalizarArqueoDetalle($caja->arqueo_detalle ?? null),
        ];
    }

    protected function resolverResumenTicket(Caja $caja): array
    {
        if ($caja->estado === 'cerrada' && $this->tieneResumenPersistido($caja)) {
            $desde = Carbon::parse($caja->fecha_apertura)->timezone('America/Lima');
            $hasta = Carbon::parse($caja->fecha_cierre, 'America/Lima');

            return [
                'desde' => $desde,
                'hasta' => $hasta,
                'duracion_humana' => $this->formatearDuracion($desde, $hasta),
                'ticket_codigo' => TicketCode::forCaja($caja),
                'cobros' => [
                    'efectivo' => (float) $caja->ingresos_efectivo,
                    'yape' => (float) $caja->ingresos_yape,
                    'otros' => (float) $caja->ingresos_otros,
                    'sin_metodo' => 0.0,
                    'cantidad' => 0,
                ],
                'ventas' => [
                    'efectivo' => 0.0,
                    'yape' => 0.0,
                    'otros' => 0.0,
                    'sin_metodo' => (float) $caja->ingresos_sin_metodo,
                    'cantidad' => 0,
                ],
                'total_cobros' => (float) $caja->total_cobros,
                'total_ventas' => (float) $caja->total_ventas,
                'ingresos_efectivo' => (float) $caja->ingresos_efectivo,
                'ingresos_yape' => (float) $caja->ingresos_yape,
                'ingresos_otros' => (float) $caja->ingresos_otros,
                'ingresos_sin_metodo' => (float) $caja->ingresos_sin_metodo,
                'total_ingresos' => (float) $caja->total_ingresos,
                'saldo_esperado_efectivo' => (float) $caja->saldo_esperado_efectivo,
                'saldo_sistema' => (float) $caja->monto_apertura + (float) $caja->total_ingresos,
                'monto_contado' => $caja->monto_cierre !== null ? (float) $caja->monto_cierre : null,
                'diferencia' => (float) $caja->diferencia,
                'arqueo' => $this->normalizarArqueoDetalle($caja->arqueo_detalle ?? null),
            ];
        }

        $hasta = $caja->fecha_cierre
            ? Carbon::parse($caja->fecha_cierre, 'America/Lima')
            : Carbon::now('America/Lima');

        return $this->calcularResumenCaja($caja, $hasta);
    }

    private function tieneResumenPersistido(Caja $caja): bool
    {
        return $caja->saldo_esperado_efectivo !== null
            && (float) $caja->saldo_esperado_efectivo > 0;
    }

    private function resolverMontoCobro(Cobro $cobro): float
    {
        $tieneColumnaVuelto = Schema::hasColumn('cobros', 'vuelto');

        if ($tieneColumnaVuelto && isset($cobro->vuelto)) {
            return max(0, (float) $cobro->monto - (float) $cobro->vuelto);
        }

        $alquiler = $cobro->alquiler;
        if (! $alquiler) {
            return (float) $cobro->monto;
        }

        $totalVentasLigadas = (float) $alquiler->ventas()
            ->where('estado', 'pagado')
            ->sum('total');

        return (float) $alquiler->precio + $totalVentasLigadas;
    }

    private function clasificarMetodoPago(?string $metodoPago, bool $asumirEfectivoSiNoExiste = false): string
    {
        $metodo = strtolower(trim((string) $metodoPago));

        if ($metodo === '' && $asumirEfectivoSiNoExiste) {
            return 'efectivo';
        }

        if (in_array($metodo, ['efectivo', 'cash'], true)) {
            return 'efectivo';
        }

        if (in_array($metodo, ['yape', 'plin', 'yape/plin', 'yape / plin'], true)) {
            return 'yape';
        }

        if ($metodo === '') {
            return 'sin_metodo';
        }

        return 'otros';
    }

    private function acumularMonto(array &$grupo, string $categoria, float $monto): void
    {
        $grupo[$categoria] += $monto;
        $grupo['cantidad']++;
    }

    private function sumarGrupo(array $grupo): float
    {
        return (float) $grupo['efectivo']
            + (float) $grupo['yape']
            + (float) $grupo['otros']
            + (float) $grupo['sin_metodo'];
    }

    private function formatearDuracion(Carbon $desde, Carbon $hasta): string
    {
        $minutos = (int) $desde->diffInMinutes($hasta);
        $horas = intdiv($minutos, 60);
        $restoMinutos = $minutos % 60;

        if ($horas <= 0) {
            return $restoMinutos . ' min';
        }

        if ($restoMinutos <= 0) {
            return $horas . ' h';
        }

        return $horas . ' h ' . $restoMinutos . ' min';
    }

    protected function reglasArqueo(): array
    {
        $rules = [];

        foreach (array_keys(self::DENOMINACIONES) as $key) {
            $rules['arqueo.' . $key] = 'nullable|numeric|min:0';
        }

        return $rules;
    }

    protected function construirArqueoDetalle(array $conteos): array
    {
        $items = [];
        $total = 0.0;

        foreach (self::DENOMINACIONES as $key => $config) {
            $amount = round(max(0, (float) ($conteos[$key] ?? 0)), 2);
            $subtotal = $amount;
            $total += $subtotal;

            $items[$key] = [
                'label' => $config['label'],
                'value' => (float) $config['value'],
                'amount' => $amount,
                'quantity' => $amount,
                'subtotal' => $subtotal,
            ];
        }

        return [
            'items' => $items,
            'total' => round($total, 2),
        ];
    }

    protected function normalizarArqueoDetalle(?array $detalle): array
    {
        $items = [];
        $total = 0.0;

        foreach (self::DENOMINACIONES as $key => $config) {
            $item = $detalle[$key] ?? [];
            $amount = array_key_exists('amount', $item)
                ? round(max(0, (float) ($item['amount'] ?? 0)), 2)
                : round(max(0, (float) ($item['quantity'] ?? 0)) * (float) $config['value'], 2);
            $subtotal = $amount;
            $items[$key] = [
                'label' => $config['label'],
                'value' => (float) $config['value'],
                'amount' => $amount,
                'quantity' => $amount,
                'subtotal' => $subtotal,
            ];
            $total += $subtotal;
        }

        return [
            'items' => $items,
            'total' => round($total, 2),
        ];
    }

    private function resolveDailyReportDate(Request $request): Carbon
    {
        return Carbon::parse(
            $request->input('fecha', now('America/Lima')->format('Y-m-d')),
            'America/Lima'
        );
    }

    protected function buildDailyCashReport(Carbon $desde, Carbon $hasta): array
    {
        $cajas = Caja::with(['usuarioApertura', 'usuarioCierre'])
            ->where('fecha_apertura', '<=', $hasta->toDateTimeString())
            ->where(function ($query) use ($desde) {
                $query->whereNull('fecha_cierre')
                    ->orWhere('fecha_cierre', '>=', $desde->toDateTimeString());
            })
            ->latest('fecha_apertura')
            ->get();

        $rows = $cajas->map(function (Caja $caja) {
            $resumen = $this->resolverResumenTicket($caja);

            return [
                'ticket_codigo' => $resumen['ticket_codigo'],
                'estado' => $caja->estado,
                'fecha_apertura' => $caja->fecha_apertura?->timezone('America/Lima')?->format('d/m/Y h:i A') ?? '-',
                'fecha_cierre' => $caja->fecha_cierre?->timezone('America/Lima')?->format('d/m/Y h:i A') ?? 'Abierta',
                'apertura_at' => $caja->fecha_apertura?->timezone('America/Lima'),
                'cierre_at' => $caja->fecha_cierre?->timezone('America/Lima'),
                'responsable_apertura' => $caja->usuarioApertura->name ?? 'Usuario',
                'responsable_cierre' => $caja->usuarioCierre->name ?? 'Pendiente',
                'monto_apertura' => (float) $caja->monto_apertura,
                'total_ingresos' => (float) $resumen['total_ingresos'],
                'ingresos_efectivo' => (float) $resumen['ingresos_efectivo'],
                'ingresos_yape' => (float) $resumen['ingresos_yape'],
                'ingresos_otros' => (float) $resumen['ingresos_otros'],
                'saldo_esperado_efectivo' => (float) $resumen['saldo_esperado_efectivo'],
                'monto_contado' => $resumen['monto_contado'] !== null ? (float) $resumen['monto_contado'] : null,
                'diferencia' => (float) ($resumen['diferencia'] ?? 0),
                'duracion_humana' => $resumen['duracion_humana'],
                'observacion_apertura' => $caja->observacion_apertura ?: 'Sin observaciones',
                'observacion_cierre' => $caja->observacion_cierre ?: 'Sin observaciones',
            ];
        })->values()->all();

        $rowCollection = collect($rows);

        return [
            'summary' => [
                'aperturas' => $cajas->filter(fn (Caja $caja) => $caja->fecha_apertura && $caja->fecha_apertura->between($desde, $hasta))->count(),
                'cierres' => $cajas->filter(fn (Caja $caja) => $caja->fecha_cierre && $caja->fecha_cierre->between($desde, $hasta))->count(),
                'abiertas' => $cajas->where('estado', 'abierta')->count(),
                'monto_apertura' => (float) $rowCollection->sum('monto_apertura'),
                'total_ingresos' => (float) $rowCollection->sum('total_ingresos'),
                'efectivo' => (float) $rowCollection->sum('ingresos_efectivo'),
                'digital' => (float) ($rowCollection->sum('ingresos_yape') + $rowCollection->sum('ingresos_otros')),
                'yape' => (float) $rowCollection->sum('ingresos_yape'),
                'otros' => (float) $rowCollection->sum('ingresos_otros'),
                'esperado' => (float) $rowCollection->sum('saldo_esperado_efectivo'),
                'pendientes_arqueo' => $rowCollection->filter(fn ($row) => $row['monto_contado'] === null)->count(),
                'contado' => (float) $rowCollection->filter(fn ($row) => $row['monto_contado'] !== null)->sum('monto_contado'),
                'diferencia' => (float) $rowCollection->sum('diferencia'),
            ],
            'rows' => $rows,
        ];
    }
}
