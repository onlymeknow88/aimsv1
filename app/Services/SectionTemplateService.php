<?php

namespace App\Services;

use App\Models\Department;
use App\Models\User;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Color;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class SectionTemplateService
{
    /**
     * Generate template Excel untuk import Section, Area Location, dan Area Manager.
     */
    public function generate(): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();

        // ══════════════════════════════════════════════════════════════════════
        // SHEET 1: Template_Import_Section
        // ══════════════════════════════════════════════════════════════════════
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Template_Import_Section');

        $sheet->setCellValue('A1', 'TEMPLATE IMPORT SECTION, AREA LOCATION & AREA MANAGER - AIMSv3');
        $sheet->mergeCells('A1:D1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13)->setColor(new Color('153B73'));

        $sheet->setCellValue('A2', 'Isi Department sesuai sheet Referensi_Department. Area Location & Area Manager (Email) bersifat opsional. Untuk 1 Section dengan beberapa lokasi/manager, tambahkan beberapa baris.');
        $sheet->mergeCells('A2:D2');
        $sheet->getStyle('A2')->getFont()->setSize(9.5)->setItalic(true)->setColor(new Color('475569'));

        $headers = [
            'A4' => 'Department',
            'B4' => 'Section',
            'C4' => 'Area Location',
            'D4' => 'Area Manager (Email)',
        ];

        foreach ($headers as $cell => $label) {
            $sheet->setCellValue($cell, $label);
        }

        $headerStyle = [
            'font' => [
                'bold'  => true,
                'color' => ['rgb' => 'FFFFFF'],
                'size'  => 10,
                'name'  => 'Calibri',
            ],
            'fill' => [
                'fillType'   => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '153B73'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical'   => Alignment::VERTICAL_CENTER,
                'wrapText'   => true,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color'       => ['rgb' => 'CBD5E1'],
                ],
            ],
        ];
        $sheet->getStyle('A4:D4')->applyFromArray($headerStyle);
        $sheet->getRowDimension(4)->setRowHeight(28);

        // Contoh baris pengisian (menggunakan department & user pertama jika tersedia)
        $sampleDept = Department::orderBy('name')->value('name') ?? 'Information Technology';
        $sampleEmail = User::where('is_active', true)->orderBy('name')->value('email') ?? 'demo.user22@example.com';

        $sheet->setCellValue('A5', $sampleDept);
        $sheet->setCellValue('B5', 'Contoh Section A');
        $sheet->setCellValue('C5', 'Contoh Lokasi 1');
        $sheet->setCellValue('D5', $sampleEmail);

        $sheet->setCellValue('A6', $sampleDept);
        $sheet->setCellValue('B6', 'Contoh Section A');
        $sheet->setCellValue('C6', 'Contoh Lokasi 2');
        $sheet->setCellValue('D6', '');

        $sheet->getStyle('A5:D6')->applyFromArray([
            'font' => ['size' => 10, 'color' => ['rgb' => '64748B'], 'italic' => true],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color'       => ['rgb' => 'E2E8F0'],
                ],
            ],
        ]);

        foreach (['A' => 30, 'B' => 32, 'C' => 36, 'D' => 34] as $col => $width) {
            $sheet->getColumnDimension($col)->setWidth($width);
        }

        // ══════════════════════════════════════════════════════════════════════
        // SHEET 2: Referensi_Department
        // ══════════════════════════════════════════════════════════════════════
        $deptSheet = $spreadsheet->createSheet();
        $deptSheet->setTitle('Referensi_Department');
        $deptSheet->setCellValue('A1', 'Nama Department');
        $deptSheet->getStyle('A1')->applyFromArray($headerStyle);

        $departments = Department::orderBy('name')->pluck('name');
        $row = 2;
        foreach ($departments as $deptName) {
            $deptSheet->setCellValue("A{$row}", $deptName);
            $row++;
        }
        $deptSheet->getColumnDimension('A')->setWidth(40);

        // ══════════════════════════════════════════════════════════════════════
        // SHEET 3: Referensi_User
        // ══════════════════════════════════════════════════════════════════════
        $userSheet = $spreadsheet->createSheet();
        $userSheet->setTitle('Referensi_User');
        $userSheet->setCellValue('A1', 'Nama Lengkap');
        $userSheet->setCellValue('B1', 'Email');
        $userSheet->getStyle('A1:B1')->applyFromArray($headerStyle);

        $users = User::where('is_active', true)->orderBy('name')->get(['name', 'email']);
        $row = 2;
        foreach ($users as $user) {
            $userSheet->setCellValue("A{$row}", $user->name);
            $userSheet->setCellValue("B{$row}", $user->email);
            $row++;
        }
        $userSheet->getColumnDimension('A')->setWidth(35);
        $userSheet->getColumnDimension('B')->setWidth(38);

        // Pasang Excel Data Validation (dropdown) pada kolom Department & Area Manager (Email)
        if ($departments->isNotEmpty()) {
            $lastDeptRow = $departments->count() + 1;
            $this->applyListDropdown(
                sheet: $sheet,
                column: 'A',
                startRow: 5,
                endRow: 500,
                formula: "=Referensi_Department!\$A\$2:\$A\${$lastDeptRow}",
                allowBlank: true,
                errorTitle: 'Department Tidak Valid',
                errorMessage: 'Pilih Department yang tersedia pada daftar dropdown (sheet Referensi_Department) atau kosongkan.'
            );
        }

        if ($users->isNotEmpty()) {
            $lastUserRow = $users->count() + 1;
            $this->applyListDropdown(
                sheet: $sheet,
                column: 'D',
                startRow: 5,
                endRow: 500,
                formula: "=Referensi_User!\$B\$2:\$B\${$lastUserRow}",
                allowBlank: true,
                errorTitle: 'Email Area Manager Tidak Valid',
                errorMessage: 'Pilih Email User yang tersedia pada daftar dropdown (sheet Referensi_User) atau kosongkan.'
            );
        }

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    private function applyListDropdown(
        Worksheet $sheet,
        string $column,
        int $startRow,
        int $endRow,
        string $formula,
        bool $allowBlank,
        string $errorTitle,
        string $errorMessage
    ): void {
        $validation = new DataValidation();
        $validation->setType(DataValidation::TYPE_LIST);
        $validation->setErrorStyle(DataValidation::STYLE_STOP);
        $validation->setAllowBlank($allowBlank);
        $validation->setShowInputMessage(true);
        $validation->setShowErrorMessage(true);
        $validation->setShowDropDown(true);
        $validation->setErrorTitle($errorTitle);
        $validation->setError($errorMessage);
        $validation->setFormula1($formula);

        $sheet->setDataValidation("{$column}{$startRow}:{$column}{$endRow}", $validation);
    }
}
