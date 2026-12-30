<?php

namespace Tests\Feature;

use App\Models\BusinessProcess;
use App\Models\Company;
use App\Models\Department;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\DocumentSystem\Entities\Category;
use Modules\DocumentSystem\Entities\Document;
use Modules\DocumentSystem\Entities\Mapping;
use Modules\DocumentSystem\Entities\Module;
use Tests\TestCase;

class DocumentSystemFilterSearchTest extends TestCase
{
    private User $adminUser;
    private Company $company;
    private BusinessProcess $bp;
    private Department $dept;
    private Module $modDoc;
    private Module $modPolicy;
    private Category $catManual;
    private Category $catProcedure;
    private Mapping $mapGfo;
    private Mapping $mapOther;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSchema();

        $this->adminUser = User::create([
            'id' => (string) Str::uuid(),
            'name' => 'Admin Filter Tester',
            'email' => 'admin.filter@example.com',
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
            'company_name' => 'PT Lahai Coal',
            'document_code' => 'LAC',
        ]);
        $this->bp = BusinessProcess::create([
            'id' => (string) Str::uuid(),
            'name' => 'Geology Field Operation',
            'code' => 'GFO',
            'document_code' => 'GFO-BP',
        ]);
        $this->dept = Department::create([
            'id' => (string) Str::uuid(),
            'name' => 'Safety Operation',
        ]);

        $this->modDoc = Module::create([
            'id' => (string) Str::uuid(),
            'index' => '6',
            'name' => 'Documentation',
            'has_document_number' => true,
            'is_active' => true,
        ]);
        $this->modPolicy = Module::create([
            'id' => (string) Str::uuid(),
            'index' => '1',
            'name' => 'Kebijakan',
            'has_document_number' => false,
            'is_active' => true,
        ]);

        $this->catManual = Category::create([
            'id' => (string) Str::uuid(),
            'module_id' => $this->modDoc->id,
            'index' => '6.2',
            'name' => 'Standard Operating Procedure',
            'is_active' => true,
        ]);
        $this->catProcedure = Category::create([
            'id' => (string) Str::uuid(),
            'module_id' => $this->modPolicy->id,
            'index' => '1.1',
            'name' => 'Kebijakan K3',
            'is_active' => true,
        ]);

