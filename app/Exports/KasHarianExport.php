<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class KasHarianExport implements FromArray, WithColumnWidths, WithStrictNullComparison, WithStyles
{
    private const HEADINGS = [
        'No',
        'Tanggal',
        'Uraian',
        'Debit',
        'Kredit',
        'Saldo',
    ];

    private array $rows = [];

    private int $headerRow = 4;

    private int $totalRow = 0;

    public function __construct(
        private readonly array $entries,
        private readonly string $judulPeriode,
        private readonly float $totalDebit,
        private readonly float $totalKredit,
        private readonly float $saldoAkhir,
    ) {
        $this->build();
    }

    public function array(): array
    {
        return $this->rows;
    }

    public function columnWidths(): array
    {
        return [
            'A' => 6,
            'B' => 14,
            'C' => 50,
            'D' => 14,
            'E' => 14,
            'F' => 16,
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        $lastRow = count($this->rows);

        $sheet->getRowDimension(1)->setRowHeight(24);

        $sheet->mergeCells('A1:F1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->mergeCells('A2:F2');
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(11);
        $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $headerRange = "A{$this->headerRow}:F{$this->headerRow}";

        $sheet->getStyle($headerRange)->applyFromArray([
            'font' => [
                'bold' => true,
                'color' => ['argb' => 'FFFFFFFF'],
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['argb' => 'FF1F2937'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);

        $sheet->getStyle($headerRange)->getBorders()
            ->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

        $firstRow = $this->headerRow + 1;

        $sheet->getStyle("A{$firstRow}:F{$lastRow}")
            ->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

        $totalRange = "A{$this->totalRow}:F{$this->totalRow}";

        $sheet->getStyle($totalRange)->applyFromArray([
            'font' => [
                'bold' => true,
                'color' => ['argb' => 'FFFFFFFF'],
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['argb' => 'FF1F2937'],
            ],
        ]);

        $sheet->getStyle("A{$firstRow}:A{$lastRow}")
            ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->getStyle("B{$firstRow}:B{$lastRow}")
            ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->getStyle("D{$firstRow}:F{$lastRow}")
            ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

        $sheet->getStyle("D{$firstRow}:F{$lastRow}")
            ->getNumberFormat()->setFormatCode('#,##0');

        return [];
    }

    private function build(): void
    {
        $blank = array_fill(0, 6, '');

        $this->rows[] = ['LAPORAN KAS GABUNGAN'];
        $this->rows[] = ['Periode: '.$this->judulPeriode];
        $this->rows[] = $blank;
        $this->rows[] = self::HEADINGS;

        foreach ($this->entries as $index => $entry) {
            $this->rows[] = [
                $index + 1,
                $entry['tanggal'],
                $entry['uraian'],
                (float) ($entry['debit'] ?? 0),
                (float) ($entry['kredit'] ?? 0),
                (float) $entry['saldo'],
            ];
        }

        $this->totalRow = count($this->rows) + 1;

        $this->rows[] = [
            '',
            '',
            'TOTAL',
            $this->totalDebit,
            $this->totalKredit,
            $this->saldoAkhir,
        ];
    }
}
