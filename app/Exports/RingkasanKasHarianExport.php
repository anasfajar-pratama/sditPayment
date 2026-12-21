<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class RingkasanKasHarianExport implements FromArray, WithColumnWidths, WithStrictNullComparison, WithStyles
{
    private const COLUMN_WIDTHS = [
        'No'              => 6,
        'Tanggal'         => 14,
        'Keterangan'      => 44,
        'Akun'            => 24,
        'Rekening Tujuan' => 24,
        'Pengirim'        => 22,
        'Debit'           => 14,
        'Kredit'          => 14,
        'Saldo'           => 16,
    ];

    private array $rows = [];

    private int $headerRow = 0;

    private int $firstDataRow = 0;

    private int $lastDataRow = 0;

    private int $totalRow = 0;

    private string $lastColumn;

    public function __construct(
        private readonly array $headings,
        private readonly array $data,
        private readonly string $judul,
        private readonly string $periode,
        private readonly float $totalDebit,
        private readonly float $totalKredit,
    ) {
        $this->lastColumn = Coordinate::stringFromColumnIndex(count($this->headings));
        $this->build();
    }

    public function array(): array
    {
        return $this->rows;
    }

    public function columnWidths(): array
    {
        $widths = [];

        foreach ($this->headings as $index => $heading) {
            $widths[Coordinate::stringFromColumnIndex($index + 1)] = self::COLUMN_WIDTHS[$heading] ?? 14;
        }

        return $widths;
    }

    public function styles(Worksheet $sheet): array
    {
        $lastCol = $this->lastColumn;

        $sheet->getRowDimension(1)->setRowHeight(24);

        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->mergeCells("A2:{$lastCol}2");
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(11);
        $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $headerRange = "A{$this->headerRow}:{$lastCol}{$this->headerRow}";

        $sheet->getStyle($headerRange)->applyFromArray([
            'font' => [
                'bold'  => true,
                'color' => ['argb' => 'FFFFFFFF'],
            ],
            'fill' => [
                'fillType'   => Fill::FILL_SOLID,
                'startColor' => ['argb' => 'FF1F2937'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical'   => Alignment::VERTICAL_CENTER,
            ],
        ]);

        $sheet->getStyle($headerRange)->getBorders()
            ->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

        if ($this->lastDataRow >= $this->firstDataRow) {
            $dataRange = "A{$this->firstDataRow}:{$lastCol}{$this->lastDataRow}";

            $sheet->getStyle($dataRange)->getBorders()
                ->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

            $sheet->getStyle("A{$this->firstDataRow}:A{$this->lastDataRow}")
                ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            $sheet->getStyle("B{$this->firstDataRow}:B{$this->lastDataRow}")
                ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            foreach (['Debit', 'Kredit', 'Saldo'] as $heading) {
                $col = $this->columnFor($heading);
                if (! $col) {
                    continue;
                }

                $sheet->getStyle("{$col}{$this->firstDataRow}:{$col}{$this->lastDataRow}")
                    ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

                $sheet->getStyle("{$col}{$this->firstDataRow}:{$col}{$this->lastDataRow}")
                    ->getNumberFormat()->setFormatCode('#,##0');
            }
        }

        $totalRange = "A{$this->totalRow}:{$lastCol}{$this->totalRow}";

        $sheet->getStyle($totalRange)->applyFromArray([
            'font' => [
                'bold'  => true,
                'color' => ['argb' => 'FFFFFFFF'],
            ],
            'fill' => [
                'fillType'   => Fill::FILL_SOLID,
                'startColor' => ['argb' => 'FF1F2937'],
            ],
        ]);

        $sheet->getStyle($totalRange)->getBorders()
            ->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

        foreach (['Debit', 'Kredit', 'Saldo'] as $heading) {
            $col = $this->columnFor($heading);
            if (! $col) {
                continue;
            }

            $sheet->getStyle("{$col}{$this->totalRow}")
                ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

            $sheet->getStyle("{$col}{$this->totalRow}")
                ->getNumberFormat()->setFormatCode('#,##0');
        }

        return [];
    }

    private function build(): void
    {
        $colCount = count($this->headings);
        $blank    = array_fill(0, $colCount, '');

        $this->rows[] = [$this->judul];
        $this->rows[] = ['Periode: ' . $this->periode];
        $this->rows[] = $blank;

        $this->headerRow = count($this->rows) + 1;
        $this->rows[]    = $this->headings;

        $this->firstDataRow = $this->headerRow + 1;

        foreach ($this->data as $row) {
            $this->rows[] = $row;
        }

        $this->lastDataRow = count($this->rows);
        $this->totalRow    = count($this->rows) + 1;

        $totalRow = array_fill(0, $colCount, '');

        $debitIndex  = array_search('Debit', $this->headings, true);
        $kreditIndex = array_search('Kredit', $this->headings, true);
        $saldoIndex  = array_search('Saldo', $this->headings, true);

        if ($debitIndex !== false) {
            $totalRow[max(0, $debitIndex - 1)] = 'TOTAL';
            $totalRow[$debitIndex]             = $this->totalDebit;
        }

        if ($kreditIndex !== false) {
            $totalRow[$kreditIndex] = $this->totalKredit;
        }

        if ($saldoIndex !== false) {
            $totalRow[$saldoIndex] = $this->totalDebit - $this->totalKredit;
        }

        $this->rows[] = $totalRow;
    }

    private function columnFor(string $heading): ?string
    {
        $index = array_search($heading, $this->headings, true);

        if ($index === false) {
            return null;
        }

        return Coordinate::stringFromColumnIndex($index + 1);
    }
}
