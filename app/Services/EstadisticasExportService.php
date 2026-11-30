<?php

namespace App\Services;

use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Exporta las estadísticas del panel a Excel (.xlsx) o PDF.
 * Recibe el MISMO arreglo que devuelve la API JSON de estadísticas, de modo que
 * lo que se descarga siempre coincide con lo que se ve en pantalla.
 *
 * Excel: PhpSpreadsheet (composer require phpoffice/phpspreadsheet).
 * PDF:   dompdf, ya instalado para las facturas.
 */
class EstadisticasExportService
{
    private const NARANJA = 'FFFF8C42';

    private const MONEDA = '"$"#,##0';

    public function pdf(array $d): string
    {
        return Pdf::loadView('admin.estadisticas.pdf', [
            'd' => $d,
            'generado' => Carbon::now(),
        ])->setPaper('a4')->output();
    }

    public function xlsx(array $d): string
    {
        $libro = new Spreadsheet();
        $libro->getProperties()
            ->setCreator(config('app.name', 'El Pirry'))
            ->setTitle('Estadísticas '.$d['desde'].' a '.$d['hasta']);

        $this->hojaResumen($libro->getActiveSheet(), $d);

        $this->hojaTabla(
            $libro->createSheet(), 'Ventas por día',
            ['Fecha', 'Pedidos', 'Total ($)'],
            array_map(fn ($f) => [
                Date::PHPToExcel(Carbon::parse($f['fecha'])),
                $f['pedidos'],
                $f['total'],
            ], $d['ventas_por_dia']),
            ['dd/mm/yyyy', '0', self::MONEDA],
            [1, 2]
        );

        $this->hojaTabla(
            $libro->createSheet(), 'Productos más vendidos',
            ['Producto', 'Unidades', 'Ingresos ($)'],
            array_map(fn ($p) => [$p['nombre'], $p['cantidad'], $p['ingresos']], $d['productos_top']),
            [null, '0', self::MONEDA],
            [1, 2]
        );

        $this->hojaTabla(
            $libro->createSheet(), 'Pedidos por estado',
            ['Estado', 'Pedidos'],
            array_map(fn ($e) => [$e['estado'], $e['total']], $d['pedidos_por_estado']),
            [null, '0'],
            [1]
        );

        $this->hojaTabla(
            $libro->createSheet(), 'Horarios',
            ['Hora', 'Pedidos', 'Total ($)'],
            array_map(fn ($h) => [$h['etiqueta'], $h['pedidos'], $h['total']], $d['horarios_pico']['serie']),
            [null, '0', self::MONEDA],
            [1, 2]
        );

        $this->hojaTabla(
            $libro->createSheet(), 'Usuarios por rol',
            ['Rol', 'Usuarios'],
            array_map(fn ($r) => [$r['rol'], $r['total']], $d['usuarios_por_rol']),
            [null, '0'],
            [1]
        );

        $libro->setActiveSheetIndex(0);

        ob_start();
        (new Xlsx($libro))->save('php://output');
        $contenido = (string) ob_get_clean();
        $libro->disconnectWorksheets();

        return $contenido;
    }

