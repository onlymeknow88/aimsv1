<?php

namespace Modules\Coe\Exports;

use App\Models\Section;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Modules\Coe\Entities\Category;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class CoeEventTemplateMainSheet implements FromCollection, WithHeadings, ShouldAutoSize, WithStyles, WithTitle
{
    public function title(): string
    {
        return 'Template_Agenda_COE';
    }

    public function headings(): array
    {
        return [
            'Nama Agenda *',
            'Kategori *',
            'Seksi (Section)',
            'Tanggal Mulai (YYYY-MM-DD) *',
            'Tanggal Akhir (YYYY-MM-DD)',
            'Frekuensi (once / weekly / monthly)',
            'Status (Scheduled / PENDING / Completed / Cancelled)',
            'Undangan Email (pisahkan koma atau titik koma)',
            'Deskripsi Agenda',
        ];
    }

    public function collection()
    {
        $sampleCat = 'Umum';
        try {
            $sampleCat = Category::orderBy('name')->value('name') ?: 'Umum';
        } catch (\Throwable $e) {}

        $sampleSec = '';
        try {
            $sampleSec = Section::orderBy('name')->value('name') ?: '';
        } catch (\Throwable $e) {}

        return collect([
            [
                'Rapat Koordinasi Keselamatan Operasi',
                $sampleCat,
                $sampleSec,
                date('Y-m-d', strtotime('+3 days')),
                date('Y-m-d', strtotime('+3 days')),
                'once',
                'Scheduled',
                'demo.user9@example.com, demo.user10@example.com',
                'Rapat koordinasi bulanan evaluasi aspek keselamatan kerja dan operasional site.',
            ],
            [
                'Safety Leadership Workshop Q4',
                $sampleCat,
                '',
                date('Y-m-d', strtotime('+7 days')),
                date('Y-m-d', strtotime('+8 days')),
                'monthly',
                'Scheduled',
                'demo.user11@example.com; demo.user12@example.com',
                'Workshop penguatan peran kepemimpinan keselamatan untuk level pengawas dan manajemen.',
            ],
        ]);
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '153B73'],
                ],
            ],
        ];
    }
}
