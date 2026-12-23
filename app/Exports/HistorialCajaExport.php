<?php

namespace App\Exports;

use App\Models\HistorialCaja;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithPreCalculateFormulas;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class HistorialCajaExport implements
    FromQuery,
    WithHeadings,
    WithMapping,
    ShouldAutoSize,
    WithTitle,
    WithColumnFormatting,
    WithEvents,
    WithPreCalculateFormulas
{
    protected $fechaInicio;
    protected $fechaFin;
    protected $tipo;

    public function __construct($fechaInicio = null, $fechaFin = null, $tipo = null)
    {
        $this->fechaInicio = $fechaInicio;
        $this->fechaFin = $fechaFin;
        $this->tipo = $tipo;
    }

    public function title(): string
    {
        return 'Balance Caja';
    }

    public function query()
    {
        $query = HistorialCaja::with(['Autoriza', 'usuario']);

        if ($this->fechaInicio && $this->fechaFin) {
            $query->whereBetween('fecha', [$this->fechaInicio, $this->fechaFin]);
        }

        if ($this->tipo) {
            $query->where('tipo', $this->tipo);
        }

        return $query->orderByDesc('fecha')->orderByDesc('id');
    }

    public function headings(): array
    {
        return [
            'Fecha',
            'Hora',
            'Tipo',
            'Concepto',
            'Método de Pago',
            'Monto',
            'Descripción',
            'Autorizado por',
            'Referencia',
            'Creado por',
            'Fecha de Creación',
        ];
    }

    public function map($row): array
    {
        return [
            $row->fecha,
            $row->hora,
            ucfirst(trim((string) $row->tipo)),
            $row->concepto,
            $row->metodo_pago ?? '-',
            (float) $row->monto,
            $row->descripcion,
            $row->Autoriza ? ucfirst(trim($row->Autoriza->name . ' ' . $row->Autoriza->lastname)) : '-',
            $row->referencia,
            $row->usuario ? ucfirst(trim($row->usuario->name . ' ' . $row->usuario->lastname)) : '-',
            $row->created_at,
        ];
    }

    public function columnFormats(): array
    {
        return [
            'F' => '$#,##0.00',
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $lastDataRow = $sheet->getHighestRow();
                $hasRows = $lastDataRow >= 2;

                // Estilo de encabezados (fila 1)
                $sheet->getStyle('A1:K1')->applyFromArray([
                    'font' => [
                        'bold' => true,
                        'color' => ['rgb' => 'FFFFFF'],
                    ],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => '1E293B'],
                    ],
                    'alignment' => [
                        'vertical' => Alignment::VERTICAL_CENTER,
                    ],
                ]);
                $sheet->getRowDimension(1)->setRowHeight(22);

                // Bloque de resumen debajo de los movimientos
                $summaryHeaderRow = $lastDataRow + 2;
                $ingresosRow = $summaryHeaderRow + 1;
                $egresosRow = $summaryHeaderRow + 2;
                $gananciaRow = $summaryHeaderRow + 3;

                $periodoTexto = ($this->fechaInicio && $this->fechaFin)
                    ? "Periodo: {$this->fechaInicio} al {$this->fechaFin}"
                    : 'Periodo: Todos los registros';
                if ($this->tipo) {
                    $periodoTexto .= ' (' . ucfirst($this->tipo) . ')';
                }

                $sheet->mergeCells("A{$summaryHeaderRow}:D{$summaryHeaderRow}");
                $sheet->setCellValue("A{$summaryHeaderRow}", $periodoTexto);
                $sheet->setCellValue("E{$summaryHeaderRow}", 'RESUMEN GENERAL');
                $sheet->setCellValue("F{$summaryHeaderRow}", 'TOTAL');

                $sheet->setCellValue("E{$ingresosRow}", 'Total Ingresos:');
                $sheet->setCellValue(
                    "F{$ingresosRow}",
                    $hasRows ? "=SUMIF(C2:C{$lastDataRow},\"Ingreso\",F2:F{$lastDataRow})" : 0
                );

                $sheet->setCellValue("E{$egresosRow}", 'Total Egresos:');
                $sheet->setCellValue(
                    "F{$egresosRow}",
                    $hasRows ? "=SUMIF(C2:C{$lastDataRow},\"Egreso\",F2:F{$lastDataRow})" : 0
                );

                $sheet->setCellValue("E{$gananciaRow}", 'Ganancia Estimada:');
                $sheet->setCellValue("F{$gananciaRow}", "=F{$ingresosRow}-F{$egresosRow}");

                // Estilos del bloque de resumen
                $sheet->getStyle("A{$summaryHeaderRow}:D{$summaryHeaderRow}")->applyFromArray([
                    'font' => ['italic' => true, 'color' => ['rgb' => '475569']],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_RIGHT,
                        'vertical' => Alignment::VERTICAL_CENTER,
                    ],
                ]);

                $sheet->getStyle("E{$summaryHeaderRow}:F{$summaryHeaderRow}")->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => '334155'],
                    ],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                ]);

                $sheet->getStyle("E{$ingresosRow}:F{$ingresosRow}")->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['rgb' => '15803D']],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => 'ECFDF5'],
                    ],
                ]);

                $sheet->getStyle("E{$egresosRow}:F{$egresosRow}")->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['rgb' => 'B91C1C']],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => 'FEF2F2'],
                    ],
                ]);

                $sheet->getStyle("E{$gananciaRow}:F{$gananciaRow}")->applyFromArray([
                    'font' => ['bold' => true, 'size' => 12, 'color' => ['rgb' => '1D4ED8']],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => 'DBEAFE'],
                    ],
                ]);

                $sheet->getStyle("E{$summaryHeaderRow}:F{$gananciaRow}")->getBorders()->getAllBorders()
                    ->setBorderStyle(Border::BORDER_THIN)
                    ->getColor()->setRGB('CBD5E1');

                $sheet->getStyle("F{$ingresosRow}:F{$gananciaRow}")->getNumberFormat()
                    ->setFormatCode('$#,##0.00');

                $sheet->getStyle("E{$ingresosRow}:E{$gananciaRow}")->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_RIGHT);

                $sheet->getRowDimension($summaryHeaderRow)->setRowHeight(20);
                $sheet->getRowDimension($ingresosRow)->setRowHeight(20);
                $sheet->getRowDimension($egresosRow)->setRowHeight(20);
                $sheet->getRowDimension($gananciaRow)->setRowHeight(24);

                // Recalcular anchos incluyendo las filas de resumen agregadas
                foreach (range('A', 'K') as $col) {
                    $sheet->getColumnDimension($col)->setAutoSize(true);
                }
                $sheet->calculateColumnWidths();
                if ($sheet->getColumnDimension('E')->getWidth() < 24) {
                    $sheet->getColumnDimension('E')->setWidth(24);
                }
                if ($sheet->getColumnDimension('F')->getWidth() < 18) {
                    $sheet->getColumnDimension('F')->setWidth(18);
                }
            },
        ];
    }
}
