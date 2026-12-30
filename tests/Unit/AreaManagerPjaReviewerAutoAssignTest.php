<?php

namespace Tests\Unit;

use App\Http\Controllers\Admin\Api\SectionController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AreaManagerPjaReviewerAutoAssignTest extends TestCase
{
    private function setUpTables(): array
    {
        config(['cache.default' => 'array']);

        if (!Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('name')->nullable();
                $table->string('email')->nullable();
                $table->string('role')->default('user');
                $table->boolean('is_active')->default(true);
                $table->timestamps();
                $table->softDeletes();
            });
        }
        if (!Schema::hasTable('area_locations')) {
            Schema::create('area_locations', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('name')->nullable();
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
        if (!Schema::hasTable('area_manager_locations')) {
            Schema::create('area_manager_locations', function (Blueprint $table) {
                $table->id();
                $table->uuid('area_manager_id');
                $table->uuid('area_location_id');
                $table->timestamps();
            });
        }
        if (!Schema::hasTable('aims_modules')) {
            Schema::create('aims_modules', function (Blueprint $table) {
                $table->id();
                $table->string('name')->nullable();
                $table->string('slug');
                $table->timestamps();
            });
        }
        if (!Schema::hasTable('aims_roles')) {
            Schema::create('aims_roles', function (Blueprint $table) {
                $table->id();
                $table->string('name')->nullable();
                $table->string('slug');
                $table->unsignedBigInteger('module_id')->nullable();
                $table->timestamps();
            });
        }
        if (!Schema::hasTable('aims_user_roles')) {
            Schema::create('aims_user_roles', function (Blueprint $table) {
                $table->uuid('user_id');
                $table->unsignedBigInteger('role_id');
            });
        }
        if (!Schema::hasTable('admin_activity_logs')) {
            Schema::create('admin_activity_logs', function (Blueprint $table) {
                $table->id();
                $table->uuid('user_id')->nullable();
                $table->string('action')->nullable();
                $table->string('resource')->nullable();
                $table->string('resource_id')->nullable();
                $table->text('description')->nullable();
                $table->text('old_data')->nullable();
                $table->text('new_data')->nullable();
                $table->string('ip_address')->nullable();
                $table->text('user_agent')->nullable();
                $table->timestamps();
            });
        }

        $moduleId = DB::table('aims_modules')->insertGetId([
            'name' => 'Field Leadership',
            'slug' => 'field-leadership',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $pjaRoleId = DB::table('aims_roles')->insertGetId([
            'name' => 'PJA Reviewer',
            'slug' => 'pja_reviewer',
            'module_id' => $moduleId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $flRoleId = DB::table('aims_roles')->insertGetId([
            'name' => 'Field Leadership',
            'slug' => 'field_leadership',
            'module_id' => $moduleId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $locId = 'loc-1111-1111-1111-111111111111';
        DB::table('area_locations')->insert([
            'id' => $locId,
            'name' => 'Pit North',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [$pjaRoleId, $flRoleId, $locId];
    }

    public function test_store_area_manager_with_locations_auto_assigns_pja_reviewer_additively(): void
    {
        [$pjaRoleId, $flRoleId, $locId] = $this->setUpTables();

        $userId = 'usr-1111-1111-1111-111111111111';
        DB::table('users')->insert([
            'id' => $userId,
            'name' => 'PJA User',
            'email' => 'pja.auto@aims.test',
            'role' => 'user',
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('aims_user_roles')->insert([
            'user_id' => $userId,
            'role_id' => $flRoleId,
        ]);

        $controller = new SectionController();
        $res = $controller->storeAreaManager(Request::create('/api/admin/area-managers', 'POST', [
            'user_id' => $userId,
            'area_location_ids' => [$locId],
        ]));

        $this->assertEquals(200, $res->getStatusCode());
        $this->assertTrue(DB::table('aims_user_roles')->where('user_id', $userId)->where('role_id', $pjaRoleId)->exists());
        // Existing role must remain untouched
        $this->assertTrue(DB::table('aims_user_roles')->where('user_id', $userId)->where('role_id', $flRoleId)->exists());
    }

    public function test_update_area_manager_with_locations_auto_assigns_pja_reviewer_without_duplication(): void
    {
        [$pjaRoleId, $flRoleId, $locId] = $this->setUpTables();

        $userId = 'usr-2222-2222-2222-222222222222';
        DB::table('users')->insert([
            'id' => $userId,
            'name' => 'PJA Update User',
            'email' => 'pja.update@aims.test',
            'role' => 'user',
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $amId = 'am-2222-2222-2222-222222222222';
        DB::table('area_managers')->insert([
            'id' => $amId,
            'user_id' => $userId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $controller = new SectionController();
        $res1 = $controller->updateAreaManager(Request::create("/api/admin/area-managers/{$amId}", 'PUT', [
            'user_id' => $userId,
            'area_location_ids' => [$locId],
        ]), $amId);
        $this->assertEquals(200, $res1->getStatusCode());

        // Calling update again should not duplicate role
        $res2 = $controller->updateAreaManager(Request::create("/api/admin/area-managers/{$amId}", 'PUT', [
            'user_id' => $userId,
            'area_location_ids' => [$locId],
        ]), $amId);
        $this->assertEquals(200, $res2->getStatusCode());

        $count = DB::table('aims_user_roles')->where('user_id', $userId)->where('role_id', $pjaRoleId)->count();
        $this->assertEquals(1, $count);
    }

    public function test_store_area_manager_without_locations_does_not_assign_pja_reviewer(): void
    {
        [$pjaRoleId] = $this->setUpTables();

        $userId = 'usr-3333-3333-3333-333333333333';
        DB::table('users')->insert([
            'id' => $userId,
            'name' => 'No Loc User',
            'email' => 'pja.noloc@aims.test',
            'role' => 'user',
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $controller = new SectionController();
        $res = $controller->storeAreaManager(Request::create('/api/admin/area-managers', 'POST', [
            'user_id' => $userId,
            'area_location_ids' => [],
        ]));

        $this->assertEquals(200, $res->getStatusCode());
        $this->assertFalse(DB::table('aims_user_roles')->where('user_id', $userId)->where('role_id', $pjaRoleId)->exists());
    }
}