        $this->mapGfo = Mapping::create([
            'id' => (string) Str::uuid(),
            'category_id' => $this->catManual->id,
            'index' => '6.2.4',
            'name' => 'GFO',
            'is_active' => true,
        ]);
        $this->mapOther = Mapping::create([
            'id' => (string) Str::uuid(),
            'category_id' => $this->catManual->id,
            'index' => '6.2.9',
            'name' => 'TNT',
            'is_active' => true,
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
                $table->uuid('head_id')->nullable();
                $table->string('name');
                $table->timestamps();
                $table->softDeletes();
            });
        }
        if (!Schema::hasTable('area_managers')) {
            Schema::create('area_managers', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('company_id')->nullable();
                $table->uuid('department_id')->nullable();
                $table->uuid('user_id')->nullable();
                $table->timestamps();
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
                $table->uuid('module_id')->nullable();
                $table->string('index')->nullable();
                $table->string('name');
                $table->string('pj_source')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }
        if (!Schema::hasTable('document_system_mappings')) {
            Schema::create('document_system_mappings', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('category_id')->nullable();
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
                $table->uuid('mapping_id')->nullable();
                $table->uuid('module_id')->nullable();
                $table->uuid('category_id')->nullable();
                $table->uuid('area_manager_id')->nullable();
                $table->uuid('user_id')->nullable();
                $table->uuid('created_by')->nullable();
                $table->string('document_level')->nullable();
                $table->string('status')->default('5');
                $table->string('revision')->default('0');
                $table->string('title');
                $table->string('document_number')->nullable();
                $table->text('uncontrolled_blob_respon')->nullable();
                $table->boolean('is_obsolate')->default(false);
                $table->date('doc_created')->nullable();
                $table->timestamps();
            });
        }
        if (!Schema::hasTable('document_system_attachments')) {
            Schema::create('document_system_attachments', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('document_id')->nullable();
                $table->string('file_name')->nullable();
                $table->string('file_type')->nullable();
                $table->string('path')->nullable();
                $table->text('blob_respon')->nullable();
                $table->timestamps();
            });
        }
    }

    private function createDoc(array $overrides = []): Document
    {
        return Document::create(array_merge([
            'id' => (string) Str::uuid(),
            'company_id' => $this->company->id,
            'business_process_id' => $this->bp->id,
            'department_id' => $this->dept->id,
            'mapping_id' => $this->mapGfo->id,
            'module_id' => $this->modDoc->id,
            'category_id' => $this->catManual->id,
            'user_id' => $this->adminUser->id,
            'created_by' => $this->adminUser->id,
            'document_level' => 'SOP',
            'status' => '1',
            'title' => 'Default Doc',
            'document_number' => 'LAC-GFO-01',
            'is_obsolate' => false,
        ], $overrides));
    }

    public function test_filter_mapping_matches_index_combined_label_and_trimmed_name(): void
    {
        $this->createDoc(['title' => 'GFO Doc', 'mapping_id' => $this->mapGfo->id]);
        $this->createDoc(['title' => 'TNT Doc', 'mapping_id' => $this->mapOther->id]);

        $this->actingAs($this->adminUser);

        foreach (['6.2.4', '6.2.4.', '6.2.4. GFO', '6.2.4 GFO', '  GFO  ', $this->mapGfo->id] as $term) {
            $titles = collect(
                $this->getJson('/api/document-system/documents?status=1,3,4,6&filter_mapping=' . urlencode($term))
                    ->assertOk()
                    ->json('result')
            )->pluck('title')->all();

            $this->assertSame(['GFO Doc'], $titles, "Failed filter_mapping for term: [{$term}]");
        }
    }

    public function test_filter_module_matches_direct_relation_index_and_override(): void
    {
        // Null mapping_id with direct module_id (e.g., Kebijakan docs)
        $this->createDoc([
            'title' => 'Direct Policy Doc',
            'status' => '5',
            'mapping_id' => null,
            'module_id' => $this->modPolicy->id,
            'category_id' => null,
        ]);
        // Direct module_id overrides mapping.category.module_id
        $this->createDoc([
            'title' => 'Override Policy Doc',
            'status' => '5',
            'mapping_id' => $this->mapGfo->id,
            'module_id' => $this->modPolicy->id,
            'category_id' => $this->catProcedure->id,
        ]);
        // Normal doc under module 6 Documentation (via both direct and mapping)
        $this->createDoc([
            'title' => 'Fallback Doc',
            'status' => '5',
            'mapping_id' => $this->mapGfo->id,
            'module_id' => null,
            'category_id' => null,
        ]);

        $this->actingAs($this->adminUser);

        foreach (['1', '1.', '1. Kebijakan', 'Kebijakan', $this->modPolicy->id] as $term) {
            $titles = collect(
                $this->getJson('/api/document-system/documents?status=5,7&filter_module=' . urlencode($term))
                    ->assertOk()
                    ->json('result')
            )->pluck('title')->sort()->values()->all();

            $this->assertSame(
                ['Direct Policy Doc', 'Override Policy Doc'],
                $titles,
                "Failed filter_module for term: [{$term}]"
            );
        }

        $fallbackTitles = collect(
            $this->getJson('/api/document-system/documents?status=5,7&filter_module=' . urlencode('6. Documentation'))
                ->assertOk()
                ->json('result')
        )->pluck('title')->all();

        $this->assertSame(['Fallback Doc'], $fallbackTitles);
    }

    public function test_filter_category_matches_direct_relation_index_and_override(): void
    {
        $this->createDoc([
            'title' => 'Direct Cat Doc',
            'status' => '5',
            'mapping_id' => null,
            'module_id' => $this->modPolicy->id,
            'category_id' => $this->catProcedure->id,
        ]);
        $this->createDoc([
            'title' => 'Override Cat Doc',
            'status' => '5',
            'mapping_id' => $this->mapGfo->id,
            'module_id' => $this->modPolicy->id,
            'category_id' => $this->catProcedure->id,
        ]);
        $this->createDoc([
            'title' => 'Fallback Cat Doc',
            'status' => '5',
            'mapping_id' => $this->mapGfo->id,
            'module_id' => null,
            'category_id' => null,
        ]);

        $this->actingAs($this->adminUser);

        foreach (['1.1', '1.1.', '1.1. Kebijakan K3', 'Kebijakan K3', $this->catProcedure->id] as $term) {
            $titles = collect(
                $this->getJson('/api/document-system/documents?status=5,7&filter_category=' . urlencode($term))
                    ->assertOk()
                    ->json('result')
            )->pluck('title')->sort()->values()->all();

            $this->assertSame(
                ['Direct Cat Doc', 'Override Cat Doc'],
                $titles,
                "Failed filter_category for term: [{$term}]"
            );
        }

        $fallbackTitles = collect(
            $this->getJson('/api/document-system/documents?status=5,7&filter_category=' . urlencode('6.2. Standard'))
                ->assertOk()
                ->json('result')
        )->pluck('title')->all();

        $this->assertSame(['Fallback Cat Doc'], $fallbackTitles);
    }

    public function test_text_filters_trim_surrounding_whitespace(): void
    {
        $this->createDoc([
            'title' => 'SOP Inspeksi',
            'document_number' => 'LAC-GFO-99',
            'document_level' => 'SOP',
            'status' => '2',
        ]);
        $this->createDoc([
            'title' => 'WIN Lain',
            'document_number' => 'LAC-OTH-01',
            'document_level' => 'WIN',
            'status' => '2',
            'company_id' => null,
            'business_process_id' => null,
            'department_id' => null,
        ]);

        $this->actingAs($this->adminUser);

        $checks = [
            'search' => '  Inspeksi  ',
            'filter_company' => '  Lahai  ',
            'filter_business_process' => '  Geology  ',
            'filter_department' => '  Safety  ',
            'filter_document_level' => '  SOP  ',
            'filter_document_number' => '  GFO-99  ',
            'filter_title' => '  Inspeksi  ',
        ];

        foreach ($checks as $param => $value) {
            $titles = collect(
                $this->getJson('/api/document-system/documents?status=2&' . $param . '=' . urlencode($value))
                    ->assertOk()
                    ->json('result')
            )->pluck('title')->all();

            $this->assertSame(['SOP Inspeksi'], $titles, "Failed trimmed {$param}");
        }
    }
}
