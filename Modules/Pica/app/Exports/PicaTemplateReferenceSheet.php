<?php

namespace Modules\Pica\App\Exports;

use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class PicaTemplateReferenceSheet implements FromCollection, WithHeadings, ShouldAutoSize, WithStyles, WithTitle, WithEvents
{
    public function title(): string
    {
        return 'Referensi';
    }

    public function headings(): array
    {
        return [
            'SOURCE NCAR',
            'PERUSAHAAN CCOW',
            'PERUSAHAAN (KONTRAKTOR)',
            'DEPARTEMEN',
            'SEKSI',
            'LOKASI AREA',
            'PENANGGUNG JAWAB AREA (PJA)',
            'KTT / PJO',
        ];
    }

    public function collection()
    {
        $sources = [
            'Audit',
            'Field Leadership',
            'Inspeksi',
            'Meeting',
            'Monitoring',
            'NCR Report',
            'OSPEK',
            'Investigasi Kecelakaan',
            'Tujuan, Sasaran & Program',
        ];

        $ccowCompanies = DB::table('companies')
            ->where(function ($q) {
                $q->where('company_name', 'like', '%Lahai%')
                  ->orWhere('company_name', 'like', '%DemoSite%')
                  ->orWhere('company_name', 'like', '%Juloi%')
                  ->orWhere('company_name', 'like', '%Sumber Barito%')
                  ->orWhere('company_name', 'like', '%Kalteng%')
                  ->orWhere('company_name', 'like', '%Ratah%')
                  ->orWhere('company_name', 'like', '%Tata Wisata%');
            })
            ->whereNull('deleted_at')
            ->orderBy('company_name')
            ->pluck('company_name')
            ->all();

        $allCompanies = DB::table('companies')
            ->whereNull('deleted_at')
            ->orderBy('company_name')
            ->pluck('company_name')
            ->all();

        $departments = DB::table('departments')
            ->whereNull('deleted_at')
            ->orderBy('name')
            ->pluck('name')
            ->all();

        $sections = DB::table('sections')
            ->whereNull('deleted_at')
            ->orderBy('name')
            ->pluck('name')
            ->all();

        $locations = DB::table('area_locations')
            ->whereNull('deleted_at')
            ->orderBy('name')
            ->pluck('name')
            ->all();

        $pjas = DB::table('area_managers as am')
            ->leftJoin('users as u', 'am.user_id', '=', 'u.id')
            ->whereNull('am.deleted_at')
            ->orderBy('u.name')
            ->pluck('u.name')
            ->filter()
            ->values()
            ->all();

        $pjos = DB::table('users')
            ->where('is_active', true)
            ->whereNull('deleted_at')
            ->orderBy('name')
            ->pluck('name')
            ->all();

        $maxCount = max(
            count($sources),
            count($ccowCompanies),
            count($allCompanies),
            count($departments),
            count($sections),
            count($locations),
            count($pjas),
            count($pjos)
        );

        $rows = [];
        for ($i = 0; $i < $maxCount; $i++) {
            $rows[] = [
                $sources[$i] ?? '',
                $ccowCompanies[$i] ?? '',
                $allCompanies[$i] ?? '',
                $departments[$i] ?? '',
                $sections[$i] ?? '',
                $locations[$i] ?? '',
                $pjas[$i] ?? '',
                $pjos[$i] ?? '',
            ];
        }

        return collect($rows);
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical'   => Alignment::VERTICAL_CENTER,
                ],
                'fill' => [
                    'fillType'   => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '153B73'],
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

                $sheet->getRowDimension(1)->setRowHeight(26);

                if ($lastRow >= 2) {
                    $sheet->getStyle("A1:{$lastCol}{$lastRow}")->applyFromArray([
                        'borders' => [
                            'allBorders' => [
                                'borderStyle' => Border::BORDER_THIN,
                                'color'       => ['rgb' => 'CBD5E1'],
                            ],
                        ],
                    ]);
                }
            },
        ];
    }
}
