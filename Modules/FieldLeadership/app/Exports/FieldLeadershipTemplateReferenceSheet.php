<?php

namespace Modules\FieldLeadership\App\Exports;

use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class FieldLeadershipTemplateReferenceSheet implements FromCollection, WithHeadings, ShouldAutoSize, WithStyles, WithTitle
{
    protected array $counts = [];

    public function title(): string
    {
        return 'Panduan_Referensi';
    }

    public function headings(): array
    {
        return [
            'Daftar Perusahaan',
            'Daftar Departemen',
            'Daftar Section',
            'Daftar Area Lokasi',
            'Daftar PJA (Nama)',
            'Kategori Risiko',
            'Jenis KTA/TTA',
            'Potensi / Tingkat Keparahan',
        ];
    }

    public function getCounts(): array
    {
        if (empty($this->counts)) {
            $this->loadData();
        }
        return $this->counts;
    }

    protected function loadData(): array
    {
        $companies = [];
        $departments = [];
        $sections = [];
        $locations = [];
        $pjas = [];
        $categories = [];
        $ktaTta = [];
        $potencies = [];

        try {
            $companies = DB::table('companies')->whereNull('deleted_at')->orderBy('company_name')->pluck('company_name')->toArray();
        } catch (\Throwable $e) {}

        try {
            $departments = DB::table('departments')->whereNull('deleted_at')->orderBy('name')->pluck('name')->toArray();
        } catch (\Throwable $e) {}

        try {
            $sections = DB::table('sections')->whereNull('deleted_at')->orderBy('name')->pluck('name')->toArray();
        } catch (\Throwable $e) {}

        try {
            $locations = DB::table('area_locations')->whereNull('deleted_at')->orderBy('name')->pluck('name')->toArray();
        } catch (\Throwable $e) {}

        try {
            $pjas = DB::table('area_managers as am')
                ->leftJoin('users as u', 'am.user_id', '=', 'u.id')
                ->leftJoin('employees as e', 'u.id', '=', 'e.user_id')
                ->whereNull('am.deleted_at')
                ->whereNull('u.deleted_at')
                ->orderBy('u.name')
                ->select(DB::raw("CONCAT(COALESCE(u.name, '—'), IF(e.number IS NOT NULL AND e.number != '', CONCAT(' (', e.number, ')'), '')) as pja_display"))
                ->pluck('pja_display')
                ->toArray();
        } catch (\Throwable $e) {}

        try {
            $categories = DB::table('field_leadership_categories')->orderBy('name')->pluck('name')->toArray();
        } catch (\Throwable $e) {}

        try {
            $ktaTta = DB::table('field_leadership_kta_and_ttas')->orderBy('name')->pluck('name')->toArray();
        } catch (\Throwable $e) {}

        try {
            $potencies = DB::table('field_leadership_potency_and_consequnces')->orderBy('name')->pluck('name')->toArray();
        } catch (\Throwable $e) {}

        $this->counts = [
            'companies'   => count($companies),
            'departments' => count($departments),
            'sections'    => count($sections),
            'locations'   => count($locations),
            'pjas'        => count($pjas),
            'categories'  => count($categories),
            'ktaTta'      => count($ktaTta),
            'potencies'   => count($potencies),
        ];

        return [
            $companies,
            $departments,
            $sections,
            $locations,
            $pjas,
            $categories,
            $ktaTta,
            $potencies,
        ];
    }

    public function collection()
    {
        [
            $companies,
            $departments,
            $sections,
            $locations,
            $pjas,
            $categories,
            $ktaTta,
            $potencies,
        ] = $this->loadData();

        $maxRows = max(
            count($companies),
            count($departments),
            count($sections),
            count($locations),
            count($pjas),
            count($categories),
            count($ktaTta),
            count($potencies),
            1
        );

        $rows = [];
        for ($i = 0; $i < $maxRows; $i++) {
            $rows[] = [
                $companies[$i] ?? '',
                $departments[$i] ?? '',
                $sections[$i] ?? '',
                $locations[$i] ?? '',
                $pjas[$i] ?? '',
                $categories[$i] ?? '',
                $ktaTta[$i] ?? '',
                $potencies[$i] ?? '',
            ];
        }

        return collect($rows);
    }

    public function styles(Worksheet $sheet)
    {
        $sheet->getStyle('A1:H1')->applyFromArray([
            'font' => [
                'bold'  => true,
                'color' => ['rgb' => 'FFFFFF'],
                'size'  => 10,
            ],
            'fill' => [
                'fillType'   => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '1D4ED8'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical'   => Alignment::VERTICAL_CENTER,
            ],
        ]);

        $sheet->getRowDimension(1)->setRowHeight(26);

        return [];
    }
}
