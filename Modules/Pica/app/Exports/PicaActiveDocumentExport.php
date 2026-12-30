<?php

namespace Modules\Pica\App\Exports;

use Carbon\Carbon;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use Modules\Pica\Entities\PicaDocument;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class PicaActiveDocumentExport implements FromQuery, WithHeadings, WithMapping, ShouldAutoSize, WithStyles, WithTitle, WithEvents
{
    protected array $filters;

    public function __construct(array $filters = [])
    {
        $this->filters = $filters;
    }

    public function query()
    {
        $query = PicaDocument::with([
            'company',
            'ccow',
            'department',
            'section',
            'areaLocation',
            'pja.user',
            'pjo',
            'createdBy',
            'auditors.user',
        ]);

        // Default: hanya dokumen aktif (non-Draft)
        $query->where(function ($activeQ) {
            $activeQ->where('published', '!=', 'Draft')
                    ->where('status', '!=', 'Draft');
        });

        // Filter pencarian
        if (!empty($this->filters['search'])) {
            $search = $this->filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('identity_id', 'like', '%' . $search . '%')
                  ->orWhere('auditor', 'like', '%' . $search . '%')
                  ->orWhere('non_compliance', 'like', '%' . $search . '%')
                  ->orWhere('non_compliance_root_cause', 'like', '%' . $search . '%')
                  ->orWhere('corrective_action', 'like', '%' . $search . '%')
                  ->orWhere('remarks', 'like', '%' . $search . '%')
                  ->orWhere('location_detail', 'like', '%' . $search . '%')
                  ->orWhere('company_detail', 'like', '%' . $search . '%')
                  ->orWhereHas('auditors', fn($sq) => $sq->where('name', 'like', '%' . $search . '%'))
                  ->orWhereHas('company', fn($sq) => $sq->where('company_name', 'like', '%' . $search . '%'))
                  ->orWhereHas('department', fn($sq) => $sq->where('name', 'like', '%' . $search . '%'));
            });
        }

        // Filter status
        if (!empty($this->filters['status'])) {
            $statuses = array_values(array_filter(array_map('trim', explode(',', (string) $this->filters['status']))));
            if (count($statuses) > 1) {
                $query->whereIn('status', $statuses);
            } elseif (count($statuses) === 1) {
                $query->where('status', $statuses[0]);
            }
        }

        if (!empty($this->filters['source'])) {
            $query->where('source', $this->filters['source']);
        }

        if (!empty($this->filters['department_id'])) {
            $query->where('department_id', $this->filters['department_id']);
        }

        $query->filterByLocationAndDepartments(
            $this->filters['location_id'] ?? null,
            $this->filters['department_ids'] ?? null
        );

        if (!empty($this->filters['type'])) {
            $query->where('type', $this->filters['type']);
        }

        if (!empty($this->filters['year'])) {
            $query->whereYear('date', $this->filters['year']);
        }

        if (!empty($this->filters['month'])) {
            $query->whereMonth('date', $this->filters['month']);
        }

        if (!empty($this->filters['date_from']) && !empty($this->filters['date_to'])) {
            $query->whereBetween('date', [$this->filters['date_from'], $this->filters['date_to']]);
        }

        return $query->orderBy('created_at', 'desc');
    }

    public function headings(): array
    {
        return [
            'IDENTITY ID',
            'SOURCE NCAR',
            'TIPE PICA',
            'TANGGAL TEMUAN',
            'PERUSAHAAN CCOW',
            'PERUSAHAAN (KONTRAKTOR)',
            'DETAIL PERUSAHAAN',
            'DEPARTEMEN',
            'SEKSI',
            'LOKASI AREA',
            'DETAIL LOKASI',
            'PENANGGUNG JAWAB AREA (PJA)',
            'KTT / PJO',
            'AUDITOR / INITIATOR',
            'URAIAN KETIDAKSESUAIAN (NON COMPLIANCE)',
            'AKAR PENYEBAB (ROOT CAUSE)',
            'TINDAKAN PERBAIKAN (CORRECTIVE ACTION)',
            'TARGET SELESAI',
            'TANGGAL PENYELESAIAN',
            'STATUS',
            'STATUS PUBLISHED',
            'KETERANGAN (REMARKS)',
            'DIBUAT OLEH',
            'TANGGAL DIBUAT',
        ];
    }

    public function map($doc): array
    {
        $auditorNames = $doc->auditor_name ?: ($doc->auditor ?? '—');

        $pjaName = $doc->pja?->user?->name ?? ($doc->pja?->name ?? '—');
        $pjoName = $doc->pjo?->name ?? '—';

        return [
            $doc->identity_id ?? '—',
            $doc->source ?? '—',
            $doc->type ?? '—',
            $doc->date ? Carbon::parse($doc->date)->format('Y-m-d') : '—',
            $doc->ccow?->company_name ?? '—',
            $doc->company?->company_name ?? '—',
            $doc->company_detail ?? '—',
            $doc->department?->name ?? '—',
            $doc->section?->name ?? '—',
            $doc->areaLocation?->name ?? '—',
            $doc->location_detail ?? '—',
            $pjaName,
            $pjoName,
            $auditorNames,
            $doc->non_compliance ?? '—',
            $doc->non_compliance_root_cause ?? '—',
            $doc->corrective_action ?? '—',
            $doc->target_settlement_date ? Carbon::parse($doc->target_settlement_date)->format('Y-m-d') : '—',
            $doc->settlement_date ? Carbon::parse($doc->settlement_date)->format('Y-m-d') : '—',
            $doc->status ?? '—',
            $doc->published ?? '—',
            $doc->remarks ?? '—',
            $doc->createdBy?->name ?? '—',
            $doc->created_at ? Carbon::parse($doc->created_at)->format('Y-m-d H:i') : '—',
        ];
    }

    public function title(): string
    {
        return 'PICA Active Documents';
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => [
                'font' => [
                    'bold' => true,
                    'color' => ['rgb' => 'FFFFFF'],
                    'size' => 10,
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical'   => Alignment::VERTICAL_CENTER,
                ],
                'fill' => [
                    'fillType'   => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '153B73'], // Dark Navy Theme AIMS
                ],
            ],
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $lastRow = $sheet->getHighestRow();
                $lastCol = $sheet->getHighestColumn();

                $sheet->getRowDimension(1)->setRowHeight(28);

                if ($lastRow >= 2) {
                    $sheet->getStyle("A1:{$lastCol}{$lastRow}")->applyFromArray([
                        'borders' => [
                            'allBorders' => [
                                'borderStyle' => Border::BORDER_THIN,
                                'color'       => ['rgb' => 'CBD5E1'],
                            ],
                        ],
                    ]);

                    // Align center for IDs & Dates
                    $sheet->getStyle("A2:D{$lastRow}")->getAlignment()->setVertical(Alignment::VERTICAL_TOP);
                    $sheet->getStyle("R2:U{$lastRow}")->getAlignment()->setVertical(Alignment::VERTICAL_TOP);
                }
            },
        ];
    }
}
