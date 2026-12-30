<?php

namespace Modules\FieldLeadership\App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class FieldLeadershipSapExport implements FromCollection, WithHeadings, ShouldAutoSize, WithStyles, WithTitle, WithEvents
{
    protected array $items;
    protected int $year;
    protected bool $isYtd;
    protected ?array $activeMonths;
    protected array $rows = [];
    protected array $employeeRowIndices = [];
    protected array $programRowIndices = [];

    protected array $months = [
        'january'   => 'Jan',
        'february'  => 'Feb',
        'march'     => 'Mar',
        'april'     => 'Apr',
        'may'       => 'Mei',
        'june'      => 'Jun',
        'july'      => 'Jul',
        'august'    => 'Agu',
        'september' => 'Sep',
        'october'   => 'Okt',
        'november'  => 'Nov',
        'december'  => 'Des',
    ];

    public function __construct(array $items, int $year, bool $isYtd = false, ?array $activeMonths = null)
    {
        $this->items        = $items;
        $this->year         = $year;
        $this->isYtd        = $isYtd;
        $this->activeMonths = $activeMonths;
        $this->buildExportRows();
    }

    protected function buildExportRows(): void
    {
        $this->rows = [];
        $this->employeeRowIndices = [];
        $this->programRowIndices = [];

        $no = 0;
        $currentRow = 2; // Baris 1 adalah header

        foreach ($this->items as $item) {
            $no++;
            $this->employeeRowIndices[] = $currentRow;

            $targetTotal = ($this->isYtd && isset($item['target']['ytd_total']))
                ? $item['target']['ytd_total']
                : ($item['target']['total'] ?? null);
            $actualTotal = (int) ($item['actual']['total'] ?? 0);
            $achPercent  = $item['achievement'] ?? null;

            $hasTarget = $targetTotal !== null && (int) $targetTotal > 0;
            $status = 'Belum diukur';
            if ($hasTarget) {
                $status = 'Below';
                if ($achPercent >= 100) {
                    $status = 'Achieved';
                } elseif ($achPercent >= 75) {
                    $status = 'On Track';
                }
            }

            // Baris Induk Karyawan (Summary)
            $empRow = [
                $no,
                $item['employee_number'] ?? '—',
                $item['name'] ?? '',
                $item['department_name'] ?? '—',
                $item['position'] ?? '—',
                $item['grade'] ?? '—',
                $this->isYtd ? 'TOTAL AKTIVITAS (YTD)' : 'TOTAL AKTIVITAS',
                $hasTarget ? (int) $targetTotal : '—',
            ];

            foreach (array_keys($this->months) as $mKey) {
                $empRow[] = (int) ($item['actual'][$mKey] ?? 0);
            }

            $empRow[] = $actualTotal;
            $empRow[] = $hasTarget ? ($achPercent . '%') : '—';
            $empRow[] = $status;

            $this->rows[] = $empRow;
            $currentRow++;

            // Baris Rincian Program K3 dari setup SAP untuk karyawan ini
            $programs = $item['programs'] ?? [];
            foreach ($programs as $prog) {
                $this->programRowIndices[] = $currentRow;
                $progTargetAnnual = $prog['target_annual'] ?? (($prog['target_monthly'] ?? 0) * 12);
                $progTargetYtd    = $this->isYtd && !empty($this->activeMonths)
                    ? (($prog['target_monthly'] ?? 0) * count($this->activeMonths))
                    : $progTargetAnnual;
                $targetProgForAch = $this->isYtd ? $progTargetYtd : $progTargetAnnual;

                $progActualTotal = (int) ($prog['actual_total'] ?? 0);
                $progPct = $targetProgForAch > 0 ? round(($progActualTotal / $targetProgForAch) * 100, 1) : null;

                $progStatus = '—';
                if ($targetProgForAch > 0) {
                    $progStatus = $progPct >= 100 ? 'Achieved' : ($progPct >= 75 ? 'On Track' : 'Below');
                }

                $progRow = [
                    '', // No kosong
                    '', // NIK kosong
                    '   ↳ ' . ($prog['name'] ?? 'Program K3'),
                    '',
                    '',
                    '',
                    'Program K3',
                    $targetProgForAch > 0 ? (int) $targetProgForAch : '—',
                ];

                foreach (array_keys($this->months) as $mKey) {
                    $progRow[] = (int) ($prog['monthly'][$mKey] ?? 0);
                }

                $progRow[] = $progActualTotal;
                $progRow[] = $progPct !== null ? ($progPct . '%') : '—';
                $progRow[] = $progStatus;

                $this->rows[] = $progRow;
                $currentRow++;
            }
        }
    }

    public function collection()
    {
        return collect($this->rows);
    }

    public function title(): string
    {
        return 'Matriks SAP ' . $this->year . ($this->isYtd ? ' (YTD)' : '');
    }

    public function headings(): array
    {
        $cols = [
            'No',
            'NIK',
            'Nama Personil / Program K3',
            'Departemen',
            'Jabatan',
            'Grade',
            'Kategori',
            $this->isYtd ? ('Target YTD ' . $this->year) : ('Target ' . $this->year),
        ];

        foreach ($this->months as $mLabel) {
            $cols[] = $mLabel;
        }

        $cols[] = $this->isYtd ? 'Total Realisasi (YTD)' : 'Total Realisasi';
        $cols[] = '% Capaian';
        $cols[] = 'Status';

        return $cols;
    }

    public function styles(Worksheet $sheet)
    {
        $lastRow = count($this->rows) + 1;

        // Header style
        $sheet->getStyle('A1:W1')->applyFromArray([
            'font' => [
                'bold'  => true,
                'color' => ['rgb' => 'FFFFFF'],
                'size'  => 10,
            ],
            'fill' => [
                'fillType'   => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '153B73'], // FLS Navy Primary
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical'   => Alignment::VERTICAL_CENTER,
            ],
        ]);

        $sheet->getRowDimension(1)->setRowHeight(26);

        if ($lastRow > 1) {
            $sheet->getStyle("A1:W{$lastRow}")->applyFromArray([
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color'       => ['rgb' => 'CBD5E1'],
                    ],
                ],
            ]);

            // Styling baris induk personil
            foreach ($this->employeeRowIndices as $rIdx) {
                $sheet->getStyle("A{$rIdx}:W{$rIdx}")->applyFromArray([
                    'font' => ['bold' => true],
                    'fill' => [
                        'fillType'   => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => 'F1F5F9'], // Slate light gray
                    ],
                ]);
            }

            // Styling baris anak program K3 (identasi miring lembut)
            foreach ($this->programRowIndices as $rIdx) {
                $sheet->getStyle("C{$rIdx}")->applyFromArray([
                    'font' => ['color' => ['rgb' => '0369A1']], // Sky blue dark
                ]);
            }

            // Alignment kolom angka & tanggal
            $sheet->getStyle("A2:B{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("G2:W{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }

        return [];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                // Auto-fit kolom agar nama program panjang tidak terpotong
                $sheet->getColumnDimension('C')->setWidth(38);
                $sheet->getColumnDimension('D')->setWidth(24);
                $sheet->getColumnDimension('E')->setWidth(20);
            },
        ];
    }
}
