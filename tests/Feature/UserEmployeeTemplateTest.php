<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\UserEmployeeTemplateService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class UserEmployeeTemplateTest extends TestCase
{
    use DatabaseTransactions;

    public function test_generate_and_save_user_employee_template()
    {
        $service = app(UserEmployeeTemplateService::class);
        $path = public_path('templates/template_user_employee.xlsx');

        $savedPath = $service->saveToFile($path);
        $this->assertFileExists($savedPath);
        $this->assertGreaterThan(5000, filesize($savedPath));

        $reader = new \PhpOffice\PhpSpreadsheet\Reader\Xlsx();
        $spreadsheet = $reader->load($savedPath);

        $this->assertTrue($spreadsheet->sheetNameExists('Data_User_Employee'));
        $this->assertTrue($spreadsheet->sheetNameExists('Referensi_Master'));

        $sheet1 = $spreadsheet->getSheetByName('Data_User_Employee');
        $this->assertGreaterThanOrEqual(10, $sheet1->getHighestRow());

        // Verifikasi bahwa Olan Satryo memiliki seksi Infrastructure & Support, Server Mia Office, Olan Satryo
        $olanFound = false;
        for ($r = 5; $r <= $sheet1->getHighestRow(); $r++) {
            if ($sheet1->getCell('B' . $r)->getValue() === 'Olan Satryo') {
                $olanFound = true;
                $this->assertEquals('Management Information System', $sheet1->getCell('J' . $r)->getValue());
                $this->assertEquals('Infrastructure & Support', $sheet1->getCell('K' . $r)->getValue());
                $this->assertEquals('Server Mia Office', $sheet1->getCell('L' . $r)->getValue());
                $this->assertEquals('Olan Satryo', $sheet1->getCell('M' . $r)->getValue());
                break;
            }
        }
        $this->assertTrue($olanFound, 'Data Olan Satryo harus ditemukan di template.');

        // Verifikasi bahwa employee tanpa section memiliki nilai 'null'
        $nullFound = false;
        for ($r = 5; $r <= $sheet1->getHighestRow(); $r++) {
            if ($sheet1->getCell('K' . $r)->getValue() === 'null') {
                $nullFound = true;
                $this->assertEquals('null', $sheet1->getCell('L' . $r)->getValue());
                $this->assertEquals('null', $sheet1->getCell('M' . $r)->getValue());
                break;
            }
        }
        $this->assertTrue($nullFound, 'Karyawan tanpa seksi harus bernilai null.');
    }

    public function test_admin_can_download_user_employee_template()
    {
        $admin = User::firstOrCreate(
            ['email' => 'admin_test@aims.test'],
            ['name' => 'Admin Test', 'role' => 'super_admin', 'password' => 'secret123']
        );
        $admin->role = 'super_admin';
        $admin->save();

        $res = $this->actingAs($admin, 'admin')->get('/admin/users/download-template');
        $res->assertStatus(200);
        $res->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }
}
