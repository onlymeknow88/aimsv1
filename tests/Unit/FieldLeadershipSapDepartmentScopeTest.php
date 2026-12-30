<?php

namespace Tests\Unit;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use App\Models\User;
use Modules\FieldLeadership\Http\Controllers\Api\FieldLeadershipSapApiController;
use Tests\TestCase;

class FieldLeadershipSapDepartmentScopeTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpDatabaseSchema();
    }

    protected function setUpDatabaseSchema(): void
    {
        if (!Schema::hasTable('departments')) {
            Schema::create('departments', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('name');
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('name');
                $table->string('email')->unique();
                $table->string('role')->default('user');
                $table->uuid('department_id')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('employees')) {
            Schema::create('employees', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('user_id')->nullable();
                $table->uuid('department_id')->nullable();
                $table->string('name');
                $table->string('number')->nullable();
                $table->string('id_number')->nullable();
                $table->string('position')->nullable();
                $table->string('grade')->nullable();
                $table->uuid('company_id')->nullable();
                $table->date('resign_date')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('sap_employee_grades')) {
            Schema::create('sap_employee_grades', function (Blueprint $table) {
                $table->id();
                $table->uuid('employee_id');
                $table->integer('year');
                $table->string('module_slug')->default('field-leadership');
                $table->string('grade')->nullable();
                $table->string('grade_code')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('sap_monthly_target')) {
            Schema::create('sap_monthly_target', function (Blueprint $table) {
                $table->id();
                $table->uuid('employee_id');
                $table->integer('year');
                $table->string('module_slug')->default('field-leadership');
                $table->softDeletes();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('field_leadership_parameters')) {
            Schema::create('field_leadership_parameters', function (Blueprint $table) {
                $table->id();
                $table->integer('annual_target')->default(100);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('aims_modules')) {
            Schema::create('aims_modules', function (Blueprint $table) {
                $table->id();
                $table->string('slug');
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('aims_roles')) {
            Schema::create('aims_roles', function (Blueprint $table) {
                $table->id();
                $table->string('slug');
                $table->unsignedBigInteger('module_id')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('aims_user_roles')) {
            Schema::create('aims_user_roles', function (Blueprint $table) {
                $table->id();
                $table->uuid('user_id');
                $table->unsignedBigInteger('role_id');
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('field_leaderships')) {
            Schema::create('field_leaderships', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('created_by')->nullable();
                $table->string('type')->nullable();
                $table->date('date')->nullable();
                $table->softDeletes();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('field_leadership_members')) {
            Schema::create('field_leadership_members', function (Blueprint $table) {
                $table->id();
                $table->uuid('fl_id')->nullable();
                $table->uuid('employee_id')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('jsa_documents')) {
            Schema::create('jsa_documents', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('created_by')->nullable();
                $table->uuid('user_id')->nullable();
                $table->integer('status')->default(5);
                $table->boolean('is_obsolate')->default(false);
                $table->dateTime('doc_created')->nullable();
                $table->date('date')->nullable();
                $table->softDeletes();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('sap_setup')) {
            Schema::create('sap_setup', function (Blueprint $table) {
                $table->id();
                $table->string('slug')->nullable();
                $table->string('name')->nullable();
                $table->integer('annual_target')->default(0);
                $table->string('module_slug')->default('field-leadership');
                $table->string('grade')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('sap_weekly_actual')) {
            Schema::create('sap_weekly_actual', function (Blueprint $table) {
                $table->id();
                $table->uuid('employee_id');
                $table->integer('year');
                $table->integer('week');
                $table->string('program_slug')->nullable();
                $table->integer('actual')->default(0);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('sap_monthly_actual')) {
            Schema::create('sap_monthly_actual', function (Blueprint $table) {
                $table->id();
                $table->uuid('employee_id');
                $table->integer('year');
                $table->integer('month');
                $table->string('program_slug')->nullable();
                $table->integer('actual')->default(0);
                $table->timestamps();
            });
        }
    }

    protected function seedSampleSapData(): array
    {
        DB::table('departments')->truncate();
        DB::table('users')->truncate();
        DB::table('employees')->truncate();
        DB::table('sap_employee_grades')->truncate();
        DB::table('sap_monthly_target')->truncate();
        DB::table('field_leadership_parameters')->truncate();

        DB::table('field_leadership_parameters')->insert([
            'id' => 1,
            'annual_target' => 100,
        ]);

        $deptMiningId = '11111111-1111-1111-1111-111111111111';
        $deptPlantId  = '22222222-2222-2222-2222-222222222222';

        DB::table('departments')->insert([
            ['id' => $deptMiningId, 'name' => 'Mining Operations'],
            ['id' => $deptPlantId,  'name' => 'Plant Maintenance'],
        ]);

        // Karyawan 1 (Dept: Mining)
        $emp1Id = 'aaaaaaaa-aaaa-aaaa-aaaa-aaaaaaaaaaaa';
        DB::table('employees')->insert([
            'id' => $emp1Id,
            'name' => 'Budi Mining',
            'department_id' => $deptMiningId,
            'position' => 'Mining Supervisor',
        ]);
        DB::table('sap_employee_grades')->insert([
            'employee_id' => $emp1Id,
            'year' => 2026,
            'module_slug' => 'field-leadership',
            'grade' => 'pja',
        ]);

        // Karyawan 2 (Dept: Plant)
        $emp2Id = 'bbbbbbbb-bbbb-bbbb-bbbb-bbbbbbbbbbbb';
        DB::table('employees')->insert([
            'id' => $emp2Id,
            'name' => 'Siti Plant',
            'department_id' => $deptPlantId,
            'position' => 'Plant Engineer',
        ]);
        DB::table('sap_employee_grades')->insert([
            'employee_id' => $emp2Id,
            'year' => 2026,
            'module_slug' => 'field-leadership',
            'grade' => 'maker',
        ]);

        return compact('deptMiningId', 'deptPlantId', 'emp1Id', 'emp2Id');
    }

    public function test_system_admin_can_view_all_departments(): void
    {
        $data = $this->seedSampleSapData();

        $adminUser = new User();
        $adminUser->id = '99999999-9999-9999-9999-999999999999';
        $adminUser->name = 'System Administrator';
        $adminUser->email = 'admin@aims.test';
        $adminUser->role = 'user';

        DB::table('aims_modules')->truncate();
        DB::table('aims_roles')->truncate();
        DB::table('aims_user_roles')->truncate();

        $flModId = DB::table('aims_modules')->insertGetId(['slug' => 'field-leadership']);
        $adminRoleId = DB::table('aims_roles')->insertGetId(['slug' => 'system_admin', 'module_id' => $flModId]);
        DB::table('aims_user_roles')->insert(['user_id' => $adminUser->id, 'role_id' => $adminRoleId]);

        $this->actingAs($adminUser);

        $controller = new FieldLeadershipSapApiController();
        $request = new Request(['year' => 2026]);

        $response = $controller->matrix($request);
        $this->assertEquals(200, $response->getStatusCode());
        $result = json_decode($response->getContent(), true);
        $this->assertEquals('success', $result['meta']['status'] ?? null);
        $employees = $result['result']['data'] ?? [];
        $names = array_column($employees, 'name');

        // System Admin harus dapat melihat kedua karyawan lintas departemen
        $this->assertContains('Budi Mining', $names);
        $this->assertContains('Siti Plant', $names);
    }

    public function test_regular_user_only_sees_their_own_department(): void
    {
        $data = $this->seedSampleSapData();

        // User biasa dengan departemen Mining
        $miningUser = new User();
        $miningUser->id = '33333333-3333-3333-3333-333333333333';
        $miningUser->name = 'Mining Staff User';
        $miningUser->role = 'user';
        $miningUser->department_id = $data['deptMiningId'];
        $this->actingAs($miningUser);

        $controller = new FieldLeadershipSapApiController();
        $request = new Request(['year' => 2026]);

        $response = $controller->matrix($request);
        $this->assertEquals(200, $response->getStatusCode());
        $result = json_decode($response->getContent(), true);
        $this->assertEquals('success', $result['meta']['status'] ?? null);
        $employees = $result['result']['data'] ?? [];
        $names = array_column($employees, 'name');

        // Hanya personil dari Mining yang boleh tampil
        $this->assertContains('Budi Mining', $names);
        $this->assertNotContains('Siti Plant', $names);
    }

    public function test_regular_user_cannot_access_other_departments_via_tampered_param(): void
    {
        $data = $this->seedSampleSapData();

        // User biasa dengan departemen Mining mencoba memaksa query department_id Plant
        $miningUser = new User();
        $miningUser->id = '33333333-3333-3333-3333-333333333333';
        $miningUser->name = 'Mining Staff User';
        $miningUser->role = 'user';
        $miningUser->department_id = $data['deptMiningId'];
        $this->actingAs($miningUser);

        $controller = new FieldLeadershipSapApiController();
        // Parameter HTTP mencoba meminta departemen Plant
        $request = new Request([
            'year' => 2026,
            'department_ids' => [$data['deptPlantId']],
        ]);

        $response = $controller->matrix($request);
        $this->assertEquals(200, $response->getStatusCode());
        $result = json_decode($response->getContent(), true);
        $this->assertEquals('success', $result['meta']['status'] ?? null);
        $employees = $result['result']['data'] ?? [];

        // Tidak boleh mengembalikan data departemen Plant (harus 0 data)
        $this->assertEmpty($employees);
    }

    public function test_user_without_department_receives_empty_result(): void
    {
        $data = $this->seedSampleSapData();

        // User tanpa departemen sama sekali
        $noDeptUser = new User();
        $noDeptUser->id = '44444444-4444-4444-4444-444444444444';
        $noDeptUser->name = 'No Department User';
        $noDeptUser->role = 'user';
        $noDeptUser->department_id = null;
        $this->actingAs($noDeptUser);

        $controller = new FieldLeadershipSapApiController();
        $request = new Request(['year' => 2026]);

        $response = $controller->matrix($request);
        $this->assertEquals(200, $response->getStatusCode());
        $result = json_decode($response->getContent(), true);
        $this->assertEquals('success', $result['meta']['status'] ?? null);
        $employees = $result['result']['data'] ?? [];

        // User tanpa departemen tidak boleh melihat data departemen mana pun
        $this->assertEmpty($employees);
    }

    public function test_system_admin_in_another_module_is_scoped_to_department_in_field_leadership(): void
    {
        $data = $this->seedSampleSapData();

        // Setup module lain (dashboard-portal) dan modul field-leadership
        DB::table('aims_modules')->truncate();
        DB::table('aims_roles')->truncate();
        DB::table('aims_user_roles')->truncate();

        $modPortalId = DB::table('aims_modules')->insertGetId([
            'slug' => 'dashboard-portal',
        ]);
        $modFlId = DB::table('aims_modules')->insertGetId([
            'slug' => 'field-leadership',
        ]);

        $roleAdminPortalId = DB::table('aims_roles')->insertGetId([
            'slug' => 'system_admin',
            'module_id' => $modPortalId,
        ]);
        $roleUserFlId = DB::table('aims_roles')->insertGetId([
            'slug' => 'field_leadership',
            'module_id' => $modFlId,
        ]);

        // User seperti akun Febrianto Dedi Hosea:
        // System admin di Dashboard Portal, tapi hanya user biasa di Field Leadership (Dept: Mining)
        $user = new User();
        $user->id = '55555555-5555-5555-5555-555555555555';
        $user->name = 'Febrianto Simulation';
        $user->role = 'user';
        $user->department_id = $data['deptMiningId'];
        $this->actingAs($user);

        DB::table('aims_user_roles')->insert([
            ['user_id' => $user->id, 'role_id' => $roleAdminPortalId],
            ['user_id' => $user->id, 'role_id' => $roleUserFlId],
        ]);

        $controller = new FieldLeadershipSapApiController();
        $request = new Request(['year' => 2026]);

        $response = $controller->matrix($request);
        $this->assertEquals(200, $response->getStatusCode());
        $result = json_decode($response->getContent(), true);
        $employees = $result['result']['data'] ?? [];
        $names = array_column($employees, 'name');

        // Harus HANYA melihat departemen miliknya (Mining), tidak melihat Plant
        $this->assertContains('Budi Mining', $names);
        $this->assertNotContains('Siti Plant', $names);
    }
}
