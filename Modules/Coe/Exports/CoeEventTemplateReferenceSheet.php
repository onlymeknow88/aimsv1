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

class CoeEventTemplateReferenceSheet implements FromCollection, WithHeadings, ShouldAutoSize, WithStyles, WithTitle
{
    public function title(): string
    {
        return 'Panduan_Referensi';
    }

    public function headings(): array
    {
        return [
            'ID Kategori',
            'Nama Kategori',
            'ID Seksi',
            'Nama Seksi',
            'Departemen Seksi',
            'Nilai Valid (Status/Frekuensi)',
            'Keterangan',
        ];
    }

    public function collection()
    {
        $cats = collect();
        try {
            $cats = Category::orderBy('name')->get();
        } catch (\Throwable $e) {}

        $secs = collect();
        try {
            $secs = Section::with('department')->orderBy('name')->get();
        } catch (\Throwable $e) {}

        $validValues = [
            ['Scheduled', 'Agenda berstatus terjadwal (mengirim undangan email jika opsi aktif)'],
            ['PENDING', 'Agenda masih dalam perencanaan / menunggu konfirmasi'],
            ['Completed', 'Agenda telah selesai terlaksana'],
            ['Cancelled', 'Agenda dibatalkan'],
            ['once', 'Frekuensi: Hanya sekali / tidak berulang'],
            ['weekly', 'Frekuensi: Berulang mingguan'],
            ['monthly', 'Frekuensi: Berulang bulanan'],
        ];

        $maxRows = max($cats->count(), $secs->count(), count($validValues));
        $rows = [];

        for ($i = 0; $i < $maxRows; $i++) {
            $cat = $cats->get($i);
            $sec = $secs->get($i);
            $val = $validValues[$i] ?? null;

            $rows[] = [
                $cat?->id ?? '',
                $cat?->name ?? '',
                $sec?->id ?? '',
                $sec?->name ?? '',
                $sec?->department?->name ?? '',
                $val ? $val[0] : '',
                $val ? $val[1] : '',
            ];
        }

        return collect($rows);
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '1D4ED8'],
                ],
            ],
        ];
    }
}
