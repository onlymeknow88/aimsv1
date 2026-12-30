<?php

namespace Modules\FieldLeadership\App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class FieldLeadershipSapTemplateExport implements FromCollection, WithMapping, ShouldAutoSize, WithStyles, WithTitle, WithEvents
{
    protected $employees;
    protected array $computedTargets;
    protected int $year;
    protected array $weeksGrouped = [];
    protected array $allWeeks = [];

    protected array $monthKeys = [
        'january', 'february', 'march', 'april', 'may', 'june',
        'july', 'august', 'september', 'october', 'november', 'december'
    ];

    public function __construct($employees, array $computedTargets = [], ?int $year = null)
    {
        $this->employees = $employees;
        $this->computedTargets = $computedTargets;
        $this->year = $year ?: (int) date('Y');
        $this->calculateIsoWeeks();
    }

    protected function calculateIsoWeeks(): void
    {
        $jan4 = new \DateTime("{$this->year}-01-04", new \DateTimeZone('UTC'));
        $dayOfWeek = (int) $jan4->format('N');
        $week1Monday = (clone $jan4)->modify('-' . ($dayOfWeek - 1) . ' days');

        $dec28 = new \DateTime("{$this->year}-12-28", new \DateTimeZone('UTC'));
        $dec28Day = (int) $dec28->format('N');
        $lastMonday = (clone $dec28)->modify('-' . ($dec28Day - 1) . ' days');

        $diffDays = $week1Monday->diff($lastMonday)->days;
        $totalWeeks = (int) round($diffDays / 7) + 1;

        $this->weeksGrouped = array_fill(0, 12, []);
        $this->allWeeks = [];

        for ($w = 1; $w <= $totalWeeks; $w++) {
            $mon = (clone $week1Monday)->modify('+' . (($w - 1) * 7) . ' days');
            $thu = (clone $mon)->modify('+3 days');
            $mIndex = min(11, max(0, (int) $thu->format('n') - 1));

            $item = [
                'week'  => $w,
                'month' => $mIndex,
                'label' => "W{$w}",
            ];
            $this->allWeeks[] = $item;
            $this->weeksGrouped[$mIndex][] = $item;
        }
    }

    public function collection()
    {
        return collect($this->employees);
    }

    public function title(): string
    {
        return 'Template Target SAP ' . $this->year;
    }

    public function map($emp): array
    {
        // Ambil target hasil kalkulasi dari sap_setup & grade karyawan
        $targetInfo = $this->computedTargets[$emp->id] ?? null;
        $annualTarget = $targetInfo['total'] ?? null;
        $monthlyTargets = $targetInfo['monthly'] ?? [];

        $row = [
            $emp->number ?: $emp->id_number,
            $emp->name,
            $emp->department_name ?? '—',
            $annualTarget !== null ? (int) $annualTarget : '',
        ];

        // Bagi target bulanan secara merata ke minggu-minggu di dalam bulan tersebut
        foreach ($this->allWeeks as $w) {
            $mIndex = $w['month'];
            $mKey = $this->monthKeys[$mIndex] ?? null;
            $mTarget = $mKey && isset($monthlyTargets[$mKey]) ? (int) $monthlyTargets[$mKey] : 0;

            $weeksInMonthCount = max(1, count($this->weeksGrouped[$mIndex] ?? []));
            $targetPerWeek = (int) ceil($mTarget / $weeksInMonthCount);

            $row[] = $mTarget > 0 ? $targetPerWeek : 0;
        }

        return $row;
    }

    public function styles(Worksheet $sheet)
    {
        return [];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();

                // Sisipkan 2 baris di awal untuk header bertingkat
                $sheet->insertNewRowBefore(1, 2);

                // Baris 1 & 2: Header Kolom Utama
                $sheet->setCellValue('A1', 'NIK');
                $sheet->mergeCells('A1:A2');

                $sheet->setCellValue('B1', 'Nama Personil');
                $sheet->mergeCells('B1:B2');

                $sheet->setCellValue('C1', 'Departemen');
                $sheet->mergeCells('C1:C2');

                $sheet->setCellValue('D1', 'Target Tahunan');
                $sheet->mergeCells('D1:D2');

                // Baris 1: Nama Bulan, Baris 2: Nomor Week (W1, W2, ...)
                $monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
                $colIdx = 5; // Mulai dari kolom E

                for ($m = 0; $m < 12; $m++) {
                    $weeksInMonth = $this->weeksGrouped[$m] ?? [];
                    $count = count($weeksInMonth);
                    if ($count === 0) continue;

                    $startCol = Coordinate::stringFromColumnIndex($colIdx);
                    $endCol   = Coordinate::stringFromColumnIndex($colIdx + $count - 1);

                    // Set header bulan dan merge sepanjang minggu di bulan tersebut
                    $sheet->setCellValue("{$startCol}1", $monthNames[$m]);
                    if ($startCol !== $endCol) {
                        $sheet->mergeCells("{$startCol}1:{$endCol}1");
                    }

                    // Set subheader week di baris 2
                    foreach ($weeksInMonth as $i => $wObj) {
                        $wCol = Coordinate::stringFromColumnIndex($colIdx + $i);
                        $sheet->setCellValue("{$wCol}2", $wObj['label']);
                    }

                    $colIdx += $count;
                }

                $lastColLetter = Coordinate::stringFromColumnIndex($colIdx - 1);
                $totalDataRows = count($this->employees);
                $lastRow = $totalDataRows + 2;

                // Styling Header Baris 1 & 2
                $sheet->getStyle("A1:{$lastColLetter}2")->applyFromArray([
                    'font' => [
                        'bold'  => true,
                        'color' => ['rgb' => 'FFFFFF'],
                        'size'  => 10,
                    ],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical'   => Alignment::VERTICAL_CENTER,
                    ],
                ]);

                // Background Header Utama & Bulan (Sky Blue #0284C7)
                $sheet->getStyle("A1:{$lastColLetter}1")->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()->setRGB('0284C7');

                // Background Subheader Week (Navy Blue #153B73)
                $sheet->getStyle("A2:{$lastColLetter}2")->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()->setRGB('153B73');

                $sheet->getRowDimension(1)->setRowHeight(24);
                $sheet->getRowDimension(2)->setRowHeight(20);

                // Border dan alignment untuk seluruh tabel
                if ($lastRow >= 3) {
                    $sheet->getStyle("A1:{$lastColLetter}{$lastRow}")->applyFromArray([
                        'borders' => [
                            'allBorders' => [
                                'borderStyle' => Border::BORDER_THIN,
                                'color'       => ['rgb' => 'CBD5E1'],
                            ],
                        ],
                    ]);

                    $sheet->getStyle("A3:A{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("D3:{$lastColLetter}{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                }
            },
        ];
    }
}
