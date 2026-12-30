<?php

namespace App\Services;

use App\Models\AreaLocation;
use App\Models\AreaManager;
use App\Models\Company;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Section;
use App\Models\User;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class UserEmployeeTemplateService
{
    /**
     * Generate the spreadsheet with actual data from users, employees, sections, area locations, and area managers.
     * Empty section, area location, or area manager will be filled with 'null'.
     */
    public function generate(): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();

        // ══════════════════════════════════════════════════════════════════════
        // SHEET 1: Data User & Employee (Data Nyata dari Database)
        // ══════════════════════════════════════════════════════════════════════
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Data_User_Employee');

        // Title Block
        $sheet->setCellValue('A1', 'DATA USER & EMPLOYEE - AIMSv3');
        $sheet->mergeCells('A1:V1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('153B73'));

        $sheet->setCellValue('A2', 'Data diambil dari tabel users, employees, sections, area_locations, dan area_managers. Field seksi, lokasi area, dan area manager yang kosong diisi dengan null.');
        $sheet->mergeCells('A2:V2');
        $sheet->getStyle('A2')->getFont()->setSize(10)->setItalic(true)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('475569'));

        // Header Columns
        $headers = [
            'A4' => 'No',
            'B4' => 'Nama Lengkap',
            'C4' => 'Email Akun',
            'D4' => 'Username',
            'E4' => 'Role Akun',
            'F4' => 'Status Akun',
            'G4' => 'NRP / No Pegawai',
            'H4' => 'No KTP (ID Number)',
            'I4' => 'Perusahaan (Company)',
            'J4' => 'Departemen',
            'K4' => 'Seksi (Section)',
            'L4' => 'Lokasi Area (Area Location)',
            'M4' => 'Area Manager',
            'N4' => 'Jabatan (Position)',
            'O4' => 'Grade / Level',
            'P4' => 'Jenis Kelamin',
            'Q4' => 'Tanggal Lahir',
            'R4' => 'Golongan Darah',
            'S4' => 'Status Pernikahan',
            'T4' => 'Alamat Domisili',
            'U4' => 'Status Kepegawaian',
            'V4' => 'Tanggal Resign',
            'W4' => 'Peran (Pengawas / Non Pengawas / Manajemen)',
        ];

        foreach ($headers as $cell => $val) {
            $sheet->setCellValue($cell, $val);
        }

        // Header Styling (AIMS Navy Blue)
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
        $sheet->getStyle('A4:W4')->applyFromArray($headerStyle);
        $sheet->getRowDimension(4)->setRowHeight(30);

        // Preload Sections mapped by department_id with their areaLocations and areaManagers
        $sectionsByDept = Section::with(['areaLocations', 'areaManagers.user'])
            ->get()
            ->groupBy('department_id');

        // Fetch all Users with their related Employee, Company, and Department
        $users = User::with(['employee.company', 'employee.department'])
            ->orderBy('name')
            ->get();

        $rowNum = 5;
        $counter = 1;

        foreach ($users as $user) {
            $employee = $user->employee;
            $deptId   = $employee?->department_id;

            // Resolusi Seksi, Area Location, dan Area Manager dari departemen karyawan
            $section = $deptId ? $sectionsByDept->get($deptId)?->first() : null;

            $sectionName = $section ? $section->name : 'null';
            $areaLocation = 'null';
            $areaManager = 'null';

            if ($section) {
                if ($section->areaLocations && $section->areaLocations->isNotEmpty()) {
                    $areaLocation = $section->areaLocations->pluck('name')->filter()->implode(', ') ?: 'null';
                }
                if ($section->areaManagers && $section->areaManagers->isNotEmpty()) {
                    $areaManager = $section->areaManagers->map(fn($m) => $m->user?->name)->filter()->implode(', ') ?: 'null';
                }
            }

            $rowData = [
                $counter,
                $user->name ?: ($employee?->name ?: 'null'),
                $user->email ?: 'null',
                $user->username ?: 'null',
                $user->role ?: 'user',
                $user->is_active ? 'Active' : 'Inactive',
                $employee?->number ?: 'null',
                $employee?->id_number ?: 'null',
                $employee?->company?->company_name ?: 'null',
                $employee?->department?->name ?: 'null',
                $sectionName,
                $areaLocation,
                $areaManager,
                $employee?->position ?: 'null',
                $employee?->grade ?: 'null',
                $employee?->gender ?: 'null',
                $employee?->date_of_birth ? $employee->date_of_birth->format('Y-m-d') : 'null',
                $employee?->blood_type ?: 'null',
                $employee?->marital_status ?: 'null',
                $employee?->address ?: 'null',
                $employee?->employee_status ?: 'null',
                $employee?->resign_date ? $employee->resign_date->format('Y-m-d') : 'null',
            ];

            $colLetter = 'A';
            foreach ($rowData as $val) {
                $sheet->setCellValueExplicit($colLetter . $rowNum, (string) $val, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                $colLetter++;
            }

            // Zebra striping
            $bgColor = ($rowNum % 2 === 1) ? 'F8FAFC' : 'FFFFFF';
            // Highlight jika seksi terisi (seperti Infrastructure & Support) dengan background lembut
            if ($sectionName !== 'null') {
                $bgColor = 'F0F7FF';
            }

            $sheet->getStyle("A{$rowNum}:V{$rowNum}")->applyFromArray([
                'fill' => [
                    'fillType'   => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => $bgColor],
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color'       => ['rgb' => 'E2E8F0'],
                    ],
                ],
                'font' => [
                    'size' => 9.5,
                    'name' => 'Calibri',
                ],
            ]);

            $sheet->getStyle("A{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("E{$rowNum}:G{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("P{$rowNum}:S{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("U{$rowNum}:V{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            $sheet->getRowDimension($rowNum)->setRowHeight(20);
            $rowNum++;
            $counter++;
        }

        // Set column auto-size with safety margin
        foreach (range('A', 'V') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        // ══════════════════════════════════════════════════════════════════════
        // SHEET 2: Referensi Master (Lookup Data)
        // ══════════════════════════════════════════════════════════════════════
        $refSheet = $spreadsheet->createSheet();
        $refSheet->setTitle('Referensi_Master');

        $refSheet->setCellValue('A1', 'DAFTAR REFERENSI MASTER AIMSv3 (Lookup)');
        $refSheet->mergeCells('A1:F1');
        $refSheet->getStyle('A1')->getFont()->setBold(true)->setSize(12)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('153B73'));

        $refHeaders = [
            'A3' => 'Daftar Perusahaan (Company)',
            'B3' => 'Daftar Departemen',
            'C3' => 'Daftar Seksi (Section)',
            'D3' => 'Daftar Lokasi Area',
            'E3' => 'Daftar Area Manager',
            'F3' => 'Opsi Role & Status',
        ];

        foreach ($refHeaders as $cell => $val) {
            $refSheet->setCellValue($cell, $val);
        }

        $refSheet->getStyle('A3:F3')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1D4ED8']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
        ]);
        $refSheet->getRowDimension(3)->setRowHeight(26);

        // Fetch Master Data
        $companies = Company::orderBy('company_name')->pluck('company_name')->all();
        $departments = Department::orderBy('name')->pluck('name')->all();
        $sections = Section::orderBy('name')->pluck('name')->all();
        $locations = AreaLocation::orderBy('name')->pluck('name')->all();
        $managers = AreaManager::with('user')->get()->map(fn($m) => $m->user?->name)->filter()->unique()->values()->all();

        $roleStatusOptions = [
            'Role: user',
            'Role: admin',
            'Role: super_admin',
            'Status Akun: Active',
            'Status Akun: Inactive',
            'Status Pegawai: Active',
            'Status Pegawai: Inactive',
            'Gender: Laki-laki',
            'Gender: Perempuan',
            'Gol. Darah: A / B / AB / O',
            'Pernikahan: Single / Married',
        ];

        $maxRows = max(
            count($companies),
            count($departments),
            count($sections),
            count($locations),
            count($managers),
            count($roleStatusOptions)
        );

        for ($i = 0; $i < $maxRows; $i++) {
            $r = $i + 4;
            $refSheet->setCellValue('A' . $r, $companies[$i] ?? '');
            $refSheet->setCellValue('B' . $r, $departments[$i] ?? '');
            $refSheet->setCellValue('C' . $r, $sections[$i] ?? '');
            $refSheet->setCellValue('D' . $r, $locations[$i] ?? '');
            $refSheet->setCellValue('E' . $r, $managers[$i] ?? '');
            $refSheet->setCellValue('F' . $r, $roleStatusOptions[$i] ?? '');

            if (isset($sections[$i]) && $sections[$i] === 'Infrastructure & Support') {
                $refSheet->getStyle("C{$r}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FEF08A');
                $refSheet->getStyle("C{$r}")->getFont()->setBold(true);
            }
            if (isset($locations[$i]) && $locations[$i] === 'Server Mia Office') {
                $refSheet->getStyle("D{$r}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FEF08A');
                $refSheet->getStyle("D{$r}")->getFont()->setBold(true);
            }
            if (isset($managers[$i]) && $managers[$i] === 'Olan Satryo') {
                $refSheet->getStyle("E{$r}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FEF08A');
                $refSheet->getStyle("E{$r}")->getFont()->setBold(true);
            }
        }

        foreach (range('A', 'F') as $col) {
            $refSheet->getColumnDimension($col)->setAutoSize(true);
        }

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    /**
     * Generate and save the template to disk.
     */
    public function saveToFile(?string $destinationPath = null): string
    {
        $path = $destinationPath ?: public_path('templates/template_user_employee.xlsx');

        $dir = dirname($path);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $spreadsheet = $this->generate();
        $writer = new Xlsx($spreadsheet);
        $writer->save($path);

        return $path;
    }
}
