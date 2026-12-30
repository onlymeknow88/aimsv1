<?php

namespace Modules\FieldLeadership\App\Exports;

use Carbon\Carbon;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class FieldLeadershipSapAttendanceTemplateExport implements FromCollection, WithMapping, WithTitle, WithEvents
{
    protected $employees;
    protected int $year;
    protected int $month;
    protected $rosters;

    protected array $monthsData = [];
    protected array $dayShort = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];

    public function __construct($employees, int $year, int $month = 0, $rosters = null)
    {
        $this->employees = $employees;
        $this->year = $year;
        $this->month = $month;
        $this->rosters = $rosters;
        $this->prepareMonthsData();
    }

    protected function prepareMonthsData(): void
    {
        $this->monthsData = [];

        $monthsToProcess = ($this->month >= 1 && $this->month <= 12)
            ? [$this->month]
            : range(1, 12);

        foreach ($monthsToProcess as $m) {
            $daysInMonth = Carbon::create($this->year, $m, 1)->daysInMonth;
            $monthName = Carbon::create($this->year, $m, 1)->translatedFormat('F');

            $slices = [];
            $curSlice = null;
            for ($d = 1; $d <= $daysInMonth; $d++) {
                $date = new \DateTime("{$this->year}-{$m}-{$d}", new \DateTimeZone('UTC'));
                $wNum = (int) $date->format('W');

                if (!$curSlice || $curSlice['weekNum'] !== $wNum) {
                    if ($curSlice) {
                        $slices[] = $curSlice;
                    }
                    $curSlice = [
                        'weekNum'  => $wNum,
                        'count'    => 1,
                        'startDay' => $d,
                        'endDay'   => $d,
                    ];
                } else {
                    $curSlice['count']++;
                    $curSlice['endDay'] = $d;
                }
            }
            if ($curSlice) {
                $slices[] = $curSlice;
            }

            $this->monthsData[$m] = [
                'month'       => $m,
                'name'        => $monthName,
                'daysInMonth' => $daysInMonth,
                'slices'      => $slices,
            ];
        }
    }

    public function collection()
    {
        return collect($this->employees);
    }

    public function title(): string
    {
        if ($this->month >= 1 && $this->month <= 12) {
            $monthName = Carbon::create($this->year, $this->month, 1)->translatedFormat('F');
            return "Roster {$monthName} {$this->year}";
        }
        return "Roster Full Year {$this->year}";
    }

    public function map($emp): array
    {
        $nik = $emp->nik ?? ($emp->id_number ?? ($emp->number ?? '—'));
        $pos = $emp->position_name ?? ($emp->position ?? ($emp->grade ?? '—'));

        $row = [
            $nik,
            $emp->name ?? '—',
            $emp->department_name ?? '—',
            $pos,
        ];

        foreach ($this->monthsData as $mNum => $mData) {
            $key = $emp->id . '_' . $mNum;
            $rosterRecord = $this->rosters && isset($this->rosters[$key]) ? $this->rosters[$key]->first() : null;

            $attDays = [];
            if ($rosterRecord && !empty($rosterRecord->attendance_days)) {
                $attDays = is_string($rosterRecord->attendance_days)
                    ? json_decode($rosterRecord->attendance_days, true)
                    : (array) $rosterRecord->attendance_days;
            }

            for ($d = 1; $d <= $mData['daysInMonth']; $d++) {
                // Ambil nilai riil dari database. Jika tidak ada / belum diisi, biarkan kosong ''
                $val = $attDays[(string)$d] ?? ($attDays[$d] ?? '');
                $row[] = ($val === '' || $val === null || $val === '-') ? '' : (string) $val;
            }
        }

        return $row;
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $lastRow = count($this->employees) + 3;

                // Total kolom hari
                $totalDays = 0;
                foreach ($this->monthsData as $mData) {
                    $totalDays += $mData['daysInMonth'];
                }
                $lastColIndex = 4 + $totalDays;
                $endColLetter = Coordinate::stringFromColumnIndex($lastColIndex);

                // Sisipkan 3 baris header di awal
                $sheet->insertNewRowBefore(1, 3);

                // Baris 1-3 Kolom Tetap (A-D)
                $sheet->setCellValue('A1', 'NIK');
                $sheet->setCellValue('B1', 'NAMA KARYAWAN');
                $sheet->setCellValue('C1', 'DEPARTEMEN');
                $sheet->setCellValue('D1', 'JABATAN');

                $sheet->mergeCells('A1:A3');
                $sheet->mergeCells('B1:B3');
                $sheet->mergeCells('C1:C3');
                $sheet->mergeCells('D1:D3');

                $sheet->getColumnDimension('A')->setWidth(16);
                $sheet->getColumnDimension('B')->setWidth(26);
                $sheet->getColumnDimension('C')->setWidth(20);
                $sheet->getColumnDimension('D')->setWidth(22);

                $colPointer = 5;

                foreach ($this->monthsData as $mNum => $mData) {
                    $startMonthCol = $colPointer;
                    $endMonthCol = $colPointer + $mData['daysInMonth'] - 1;

                    $startMonthLetter = Coordinate::stringFromColumnIndex($startMonthCol);
                    $endMonthLetter = Coordinate::stringFromColumnIndex($endMonthCol);

                    // Header Level 1: Bulan
                    $sheet->mergeCells("{$startMonthLetter}1:{$endMonthLetter}1");
                    $sheet->setCellValue("{$startMonthLetter}1", strtoupper("{$mData['name']} {$this->year}"));

                    // Header Level 2: Week W1..W52
                    $weekPointer = $startMonthCol;
                    foreach ($mData['slices'] as $slice) {
                        $startWLetter = Coordinate::stringFromColumnIndex($weekPointer);
                        $endWCol = $weekPointer + $slice['count'] - 1;
                        $endWLetter = Coordinate::stringFromColumnIndex($endWCol);

                        if ($slice['count'] > 1) {
                            $sheet->mergeCells("{$startWLetter}2:{$endWLetter}2");
                        }
                        $sheet->setCellValue("{$startWLetter}2", "W{$slice['weekNum']}");
                        $weekPointer = $endWCol + 1;
                    }

                    // Header Level 3: Tanggal 1..31 & Nama Hari
                    for ($d = 1; $d <= $mData['daysInMonth']; $d++) {
                        $currentDayCol = $colPointer + $d - 1;
                        $colLetter = Coordinate::stringFromColumnIndex($currentDayCol);
                        $sheet->getColumnDimension($colLetter)->setWidth(5);

                        $date = new \DateTime("{$this->year}-{$mNum}-{$d}", new \DateTimeZone('UTC'));
                        $dow = (int) $date->format('w');
                        $dayLabel = $this->dayShort[$dow] ?? '';

                        $sheet->setCellValue("{$colLetter}3", "{$dayLabel}\n{$d}");
                        $sheet->getStyle("{$colLetter}3")->getAlignment()->setWrapText(true);

                        if ($dow === 0) {
                            $sheet->getStyle("{$colLetter}3")->getFill()
                                ->setFillType(Fill::FILL_SOLID)
                                ->getStartColor()->setRGB('FEE2E2'); // merah muda
                        } elseif ($dow === 6) {
                            $sheet->getStyle("{$colLetter}3")->getFill()
                                ->setFillType(Fill::FILL_SOLID)
                                ->getStartColor()->setRGB('FEF3C7'); // kuning muda
                        }
                    }

                    $colPointer = $endMonthCol + 1;
                }

                $firstDayColLetter = Coordinate::stringFromColumnIndex(5);

                // Styling Level 1 & Fixed Columns
                $sheet->getStyle("A1:D3")->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical'   => Alignment::VERTICAL_CENTER,
                    ],
                    'fill' => [
                        'fillType'   => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => '153B73'], // Dark Navy
                    ],
                ]);

                // Background Level 1 Bulan
                $sheet->getStyle("{$firstDayColLetter}1:{$endColLetter}1")->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 11],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical'   => Alignment::VERTICAL_CENTER,
                    ],
                    'fill' => [
                        'fillType'   => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => '1E40AF'], // Royal Blue
                    ],
                ]);

                // Background Level 2 Week
                $sheet->getStyle("{$firstDayColLetter}2:{$endColLetter}2")->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 9],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical'   => Alignment::VERTICAL_CENTER,
                    ],
                    'fill' => [
                        'fillType'   => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => '0284C7'], // Sky Blue
                    ],
                ]);

                // Background Level 3
                $sheet->getStyle("A3:{$endColLetter}3")->applyFromArray([
                    'font' => ['bold' => true, 'size' => 8],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical'   => Alignment::VERTICAL_CENTER,
                    ],
                ]);

                $sheet->getRowDimension(1)->setRowHeight(24);
                $sheet->getRowDimension(2)->setRowHeight(20);
                $sheet->getRowDimension(3)->setRowHeight(28);

                // Border dan alignment baris isi
                if ($lastRow >= 4) {
                    $sheet->getStyle("A1:{$endColLetter}{$lastRow}")->applyFromArray([
                        'borders' => [
                            'allBorders' => [
                                'borderStyle' => Border::BORDER_THIN,
                                'color'       => ['rgb' => 'CBD5E1'],
                            ],
                        ],
                    ]);

                    $sheet->getStyle("A4:A{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("E4:{$endColLetter}{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                }
            },
        ];
    }
}
