<?php

namespace Modules\FieldLeadership\App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class FieldLeadershipTemplateMainSheet implements FromCollection, WithHeadings, ShouldAutoSize, WithStyles, WithTitle, WithEvents
{
    protected array $metaCounts;

    public function __construct(array $metaCounts = [])
    {
        $this->metaCounts = $metaCounts;
    }

    public function title(): string
    {
        return 'Template_Field_Leadership';
    }

    public function headings(): array
    {
        return [
            'Tanggal (YYYY-MM-DD) *',
            'Jenis FL (Planned Task Observation / Take Time Talk / Hazard Report) *',
            'Perusahaan *',
            'Departemen *',
            'Section *',
            'Area Lokasi *',
            'Detail Lokasi *',
            'Penanggung Jawab Area (PJA) *',
            'Tugas / SOP / WI yang Diamati *',
            'Jumlah Waktu Kunjungan (Menit) *',
            'Jumlah Personil Diamati *',
            'Nama Personil Diamati *',
            'NIK Anggota Tim (Pisahkan koma)',
            'Kondisi Positif 1',
            'Temuan Risiko KTA/TTA 1',
            'Kategori Risiko (Kondisi Tidak Aman / Tindakan Tidak Aman)',
            'Jenis KTA/TTA',
            'Tingkat Keparahan / Potensi',
            'Tindakan Perbaikan',
            'Target Selesai Perbaikan (YYYY-MM-DD)',
        ];
    }

    public function collection()
    {
        return collect([
            [
                date('Y-m-d'),
                'Planned Task Observation',
                'PT DEMOMINING RESOURCES INDONESIA',
                'HEALTH, SAFETY & ENVIRONMENT',
                'SAFETY OPERATION',
                'Workshop Area A',
                'Bay 3 Area Las dan Fabrikasi',
                'Nama/NIK PJA Area',
                'SOP Pengelasan dan Pemotongan Logam (SOP-HSE-012)',
                45,
                2,
                'Budi Santoso, Agus Pratama',
                '10001, 10002',
                'Pekerja menggunakan APD lengkap helm, kacamata las, dan sarung tangan tahan panas.',
                'Kabel mesin las terkelupas dekat genangan air di lantai workshop.',
                'Kondisi Tidak Aman',
                'Peralatan Rusak / Tidak Layak',
                'Risiko Tinggi',
                'Isolasi kabel mesin las dan bersihkan genangan air.',
                date('Y-m-d', strtotime('+3 days')),
            ],
            [
                date('Y-m-d'),
                'Take Time Talk',
                'PT DEMOMINING RESOURCES INDONESIA',
                'OPERATION',
                'MINING OPERATION',
                'Pit Utara',
                'Loading Point Exca 01',
                'Nama/NIK PJA Area',
                'Observasi Interaksi Alat Berat dan Light Vehicle',
                30,
                3,
                'Joko Susilo dkk',
                '10003',
                'Komunikasi dua arah via radio berjalan tertib dan sinyal klakson dipatuhi.',
                'Light Vehicle parkir di blind spot excavator tanpa izin radio.',
                'Tindakan Tidak Aman',
                'Pelanggaran Prosedur Keselamatan',
                'Risiko Sedang',
                'Hentikan unit, briefing jarak aman parkir dan izin radio sebelum mendekat.',
                date('Y-m-d', strtotime('+1 day')),
            ],
        ]);
    }

