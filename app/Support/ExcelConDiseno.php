<?php

namespace App\Support;

use App\Models\CompanySetting;
use Illuminate\Support\Carbon;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Shared\Date as FechaExcel;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Excel con el diseño de la empresa: logo, nombre, título, cabecera en el color principal,
 * filas alternadas, formatos (soles, fecha, hora), filtros y una fila de totales con fórmulas.
 *
 * Uso:
 *   ExcelConDiseno::nuevo('Servicios', 'Del 01/11/2026 al 27/11/2026')
 *       ->columnas([['titulo' => 'Precio', 'tipo' => 'soles', 'ancho' => 12, 'total' => true], ...])
 *       ->filas($filas)          // cada fila: lista de valores en el orden de las columnas
 *       ->descargar('servicios.xlsx');
 *
 * Tipos: texto, entero, soles, fecha, hora, fechahora.
 */
class ExcelConDiseno
{
    private const FILA_CABECERA = 6;

    private array $columnas = [];

    private iterable $filas = [];

    private function __construct(private string $titulo, private ?string $subtitulo)
    {
    }

    public static function nuevo(string $titulo, ?string $subtitulo = null): self
    {
        return new self($titulo, $subtitulo);
    }

    /**
     * Atajo para filas asociativas ['Columna' => valor, ...]: las columnas salen de las claves
     * y el ancho se calcula solo. $tipos indica el tipo de cada columna que no es texto:
     *   ['Monto' => 'soles', 'Fecha' => 'fechahora'] o ['Monto' => ['tipo' => 'soles', 'total' => false]].
     * Las columnas "soles" llevan total por defecto.
     */
    public static function desdeFilas(string $titulo, ?string $subtitulo, iterable $filas, array $tipos = []): self
    {
        $filas = collect($filas)->map(fn ($f) => (array) $f)->values();
        $claves = array_keys($filas->first() ?? array_fill_keys(array_keys($tipos), null));

        $columnas = array_map(function ($clave) use ($tipos, $filas) {
            $config = $tipos[$clave] ?? 'texto';
            $config = is_array($config) ? $config : ['tipo' => $config];
            $config += ['tipo' => 'texto'];
            $config += ['total' => in_array($config['tipo'], ['soles'], true)];

            if (! isset($config['ancho'])) {
                $largo = match ($config['tipo']) {
                    'fecha' => 11, 'hora' => 10, 'fechahora' => 19, 'soles' => 13, 'entero' => 9,
                    default => (int) $filas->take(500)->map(fn ($f) => mb_strlen((string) ($f[$clave] ?? '')))->max(),
                };
                $config['ancho'] = max(8, min(55, max($largo, mb_strlen((string) $clave)) + 3));
            }

            return ['titulo' => (string) $clave] + $config;
        }, $claves);

        return self::nuevo($titulo, $subtitulo)
            ->columnas($columnas)
            ->filas($filas->map(fn ($f) => array_map(fn ($clave) => $f[$clave] ?? null, $claves)));
    }

    public function columnas(array $columnas): self
    {
        $this->columnas = array_map(fn ($c) => $c + ['tipo' => 'texto', 'ancho' => 16, 'total' => false], $columnas);

        return $this;
    }

    public function filas(iterable $filas): self
    {
        $this->filas = $filas;

        return $this;
    }

