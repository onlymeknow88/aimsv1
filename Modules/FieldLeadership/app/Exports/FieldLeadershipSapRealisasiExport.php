<?php

namespace Modules\FieldLeadership\App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class FieldLeadershipSapRealisasiExport implements FromCollection, WithMapping, WithTitle, WithEvents
{
    protected array $items;
    protected int $year;
    protected array $program;
    protected int $startWeek;
    protected int $endWeek;

    public function __construct(
        array $items,
        int $year,
        array $program,
        int $startWeek = 1,
        int $endWeek = 52
    ) {
        $this->items     = $items;
        $this->year      = $year;
        $this->program   = $program;
        $this->startWeek = max(1, min(53, $startWeek));
        $this->endWeek   = max($this->startWeek, min(53, $endWeek));
    }

    public function collection()
    {
        return collect($this->items);
    }

    public function title(): string
    {
        $progName = $this->program['name'] ?? 'Realisasi';
        return "Realisasi {$progName} {$this->year}";
    }

    public function map($row): array
    {
        static $no = 0;
        $no++;

        $nik       = $row['employee_number'] ?? '—';
        $name      = $row['name'] ?? '—';
        $dept      = $row['department_name'] ?? '—';
        $position  = $row['position'] ?? '—';
        $target    = $row['target_monthly'] ?? 0;
        $ytdActual = $row['ytd_total'] ?? 0;
        $ach       = $row['achievement'] ?? null;
        $achLabel  = $ach !== null ? "{$ach}%" : '—';

        $weeks = $row['weeks'] ?? [];

        $data = [
            $no,
            $nik,
            $name,
            $dept,
            $position,
            $target > 0 ? (int) $target : 0,
        ];

        for ($w = $this->startWeek; $w <= $this->endWeek; $w++) {
            $val = $weeks[$w] ?? 0;
            $data[] = (int) $val;
        }

        $data[] = (int) $ytdActual;
        $data[] = $achLabel;

        return $data;
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $totalRows = count($this->items);

                $sheet->insertNewRowBefore(1, 3);

                $progName = strtoupper($this->program['name'] ?? 'PROGRAM K3');
                $totalWeekCols = ($this->endWeek - $this->startWeek + 1);
                $lastColIndex = 6 + $totalWeekCols + 2; // + No..Target (6) + Weeks + YTD + %
                $lastColLetter = Coordinate::stringFromColumnIndex($lastColIndex);

                // Baris 1: Judul
                $sheet->mergeCells("A1:{$lastColLetter}1");
                $sheet->setCellValue('A1', "REKAP REALISASI PROGRAM K3 — {$progName} (TAHUN {$this->year})");
                $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('153B73'));
                $sheet->getStyle('A1')->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->getRowDimension(1)->setRowHeight(28);

                // Baris 2: Periode
                $sheet->mergeCells("A2:{$lastColLetter}2");
                $sheet->setCellValue('A2', "Periode: Week {$this->startWeek} s.d. Week {$this->endWeek} | Diekspor pada: " . date('d/m/Y H:i'));
                $sheet->getStyle('A2')->getFont()->setSize(10)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('64748B'));
                $sheet->getRowDimension(2)->setRowHeight(20);

                // Baris 3: Header Tabel
                $sheet->setCellValue('A3', 'NO');
                $sheet->setCellValue('B3', 'NIK');
                $sheet->setCellValue('C3', 'NAMA KARYAWAN');
                $sheet->setCellValue('D3', 'DEPARTEMEN');
                $sheet->setCellValue('E3', 'JABATAN');
                $sheet->setCellValue('F3', 'TARGET/BLN');

                $sheet->getColumnDimension('A')->setWidth(6);
                $sheet->getColumnDimension('B')->setWidth(16);
                $sheet->getColumnDimension('C')->setWidth(26);
                $sheet->getColumnDimension('D')->setWidth(20);
                $sheet->getColumnDimension('E')->setWidth(22);
                $sheet->getColumnDimension('F')->setWidth(14);

                $colPointer = 7;
                for ($w = $this->startWeek; $w <= $this->endWeek; $w++) {
                    $cLetter = Coordinate::stringFromColumnIndex($colPointer);
                    $sheet->setCellValue("{$cLetter}3", "W{$w}");
                    $sheet->getColumnDimension($cLetter)->setWidth(6);
                    $colPointer++;
                }

                $ytdColLetter = Coordinate::stringFromColumnIndex($colPointer);
                $sheet->setCellValue("{$ytdColLetter}3", 'TOTAL YTD');
                $sheet->getColumnDimension($ytdColLetter)->setWidth(12);
                $colPointer++;

                $achColLetter = Coordinate::stringFromColumnIndex($colPointer);
                $sheet->setCellValue("{$achColLetter}3", '% CAPAIAN');
                $sheet->getColumnDimension($achColLetter)->setWidth(14);

                $sheet->getRowDimension(3)->setRowHeight(26);

                $headerRange = "A3:{$lastColLetter}3";
                $sheet->getStyle($headerRange)->getFont()->setBold(true)->setSize(11);
                $sheet->getStyle($headerRange)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER)->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle($headerRange)->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()->setARGB('FFF1F5F9');

                $sheet->getStyle("{$ytdColLetter}3:{$achColLetter}3")->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()->setARGB('FFE0F2FE');

                $lastRow = $totalRows + 3;
                $tableRange = "A3:{$lastColLetter}{$lastRow}";

                $sheet->getStyle($tableRange)->getBorders()->getAllBorders()->applyFromArray([
                    'borderStyle' => Border::BORDER_THIN,
                    'color'       => ['argb' => 'FFE2E8F0'],
                ]);

                if ($totalRows > 0) {
                    $sheet->getStyle("A4:A{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("F4:{$lastColLetter}{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                }
            },
        ];
    }
}