    public function styles(Worksheet $sheet)
    {
        // Header style (Sky Blue #0284C7 for Template)
        $sheet->getStyle('A1:T1')->applyFromArray([
            'font' => [
                'bold'  => true,
                'color' => ['rgb' => 'FFFFFF'],
                'size'  => 10,
            ],
            'fill' => [
                'fillType'   => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '0284C7'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical'   => Alignment::VERTICAL_CENTER,
            ],
        ]);

        $sheet->getRowDimension(1)->setRowHeight(28);

        $sheet->getStyle('A1:T3')->applyFromArray([
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color'       => ['rgb' => 'CBD5E1'],
                ],
            ],
        ]);

        return [];
    }

    /**
     * Mendaftarkan Data Validation (Dropdown List Excel) yang mereferensikan sheet Panduan_Referensi.
     */
    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $refSheet = 'Panduan_Referensi';

                $counts = $this->metaCounts;
                $compMax   = max(2, ($counts['companies'] ?? 1) + 1);
                $deptMax   = max(2, ($counts['departments'] ?? 1) + 1);
                $secMax    = max(2, ($counts['sections'] ?? 1) + 1);
                $locMax    = max(2, ($counts['locations'] ?? 1) + 1);
                $pjaMax    = max(2, ($counts['pjas'] ?? 1) + 1);
                $catMax    = max(2, ($counts['categories'] ?? 1) + 1);
                $typeMax   = max(2, ($counts['ktaTta'] ?? 1) + 1);
                $potMax    = max(2, ($counts['potencies'] ?? 1) + 1);

                // Buat validasi dropdown hingga 100 baris input
                for ($row = 2; $row <= 100; $row++) {
                    // 1. Kolom B: Jenis FL (List langsung)
                    $vType = $sheet->getCell("B{$row}")->getDataValidation();
                    $vType->setType(DataValidation::TYPE_LIST);
                    $vType->setErrorStyle(DataValidation::STYLE_INFORMATION);
                    $vType->setAllowBlank(true);
                    $vType->setShowDropDown(true);
                    $vType->setShowInputMessage(true);
                    $vType->setPromptTitle('Pilih Jenis FL');
                    $vType->setPrompt('Planned Task Observation, Take Time Talk, atau Hazard Report');
                    $vType->setFormula1('"Planned Task Observation,Take Time Talk,Hazard Report"');

                    // 2. Kolom C: Perusahaan (Referensi Sheet Panduan_Referensi Kolom A)
                    if ($compMax >= 2) {
                        $vComp = $sheet->getCell("C{$row}")->getDataValidation();
                        $vComp->setType(DataValidation::TYPE_LIST);
                        $vComp->setErrorStyle(DataValidation::STYLE_INFORMATION);
                        $vComp->setAllowBlank(true);
                        $vComp->setShowDropDown(true);
                        $vComp->setFormula1("{$refSheet}!\$A\$2:\$A\${$compMax}");
                    }

                    // 3. Kolom D: Departemen (Referensi Sheet Panduan_Referensi Kolom B)
                    if ($deptMax >= 2) {
                        $vDept = $sheet->getCell("D{$row}")->getDataValidation();
                        $vDept->setType(DataValidation::TYPE_LIST);
                        $vDept->setErrorStyle(DataValidation::STYLE_INFORMATION);
                        $vDept->setAllowBlank(true);
                        $vDept->setShowDropDown(true);
                        $vDept->setFormula1("{$refSheet}!\$B\$2:\$B\${$deptMax}");
                    }

                    // 4. Kolom E: Section (Referensi Sheet Panduan_Referensi Kolom C)
                    if ($secMax >= 2) {
                        $vSec = $sheet->getCell("E{$row}")->getDataValidation();
                        $vSec->setType(DataValidation::TYPE_LIST);
                        $vSec->setErrorStyle(DataValidation::STYLE_INFORMATION);
                        $vSec->setAllowBlank(true);
                        $vSec->setShowDropDown(true);
                        $vSec->setFormula1("{$refSheet}!\$C\$2:\$C\${$secMax}");
                    }

                    // 5. Kolom F: Area Lokasi (Referensi Sheet Panduan_Referensi Kolom D)
                    if ($locMax >= 2) {
                        $vLoc = $sheet->getCell("F{$row}")->getDataValidation();
                        $vLoc->setType(DataValidation::TYPE_LIST);
                        $vLoc->setErrorStyle(DataValidation::STYLE_INFORMATION);
                        $vLoc->setAllowBlank(true);
                        $vLoc->setShowDropDown(true);
                        $vLoc->setFormula1("{$refSheet}!\$D\$2:\$D\${$locMax}");
                    }

                    // 6. Kolom H: PJA (Referensi Sheet Panduan_Referensi Kolom E)
                    if ($pjaMax >= 2) {
                        $vPja = $sheet->getCell("H{$row}")->getDataValidation();
                        $vPja->setType(DataValidation::TYPE_LIST);
                        $vPja->setErrorStyle(DataValidation::STYLE_INFORMATION);
                        $vPja->setAllowBlank(true);
                        $vPja->setShowDropDown(true);
                        $vPja->setFormula1("{$refSheet}!\$E\$2:\$E\${$pjaMax}");
                    }

                    // 7. Kolom P: Kategori Risiko (Referensi Sheet Panduan_Referensi Kolom F)
                    if ($catMax >= 2) {
                        $vCat = $sheet->getCell("P{$row}")->getDataValidation();
                        $vCat->setType(DataValidation::TYPE_LIST);
                        $vCat->setErrorStyle(DataValidation::STYLE_INFORMATION);
                        $vCat->setAllowBlank(true);
                        $vCat->setShowDropDown(true);
                        $vCat->setFormula1("{$refSheet}!\$F\$2:\$F\${$catMax}");
                    }

                    // 8. Kolom Q: Jenis KTA/TTA (Referensi Sheet Panduan_Referensi Kolom G)
                    if ($typeMax >= 2) {
                        $vKta = $sheet->getCell("Q{$row}")->getDataValidation();
                        $vKta->setType(DataValidation::TYPE_LIST);
                        $vKta->setErrorStyle(DataValidation::STYLE_INFORMATION);
                        $vKta->setAllowBlank(true);
                        $vKta->setShowDropDown(true);
                        $vKta->setFormula1("{$refSheet}!\$G\$2:\$G\${$typeMax}");
                    }

                    // 9. Kolom R: Potensi / Tingkat Keparahan (Referensi Sheet Panduan_Referensi Kolom H)
                    if ($potMax >= 2) {
                        $vPot = $sheet->getCell("R{$row}")->getDataValidation();
                        $vPot->setType(DataValidation::TYPE_LIST);
                        $vPot->setErrorStyle(DataValidation::STYLE_INFORMATION);
                        $vPot->setAllowBlank(true);
                        $vPot->setShowDropDown(true);
                        $vPot->setFormula1("{$refSheet}!\$H\$2:\$H\${$potMax}");
                    }
                }
            },
        ];
    }
}
