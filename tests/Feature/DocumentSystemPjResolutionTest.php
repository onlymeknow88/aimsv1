<?php

namespace Tests\Feature;

use App\Models\AreaManager;
use App\Models\Company;
use App\Models\Department;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\DocumentSystem\Entities\Category;
use Modules\DocumentSystem\Entities\Module;
use Tests\TestCase;

class DocumentSystemPjResolutionTest extends TestCase
{
    private User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSchema();

        $this->adminUser = User::create([
            'id' => (string) Str::uuid(),
            'name' => 'Admin User',
            'email' => 'admin.pj@example.com',
            'password' => bcrypt('demo-password'),
            'role' => 'super_admin',
            'is_active' => true,
        ]);

        $modId = DB::table('aims_modules')->insertGetId([
            'name' => 'Document System',
            'slug' => 'document-system',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $roleId = DB::table('aims_roles')->insertGetId([
            'module_id' => $modId,
            'name' => 'System Admin',
            'slug' => 'system_admin',
            'is_system' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('aims_user_roles')->insert([
            'user_id' => $this->adminUser->id,
            'role_id' => $roleId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createSchema(): void
    {
        if (!Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('name');
                $table->string('email')->unique();
                $table->string('password');
                $table->string('role')->default('viewer');
                $table->boolean('is_active')->default(true);
                $table->rememberToken();
                $table->timestamps();
                $table->softDeletes();
            });
        }
        foreach (['aims_modules', 'aims_menus', 'aims_roles', 'aims_user_roles', 'aims_permissions'] as $tbl) {
            if (!Schema::hasTable($tbl)) {
                Schema::create($tbl, function (Blueprint $table) use ($tbl) {
                    $table->id();
                    if ($tbl === 'aims_roles') $table->unsignedBigInteger('module_id')->nullable();
                    if (in_array($tbl, ['aims_modules', 'aims_menus', 'aims_roles'])) {
                        $table->string('name');
                        $table->string('slug')->unique();
                    }
                    if ($tbl === 'aims_roles') $table->boolean('is_system')->default(false);
                    if ($tbl === 'aims_user_roles') {
                        $table->uuid('user_id');
                        $table->unsignedBigInteger('role_id');
                    }
                    if ($tbl === 'aims_permissions') {
                        $table->unsignedBigInteger('role_id');
                        $table->unsignedBigInteger('menu_id');
                        $table->boolean('can_view')->default(false);
                        $table->boolean('can_create')->default(false);
                        $table->boolean('can_edit')->default(false);
                        $table->boolean('can_delete')->default(false);
                        $table->boolean('can_approval')->default(false);
                    }
                    $table->timestamps();
                });
            }
        }
        if (!Schema::hasTable('companies')) {
            Schema::create('companies', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('company_name');
                $table->string('document_code')->nullable();
                $table->uuid('user_id')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }
        if (!Schema::hasTable('departments')) {
            Schema::create('departments', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('head_id')->nullable();
                $table->string('name');
                $table->timestamps();
                $table->softDeletes();
            });
        }
        if (!Schema::hasTable('employees')) {
            Schema::create('employees', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('user_id')->nullable();
                $table->uuid('department_id')->nullable();
                $table->uuid('company_id')->nullable();
                $table->string('name');
                $table->timestamps();
                $table->softDeletes();
            });
        }
        if (!Schema::hasTable('area_managers')) {
            Schema::create('area_managers', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('user_id');
                $table->timestamps();
                $table->softDeletes();
            });
        }
        if (!Schema::hasTable('document_system_modules')) {
            Schema::create('document_system_modules', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('index')->nullable();
                $table->string('name');
                $table->boolean('has_document_number')->default(true);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }
        if (!Schema::hasTable('document_system_categories')) {
            Schema::create('document_system_categories', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('module_id');
                $table->string('index')->nullable();
                $table->string('name');
                $table->string('pj_source')->default('default');
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }
    }

    public function test_ktt_mode_returns_company_manager_as_pj(): void
    {
        $kttUser = User::create([
            'id' => (string) Str::uuid(),
            'name' => 'Budi KTT',
            'email' => 'budi.ktt@example.com',
            'password' => bcrypt('demo-password'),
            'role' => 'user',
            'is_active' => true,
        ]);

        $company = Company::create([
            'id' => (string) Str::uuid(),
            'company_name' => 'PT Tambang Jaya',
            'document_code' => 'PTJ',
            'user_id' => $kttUser->id,
        ]);

        $this->actingAs($this->adminUser);

        $res = $this->getJson("/api/document-system/pjs-by-department?mode=ktt&company_id={$company->id}")
            ->assertOk()
            ->json('result');

        $this->assertCount(1, $res);
        $this->assertSame('Budi KTT', $res[0]['name']);
        $this->assertSame($kttUser->id, $res[0]['user_id']);
    }

    public function test_department_employees_mode_returns_only_employees_of_selected_department(): void
    {
        $deptA = Department::create(['id' => (string) Str::uuid(), 'name' => 'HSE Dept']);
        $deptB = Department::create(['id' => (string) Str::uuid(), 'name' => 'Mining Dept']);

        $userA1 = User::create(['id' => (string) Str::uuid(), 'name' => 'Andi HSE', 'email' => 'andi@example.com', 'password' => bcrypt('demo-password'), 'role' => 'user', 'is_active' => true]);
        $userB1 = User::create(['id' => (string) Str::uuid(), 'name' => 'Siti Mining', 'email' => 'siti@example.com', 'password' => bcrypt('demo-password'), 'role' => 'user', 'is_active' => true]);

        Employee::create(['id' => (string) Str::uuid(), 'user_id' => $userA1->id, 'department_id' => $deptA->id, 'name' => 'Andi HSE']);
        Employee::create(['id' => (string) Str::uuid(), 'user_id' => $userB1->id, 'department_id' => $deptB->id, 'name' => 'Siti Mining']);

        $mod = Module::create(['index' => '6', 'name' => 'Documentation', 'has_document_number' => true, 'is_active' => true]);
        $tmpCat = Category::create(['module_id' => $mod->id, 'index' => '6.10', 'name' => 'Traffic Management Plan', 'pj_source' => 'department_employees', 'is_active' => true]);

        $this->actingAs($this->adminUser);

        $res = $this->getJson("/api/document-system/pjs-by-department?category_id={$tmpCat->id}&department_id={$deptA->id}")
            ->assertOk()
            ->json('result');

        $this->assertCount(1, $res);
        $this->assertSame($userA1->id, $res[0]['user_id']);
        $this->assertStringContainsString('Andi HSE', $res[0]['name']);
    }
}
