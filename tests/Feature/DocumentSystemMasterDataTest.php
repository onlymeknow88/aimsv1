<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\DocumentSystem\Entities\Category;
use Modules\DocumentSystem\Entities\Mapping;
use Modules\DocumentSystem\Entities\Module;
use Tests\TestCase;

class DocumentSystemMasterDataTest extends TestCase
{
    private User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createSchema();

        $this->adminUser = User::create([
            'id' => (string) Str::uuid(),
            'name' => 'Master Admin',
            'email' => 'master.admin@example.com',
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

        if (!Schema::hasTable('aims_modules')) {
            Schema::create('aims_modules', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('slug')->unique();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('aims_menus')) {
            Schema::create('aims_menus', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('module_id');
                $table->unsignedBigInteger('parent_id')->nullable();
                $table->string('name');
                $table->string('slug')->unique();
                $table->integer('order_by')->default(0);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('aims_roles')) {
            Schema::create('aims_roles', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('module_id')->nullable();
                $table->string('name');
                $table->string('slug')->unique();
                $table->boolean('is_system')->default(false);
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

        if (!Schema::hasTable('aims_permissions')) {
            Schema::create('aims_permissions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('role_id');
                $table->unsignedBigInteger('menu_id');
                $table->boolean('can_view')->default(false);
                $table->boolean('can_create')->default(false);
                $table->boolean('can_edit')->default(false);
                $table->boolean('can_delete')->default(false);
                $table->boolean('can_approval')->default(false);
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
                $table->uuid('module_id');
                $table->string('index')->nullable();
                $table->string('name');
                $table->string('pj_source')->default('default');
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('companies')) {
            Schema::create('companies', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('company_name');
                $table->string('document_code')->unique()->nullable();
                $table->string('address')->nullable();
                $table->string('email')->nullable();
                $table->string('phone_number')->nullable();
                $table->string('type')->nullable();
                $table->uuid('ccow_id')->nullable();
                $table->uuid('user_id')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (!Schema::hasTable('document_system_documents')) {
            Schema::create('document_system_documents', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('title')->nullable();
                $table->uuid('module_id')->nullable();
                $table->uuid('category_id')->nullable();
                $table->uuid('mapping_id')->nullable();
                $table->timestamps();
                $table->softDeletes();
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
    }

    public function test_active_only_filters_inactive_modules_categories_and_mappings(): void
    {
        $activeMod = Module::create(['index' => '1', 'name' => 'Kebijakan', 'has_document_number' => false, 'is_active' => true]);
        $inactiveMod = Module::create(['index' => '4', 'name' => 'Implementasi', 'has_document_number' => true, 'is_active' => false]);

        $activeCat = Category::create(['module_id' => $activeMod->id, 'index' => '1.1', 'name' => 'Kebijakan SMT', 'pj_source' => 'default', 'is_active' => true]);
        $inactiveCat = Category::create(['module_id' => $activeMod->id, 'index' => '1.2', 'name' => 'Hidden Cat', 'pj_source' => 'default', 'is_active' => false]);

        $activeMap = Mapping::create(['category_id' => $activeCat->id, 'index' => '1.1.1', 'name' => 'Mapping Aktif', 'is_active' => true]);
        $inactiveMap = Mapping::create(['category_id' => $activeCat->id, 'index' => '1.1.2', 'name' => 'Mapping Nonaktif', 'is_active' => false]);

        $this->actingAs($this->adminUser);

        // Without active_only: returns all
        $allMods = $this->getJson('/api/document-system/modules')->assertOk()->json('result');
        $this->assertCount(2, $allMods);

        // With active_only=1: only active
        $filteredMods = $this->getJson('/api/document-system/modules?active_only=1')->assertOk()->json('result');
        $this->assertCount(1, $filteredMods);
        $this->assertSame($activeMod->id, $filteredMods[0]['id']);

        $filteredCats = $this->getJson("/api/document-system/categories?module_id={$activeMod->id}&active_only=1")->assertOk()->json('result');
        $this->assertCount(1, $filteredCats);
        $this->assertSame($activeCat->id, $filteredCats[0]['id']);

        $filteredMaps = $this->getJson("/api/document-system/mappings?category_id={$activeCat->id}&active_only=1")->assertOk()->json('result');
        $this->assertCount(1, $filteredMaps);
        $this->assertSame($activeMap->id, $filteredMaps[0]['id']);
    }

    public function test_can_create_and_update_is_active_and_pj_source(): void
    {
        $this->actingAs($this->adminUser);

        $modRes = $this->postJson('/api/document-system/modules', [
            'index' => '6',
            'name' => 'Documentation',
            'has_document_number' => true,
            'is_active' => false,
        ])->assertOk();

        $modId = $modRes->json('result.id');
        $this->assertFalse((bool) $modRes->json('result.is_active'));

        $this->putJson("/api/document-system/modules/{$modId}", [
            'index' => '6',
            'name' => 'Documentation',
            'has_document_number' => true,
            'is_active' => true,
        ])->assertOk();
        $this->assertTrue((bool) Module::find($modId)->is_active);

        $catRes = $this->postJson('/api/document-system/categories', [
            'module_id' => $modId,
            'index' => '6.10',
            'name' => 'Traffic Management Plan',
            'pj_source' => 'department_employees',
            'is_active' => true,
        ])->assertOk();

        $catId = $catRes->json('result.id');
        $this->assertSame('department_employees', $catRes->json('result.pj_source'));

        $this->putJson("/api/document-system/categories/{$catId}", [
            'module_id' => $modId,
            'index' => '6.10',
            'name' => 'Traffic Management Plan',
            'pj_source' => 'department_employees',
            'is_active' => false,
        ])->assertOk();
        $this->assertFalse((bool) Category::find($catId)->is_active);

        $mapRes = $this->postJson('/api/document-system/mappings', [
            'category_id' => $catId,
            'index' => '6.10.1',
            'name' => 'TMP Mapping',
            'is_active' => false,
        ])->assertOk();

        $mapId = $mapRes->json('result.id');
        $this->assertFalse((bool) Mapping::find($mapId)->is_active);

        $this->putJson("/api/document-system/mappings/{$mapId}", [
            'category_id' => $catId,
            'index' => '6.10.1',
            'name' => 'TMP Mapping',
            'is_active' => true,
        ])->assertOk();
        $this->assertTrue((bool) Mapping::find($mapId)->is_active);
    }

    public function test_ami_company_is_present_and_active_in_companies_endpoint(): void
    {
        $ami = \App\Models\Company::create([
            'company_name' => 'DemoMining Minerals Indonesia (AMI)',
            'document_code' => 'AMI',
            'type' => 'CCOW',
        ]);
        $ami->delete();

        $migration = require base_path('database/migrations/2026_12_16_000001_restore_ami_company.php');
        $migration->up();

        $this->actingAs($this->adminUser);
        $companies = $this->getJson('/api/document-system/companies')->assertOk()->json('result');
        $codes = array_column($companies, 'document_code');

        $this->assertContains('AMI', $codes);
    }

    public function test_active_modules_and_categories_match_restructured_taxonomy(): void
    {
        $mods = [];
        foreach ([
            ['1', 'Kebijakan'],
            ['2', 'Perencanaan'],
            ['3', 'Organisasi & Personil'],
            ['4', 'Implementasi'],
            ['5', 'Evaluasi'],
            ['6', 'Documentation'],
            ['7', 'Tinjauan Manajemen'],
        ] as [$idx, $name]) {
            $mods[$idx] = Module::create([
                'index' => $idx,
                'name' => $name,
                'has_document_number' => $idx !== '1',
                'is_active' => true,
            ]);
        }

        $cats6 = [];
        foreach ([
            ['6.1', 'Manual'],
            ['6.2', 'Standard Operating Procedure (SOP)'],
            ['6.3', 'Technical Standard (TS)'],
            ['6.4', 'Work Instruction (WIN)'],
            ['6.5', 'Form'],
            ['6.6', 'JSA'],
            ['6.7', 'Daftar Induk'],
            ['6.8', 'Dokumen Perusahaan'],
            ['6.9', 'Materi Training'],
            ['6.10', 'Traffic Management Plan'],
            ['6.11', 'MEMO & Surat Edaran'],
            ['6.12', 'MoU'],
        ] as [$idx, $name]) {
            $cats6[$idx] = Category::create([
                'module_id' => $mods['6']->id,
                'index' => $idx,
                'name' => $name,
                'pj_source' => $idx === '6.10' ? 'department_employees' : 'default',
                'is_active' => true,
            ]);
        }

        $tmpMapping = Mapping::create([
            'category_id' => $cats6['6.10']->id,
            'index' => '6.10.1',
            'name' => 'TMP Mapping',
            'is_active' => true,
        ]);

        $docId = (string) Str::uuid();
        DB::table('document_system_documents')->insert([
            'id' => $docId,
            'title' => 'TMP Doc',
            'module_id' => $mods['6']->id,
            'category_id' => $cats6['6.10']->id,
            'mapping_id' => $tmpMapping->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $migration = require base_path('Modules/DocumentSystem/database/migrations/2026_12_16_000002_restructure_document_system_modules_and_categories.php');
        $migration->up();

        $migration2 = require base_path('Modules/DocumentSystem/database/migrations/2026_12_17_000002_move_tmp_memo_mou_to_modules_table.php');
        $migration2->up();

        $migration3 = require base_path('Modules/DocumentSystem/database/migrations/2026_12_17_000003_delete_moved_categories_from_categories_table.php');
        $migration3->up();

        $migration4 = require base_path('Modules/DocumentSystem/database/migrations/2026_12_17_000004_ensure_categories_and_mappings_for_moved_modules.php');
        $migration4->up();

        $this->actingAs($this->adminUser);

        $activeMods = $this->getJson('/api/document-system/modules?active_only=1')->assertOk()->json('result');
        $activeModIndices = array_column($activeMods, 'index');
        sort($activeModIndices);
        $this->assertSame(['1', '2', '3', '6', '7', '8', '11', '12', '13'], $activeModIndices);

        foreach ($activeMods as $m) {
            if ($m['index'] === '6') {
                $this->assertTrue((bool) $m['has_document_number']);
            } else {
                $this->assertFalse((bool) $m['has_document_number']);
            }
        }

        $mod8 = Module::where('index', '8')->firstOrFail();
        $mod11 = Module::where('index', '11')->firstOrFail();

        $activeCats6 = $this->getJson("/api/document-system/categories?module_id={$mods['6']->id}&active_only=1")->assertOk()->json('result');
        $cat6Indices = array_column($activeCats6, 'index');
        sort($cat6Indices);
        $this->assertSame(['6.1', '6.2', '6.3', '6.4', '6.5'], $cat6Indices);

        $this->assertSame(0, Category::whereIn('index', ['6.10', '6.11', '6.12', '8.1', '8.2', '8.3'])->count());

        $activeCats8 = $this->getJson("/api/document-system/categories?module_id={$mod8->id}&active_only=1")->assertOk()->json('result');
        $this->assertCount(0, $activeCats8);

        $activeCats11 = $this->getJson("/api/document-system/categories?module_id={$mod11->id}&active_only=1")->assertOk()->json('result');
        $this->assertCount(1, $activeCats11);
        $this->assertSame('11.1', $activeCats11[0]['index']);

        $activeMaps11 = $this->getJson("/api/document-system/mappings?category_id={$activeCats11[0]['id']}&active_only=1")->assertOk()->json('result');
        $map11Indices = array_column($activeMaps11, 'index');
        sort($map11Indices);
        $this->assertSame(['11.1.1', '11.1.2'], $map11Indices);

        $doc = DB::table('document_system_documents')->where('id', $docId)->first();
        $this->assertSame($mod11->id, $doc->module_id);
        $this->assertNull($doc->category_id);
    }
}
