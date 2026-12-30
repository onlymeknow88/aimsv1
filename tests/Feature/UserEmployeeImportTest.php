<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Department;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class UserEmployeeImportTest extends TestCase
{
    use DatabaseTransactions;

    public function test_import_user_employee_from_excel_file()
    {
        $admin = User::firstOrCreate(
            ['email' => 'admin_test@aims.test'],
            ['name' => 'Admin Test', 'role' => 'super_admin', 'password' => 'secret123']
        );
        $admin->role = 'super_admin';
        $admin->save();

        $demosite = Company::firstOrCreate(
            ['document_code' => 'MAC'],
            ['company_name' => 'PT DemoSite Coal', 'type' => 'Internal']
        );

        $misDept = Department::firstOrCreate(
            ['name' => 'Management Information System'],
            ['code' => 'MIS-DEPT', 'document_code' => 'MIS']
        );

        // Buat file spreadsheet excel sementara untuk testing
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Data_User_Employee');

        // Headers at row 4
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
        ];
        foreach ($headers as $cell => $val) {
            $sheet->setCellValue($cell, $val);
        }

        // Row 5: Import new user & employee
        $row5 = [
            '1',
            'Test Import Karyawan Baru',
            'demo.user43@example.com',
            'test.import.baru',
            'user',
            'Active',
            'NRP-TEST-001',
            '3171099988887777',
            'PT DemoSite Coal',
            'Management Information System',
            'Infrastructure & Support',
            'Server Mia Office',
            'Olan Satryo',
            'IT Support Tester',
            'STAFF',
            'Laki-laki',
            '1995-05-15',
            'O',
            'Single',
            'Site DemoCamp',
            'Active',
            '',
        ];
        $col = 'A';
        foreach ($row5 as $val) {
            $sheet->setCellValue($col . '5', $val);
            $col++;
        }

        $tmpPath = tempnam(sys_get_temp_dir(), 'test_import_') . '.xlsx';
        $writer = new Xlsx($spreadsheet);
        $writer->save($tmpPath);

        $uploadedFile = new UploadedFile(
            $tmpPath,
            'test_user_employee.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );

        $response = $this->actingAs($admin, 'admin')->post('/api/admin/users/import', [
            'file' => $uploadedFile,
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('meta.status', 'success');
        $response->assertJsonPath('result.users_created', 1);
        $response->assertJsonPath('result.employees_created', 1);

        // Verifikasi User terbuat
        $user = User::where('email', 'demo.user43@example.com')->first();
        $this->assertNotNull($user);
        $this->assertEquals('Test Import Karyawan Baru', $user->name);
        $this->assertEquals('test.import.baru', $user->username);
        $this->assertEquals('user', $user->role);
        $this->assertTrue((bool) $user->is_active);

        // Verifikasi Employee terbuat
        $employee = Employee::where('number', 'NRP-TEST-001')->first();
        $this->assertNotNull($employee);
        $this->assertEquals($user->id, $employee->user_id);
        $this->assertEquals('IT Support Tester', $employee->position);
        $this->assertEquals($demosite->id, $employee->company_id);
        $this->assertEquals($misDept->id, $employee->department_id);
        $this->assertEquals('Laki-laki', $employee->gender);

        @unlink($tmpPath);
    }
}
