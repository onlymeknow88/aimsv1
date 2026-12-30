<?php

namespace Tests\Feature;

use App\Models\AreaManager;
use App\Models\BusinessProcess;
use App\Models\Company;
use App\Models\Department;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use Modules\DocumentSystem\Entities\Category;
use Modules\DocumentSystem\Entities\Document;
use Modules\DocumentSystem\Entities\Mapping;
use Modules\DocumentSystem\Entities\Module;
use Modules\DocumentSystem\Exports\DocumentSystemExport;
use Tests\TestCase;

class DocumentSystemPjSearchTest extends TestCase
{
    private User $adminUser;
    private Company $company;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSchema();

        $this->adminUser = $this->createUser('Admin Tester', 'admin.pjsearch@example.com', 'super_admin');

        $modId = DB::table('aims_modules')->insertGetId([
            'name' => 'Document System',
            'slug' => 'document-system',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $menuId = DB::table('aims_menus')->insertGetId([
            'module_id' => $modId,
            'name' => 'Active Document',
            'slug' => 'doc.maker',
            'order_by' => 1,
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
        DB::table('aims_permissions')->insert([
            'role_id' => $roleId,
            'menu_id' => $menuId,
            'can_view' => true,
            'can_create' => true,
            'can_edit' => true,
            'can_delete' => true,
            'can_approval' => true,
        ]);
        DB::table('aims_user_roles')->insert([
            'user_id' => $this->adminUser->id,
            'role_id' => $roleId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->company = Company::create([
            'id' => (string) Str::uuid(),
            'company_name' => 'PT Test Coal',
            'document_code' => 'PTC',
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
                    if ($tbl === 'aims_menus') {
                        $table->unsignedBigInteger('module_id');
                        $table->unsignedBigInteger('parent_id')->nullable();
                        $table->integer('order_by')->default(0);
                    }
                    if ($tbl === 'aims_roles') {
                        $table->unsignedBigInteger('module_id')->nullable();
                        $table->boolean('is_system')->default(false);
                    }
                    if (in_array($tbl, ['aims_modules', 'aims_menus', 'aims_roles'])) {
                        $table->string('name');
                        $table->string('slug')->unique();
                    }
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
        if (!Schema::hasTable('business_processes')) {
            Schema::create('business_processes', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('head_id')->nullable();
                $table->string('code')->nullable();
                $table->string('document_code')->nullable();
                $table->string('name');
                $table->timestamps();
                $table->softDeletes();
            });
        }
        if (!Schema::hasTable('departments')) {
            Schema::create('departments', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('company_id')->nullable();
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
        if (!Schema::hasTable('document_system_mappings')) {
            Schema::create('document_system_mappings', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('category_id');
                $table->string('index')->nullable();
                $table->string('name');
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }
        if (!Schema::hasTable('document_system_documents')) {
            Schema::create('document_system_documents', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('company_id')->nullable();
                $table->uuid('business_process_id')->nullable();
                $table->uuid('department_id')->nullable();
                $table->uuid('department_code_id')->nullable();
                $table->uuid('mapping_id')->nullable();
                $table->uuid('module_id')->nullable();
                $table->uuid('category_id')->nullable();
                $table->uuid('area_manager_id')->nullable();
                $table->uuid('user_id')->nullable();
                $table->uuid('created_by')->nullable();
                $table->uuid('related_document_id')->nullable();
                $table->uuid('parent_document')->nullable();
                $table->string('upload_type')->nullable();
                $table->string('document_level')->nullable();
                $table->string('status')->default('2');
                $table->string('revision')->default('0');
                $table->string('title');
                $table->text('description')->nullable();
                $table->string('sop_number')->nullable();
                $table->string('sop_add_win')->nullable();
                $table->string('sop_add_form')->nullable();
                $table->string('document_number')->nullable();
                $table->string('prefix_code')->nullable();
                $table->string('file_path')->nullable();
                $table->string('uncontrolled_file_path')->nullable();
                $table->text('uncontrolled_blob_url')->nullable();
                $table->text('uncontrolled_blob_respon')->nullable();
                $table->uuid('approved_by_crs')->nullable();
                $table->timestamp('approved_at_crs')->nullable();
                $table->uuid('approved_by_dc_ims')->nullable();
                $table->timestamp('approved_at_dc_ims')->nullable();
                $table->date('doc_created')->nullable();
                $table->boolean('is_obsolate')->default(false);
                $table->timestamps();
            });
        }
        if (!Schema::hasTable('document_system_attachments')) {
            Schema::create('document_system_attachments', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('document_id');
                $table->string('file_name')->nullable();
                $table->string('file_type')->nullable();
                $table->string('path')->nullable();
                $table->text('blob_url')->nullable();
                $table->text('blob_respon')->nullable();
                $table->timestamps();
            });
        }
    }

    private function createUser(string $name, string $email, string $role = 'user'): User
    {
        return User::create([
            'id' => (string) Str::uuid(),
            'name' => $name,
            'email' => $email,
            'password' => bcrypt('demo-password'),
            'role' => $role,
            'is_active' => true,
        ]);
    }

    private function createEmployeeFor(User $user): Employee
    {
        return Employee::create([
            'id' => (string) Str::uuid(),
            'user_id' => $user->id,
            'company_id' => $this->company->id,
            'name' => $user->name,
        ]);
    }

    public function test_active_filter_head_id_matches_only_effective_pj_priority(): void
    {
        $areaUser = $this->createUser('Andi Manager', 'andi.mgr@example.com');
        $bpUser = $this->createUser('Budi BP Head', 'budi.bp@example.com');
        $deptUser = $this->createUser('Cici Dept Head', 'cici.dept@example.com');
        $ownerUser = $this->createUser('Dodi Owner', 'dodi.owner@example.com');

        $this->createEmployeeFor($bpUser);
        $this->createEmployeeFor($deptUser);

        $areaManager = AreaManager::create(['user_id' => $areaUser->id]);
        $bp = BusinessProcess::create(['name' => 'BP Ops', 'document_code' => 'OPS', 'head_id' => $bpUser->id]);
        $dept = Department::create(['company_id' => $this->company->id, 'name' => 'Dept Ops', 'head_id' => $deptUser->id]);

        // Doc 1: effective PJ = Andi Manager (area_manager overrides bp, dept, owner)
        Document::create([
            'company_id' => $this->company->id,
            'business_process_id' => $bp->id,
            'department_id' => $dept->id,
            'area_manager_id' => $areaManager->id,
            'user_id' => $ownerUser->id,
            'created_by' => $ownerUser->id,
            'document_level' => 'SOP',
            'document_number' => 'PTC-OPS-01',
            'title' => 'Doc With Area Manager',
            'status' => '5',
            'doc_created' => '2026-01-10',
        ]);

        // Doc 2: effective PJ = Budi BP Head (no area_manager)
        Document::create([
            'company_id' => $this->company->id,
            'business_process_id' => $bp->id,
            'department_id' => $dept->id,
            'area_manager_id' => null,
            'user_id' => $ownerUser->id,
            'created_by' => $ownerUser->id,
            'document_level' => 'SOP',
            'document_number' => 'PTC-OPS-02',
            'title' => 'Doc With BP Head',
            'status' => '5',
            'doc_created' => '2026-01-11',
        ]);

        // Doc 3: effective PJ = Cici Dept Head (no area_manager, no bp)
        Document::create([
            'company_id' => $this->company->id,
            'business_process_id' => null,
            'department_id' => $dept->id,
            'area_manager_id' => null,
            'user_id' => $ownerUser->id,
            'created_by' => $ownerUser->id,
            'document_level' => 'SOP',
            'document_number' => 'PTC-OPS-03',
            'title' => 'Doc With Dept Head',
            'status' => '5',
            'doc_created' => '2026-01-12',
        ]);

        // Doc 4: effective PJ = Dodi Owner (no area_manager, no bp, no dept)
        Document::create([
            'company_id' => $this->company->id,
            'business_process_id' => null,
            'department_id' => null,
            'area_manager_id' => null,
            'user_id' => $ownerUser->id,
            'created_by' => $ownerUser->id,
            'document_level' => 'SOP',
            'document_number' => 'PTC-OPS-04',
            'title' => 'Doc With Owner Only',
            'status' => '5',
            'doc_created' => '2026-01-13',
        ]);

        $this->actingAs($this->adminUser);

        $searchAndi = $this->getJson('/api/document-system/documents?status=5,7&filter_head_id=Andi')
            ->assertOk()
            ->json('result');
        $this->assertSame(['Doc With Area Manager'], collect($searchAndi)->pluck('title')->all());

        $searchBudi = $this->getJson('/api/document-system/documents?status=5,7&filter_head_id=Budi')
            ->assertOk()
            ->json('result');
        $this->assertSame(['Doc With BP Head'], collect($searchBudi)->pluck('title')->all());

        $searchCici = $this->getJson('/api/document-system/documents?status=5,7&filter_head_id=Cici')
            ->assertOk()
            ->json('result');
        $this->assertSame(['Doc With Dept Head'], collect($searchCici)->pluck('title')->all());
        $this->assertSame('Cici Dept Head', $searchCici[0]['department']['head']['name'] ?? null);

        $searchDodi = $this->getJson('/api/document-system/documents?status=5,7&filter_head_id=Dodi')
            ->assertOk()
            ->json('result');
        $this->assertSame(['Doc With Owner Only'], collect($searchDodi)->pluck('title')->all());
    }

    public function test_filter_pic_works_on_draft_ongoing_and_obsolete(): void
    {
        $alphaUser = $this->createUser('Alpha PJ', 'alpha@example.com');
        $betaUser = $this->createUser('Beta PJ', 'beta@example.com');
        $alphaMgr = AreaManager::create(['user_id' => $alphaUser->id]);
        $betaMgr = AreaManager::create(['user_id' => $betaUser->id]);

        // Draft
        Document::create(['company_id' => $this->company->id, 'area_manager_id' => $alphaMgr->id, 'title' => 'Draft Alpha', 'status' => '2', 'is_obsolate' => false]);
        Document::create(['company_id' => $this->company->id, 'area_manager_id' => $betaMgr->id, 'title' => 'Draft Beta', 'status' => '2', 'is_obsolate' => false]);

        // OnGoing
        Document::create(['company_id' => $this->company->id, 'area_manager_id' => $alphaMgr->id, 'title' => 'Ongoing Alpha', 'status' => '1', 'is_obsolate' => false]);
        Document::create(['company_id' => $this->company->id, 'area_manager_id' => $betaMgr->id, 'title' => 'Ongoing Beta', 'status' => '3', 'is_obsolate' => false]);

        // Obsolete
        Document::create(['company_id' => $this->company->id, 'area_manager_id' => $alphaMgr->id, 'title' => 'Obsolete Alpha', 'status' => '8', 'is_obsolate' => true]);
        Document::create(['company_id' => $this->company->id, 'area_manager_id' => $betaMgr->id, 'title' => 'Obsolete Beta', 'status' => '8', 'is_obsolate' => true]);

        $this->actingAs($this->adminUser);

        $draft = $this->getJson('/api/document-system/documents?status=2&filter_pic=Alpha')
            ->assertOk()->json('result');
        $this->assertSame(['Draft Alpha'], collect($draft)->pluck('title')->all());

        $ongoing = $this->getJson('/api/document-system/documents?status=1,3,4,6&filter_pic=Alpha')
            ->assertOk()->json('result');
        $this->assertSame(['Ongoing Alpha'], collect($ongoing)->pluck('title')->all());

        $obsolete = $this->getJson('/api/document-system/documents?status=8&filter_pic=Alpha')
            ->assertOk()->json('result');
        $this->assertSame(['Obsolete Alpha'], collect($obsolete)->pluck('title')->all());
    }

    public function test_export_filters_and_outputs_effective_pj(): void
    {
        Excel::fake();

        $areaUser = $this->createUser('Andi Export PJ', 'andi.exp@example.com');
        $bpUser = $this->createUser('Budi Export BP', 'budi.exp@example.com');
        $ownerUser = $this->createUser('Dodi Export Owner', 'dodi.exp@example.com');

        $this->createEmployeeFor($bpUser);
        $areaMgr = AreaManager::create(['user_id' => $areaUser->id]);
        $bp = BusinessProcess::create(['name' => 'BP Export', 'document_code' => 'EXP', 'head_id' => $bpUser->id]);

        Document::create([
            'company_id' => $this->company->id,
            'business_process_id' => $bp->id,
            'area_manager_id' => $areaMgr->id,
            'user_id' => $ownerUser->id,
            'document_level' => 'SOP',
            'document_number' => 'PTC-EXP-01',
            'title' => 'Export Area Manager Doc',
            'status' => '5',
            'doc_created' => '2026-01-10',
        ]);

        Document::create([
            'company_id' => $this->company->id,
            'business_process_id' => $bp->id,
            'area_manager_id' => null,
            'user_id' => $ownerUser->id,
            'document_level' => 'SOP',
            'document_number' => 'PTC-EXP-02',
            'title' => 'Export BP Head Doc',
            'status' => '5',
            'doc_created' => '2026-01-11',
        ]);

        $this->actingAs($this->adminUser);

        $this->get('/api/document-system/documents/export?filter_head_id=Andi')
            ->assertOk();

        Excel::assertDownloaded('Dokumen Induk - ' . date('Y-m-d') . '.xlsx', function (DocumentSystemExport $export) {
            $rows = collect($export->data);
            return $rows->count() === 1
                && $rows->first()['title'] === 'Export Area Manager Doc'
                && $rows->first()['pic'] === 'Andi Export PJ';
        });

        Excel::fake();

        $this->get('/api/document-system/documents/export?filter_pic=Budi')
            ->assertOk();

        Excel::assertDownloaded('Dokumen Induk - ' . date('Y-m-d') . '.xlsx', function (DocumentSystemExport $export) {
            $rows = collect($export->data);
            return $rows->count() === 1
                && $rows->first()['title'] === 'Export BP Head Doc'
                && $rows->first()['pic'] === 'Budi Export BP';
        });
    }

    public function test_export_applies_business_process_uuid_taxonomy_and_status_filters(): void
    {
        $bpA = BusinessProcess::create(['name' => 'BP Alpha', 'document_code' => 'ALP']);
        $bpB = BusinessProcess::create(['name' => 'BP Beta', 'document_code' => 'BET']);
        $deptA = Department::create(['company_id' => $this->company->id, 'name' => 'Dept Alpha']);
        $deptB = Department::create(['company_id' => $this->company->id, 'name' => 'Dept Beta']);

        $modA = Module::create(['index' => '6', 'name' => 'Documentation', 'has_document_number' => true, 'is_active' => true]);
        $modB = Module::create(['index' => '1', 'name' => 'Policy', 'has_document_number' => false, 'is_active' => true]);
        $catA = Category::create(['module_id' => $modA->id, 'index' => '6.2', 'name' => 'SOP', 'pj_source' => 'default', 'is_active' => true]);
        $catB = Category::create(['module_id' => $modB->id, 'index' => '1.1', 'name' => 'Kebijakan', 'pj_source' => 'default', 'is_active' => true]);
        $mapA = Mapping::create(['category_id' => $catA->id, 'index' => '6.2.1', 'name' => 'Map Alpha', 'is_active' => true]);
        $mapB = Mapping::create(['category_id' => $catB->id, 'index' => '1.1.1', 'name' => 'Map Beta', 'is_active' => true]);

        Document::create([
            'company_id' => $this->company->id,
            'business_process_id' => $bpA->id,
            'department_id' => $deptA->id,
            'mapping_id' => $mapA->id,
            'module_id' => $modA->id,
            'category_id' => $catA->id,
            'document_level' => 'SOP',
            'document_number' => 'PTC-ALP-01',
            'title' => 'Target Active Doc',
            'status' => '5',
            'doc_created' => '2026-01-10',
        ]);

        // Different BP
        Document::create([
            'company_id' => $this->company->id,
            'business_process_id' => $bpB->id,
            'department_id' => $deptA->id,
            'mapping_id' => $mapA->id,
            'module_id' => $modA->id,
            'category_id' => $catA->id,
            'document_level' => 'SOP',
            'document_number' => 'PTC-BET-01',
            'title' => 'Other BP Doc',
            'status' => '5',
            'doc_created' => '2026-01-11',
        ]);

        // Different Dept & Mapping
        Document::create([
            'company_id' => $this->company->id,
            'business_process_id' => $bpA->id,
            'department_id' => $deptB->id,
            'mapping_id' => $mapB->id,
            'module_id' => $modB->id,
            'category_id' => $catB->id,
            'document_level' => 'SOP',
            'document_number' => 'PTC-ALP-02',
            'title' => 'Other Taxonomy Doc',
            'status' => '5',
            'doc_created' => '2026-01-12',
        ]);

        // Same taxonomy but expired (status 7)
        Document::create([
            'company_id' => $this->company->id,
            'business_process_id' => $bpA->id,
            'department_id' => $deptA->id,
            'mapping_id' => $mapA->id,
            'module_id' => $modA->id,
            'category_id' => $catA->id,
            'document_level' => 'SOP',
            'document_number' => 'PTC-ALP-03',
            'title' => 'Expired Doc',
            'status' => '7',
            'doc_created' => '2022-01-10',
        ]);

        $this->actingAs($this->adminUser);
        $fileName = 'Dokumen Induk - ' . date('Y-m-d') . '.xlsx';

        $cases = [
            "filter_business_process={$bpA->id}" => ['Target Active Doc', 'Other Taxonomy Doc', 'Expired Doc'],
            "filter_department={$deptA->id}" => ['Target Active Doc', 'Other BP Doc', 'Expired Doc'],
            "filter_module={$modA->id}" => ['Target Active Doc', 'Other BP Doc', 'Expired Doc'],
            "filter_category={$catA->id}" => ['Target Active Doc', 'Other BP Doc', 'Expired Doc'],
            "filter_mapping={$mapA->id}" => ['Target Active Doc', 'Other BP Doc', 'Expired Doc'],
            "filter_business_process={$bpA->id}&filter_department={$deptA->id}&filter_module={$modA->id}&filter_category={$catA->id}&filter_mapping={$mapA->id}&filter_status=5" => ['Target Active Doc'],
        ];

        foreach ($cases as $qs => $expectedTitles) {
            Excel::fake();
            $this->get("/api/document-system/documents/export?{$qs}")->assertOk();
            Excel::assertDownloaded($fileName, function (DocumentSystemExport $export) use ($expectedTitles) {
                $actual = collect($export->data)->pluck('title')->values()->all();
                sort($actual);
                $expected = $expectedTitles;
                sort($expected);
                return $actual === $expected;
            });
        }
    }

    public function test_index_omits_heavy_blob_response_metadata(): void
    {
        $doc = Document::create([
            'company_id' => $this->company->id,
            'document_level' => 'SOP',
            'document_number' => 'PTC-BLOB-01',
            'title' => 'Heavy Blob Doc',
            'status' => '5',
            'uncontrolled_file_path' => 'docs/final.pdf',
            'uncontrolled_blob_url' => 'https://blob.example/final.pdf',
            'uncontrolled_blob_respon' => str_repeat('x', 5000),
        ]);

        DB::table('document_system_attachments')->insert([
            'id' => (string) Str::uuid(),
            'document_id' => $doc->id,
            'file_name' => 'FINAL_test.pdf',
            'file_type' => 'pdf',
            'path' => 'docs/FINAL_test.pdf',
            'blob_url' => 'https://blob.example/FINAL_test.pdf',
            'blob_respon' => str_repeat('y', 5000),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($this->adminUser);

        $rows = $this->getJson('/api/document-system/documents?status=5,7')
            ->assertOk()
            ->json('result');

        $this->assertCount(1, $rows);
        $this->assertArrayNotHasKey('uncontrolled_blob_respon', $rows[0]);
        $this->assertSame('https://blob.example/final.pdf', $rows[0]['uncontrolled_blob_url']);
        $this->assertCount(1, $rows[0]['attachments']);
        $this->assertArrayNotHasKey('blob_respon', $rows[0]['attachments'][0]);
        $this->assertSame('FINAL_test.pdf', $rows[0]['attachments'][0]['file_name']);
    }
}