    public function descargar(string $nombreArchivo): StreamedResponse
    {
        $libro = $this->construir();

        return new StreamedResponse(function () use ($libro) {
            (new Xlsx($libro))->save('php://output');
            $libro->disconnectWorksheets();
        }, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $nombreArchivo . '"',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    public function construir(): Spreadsheet
    {
        $empresa = CompanySetting::current();
        $color = strtoupper(ltrim((string) ($empresa->primary_color ?: '#16a34a'), '#'));
        $colorSuave = $this->aclarar($color, 0.9);

        $libro = new Spreadsheet();
        $libro->getProperties()->setCreator($empresa->display_name)->setTitle($this->titulo);
        $libro->getDefaultStyle()->getFont()->setName('Calibri')->setSize(11);

        $hoja = $libro->getActiveSheet();
        $hoja->setTitle(mb_substr(preg_replace('/[\\\\\/\?\*\[\]:]/', '', $this->titulo), 0, 31) ?: 'Datos');
        $hoja->setShowGridlines(false);

        $total = count($this->columnas);
        $ultima = Coordinate::stringFromColumnIndex($total);

        // --- Encabezado: logo, empresa, título y fecha ---
        $conLogo = $this->ponerLogo($hoja, $empresa);
        $inicioTexto = $conLogo ? 'B' : 'A';
        $hoja->getRowDimension(1)->setRowHeight(26);
        $hoja->setCellValue($inicioTexto . '1', $empresa->display_name);
        $hoja->getStyle($inicioTexto . '1')->getFont()->setBold(true)->setSize(18)->getColor()->setRGB($color);

        $datosEmpresa = collect([
            $empresa->ruc ? 'RUC ' . $empresa->ruc : null,
            $empresa->address,
            $empresa->phone,
        ])->filter()->implode('  ·  ');
        $hoja->setCellValue($inicioTexto . '2', $datosEmpresa);
        $hoja->getStyle($inicioTexto . '2')->getFont()->setSize(10)->getColor()->setRGB('6B7280');

        $hoja->setCellValue('A4', $this->titulo);
        $hoja->getStyle('A4')->getFont()->setBold(true)->setSize(14)->getColor()->setRGB('111827');
        $generado = 'Generado el ' . now('America/Lima')->format('d/m/Y h:i A');
        $hoja->setCellValue($ultima . '4', $this->subtitulo ? $this->subtitulo . '  ·  ' . $generado : $generado);
        $hoja->getStyle($ultima . '4')->getFont()->setSize(10)->getColor()->setRGB('6B7280');
        $hoja->getStyle($ultima . '4')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        // Celdas unidas: el texto no depende del ancho de una sola columna
        if ($total >= 4) {
            $mitad = Coordinate::stringFromColumnIndex(intdiv($total, 2));
            $hoja->mergeCells('A4:' . $mitad . '4');
            $desde = Coordinate::stringFromColumnIndex(intdiv($total, 2) + 1);
            $hoja->setCellValue($desde . '4', $hoja->getCell($ultima . '4')->getValue());
            if ($desde !== $ultima) {
                $hoja->setCellValue($ultima . '4', null);
            }
            $hoja->mergeCells($desde . '4:' . $ultima . '4');
            $hoja->getStyle($desde . '4')->getFont()->setSize(10)->getColor()->setRGB('6B7280');
            $hoja->getStyle($desde . '4')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $hoja->mergeCells($inicioTexto . '1:' . $ultima . '1');
            $hoja->mergeCells($inicioTexto . '2:' . $ultima . '2');
        }
        $hoja->getRowDimension(4)->setRowHeight(22);
        $hoja->getStyle('A4:' . $ultima . '4')->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $hoja->getStyle('A4:' . $ultima . '4')->getBorders()->getBottom()->setBorderStyle(Border::BORDER_MEDIUM)->getColor()->setRGB($color);

        // --- Cabecera de la tabla ---
        $filaCab = self::FILA_CABECERA;
        foreach ($this->columnas as $i => $col) {
            $letra = Coordinate::stringFromColumnIndex($i + 1);
            $hoja->setCellValue($letra . $filaCab, $col['titulo']);
            $hoja->getColumnDimension($letra)->setWidth($col['ancho']);
        }
        $rangoCab = 'A' . $filaCab . ':' . $ultima . $filaCab;
        $hoja->getRowDimension($filaCab)->setRowHeight(24);
        $hoja->getStyle($rangoCab)->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $color]],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
        ]);

        // --- Filas ---
        $fila = $filaCab;
        foreach ($this->filas as $valores) {
            $fila++;
            foreach (array_values($valores) as $i => $valor) {
                $col = $this->columnas[$i] ?? ['tipo' => 'texto'];
                $hoja->setCellValue(Coordinate::stringFromColumnIndex($i + 1) . $fila, $this->valorExcel($valor, $col['tipo']));
            }
            if (($fila - $filaCab) % 2 === 0) {
                $hoja->getStyle('A' . $fila . ':' . $ultima . $fila)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F7F7F9');
            }
        }
        $primera = $filaCab + 1;
        $hayDatos = $fila >= $primera;

        if (! $hayDatos) {
            $fila++;
            $hoja->setCellValue('A' . $fila, 'No hay registros para mostrar.');
            $hoja->mergeCells('A' . $fila . ':' . $ultima . $fila);
            $hoja->getStyle('A' . $fila)->getFont()->setItalic(true)->getColor()->setRGB('6B7280');
        }

        // Formatos y alineación por columna
        foreach ($this->columnas as $i => $col) {
            $letra = Coordinate::stringFromColumnIndex($i + 1);
            $rango = $letra . $primera . ':' . $letra . max($primera, $fila);
            $formato = match ($col['tipo']) {
                'soles' => '"S/" #,##0.00;-"S/" #,##0.00',
                'entero' => '#,##0',
                'fecha' => 'dd/mm/yyyy',
                'hora' => 'hh:mm AM/PM',
                'fechahora' => 'dd/mm/yyyy hh:mm AM/PM',
                default => null,
            };
            if ($formato) {
                $hoja->getStyle($rango)->getNumberFormat()->setFormatCode($formato);
            }
            $alinear = in_array($col['tipo'], ['soles', 'entero'], true) ? Alignment::HORIZONTAL_RIGHT
                : (in_array($col['tipo'], ['fecha', 'hora', 'fechahora'], true) ? Alignment::HORIZONTAL_CENTER : null);
            if ($alinear) {
                $hoja->getStyle($letra . $filaCab . ':' . $letra . max($primera, $fila))->getAlignment()->setHorizontal($alinear);
            }
        }

        // Bordes finos entre filas
        $hoja->getStyle('A' . $filaCab . ':' . $ultima . $fila)->getBorders()->getHorizontal()
            ->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('E5E7EB');
        $hoja->getStyle('A' . $filaCab . ':' . $ultima . $fila)->getBorders()->getBottom()
            ->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('E5E7EB');

        // --- Totales con fórmulas (siguen sumando bien si filtran o editan el Excel) ---
        if ($hayDatos) {
            $filaTotal = $fila + 1;
            $hoja->setCellValue('A' . $filaTotal, 'TOTAL · ' . ($fila - $filaCab) . ' ' . (($fila - $filaCab) === 1 ? 'registro' : 'registros'));
            foreach ($this->columnas as $i => $col) {
                if ($col['total'] && $i > 0) {
                    $letra = Coordinate::stringFromColumnIndex($i + 1);
                    $hoja->setCellValue($letra . $filaTotal, '=SUBTOTAL(9,' . $letra . $primera . ':' . $letra . $fila . ')');
                    $hoja->getStyle($letra . $filaTotal)->getNumberFormat()->setFormatCode(
                        $col['tipo'] === 'soles' ? '"S/" #,##0.00;-"S/" #,##0.00' : '#,##0'
                    );
                    $hoja->getStyle($letra . $filaTotal)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                }
            }
            // La etiqueta ocupa las columnas vacías hasta el primer total
            $primeraConTotal = collect($this->columnas)->search(fn ($c, $i) => $c['total'] && $i > 0);
            if ($primeraConTotal !== false && $primeraConTotal >= 2) {
                $hoja->mergeCells('A' . $filaTotal . ':' . Coordinate::stringFromColumnIndex($primeraConTotal) . $filaTotal);
            }
            $hoja->getRowDimension($filaTotal)->setRowHeight(22);
            $hoja->getStyle('A' . $filaTotal . ':' . $ultima . $filaTotal)->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => '111827']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $colorSuave]],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                'borders' => ['top' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => $color]]],
            ]);

            $hoja->setAutoFilter('A' . $filaCab . ':' . $ultima . $fila);
        }

        // Cabecera fija al bajar y lista para imprimir
        $hoja->freezePane('A' . $primera);
        $hoja->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)->setPaperSize(PageSetup::PAPERSIZE_A4)
            ->setFitToWidth(1)->setFitToHeight(0)->setRowsToRepeatAtTopByStartAndEnd($filaCab, $filaCab);
        $hoja->getPageMargins()->setTop(0.5)->setBottom(0.5)->setLeft(0.4)->setRight(0.4);
        $hoja->getHeaderFooter()->setOddFooter('&L' . $empresa->display_name . '&RPágina &P de &N');
        $hoja->setSelectedCell('A' . $primera);

        return $libro;
    }

    private function valorExcel(mixed $valor, string $tipo): mixed
    {
        if ($valor === null || $valor === '') {
            return null;
        }

        return match ($tipo) {
            'soles' => round((float) $valor, 2),
            'entero' => (int) $valor,
            'fecha', 'fechahora' => ($fecha = $this->leerFecha($valor)) ? FechaExcel::PHPToExcel($fecha) : (string) $valor,
            // Solo la hora: fracción del día (14:30 = 0.6041…)
            'hora' => preg_match('/^(\d{1,2}):(\d{2})(?::(\d{2}))?/', (string) $valor, $m)
                ? ((int) $m[1] * 3600 + (int) $m[2] * 60 + (int) ($m[3] ?? 0)) / 86400
                : (string) $valor,
            default => (string) $valor,
        };
    }

    /** Acepta fechas de Carbon, "2026-11-27 14:30" y el formato peruano "27/11/2026 02:30 PM". */
    private function leerFecha(mixed $valor): ?\DateTimeInterface
    {
        if ($valor instanceof \DateTimeInterface) {
            return Carbon::instance($valor)->timezone('America/Lima');
        }

        $texto = trim((string) $valor);
        if (preg_match('#^(\d{1,2})/(\d{1,2})/(\d{4})(?:\s+(\d{1,2}):(\d{2})(?::(\d{2}))?\s*([AaPp]\.?\s*[Mm]\.?)?)?$#', $texto, $m)) {
            $hora = (int) ($m[4] ?? 0);
            $sufijo = strtolower(str_replace(['.', ' '], '', $m[7] ?? ''));
            if ($sufijo === 'pm' && $hora < 12) {
                $hora += 12;
            } elseif ($sufijo === 'am' && $hora === 12) {
                $hora = 0;
            }

            return Carbon::create((int) $m[3], (int) $m[2], (int) $m[1], $hora, (int) ($m[5] ?? 0), (int) ($m[6] ?? 0));
        }

        try {
            return Carbon::parse($texto);
        } catch (\Throwable) {
            return null;
        }
    }

    private function ponerLogo($hoja, CompanySetting $empresa): bool
    {
        $ruta = $empresa->logo_absolute_path;
        if (! $ruta || ! in_array(strtolower(pathinfo($ruta, PATHINFO_EXTENSION)), ['png', 'jpg', 'jpeg', 'gif'], true)) {
            return false;
        }

        $logo = new Drawing();
        $logo->setPath($ruta);
        $logo->setHeight(42);
        // Un logo ancho no debe tapar el nombre de la empresa (columna B)
        if ($logo->getWidth() > 58) {
            $logo->setWidth(58);
        }
        $logo->setCoordinates('A1');
        $logo->setOffsetX(4)->setOffsetY(2);
        $logo->setWorksheet($hoja);

        return true;
    }

    /** Mezcla el color con blanco: 0.9 deja un tono muy suave para la fila de totales. */
    private function aclarar(string $rgb, float $cuanto): string
    {
        $partes = str_split(str_pad($rgb, 6, '0'), 2);

        return implode('', array_map(fn ($h) => str_pad(dechex((int) round(hexdec($h) + (255 - hexdec($h)) * $cuanto)), 2, '0', STR_PAD_LEFT), $partes));
    }
}
