<?php

namespace Modules\Pica\App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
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

class PicaTemplateMainSheet implements FromArray, WithHeadings, ShouldAutoSize, WithStyles, WithTitle, WithEvents
{
    public function title(): string
    {
        return 'Input PICA';
    }

    public function headings(): array
    {
        return [
            'SOURCE NCAR (*)',
            'TIPE PICA',
            'TANGGAL TEMUAN (*) [YYYY-MM-DD]',
            'PERUSAHAAN CCOW',
            'PERUSAHAAN KONTRAKTOR',
            'DETAIL PERUSAHAAN',
            'DEPARTEMEN',
            'SEKSI',
            'LOKASI AREA',
            'DETAIL LOKASI',
            'PENANGGUNG JAWAB AREA (PJA)',
            'KTT / PJO',
            'AUDITOR / INITIATOR',
            'URAIAN KETIDAKSESUAIAN (*) [NON COMPLIANCE]',
            'AKAR PENYEBAB [ROOT CAUSE]',
            'TINDAKAN PERBAIKAN (*) [CORRECTIVE ACTION]',
            'TARGET SELESAI (*) [YYYY-MM-DD]',
            'KETERANGAN [REMARKS]',
        ];
    }

    public function array(): array
    {
        return [
            [
                'Inspeksi',
                'Inspeksi',
                date('Y-m-d'),
                '',
                '',
                'PT Kontraktor Mitra',
                '',
                '',
                '',
                'Workshop KM 35',
                '',
                '',
                'John Doe',
                'Ditemukan tumpahan oli di area workshop tanpa secondary containment.',
                'Penyimpanan drum oli bekas tidak sesuai SOP penanganan B3.',
                'Lakukan pembersihan tumpahan dengan absorbent pad dan sediakan drip tray.',
                date('Y-m-d', strtotime('+7 days')),
                'Temuan inspeksi rutin mingguan K3L',
            ],
        ];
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
                    'startColor' => ['rgb' => '153B73'], // Dark Navy
                ],
            ],
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $sheet->getRowDimension(1)->setRowHeight(30);

                // Validation Dropdown dari Sheet Referensi
                // A: Source (Referensi!$A$2:$A$20)
                $sourceValidation = new DataValidation();
                $sourceValidation->setType(DataValidation::TYPE_LIST);
                $sourceValidation->setErrorStyle(DataValidation::STYLE_INFORMATION);
                $sourceValidation->setAllowBlank(false);
                $sourceValidation->setShowInputMessage(true);
                $sourceValidation->setShowErrorMessage(true);
                $sourceValidation->setShowDropDown(true);
                $sourceValidation->setErrorTitle('Input Error');
                $sourceValidation->setError('Pilih Source NCAR dari daftar yang valid.');
                $sourceValidation->setPromptTitle('Pilih Source');
                $sourceValidation->setPrompt('Gunakan dropdown untuk memilih Source NCAR.');
                $sourceValidation->setFormula1("=Referensi!\$A\$2:\$A\$20");

                // D: CCOW Company (Referensi!$B$2:$B$100)
                $ccowValidation = new DataValidation();
                $ccowValidation->setType(DataValidation::TYPE_LIST);
                $ccowValidation->setShowDropDown(true);
                $ccowValidation->setFormula1("=Referensi!\$B\$2:\$B\$100");

                // E: All Company (Referensi!$C$2:$C$200)
                $companyValidation = new DataValidation();
                $companyValidation->setType(DataValidation::TYPE_LIST);
                $companyValidation->setShowDropDown(true);
                $companyValidation->setFormula1("=Referensi!\$C\$2:\$C\$200");

                // G: Department (Referensi!$D$2:$D$100)
                $deptValidation = new DataValidation();
                $deptValidation->setType(DataValidation::TYPE_LIST);
                $deptValidation->setShowDropDown(true);
                $deptValidation->setFormula1("=Referensi!\$D\$2:\$D\$100");

                // H: Section (Referensi!$E$2:$E$150)
                $secValidation = new DataValidation();
                $secValidation->setType(DataValidation::TYPE_LIST);
                $secValidation->setShowDropDown(true);
                $secValidation->setFormula1("=Referensi!\$E\$2:\$E\$150");

                // I: Location (Referensi!$F$2:$F$150)
                $locValidation = new DataValidation();
                $locValidation->setType(DataValidation::TYPE_LIST);
                $locValidation->setShowDropDown(true);
                $locValidation->setFormula1("=Referensi!\$F\$2:\$F\$150");

                // K: PJA (Referensi!$G$2:$G$150)
                $pjaValidation = new DataValidation();
                $pjaValidation->setType(DataValidation::TYPE_LIST);
                $pjaValidation->setShowDropDown(true);
                $pjaValidation->setFormula1("=Referensi!\$G\$2:\$G\$150");

                // L: PJO (Referensi!$H$2:$H$200)
                $pjoValidation = new DataValidation();
                $pjoValidation->setType(DataValidation::TYPE_LIST);
                $pjoValidation->setShowDropDown(true);
                $pjoValidation->setFormula1("=Referensi!\$H\$2:\$H\$200");

                for ($row = 2; $row <= 100; $row++) {
                    $sheet->getCell("A{$row}")->setDataValidation(clone $sourceValidation);
                    $sheet->getCell("D{$row}")->setDataValidation(clone $ccowValidation);
                    $sheet->getCell("E{$row}")->setDataValidation(clone $companyValidation);
                    $sheet->getCell("G{$row}")->setDataValidation(clone $deptValidation);
                    $sheet->getCell("H{$row}")->setDataValidation(clone $secValidation);
                    $sheet->getCell("I{$row}")->setDataValidation(clone $locValidation);
                    $sheet->getCell("K{$row}")->setDataValidation(clone $pjaValidation);
                    $sheet->getCell("L{$row}")->setDataValidation(clone $pjoValidation);
                }

                // Border untuk baris contoh
                $sheet->getStyle("A1:R2")->applyFromArray([
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color'       => ['rgb' => 'CBD5E1'],
                        ],
                    ],
                ]);
            },
        ];
    }
}
