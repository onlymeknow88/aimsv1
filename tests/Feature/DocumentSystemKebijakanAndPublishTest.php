<?php

namespace Tests\Feature;

use App\Models\AreaManager;
use App\Models\Company;
use App\Models\Department;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Modules\DocumentSystem\Entities\Category;
use Modules\DocumentSystem\Entities\Document;
use Modules\DocumentSystem\Entities\Mapping;
use Modules\DocumentSystem\Entities\Module;
use Tests\TestCase;

class DocumentSystemKebijakanAndPublishTest extends TestCase
{
    private User $adminUser;
    private User $regularUser;
    private int $aimsModuleId;
    private int $makerMenuId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSchema();

        $this->aimsModuleId = DB::table('aims_modules')->insertGetId([
            'name' => 'Document System',
            'slug' => 'document-system',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->makerMenuId = DB::table('aims_menus')->insertGetId([
            'module_id' => $this->aimsModuleId,
            'name' => 'Active Document',
            'slug' => 'doc.maker',
            'order_by' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Approval DC IMS user
        $this->adminUser = User::create([
            'id' => (string) Str::uuid(),
            'name' => 'DC IMS Admin',
            'email' => 'dc.ims@example.com',
            'password' => bcrypt('demo-password'),
            'role' => 'user',
            'is_active' => true,
        ]);

        $dcRoleId = DB::table('aims_roles')->insertGetId([
            'module_id' => $this->aimsModuleId,
            'name' => 'Approval DC IMS',
            'slug' => 'approval_dc_ims',
            'is_system' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('aims_permissions')->insert([
            'role_id' => $dcRoleId,
            'menu_id' => $this->makerMenuId,
            'can_view' => true,
            'can_create' => true,
            'can_edit' => true,
            'can_delete' => true,
            'can_approval' => false,
        ]);
        DB::table('aims_user_roles')->insert([
            'user_id' => $this->adminUser->id,
            'role_id' => $dcRoleId,
        ]);

        // Regular maker (viewer_document with create access, no document_control / system_admin)
        $this->regularUser = User::create([
            'id' => (string) Str::uuid(),
            'name' => 'Regular Maker',
            'email' => 'maker@example.com',
            'password' => bcrypt('demo-password'),
            'role' => 'user',
            'is_active' => true,
        ]);

        $makerRoleId = DB::table('aims_roles')->insertGetId([
            'module_id' => $this->aimsModuleId,
            'name' => 'Maker',
            'slug' => 'viewer_document',
            'is_system' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('aims_permissions')->insert([
            'role_id' => $makerRoleId,
            'menu_id' => $this->makerMenuId,
            'can_view' => true,
            'can_create' => true,
            'can_edit' => true,
            'can_delete' => false,
            'can_approval' => false,
        ]);
        DB::table('aims_user_roles')->insert([
            'user_id' => $this->regularUser->id,
            'role_id' => $makerRoleId,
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
        if (!Schema::hasTable('user_activity_logs')) {
            Schema::create('user_activity_logs', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('user_id')->nullable();
                $table->string('module')->nullable();
                $table->string('action')->nullable();
                $table->string('resource')->nullable();
                $table->string('resource_id')->nullable();
                $table->text('description')->nullable();
                $table->json('old_data')->nullable();
                $table->json('new_data')->nullable();
                $table->string('ip_address')->nullable();
                $table->text('user_agent')->nullable();
                $table->timestamps();
            });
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
                $table->string('name');
                $table->string('document_code')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }
        if (!Schema::hasTable('employees')) {
            Schema::create('employees', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('user_id')->nullable();
                $table->uuid('department_id')->nullable();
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
                $table->string('uncontrolled_blob_url')->nullable();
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
        if (!Schema::hasTable('document_system_activities')) {
            Schema::create('document_system_activities', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('document_id');
                $table->uuid('user_id')->nullable();
                $table->text('activity');
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }
        if (!Schema::hasTable('document_system_attachments')) {
            Schema::create('document_system_attachments', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('document_id');
                $table->string('file_path')->nullable();
                $table->string('file_name')->nullable();
                $table->string('file_type')->nullable();
                $table->unsignedBigInteger('file_size')->nullable();
                $table->string('path')->nullable();
                $table->string('blob_url')->nullable();
                $table->text('blob_respon')->nullable();
                $table->integer('status')->default(1);
                $table->timestamps();
            });
        }
        if (!Schema::hasTable('document_system_activities_attachments')) {
            Schema::create('document_system_activities_attachments', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('activity_id');
                $table->string('name')->nullable();
                $table->string('file_type')->nullable();
                $table->unsignedBigInteger('file_size')->nullable();
                $table->string('path')->nullable();
                $table->string('blob_url')->nullable();
                $table->text('blob_response')->nullable();
                $table->timestamps();
            });
        }
        if (!Schema::hasTable('document_system_invited_people')) {
            Schema::create('document_system_invited_people', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('document_id');
                $table->uuid('user_id')->nullable();
                $table->string('email')->nullable();
                $table->integer('status')->default(0);
                $table->timestamps();
            });
        }
    }

    public function test_kebijakan_can_be_stored_without_business_process_document_level_or_auto_number(): void
    {
        $kttUser = User::create(['id' => (string) Str::uuid(), 'name' => 'KTT', 'email' => 'ktt@example.com', 'password' => bcrypt('demo-password'), 'role' => 'user', 'is_active' => true]);
        $kttMgr = AreaManager::create(['id' => (string) Str::uuid(), 'user_id' => $kttUser->id]);
        $company = Company::create(['id' => (string) Str::uuid(), 'company_name' => 'PT Test', 'document_code' => 'MAC', 'user_id' => $kttUser->id]);
        $dept = Department::create(['id' => (string) Str::uuid(), 'name' => 'HSE']);
        $mod = Module::create(['index' => '1', 'name' => 'Kebijakan', 'has_document_number' => false, 'is_active' => true]);
        $cat = Category::create(['module_id' => $mod->id, 'index' => '1.1', 'name' => 'Kebijakan SMT', 'is_active' => true]);
        $map = Mapping::create(['category_id' => $cat->id, 'index' => '1.1.1', 'name' => 'Kebijakan K3', 'is_active' => true]);

        $this->actingAs($this->adminUser);

        $res = $this->postJson('/api/document-system/documents', [
            'title' => 'Kebijakan K3L 2026',
            'company_id' => $company->id,
            'department_id' => $dept->id,
            'area_manager_id' => $kttMgr->id,
            'module_id' => $mod->id,
            'category_id' => $cat->id,
            'mapping_id' => $map->id,
            'upload_type' => 'document',
            'status' => '2', // Draft
            'doc_created' => '2026-12-14',
        ]);

        $res->assertOk();
        $doc = Document::find($res->json('result.id'));
        $this->assertNotNull($doc);
        $this->assertNull($doc->document_level);
        $this->assertNull($doc->business_process_id);
        $this->assertNull($doc->document_number);
    }

    public function test_direct_publish_blocked_for_regular_user(): void
    {
        Storage::fake('local');
        $company = Company::create(['id' => (string) Str::uuid(), 'company_name' => 'PT Test', 'document_code' => 'MAC']);
        $dept = Department::create(['id' => (string) Str::uuid(), 'name' => 'HSE']);
        $mod = Module::create(['index' => '1', 'name' => 'Kebijakan', 'has_document_number' => false, 'is_active' => true]);

        $this->actingAs($this->regularUser);

        $res = $this->post('/api/document-system/documents', [
            'title' => 'Attempt Publish',
            'company_id' => $company->id,
            'department_id' => $dept->id,
            'module_id' => $mod->id,
            'upload_type' => 'document',
            'status' => '5', // Direct Publish
            'files' => [UploadedFile::fake()->create('policy.pdf', 100, 'application/pdf')],
        ], ['Accept' => 'application/json']);

        $res->assertStatus(403);
    }

    public function test_direct_publish_blocked_for_document_control_role(): void
    {
        Storage::fake('local');
        $dcUser = User::create([
            'id' => (string) Str::uuid(),
            'name' => 'Dept DC',
            'email' => 'dept.dc@example.com',
            'password' => bcrypt('demo-password'),
            'role' => 'user',
            'is_active' => true,
        ]);
        $dcRoleId = DB::table('aims_roles')->insertGetId([
            'module_id' => $this->aimsModuleId,
            'name' => 'Document Control',
            'slug' => 'document_control',
            'is_system' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('aims_permissions')->insert([
            'role_id' => $dcRoleId,
            'menu_id' => $this->makerMenuId,
            'can_view' => true,
            'can_create' => true,
            'can_edit' => true,
            'can_delete' => false,
            'can_approval' => false,
        ]);
        DB::table('aims_user_roles')->insert([
            'user_id' => $dcUser->id,
            'role_id' => $dcRoleId,
        ]);

        $company = Company::create(['id' => (string) Str::uuid(), 'company_name' => 'PT Test', 'document_code' => 'MAC']);
        $dept = Department::create(['id' => (string) Str::uuid(), 'name' => 'HSE']);
        $mod = Module::create(['index' => '1', 'name' => 'Kebijakan', 'has_document_number' => false, 'is_active' => true]);

        $this->actingAs($dcUser);

        $res = $this->post('/api/document-system/documents', [
            'title' => 'Attempt Publish by DC',
            'company_id' => $company->id,
            'department_id' => $dept->id,
            'module_id' => $mod->id,
            'upload_type' => 'document',
            'status' => '5',
            'files' => [UploadedFile::fake()->create('policy.pdf', 100, 'application/pdf')],
        ], ['Accept' => 'application/json']);

        $res->assertStatus(403);
    }

    public function test_direct_publish_requires_attachment_and_publishes_for_document_control(): void
    {
        Storage::fake('local');
        $this->mock(\Modules\DocumentSystem\Services\DocumentSystemService::class, function ($mock) {
            $mock->shouldReceive('buildUploadPath')->andReturn('test/path');
            $mock->shouldReceive('uploadAttachment')->andReturn([
                'fileBlobPathName' => 'test/path/kebijakan.pdf',
                'fileBlobUrl' => 'https://example.test/kebijakan.pdf',
                'blobResponse' => ['ok' => true],
            ]);
            $mock->shouldReceive('renameToBlobFinal')->once();
        });
        $company = Company::create(['id' => (string) Str::uuid(), 'company_name' => 'PT Test', 'document_code' => 'MAC']);
        $dept = Department::create(['id' => (string) Str::uuid(), 'name' => 'HSE']);
        $mod = Module::create(['index' => '1', 'name' => 'Kebijakan', 'has_document_number' => false, 'is_active' => true]);

        $this->actingAs($this->adminUser);

        // Missing attachment -> 422
        $this->postJson('/api/document-system/documents', [
            'title' => 'Publish Without File',
            'company_id' => $company->id,
            'department_id' => $dept->id,
            'module_id' => $mod->id,
            'upload_type' => 'document',
            'status' => '5',
        ])->assertStatus(422);

        // With attachment -> 200 and status = '5'
        $res = $this->post('/api/document-system/documents', [
            'title' => 'Kebijakan Published Langsung',
            'company_id' => $company->id,
            'department_id' => $dept->id,
            'module_id' => $mod->id,
            'upload_type' => 'document',
            'status' => '5',
            'files' => [UploadedFile::fake()->create('kebijakan.pdf', 100, 'application/pdf')],
        ], ['Accept' => 'application/json']);

        $res->assertOk();
        $doc = Document::find($res->json('result.id'));
        $this->assertSame('5', (string) $doc->status);
        $this->assertSame($this->adminUser->id, $doc->approved_by_dc_ims);
        $this->assertNotNull($doc->approved_at_dc_ims);
    }

    public function test_store_resolves_user_id_into_area_manager_id_for_department_employee_pj(): void
    {
        $empUser = User::create(['id' => (string) Str::uuid(), 'name' => 'Employee PJ', 'email' => 'emp.pj@example.com', 'password' => bcrypt('demo-password'), 'role' => 'user', 'is_active' => true]);
        $company = Company::create(['id' => (string) Str::uuid(), 'company_name' => 'PT Test', 'document_code' => 'MAC']);
        $dept = Department::create(['id' => (string) Str::uuid(), 'name' => 'HSE']);
        $mod = Module::create(['index' => '1', 'name' => 'Kebijakan', 'has_document_number' => false, 'is_active' => true]);

        $this->actingAs($this->adminUser);

        $res = $this->postJson('/api/document-system/documents', [
            'title' => 'TMP Doc',
            'company_id' => $company->id,
            'department_id' => $dept->id,
            'area_manager_id' => $empUser->id, // user_id passed directly
            'module_id' => $mod->id,
            'upload_type' => 'document',
            'status' => '2',
        ]);

        $res->assertOk();
        $doc = Document::find($res->json('result.id'));
        $mgr = AreaManager::where('user_id', $empUser->id)->first();
        $this->assertNotNull($mgr);
        $this->assertSame($mgr->id, $doc->area_manager_id);
    }

    public function test_non_dc_ims_user_cannot_store_or_update_non_documentation_module(): void
    {
        $company = Company::create(['id' => (string) Str::uuid(), 'company_name' => 'PT Test', 'document_code' => 'MAC']);
        $dept = Department::create(['id' => (string) Str::uuid(), 'name' => 'HSE']);
        $mod8 = Module::create(['index' => '8', 'name' => 'Dokumen Perusahaan', 'has_document_number' => false, 'is_active' => true]);

        $this->actingAs($this->regularUser);

        $this->postJson('/api/document-system/documents', [
            'title' => 'Attempt Non-6 By Regular',
            'company_id' => $company->id,
            'department_id' => $dept->id,
            'module_id' => $mod8->id,
            'upload_type' => 'document',
            'status' => '2',
        ])->assertStatus(403);

        $doc = Document::create([
            'title' => 'Existing Draft',
            'company_id' => $company->id,
            'department_id' => $dept->id,
            'module_id' => $mod8->id,
            'user_id' => $this->regularUser->id,
            'created_by' => $this->regularUser->id,
            'status' => '2',
        ]);

        $this->postJson("/api/document-system/documents/{$doc->id}", [
            'title' => 'Attempt Update Non-6',
            'company_id' => $company->id,
            'department_id' => $dept->id,
            'module_id' => $mod8->id,
            'status' => '2',
        ])->assertStatus(403);
    }

    public function test_dc_ims_cannot_submit_for_review_on_non_documentation_module(): void
    {
        Storage::fake('local');
        $company = Company::create(['id' => (string) Str::uuid(), 'company_name' => 'PT Test', 'document_code' => 'MAC']);
        $dept = Department::create(['id' => (string) Str::uuid(), 'name' => 'HSE']);
        $mod8 = Module::create(['index' => '8', 'name' => 'Dokumen Perusahaan', 'has_document_number' => false, 'is_active' => true]);

        $this->actingAs($this->adminUser);

        $this->post('/api/document-system/documents', [
            'title' => 'Review Attempt on Non-6',
            'company_id' => $company->id,
            'department_id' => $dept->id,
            'module_id' => $mod8->id,
            'upload_type' => 'document',
            'save_type' => 'review',
            'status' => '1',
            'files' => [UploadedFile::fake()->create('memo.pdf', 100, 'application/pdf')],
        ], ['Accept' => 'application/json'])->assertStatus(422);
    }

    public function test_dc_ims_can_direct_publish_non_documentation_module_with_optional_doc_number(): void
    {
        Storage::fake('local');
        $this->mock(\Modules\DocumentSystem\Services\DocumentSystemService::class, function ($mock) {
            $mock->shouldReceive('buildUploadPath')->andReturn('test/path');
            $mock->shouldReceive('uploadAttachment')->andReturn([
                'fileBlobPathName' => 'test/path/mou.pdf',
                'fileBlobUrl' => 'https://example.test/mou.pdf',
                'blobResponse' => ['ok' => true],
            ]);
            $mock->shouldReceive('renameToBlobFinal')->once();
        });

        $dcImsUser = User::create([
            'id' => (string) Str::uuid(),
            'name' => 'DC IMS 2',
            'email' => 'dc.ims.test2@example.com',
            'password' => bcrypt('demo-password'),
            'role' => 'user',
            'is_active' => true,
        ]);
        $dcImsRoleId = DB::table('aims_roles')->where('slug', 'approval_dc_ims')->value('id')
            ?: DB::table('aims_roles')->insertGetId([
                'module_id' => $this->aimsModuleId,
                'name' => 'Approval DC IMS',
                'slug' => 'approval_dc_ims',
                'is_system' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        DB::table('aims_user_roles')->insert([
            'user_id' => $dcImsUser->id,
            'role_id' => $dcImsRoleId,
        ]);

        $company = Company::create(['id' => (string) Str::uuid(), 'company_name' => 'DemoMining Minerals Indonesia (AMI)', 'document_code' => 'AMI']);
        $dept = Department::create(['id' => (string) Str::uuid(), 'name' => 'HSE']);
        $mod8 = Module::create(['index' => '8', 'name' => 'Dokumen Perusahaan', 'has_document_number' => false, 'is_active' => true]);

        $this->actingAs($dcImsUser);

        $res = $this->post('/api/document-system/documents', [
            'title' => 'MoU Eksternal 2026',
            'company_id' => $company->id,
            'department_id' => $dept->id,
            'module_id' => $mod8->id,
            'document_number' => 'AMI-MOU-001',
            'upload_type' => 'document',
            'save_type' => 'publish',
            'status' => '5',
            'files' => [UploadedFile::fake()->create('mou.pdf', 100, 'application/pdf')],
        ], ['Accept' => 'application/json']);

        $res->assertOk();
        $doc = Document::find($res->json('result.id'));
        $this->assertSame('5', (string) $doc->status);
        $this->assertSame('AMI-MOU-001', $doc->document_number);
        $this->assertNull($doc->business_process_id);
        $this->assertNull($doc->document_level);
    }
}
