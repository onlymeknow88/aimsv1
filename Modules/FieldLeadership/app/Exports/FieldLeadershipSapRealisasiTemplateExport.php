<?php

namespace Modules\FieldLeadership\App\Exports;

use Carbon\Carbon;
use Modules\FieldLeadership\App\Services\SapWeeklyCounter;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class FieldLeadershipSapRealisasiTemplateExport implements FromCollection, WithMapping, WithTitle, WithEvents
{
    protected $employees;
    protected int $year;
    protected array $program;
    protected int $startWeek;
    protected int $endWeek;
    protected array $weeklyData;
    protected int $currentIsoWeek;
    protected int $currentYear;

    public function __construct(
        $employees,
        int $year,
        array $program,
        int $startWeek = 1,
        int $endWeek = 52,
        array $weeklyData = []
    ) {
        $this->employees      = $employees;
        $this->year           = $year;
        $this->program        = $program;
        $this->startWeek      = max(1, min(53, $startWeek));
        $this->endWeek        = max($this->startWeek, min(53, $endWeek));
        $this->weeklyData     = $weeklyData;

        $now                  = Carbon::now();
        $this->currentYear    = (int) $now->year;
        $this->currentIsoWeek = SapWeeklyCounter::getWeekNumber($now);
    }

    public function collection()
    {
        return collect($this->employees);
    }

    public function title(): string
    {
        $rawName = $this->program['name'] ?? 'Realisasi';
        $cleaned = preg_replace('/[\\\\\/\?\*\:\[\]]/', '', $rawName);
        $short   = mb_substr(trim($cleaned), 0, 18);
        return "Template {$short} {$this->year}";
    }

    public function map($emp): array
    {
        $nik = $emp->nik ?? ($emp->id_number ?? ($emp->number ?? '—'));
        $pos = $emp->position_name ?? ($emp->position ?? '—');
        $dept = $emp->department_name ?? '—';
        $target = $emp->target_monthly ?? 0;

        $empWeeks = $this->weeklyData[$emp->id] ?? [];

        $row = [
            $nik,
            $emp->name ?? '—',
            $dept,
            $pos,
            $target > 0 ? (int) $target : 0,
        ];

        for ($w = $this->startWeek; $w <= $this->endWeek; $w++) {
            $val = $empWeeks[$w] ?? '';
            $row[] = ($val === '' || $val === null) ? '' : (int) $val;
        }

        return $row;
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $totalEmployees = count($this->employees);

                // Sisipkan 3 baris di atas untuk judul dan header
                $sheet->insertNewRowBefore(1, 3);

                $progName = strtoupper($this->program['name'] ?? 'PROGRAM K3');
                $totalWeekCols = ($this->endWeek - $this->startWeek + 1);
                $lastColIndex = 5 + $totalWeekCols;
                $lastColLetter = Coordinate::stringFromColumnIndex($lastColIndex);

                // Baris 1: Judul Utama
                $sheet->mergeCells("A1:{$lastColLetter}1");
                $sheet->setCellValue('A1', "TEMPLATE INPUT REALISASI MINGGUAN — {$progName} (TAHUN {$this->year})");
                $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('153B73'));
                $sheet->getStyle('A1')->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->getRowDimension(1)->setRowHeight(28);

                // Baris 2: Catatan Aturan
                $sheet->mergeCells("A2:{$lastColLetter}2");
                $sheet->setCellValue('A2', "Catatan: Minggu yang telah berlalu (< Week {$this->currentIsoWeek}) terkunci dan tidak dapat diubah. Masukkan angka bilangan bulat (0-999).");
                $sheet->getStyle('A2')->getFont()->setItalic(true)->setSize(10)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('64748B'));
                $sheet->getRowDimension(2)->setRowHeight(20);

                // Baris 3: Header Tabel
                $sheet->setCellValue('A3', 'NIK');
                $sheet->setCellValue('B3', 'NAMA KARYAWAN');
                $sheet->setCellValue('C3', 'DEPARTEMEN');
                $sheet->setCellValue('D3', 'JABATAN');
                $sheet->setCellValue('E3', 'TARGET/BLN');

                $sheet->getColumnDimension('A')->setWidth(16);
                $sheet->getColumnDimension('B')->setWidth(28);
                $sheet->getColumnDimension('C')->setWidth(22);
                $sheet->getColumnDimension('D')->setWidth(24);
                $sheet->getColumnDimension('E')->setWidth(14);

                $colPointer = 6;
                for ($w = $this->startWeek; $w <= $this->endWeek; $w++) {
                    $cLetter = Coordinate::stringFromColumnIndex($colPointer);
                    $sheet->setCellValue("{$cLetter}3", "W{$w}");
                    $sheet->getColumnDimension($cLetter)->setWidth(7);

                    $isPast = ($this->year < $this->currentYear) ||
                              ($this->year === $this->currentYear && $w < $this->currentIsoWeek);

                    if ($isPast) {
                        // Kunci / beri warna abu-abu untuk minggu lampau
                        $sheet->getStyle("{$cLetter}3")->getFill()
                            ->setFillType(Fill::FILL_SOLID)
                            ->getStartColor()->setARGB('FFF1F5F9');
                    } else {
                        $sheet->getStyle("{$cLetter}3")->getFill()
                            ->setFillType(Fill::FILL_SOLID)
                            ->getStartColor()->setARGB('FFE0F2FE');
                    }

                    $colPointer++;
                }

                $sheet->getRowDimension(3)->setRowHeight(26);

                // Styling Header (A3 s.d. lastCol3)
                $headerRange = "A3:{$lastColLetter}3";
                $sheet->getStyle($headerRange)->getFont()->setBold(true)->setSize(11);
                $sheet->getStyle($headerRange)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->getStyle('A3:E3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle('F3:' . $lastColLetter . '3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                $sheet->getStyle('A3:E3')->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()->setARGB('FFF8FAFC');

                // Border styling
                $lastRow = $totalEmployees + 3;
                $tableRange = "A3:{$lastColLetter}{$lastRow}";

                $sheet->getStyle($tableRange)->getBorders()->getAllBorders()->applyFromArray([
                    'borderStyle' => Border::BORDER_THIN,
                    'color'       => ['argb' => 'FFE2E8F0'],
                ]);

                // Format angka kolom minggu
                if ($totalEmployees > 0) {
                    $sheet->getStyle("E4:{$lastColLetter}{$lastRow}")
                        ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                }
            },
        ];
    }
}
