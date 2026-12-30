<?php

namespace Modules\FieldLeadership\tests\Feature\Sap;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class SapGradePicaPengawasSyncTest extends TestCase
{
    private int $picaPengawasRoleId;
    private int $picaViewerRoleId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createSchema();

        $admin = User::create([
            'name'      => 'Admin SAP',
            'email'     => 'admin-sap-' . Str::uuid() . '@aims.test',
            'password'  => bcrypt('demo-password'),
            'role'      => 'super_admin',
            'is_active' => true,
        ]);
        $this->actingAs($admin);
        $this->withoutMiddleware(\App\Http\Middleware\CheckModulePermission::class);

        $picaModuleId = DB::table('aims_modules')->insertGetId([
            'slug' => 'pica',
            'name' => 'PICA',
        ]);

        $this->picaViewerRoleId = DB::table('aims_roles')->insertGetId([
            'module_id' => $picaModuleId,
            'name'      => 'PICA Viewer',
            'slug'      => 'pica_viewer',
            'is_system' => true,
        ]);

        $this->picaPengawasRoleId = DB::table('aims_roles')->insertGetId([
            'module_id' => $picaModuleId,
            'name'      => 'Pica Pengawas',
            'slug'      => 'pica_pengawas',
            'is_system' => false,
        ]);
    }

    private function createSchema(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->string('role')->default('user');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('departments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
        });

        Schema::create('employees', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id')->nullable();
            $table->uuid('department_id')->nullable();
            $table->string('name');
            $table->string('number')->nullable();
            $table->string('id_number')->nullable();
            $table->string('position')->nullable();
            $table->string('grade')->nullable();
            $table->string('peran')->nullable();
            $table->date('resign_date')->nullable();
            $table->timestamps();
        });

        Schema::create('sap_employee_grades', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('employee_id');
            $table->integer('year');
            $table->string('module_slug')->default('field-leadership');
            $table->string('grade_code', 20);
            $table->string('grade_label')->nullable();
            $table->uuid('created_by')->nullable();
            $table->uuid('updated_by')->nullable();
            $table->timestamps();
            $table->unique(['employee_id', 'year', 'module_slug']);
        });

        Schema::create('aims_modules', function (Blueprint $table) {
            $table->increments('id');
            $table->string('slug')->unique();
            $table->string('name');
        });

        Schema::create('aims_roles', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('module_id');
            $table->string('name');
            $table->string('slug');
            $table->boolean('is_system')->default(false);
            $table->timestamps();
        });

        Schema::create('aims_user_roles', function (Blueprint $table) {
            $table->uuid('user_id');
            $table->unsignedInteger('role_id');
            $table->primary(['user_id', 'role_id']);
        });

        Schema::create('aims_menus', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('module_id');
            $table->string('slug');
        });

        Schema::create('aims_permissions', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('role_id');
            $table->unsignedInteger('menu_id');
            $table->boolean('can_view')->default(false);
            $table->boolean('can_edit')->default(false);
        });
    }

    private function makeEmployee(?string $grade = 'SUPERVISOR', bool $withUser = true): array
    {
        $userId = null;
        if ($withUser) {
            $user = User::create([
                'name'      => 'Emp ' . Str::random(5),
                'email'     => 'emp-' . Str::uuid() . '@aims.test',
                'password'  => bcrypt('demo-password'),
                'role'      => 'user',
                'is_active' => true,
            ]);
            $userId = $user->id;
        }

        $empId = (string) Str::uuid();
        DB::table('employees')->insert([
            'id'      => $empId,
            'user_id' => $userId,
            'name'    => 'Employee ' . Str::random(5),
            'grade'   => $grade,
        ]);

        return ['employee_id' => $empId, 'user_id' => $userId];
    }

    public function test_single_update_to_foreman_supervisor_grants_pica_pengawas_additively(): void
    {
        $emp = $this->makeEmployee();
        DB::table('aims_user_roles')->insert([
            'user_id' => $emp['user_id'],
            'role_id' => $this->picaViewerRoleId,
        ]);

        $this->putJson('/api/field-leadership/sap/grades', [
            'employee_id' => $emp['employee_id'],
            'year'        => (int) date('Y'),
            'grade_code'  => 'foreman_supervisor',
        ])->assertOk();

        $this->assertTrue(DB::table('aims_user_roles')
            ->where('user_id', $emp['user_id'])
            ->where('role_id', $this->picaPengawasRoleId)
            ->exists());

        $this->assertTrue(DB::table('aims_user_roles')
            ->where('user_id', $emp['user_id'])
            ->where('role_id', $this->picaViewerRoleId)
            ->exists());
    }

    public function test_single_update_from_foreman_supervisor_to_other_or_null_revokes_pica_pengawas(): void
    {
        $empA = $this->makeEmployee();
        $empB = $this->makeEmployee();
        $year = (int) date('Y');

        foreach ([$empA, $empB] as $emp) {
            DB::table('aims_user_roles')->insert([
                'user_id' => $emp['user_id'],
                'role_id' => $this->picaViewerRoleId,
            ]);
            $this->putJson('/api/field-leadership/sap/grades', [
                'employee_id' => $emp['employee_id'],
                'year'        => $year,
                'grade_code'  => 'foreman_supervisor',
            ])->assertOk();
        }

        // Ubah A ke non_staff -> pica_pengawas dicabut, pica_viewer tetap
        $this->putJson('/api/field-leadership/sap/grades', [
            'employee_id' => $empA['employee_id'],
            'year'        => $year,
            'grade_code'  => 'non_staff',
        ])->assertOk();

        $this->assertFalse(DB::table('aims_user_roles')
            ->where('user_id', $empA['user_id'])
            ->where('role_id', $this->picaPengawasRoleId)
            ->exists());
        $this->assertTrue(DB::table('aims_user_roles')
            ->where('user_id', $empA['user_id'])
            ->where('role_id', $this->picaViewerRoleId)
            ->exists());

        // Hapus pemetaan B (null) -> pica_pengawas dicabut
        $this->putJson('/api/field-leadership/sap/grades', [
            'employee_id' => $empB['employee_id'],
            'year'        => $year,
            'grade_code'  => null,
        ])->assertOk();

        $this->assertFalse(DB::table('aims_user_roles')
            ->where('user_id', $empB['user_id'])
            ->where('role_id', $this->picaPengawasRoleId)
            ->exists());
    }

    public function test_single_update_in_non_current_year_does_not_touch_roles(): void
    {
        $emp = $this->makeEmployee();
        $otherYear = (int) date('Y') - 1;

        $this->putJson('/api/field-leadership/sap/grades', [
            'employee_id' => $emp['employee_id'],
            'year'        => $otherYear,
            'grade_code'  => 'foreman_supervisor',
        ])->assertOk();

        $this->assertFalse(DB::table('aims_user_roles')
            ->where('user_id', $emp['user_id'])
            ->where('role_id', $this->picaPengawasRoleId)
            ->exists());
    }

    public function test_single_update_for_employee_without_user_id_succeeds_without_error(): void
    {
        $emp = $this->makeEmployee('SUPERVISOR', false);

        $this->putJson('/api/field-leadership/sap/grades', [
            'employee_id' => $emp['employee_id'],
            'year'        => (int) date('Y'),
            'grade_code'  => 'foreman_supervisor',
        ])->assertOk();
    }

    public function test_bulk_update_grants_and_revokes_pica_pengawas(): void
    {
        $year = (int) date('Y');
        $emp1 = $this->makeEmployee('FOREMAN');
        $emp2 = $this->makeEmployee('FOREMAN', false); // tanpa user_id

        // Bulk assign via filter_grade -> foreman_supervisor
        $this->putJson('/api/field-leadership/sap/grades/bulk', [
            'year'         => $year,
            'grade_code'   => 'foreman_supervisor',
            'filter_grade' => 'FOREMAN',
        ])->assertOk();

        $this->assertTrue(DB::table('aims_user_roles')
            ->where('user_id', $emp1['user_id'])
            ->where('role_id', $this->picaPengawasRoleId)
            ->exists());

        // Bulk ubah ke non_staff via employee_ids -> pica_pengawas dicabut
        $this->putJson('/api/field-leadership/sap/grades/bulk', [
            'year'         => $year,
            'grade_code'   => 'non_staff',
            'employee_ids' => [$emp1['employee_id'], $emp2['employee_id']],
        ])->assertOk();

        $this->assertFalse(DB::table('aims_user_roles')
            ->where('user_id', $emp1['user_id'])
            ->where('role_id', $this->picaPengawasRoleId)
            ->exists());
    }

    public function test_explicit_sync_endpoint_syncs_existing_foreman_supervisor_and_reports_skipped(): void
    {
        $year = (int) date('Y');
        $empWithUser = $this->makeEmployee('SUPERVISOR', true);
        $empNoUser = $this->makeEmployee('FOREMAN', false);
        $empNonStaff = $this->makeEmployee('STAFF', true);

        // Simulasikan data pemetaan existing di DB (tanpa lewat endpoint update)
        foreach ([
            [$empWithUser['employee_id'], 'foreman_supervisor'],
            [$empNoUser['employee_id'], 'foreman_supervisor'],
            [$empNonStaff['employee_id'], 'non_staff'],
        ] as [$empId, $code]) {
            DB::table('sap_employee_grades')->insert([
                'id'          => (string) Str::uuid(),
                'employee_id' => $empId,
                'year'        => $year,
                'module_slug' => 'field-leadership',
                'grade_code'  => $code,
            ]);
        }

        // Tahun non-berjalan ditolak 422
        $this->postJson('/api/field-leadership/sap/grades/sync-pica-pengawas', [
            'year' => $year - 1,
        ])->assertStatus(422);

        $res = $this->postJson('/api/field-leadership/sap/grades/sync-pica-pengawas', [
            'year' => $year,
        ])->assertOk();

        $this->assertSame(1, $res->json('result.granted'));
        $this->assertSame(1, $res->json('result.skipped_no_user'));

        $this->assertTrue(DB::table('aims_user_roles')
            ->where('user_id', $empWithUser['user_id'])
            ->where('role_id', $this->picaPengawasRoleId)
            ->exists());

        $this->assertFalse(DB::table('aims_user_roles')
            ->where('user_id', $empNonStaff['user_id'])
            ->where('role_id', $this->picaPengawasRoleId)
            ->exists());
    }
}
