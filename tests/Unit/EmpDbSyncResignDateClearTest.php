<?php

namespace Tests\Unit;

use App\Services\EmpDbSyncService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class EmpDbSyncResignDateClearTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['cache.default' => 'array']);

        Schema::create('companies', function ($t) {
            $t->string('id')->primary();
            $t->string('company_name');
            $t->string('document_code')->nullable();
            $t->string('type')->nullable();
            $t->timestamps();
            $t->timestamp('deleted_at')->nullable();
        });
        Schema::create('departments', function ($t) {
            $t->string('id')->primary();
            $t->string('name');
            $t->string('head_id')->nullable();
            $t->timestamps();
            $t->timestamp('deleted_at')->nullable();
        });
        Schema::create('users', function ($t) {
            $t->string('id')->primary();
            $t->string('name');
            $t->string('email')->nullable();
            $t->string('username')->nullable();
            $t->string('password')->nullable();
            $t->string('role')->nullable();
            $t->string('department_id')->nullable();
            $t->integer('is_active')->default(1);
            $t->timestamps();
            $t->timestamp('deleted_at')->nullable();
        });
        Schema::create('employees', function ($t) {
            $t->string('id')->primary();
            $t->string('user_id')->nullable();
            $t->string('company_id')->nullable();
            $t->string('department_id')->nullable();
            $t->string('name');
            $t->string('number')->nullable();
            $t->string('position')->nullable();
            $t->string('grade')->nullable();
            $t->string('gender')->nullable();
            $t->string('employee_status')->nullable();
            $t->date('resign_date')->nullable();
            $t->string('roster')->nullable();
            $t->date('effective_date_onsite')->nullable();
            $t->string('work_schedule')->nullable();
            $t->timestamps();
        });
        Schema::create('aims_roles', function ($t) {
            $t->increments('id');
            $t->integer('module_id')->nullable();
            $t->string('slug');
        });
        Schema::create('aims_user_roles', function ($t) {
            $t->string('user_id');
            $t->integer('role_id');
            $t->unique(['user_id', 'role_id']);
        });
        Schema::create('app_settings', function ($t) {
            $t->string('id')->primary();
            $t->string('name')->nullable();
            $t->text('val')->nullable();
            $t->timestamps();
        });
        Schema::create('admin_activity_logs', function ($t) {
            $t->string('id')->primary();
            $t->string('admin_id')->nullable();
            $t->string('admin_email')->nullable();
            $t->string('admin_name')->nullable();
            $t->string('action');
            $t->string('resource');
            $t->string('resource_id')->nullable();
            $t->text('description')->nullable();
            $t->json('old_data')->nullable();
            $t->json('new_data')->nullable();
            $t->string('ip_address')->nullable();
            $t->text('user_agent')->nullable();
            $t->timestamp('created_at')->nullable();
        });

        DB::table('companies')->insert([
            'id'            => 'comp-mc',
            'company_name'  => 'PT DemoSite Coal',
            'document_code' => 'MC',
            'type'          => 'INTERNAL',
        ]);
        DB::table('departments')->insert([
            'id'   => 'dept-it',
            'name' => 'Information Technology',
        ]);
        DB::table('users')->insert([
            'id'            => 'u-1',
            'name'          => 'Romadhona Armayndo',
            'email'         => 'demo.user44@example.com',
            'username'      => 'demo.user44@example.com',
            'password'      => 'secret',
            'role'          => 'user',
            'department_id' => 'dept-it',
            'is_active'     => 0,
        ]);
        DB::table('employees')->insert([
            'id'              => 'e-1',
            'user_id'         => 'u-1',
            'company_id'      => 'comp-mc',
            'department_id'   => 'dept-it',
            'name'            => 'Romadhona Armayndo',
            'number'          => '80009631',
            'employee_status' => 'Inactive',
            'resign_date'     => '2026-10-27',
        ]);
        DB::table('aims_roles')->insert([
            ['module_id' => 1, 'slug' => 'viewer_document'],
            ['module_id' => 2, 'slug' => 'document_control'],
            ['module_id' => 3, 'slug' => 'coe_viewer'],
            ['module_id' => 3, 'slug' => 'coe_admin'],
        ]);
    }

    public function test_sync_clears_resign_date_and_reactivates_user_when_empdb_returns_null_resign_date(): void
    {
        $service = new class extends EmpDbSyncService {
            public function fetchFromEmpDb(?string $lastSync = null, ?string $sender = null, ?string $publicKey = null): array
            {
                return [[
                    'email'          => 'demo.user44@example.com',
                    'empNo'          => '80009631',
                    'userName'       => 'demo.user44@example.com',
                    'name'           => 'Romadhona Armayndo',
                    'companyId'      => 'MC',
                    'company'        => 'PT DemoSite Coal',
                    'department'     => 'ITY',
                    'departmentName' => 'INFORMATION TECHNOLOGY',
                    'resignDate'     => null,
                    'isDisable'      => false,
                ]];
            }
        };

        $result = $service->sync();
        $this->assertTrue($result['success']);

        $this->assertDatabaseHas('users', [
            'id'        => 'u-1',
            'is_active' => 1,
        ]);
        $this->assertDatabaseHas('employees', [
            'id'              => 'e-1',
            'employee_status' => 'Active',
            'resign_date'     => null,
        ]);
    }

    public function test_sync_clears_resign_date_when_empdb_omits_resign_date_or_sends_sentinel(): void
    {
        $service = new class extends EmpDbSyncService {
            public function fetchFromEmpDb(?string $lastSync = null, ?string $sender = null, ?string $publicKey = null): array
            {
                return [[
                    'email'          => 'demo.user44@example.com',
                    'empNo'          => '80009631',
                    'userName'       => 'demo.user44@example.com',
                    'name'           => 'Romadhona Armayndo',
                    'companyId'      => 'MC',
                    'company'        => 'PT DemoSite Coal',
                    'department'     => 'ITY',
                    'departmentName' => 'INFORMATION TECHNOLOGY',
                    'isDisable'      => false,
                ]];
            }
        };

        $result = $service->sync();
        $this->assertTrue($result['success']);

        $this->assertDatabaseHas('users', ['id' => 'u-1', 'is_active' => 1]);
        $this->assertDatabaseHas('employees', [
            'id'              => 'e-1',
            'employee_status' => 'Active',
            'resign_date'     => null,
        ]);

        DB::table('employees')->where('id', 'e-1')->update([
            'resign_date'     => '2026-10-27',
            'employee_status' => 'Inactive',
        ]);
        DB::table('users')->where('id', 'u-1')->update(['is_active' => 0]);

        $sentinelService = new class extends EmpDbSyncService {
            public function fetchFromEmpDb(?string $lastSync = null, ?string $sender = null, ?string $publicKey = null): array
            {
                return [[
                    'email'          => 'demo.user44@example.com',
                    'empNo'          => '80009631',
                    'userName'       => 'demo.user44@example.com',
                    'name'           => 'Romadhona Armayndo',
                    'companyId'      => 'MC',
                    'company'        => 'PT DemoSite Coal',
                    'department'     => 'ITY',
                    'departmentName' => 'INFORMATION TECHNOLOGY',
                    'resignDate'     => '1900-01-01T00:00:00',
                    'isDisable'      => false,
                ]];
            }
        };

        $result = $sentinelService->sync();
        $this->assertTrue($result['success']);

        $this->assertDatabaseHas('users', ['id' => 'u-1', 'is_active' => 1]);
        $this->assertDatabaseHas('employees', [
            'id'              => 'e-1',
            'employee_status' => 'Active',
            'resign_date'     => null,
        ]);
    }
}
