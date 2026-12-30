<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Department;
use App\Models\Employee;
use App\Models\User;
use App\Services\EmpDbSyncService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SyncEmpDbTest extends TestCase
{
    use DatabaseTransactions;

    public function test_get_and_update_empdb_config()
    {
        $admin = User::firstOrCreate(
            ['email' => 'admin_test@aims.test'],
            ['name' => 'Admin Test', 'role' => 'super_admin', 'password' => 'secret123']
        );
        $admin->role = 'super_admin';
        $admin->save();

        // 1. Get config
        $res = $this->actingAs($admin, 'admin')->getJson('/api/admin/sync-empdb/config');
        $res->assertStatus(200);
        $res->assertJsonPath('meta.status', 'success');
        $res->assertJsonPath('result.sender', 'HRC');

        // 2. Update config
        $resUpdate = $this->actingAs($admin, 'admin')->postJson('/api/admin/sync-empdb/config', [
            'sender'     => 'HRC-TEST',
            'public_key' => 'test-public-key-1234',
            'last_sync'  => '2025-01-01T00:00:00',
        ]);
        $resUpdate->assertStatus(200);
        $resUpdate->assertJsonPath('result.sender', 'HRC-TEST');
        $resUpdate->assertJsonPath('result.public_key', 'test-public-key-1234');
        $resUpdate->assertJsonPath('result.last_sync', '2025-01-01T00:00:00');

        $this->assertEquals('HRC-TEST', DB::table('app_settings')->where('id', 'sync_empdb_sender')->value('val'));
    }

    public function test_sync_upserts_user_and_employee_excluding_department()
    {
        $admin = User::firstOrCreate(
            ['email' => 'admin_test@aims.test'],
            ['name' => 'Admin Test', 'role' => 'super_admin', 'password' => 'secret123']
        );
        $admin->role = 'super_admin';
        $admin->save();

        $mockEmpData = [
            [
                'email'          => 'demo.user39@example.com',
                'empNo'          => 'EMP999888',
                'userName'       => 'budi.santoso',
                'name'           => 'Budi Santoso',
                'companyId'      => 'MC',
                'company'        => 'PT DemoSite Coal',
                'department'     => 'LOC',
                'departmentName' => 'LOGISTIC',
                'empLevel'       => 'Staff',
                'jobTitle'       => 'SUPERVISOR LOGISTIC',
                'jobLevel'       => 'SUPERVISOR',
                'gender'         => 'Laki-laki',
                'isDisable'      => false,
            ]
        ];

        $demosite = Company::firstOrCreate(
            ['document_code' => 'MAC'],
            ['company_name' => 'PT DemoSite Coal', 'type' => 'Internal']
        );

        $mockService = $this->getMockBuilder(EmpDbSyncService::class)
            ->onlyMethods(['fetchFromEmpDb'])
            ->getMock();

        $mockService->method('fetchFromEmpDb')->willReturn($mockEmpData);
        $this->app->instance(EmpDbSyncService::class, $mockService);

        $res = $this->actingAs($admin, 'admin')->postJson('/api/admin/sync-empdb/sync', [
            'last_sync' => '2024-09-30T00:00:00',
        ]);

        $res->assertStatus(200);
        $res->assertJsonPath('meta.status', 'success');
        $res->assertJsonPath('result.total_processed', 1);
        $res->assertJsonPath('result.users_created', 1);
        $res->assertJsonPath('result.employees_created', 1);
        $res->assertJsonPath('result.dept_excluded', true);

        // Verifikasi User
        $user = User::where('email', 'demo.user39@example.com')->first();
        $this->assertNotNull($user);
        $this->assertEquals('Budi Santoso', $user->name);
        $this->assertEquals('budi.santoso', $user->username);
        $this->assertEquals('user', $user->role);
        $this->assertTrue((bool)$user->is_active);

        // Verifikasi Employee (department_id TETAP NULL)
        $employee = Employee::where('number', 'EMP999888')->first();
        $this->assertNotNull($employee);
        $this->assertEquals($user->id, $employee->user_id);
        $this->assertEquals('SUPERVISOR LOGISTIC', $employee->position);
        $this->assertEquals($demosite->id, $employee->company_id);
        $this->assertNull($employee->department_id, 'Kolom department wajib dikecualikan');
    }

    public function test_employee_matching_by_name_when_emp_no_absent()
    {
        $admin = User::firstOrCreate(
            ['email' => 'admin_test@aims.test'],
            ['name' => 'Admin Test', 'role' => 'super_admin', 'password' => 'secret123']
        );

        $demosite = Company::firstOrCreate(
            ['document_code' => 'MAC'],
            ['company_name' => 'PT DemoSite Coal', 'type' => 'Internal']
        );

        // Pre-create employee in aimsv3 with existing unique name but NO number
        $existingEmp = Employee::create([
            'name'            => 'Bambang Wahyu Test Unik',
            'position'        => 'Old Position',
            'company_id'      => $demosite->id,
            'employee_status' => 'Active',
        ]);

        $mockEmpData = [
            [
                'email'          => 'demo.user40@example.com',
                'empNo'          => '80009999',
                'userName'       => 'bambang.wahyu',
                'name'           => 'Bambang Wahyu Test Unik', // Match by name!
                'companyId'      => 'MC',
                'company'        => 'PT DemoSite Coal',
                'jobTitle'       => 'FUEL SUPERVISOR',
                'jobLevel'       => 'SUPERVISOR',
                'gender'         => 'Laki-laki',
                'isDisable'      => false,
            ]
        ];

        $mockService = $this->getMockBuilder(EmpDbSyncService::class)
            ->onlyMethods(['fetchFromEmpDb'])
            ->getMock();

        $mockService->method('fetchFromEmpDb')->willReturn($mockEmpData);
        $this->app->instance(EmpDbSyncService::class, $mockService);

        $res = $this->actingAs($admin, 'admin')->postJson('/api/admin/sync-empdb/sync', [
            'last_sync' => '2024-09-30T00:00:00',
        ]);

        $res->assertStatus(200);
        $res->assertJsonPath('result.employees_updated', 1);

        // Record employee lama ter-update (tidak diduplikasi)
        $existingEmp->refresh();
        $this->assertEquals('80009999', $existingEmp->number);
        $this->assertEquals('FUEL SUPERVISOR', $existingEmp->position);
    }

    public function test_ppi_contractor_is_resolved_to_primac_perkasa_indonesia_company()
    {
        $admin = User::firstOrCreate(
            ['email' => 'admin_test@aims.test'],
            ['name' => 'Admin Test', 'role' => 'super_admin', 'password' => 'secret123']
        );

        $ppiCompany = Company::firstOrCreate(
            ['document_code' => 'PPI'],
            ['company_name' => 'Primac Perkasa Indonesia', 'type' => 'Contractor']
        );

        $mockEmpData = [
            [
                'email'          => 'demo.user41@example.com',
                'empNo'          => 'PPI-9990001',
                'userName'       => 'bambang.ppi',
                'name'           => 'Bambang PPI',
                'companyId'      => 'MC', // Raw code MC dari EMPDB
                'company'        => 'PT DemoSite Coal',
                'contractor'     => 'PT Primac Perkasa Indonesia', // Contractor PPI
                'jobTitle'       => 'Fitter',
                'jobLevel'       => 'COORDINATOR',
                'gender'         => 'Laki-laki',
                'isDisable'      => false,
            ]
        ];

        $mockService = $this->getMockBuilder(EmpDbSyncService::class)
            ->onlyMethods(['fetchFromEmpDb'])
            ->getMock();

        $mockService->method('fetchFromEmpDb')->willReturn($mockEmpData);
        $this->app->instance(EmpDbSyncService::class, $mockService);

        $res = $this->actingAs($admin, 'admin')->postJson('/api/admin/sync-empdb/sync', [
            'last_sync' => '2024-09-30T00:00:00',
        ]);

        $res->assertStatus(200);

        $employee = Employee::where('number', 'PPI-9990001')->first();
        $this->assertNotNull($employee);
        $this->assertEquals($ppiCompany->id, $employee->company_id, 'Karyawan PPI harus terhubung ke company Primac Perkasa Indonesia');
    }

    public function test_artisan_command_sync_empdb()
    {
        $mockEmpData = [
            [
                'email'          => 'demo.user42@example.com',
                'empNo'          => 'EMP777666',
                'userName'       => 'siti.aminah',
                'name'           => 'Siti Aminah',
                'companyId'      => 'SBC',
                'company'        => 'PT Sumber Barito Coal',
                'department'     => 'ENT',
                'departmentName' => 'ENVIRONMENT',
                'empLevel'       => 'Staff',
                'jobTitle'       => 'ENVIRONMENT OFFICER',
                'jobLevel'       => 'SUPERVISOR',
                'gender'         => 'Perempuan',
                'isDisable'      => false,
            ]
        ];

        $mockService = $this->getMockBuilder(EmpDbSyncService::class)
            ->onlyMethods(['fetchFromEmpDb'])
            ->getMock();

        $mockService->method('fetchFromEmpDb')->willReturn($mockEmpData);
        $this->app->instance(EmpDbSyncService::class, $mockService);

        $exitCode = \Illuminate\Support\Facades\Artisan::call('empdb:sync', ['--last-sync' => '2024-09-30T00:00:00']);
        $this->assertEquals(0, $exitCode);

        $this->assertDatabaseHas('employees', [
            'number'   => 'EMP777666',
            'name'     => 'Siti Aminah',
            'position' => 'ENVIRONMENT OFFICER',
        ]);
    }

    public function test_cron_status_install_and_uninstall()
    {
        $admin = User::firstOrCreate(
            ['email' => 'admin_test@aims.test'],
            ['name' => 'Admin Test', 'role' => 'super_admin', 'password' => 'secret123']
        );

        $mockCronService = $this->getMockBuilder(\App\Services\CronJobService::class)
            ->onlyMethods(['readRawCrontab', 'writeRawCrontab'])
            ->getMock();

        $crontabStore = '';
        $mockCronService->method('readRawCrontab')->willReturnCallback(function() use (&$crontabStore) {
            return $crontabStore;
        });
        $mockCronService->method('writeRawCrontab')->willReturnCallback(function($content) use (&$crontabStore) {
            $crontabStore = $content;
            return true;
        });

        $this->app->instance(\App\Services\CronJobService::class, $mockCronService);

        // 1. Get initial cron status
        $resStatus = $this->actingAs($admin, 'admin')->getJson('/api/admin/sync-empdb/cron/status');
        $resStatus->assertStatus(200);
        $resStatus->assertJsonPath('result.schedule_human', 'Setiap hari pukul 01:00');

        // 2. Install cron job
        $resInstall = $this->actingAs($admin, 'admin')->postJson('/api/admin/sync-empdb/cron/install');
        $resInstall->assertStatus(200);
        $resInstall->assertJsonPath('result.success', true);
        $this->assertStringContainsString('0 1 * * *', $crontabStore);
        $this->assertStringContainsString('# AIMS_SYNC_EMPDB', $crontabStore);
        $this->assertEquals('true', DB::table('app_settings')->where('id', 'sync_empdb_cron_enabled')->value('val'));

        // 3. Uninstall cron job
        $resUninstall = $this->actingAs($admin, 'admin')->postJson('/api/admin/sync-empdb/cron/uninstall');
        $resUninstall->assertStatus(200);
        $resUninstall->assertJsonPath('result.success', true);
        $this->assertStringNotContainsString('# AIMS_SYNC_EMPDB', $crontabStore);
        $this->assertEquals('false', DB::table('app_settings')->where('id', 'sync_empdb_cron_enabled')->value('val'));
    }
}