    private function hojaResumen(Worksheet $h, array $d): void
    {
        $h->setTitle('Resumen');
        $r = $d['resumen'];

        $this->texto($h, 'A1', 'Estadísticas - '.config('app.name', 'El Pirry'));
        $h->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $this->texto($h, 'A2', 'Periodo: '.Carbon::parse($d['desde'])->format('d/m/Y').' al '
            .Carbon::parse($d['hasta'])->format('d/m/Y').' ('.$d['rango_dias'].' días)');
        $this->texto($h, 'A3', 'Generado: '.Carbon::now()->format('d/m/Y H:i'));

        $this->encabezados($h, ['Indicador', 'Valor'], 5);

        $filas = [
            ['Ingresos en el periodo', $r['ingresos_totales'], self::MONEDA],
            ['Pedidos en el periodo', $r['pedidos_totales'], '0'],
            ['Ticket promedio', $r['ticket_promedio'], self::MONEDA],
            ['Pedidos de hoy', $r['pedidos_hoy'], '0'],
            ['Ingresos de hoy', $r['ingresos_hoy'], self::MONEDA],
            ['Usuarios activos', $r['usuarios_activos'], '0'],
            ['Productos activos', $r['productos_activos'], '0'],
            ['Horas pico', implode(', ', $d['horarios_pico']['horarios_destacados']) ?: '—', null],
        ];

        foreach ($filas as $i => [$etiqueta, $valor, $formato]) {
            $fila = 6 + $i;
            $this->texto($h, 'A'.$fila, $etiqueta);
            $this->valor($h, 'B'.$fila, $valor);
            if ($formato) {
                $h->getStyle('B'.$fila)->getNumberFormat()->setFormatCode($formato);
            }
            $h->getStyle('B'.$fila)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        }

        $this->ajustar($h, 2);
    }

    /**
     * @param  array<int, array<int, mixed>>  $filas
     * @param  array<int, ?string>  $formatos  Formato numérico por columna (o null)
     * @param  array<int, int>  $sumar  Índices (0-based) de columnas con fila de total
     */
    private function hojaTabla(Worksheet $h, string $titulo, array $encabezados, array $filas, array $formatos, array $sumar = []): void
    {
        $h->setTitle($titulo);
        $this->encabezados($h, $encabezados, 1);

        foreach ($filas as $i => $fila) {
            foreach ($fila as $c => $valor) {
                $coord = Coordinate::stringFromColumnIndex($c + 1).($i + 2);
                $this->valor($h, $coord, $valor);
                if (! empty($formatos[$c])) {
                    $h->getStyle($coord)->getNumberFormat()->setFormatCode($formatos[$c]);
                }
            }
        }

        $n = count($filas);
        if ($n === 0) {
            $this->texto($h, 'A2', 'Sin datos en este periodo');
        } elseif ($sumar) {
            $filaTotal = $n + 2;
            $this->texto($h, 'A'.$filaTotal, 'Total');
            foreach ($sumar as $c) {
                $col = Coordinate::stringFromColumnIndex($c + 1);
                $h->setCellValueExplicit($col.$filaTotal, "=SUM({$col}2:{$col}".($n + 1).')', DataType::TYPE_FORMULA);
                if (! empty($formatos[$c])) {
                    $h->getStyle($col.$filaTotal)->getNumberFormat()->setFormatCode($formatos[$c]);
                }
            }
            $h->getStyle('A'.$filaTotal.':'.Coordinate::stringFromColumnIndex(count($encabezados)).$filaTotal)
                ->getFont()->setBold(true);
        }

        $h->freezePane('A2');
        $this->ajustar($h, count($encabezados));
    }

    private function encabezados(Worksheet $h, array $titulos, int $fila): void
    {
        foreach ($titulos as $i => $titulo) {
            $this->texto($h, Coordinate::stringFromColumnIndex($i + 1).$fila, $titulo);
        }

        $rango = 'A'.$fila.':'.Coordinate::stringFromColumnIndex(count($titulos)).$fila;
        $h->getStyle($rango)->applyFromArray([
            'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => self::NARANJA]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);
    }

    /** Números como números; todo lo demás como TEXTO (evita que "=..." se ejecute como fórmula). */
    private function valor(Worksheet $h, string $coord, mixed $valor): void
    {
        if (is_int($valor) || is_float($valor)) {
            $h->setCellValue($coord, $valor);
        } else {
            $this->texto($h, $coord, (string) $valor);
        }
    }

    private function texto(Worksheet $h, string $coord, string $valor): void
    {
        $h->setCellValueExplicit($coord, $valor, DataType::TYPE_STRING);
    }

    private function ajustar(Worksheet $h, int $columnas): void
    {
        for ($i = 1; $i <= $columnas; $i++) {
            $h->getColumnDimensionByColumn($i)->setAutoSize(true);
        }
    }
}
