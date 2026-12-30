<?php

namespace Tests\Unit;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Http\Middleware\CheckModulePermission;
use Modules\FieldLeadership\Http\Controllers\Api\FieldLeadershipSapAttendanceApiController;
use Modules\Pica\Http\Controllers\Api\PicaApiController;
use Tests\TestCase;

class ModuleRoleIsolationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['cache.default' => 'array', 'session.driver' => 'array']);
        $this->setUpDatabaseSchema();
    }

    protected function setUpDatabaseSchema(): void
    {
        if (!Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('name');
                $table->string('email')->unique();
                $table->string('role')->default('user');
                $table->uuid('department_id')->nullable();
                $table->softDeletes();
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

        if (!Schema::hasTable('aims_menus')) {
            Schema::create('aims_menus', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('module_id')->nullable();
                $table->string('name')->nullable();
                $table->string('slug');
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

        if (!Schema::hasTable('aims_user_roles')) {
            Schema::create('aims_user_roles', function (Blueprint $table) {
                $table->id();
                $table->uuid('user_id');
                $table->unsignedBigInteger('role_id');
                $table->timestamps();
            });
        }
    }

    private function invokeMethod($object, string $methodName, array $parameters = [])
    {
        $reflection = new \ReflectionClass(get_class($object));
        $method = $reflection->getMethod($methodName);
        $method->setAccessible(true);
        return $method->invokeArgs($object, $parameters);
    }

    public function test_field_leadership_admin_is_strictly_isolated_from_other_modules(): void
    {
        DB::table('aims_modules')->truncate();
        DB::table('aims_roles')->truncate();
        DB::table('aims_user_roles')->truncate();
        DB::table('users')->truncate();

        // 1. Create modules
        $flsModId = DB::table('aims_modules')->insertGetId(['slug' => 'field-leadership', 'name' => 'Field Leadership']);
        $dpModId = DB::table('aims_modules')->insertGetId(['slug' => 'dashboard-portal', 'name' => 'Dashboard Portal']);

        // 2. Roles
        $dpAdminRole = DB::table('aims_roles')->insertGetId(['slug' => 'system_admin', 'module_id' => $dpModId, 'name' => 'DP System Admin']);
        $flsUserRole = DB::table('aims_roles')->insertGetId(['slug' => 'field_leadership', 'module_id' => $flsModId, 'name' => 'FL User']);
        $flsAdminRole = DB::table('aims_roles')->insertGetId(['slug' => 'system_admin', 'module_id' => $flsModId, 'name' => 'FL System Admin']);

        // 3. User A: Has system_admin in Dashboard Portal, but ONLY field_leadership in Field Leadership
        $userIdA = '00000000-0000-0000-0000-000000000001';
        DB::table('users')->insert([
            'id' => $userIdA,
            'name' => 'User DP Admin',
            'email' => 'user_dp@example.com',
            'role' => 'user',
        ]);
        DB::table('aims_user_roles')->insert([
            ['user_id' => $userIdA, 'role_id' => $dpAdminRole],
            ['user_id' => $userIdA, 'role_id' => $flsUserRole],
        ]);

        // 4. User B: Has system_admin in Field Leadership
        $userIdB = '00000000-0000-0000-0000-000000000002';
        DB::table('users')->insert([
            'id' => $userIdB,
            'name' => 'User FL Admin',
            'email' => 'user_fl@example.com',
            'role' => 'user',
        ]);
        DB::table('aims_user_roles')->insert([
            ['user_id' => $userIdB, 'role_id' => $flsAdminRole],
        ]);

        // 5. User C: Has global role 'system_admin' in users table, but NO role in aims_user_roles for Field Leadership
        $userIdC = '00000000-0000-0000-0000-000000000003';
        DB::table('users')->insert([
            'id' => $userIdC,
            'name' => 'User Global System Admin',
            'email' => 'user_global@example.com',
            'role' => 'system_admin',
        ]);
        // No aims_user_roles at all

        $flController = new FieldLeadershipSapAttendanceApiController();

        // Login User A -> Must NOT be recognized as FL Admin
        $userA = \App\Models\User::find($userIdA);
        Auth::login($userA);

        $isFlAdminA = $this->invokeMethod($flController, 'flUserIsModuleAdmin');
        $this->assertFalse($isFlAdminA, 'User with system_admin only on dashboard-portal must NOT be recognized as FL admin');

        // Login User B -> MUST be recognized as FL Admin
        $userB = \App\Models\User::find($userIdB);
        Auth::login($userB);

        $isFlAdminB = $this->invokeMethod($flController, 'flUserIsModuleAdmin');
        $this->assertTrue($isFlAdminB, 'User with system_admin on field-leadership MUST be recognized as FL admin');

        // Login User C -> Must NOT be recognized as FL Admin (unless demo.user16@example.com)
        $userC = \App\Models\User::find($userIdC);
        Auth::login($userC);

        $isFlAdminC = $this->invokeMethod($flController, 'flUserIsModuleAdmin');
        $this->assertFalse($isFlAdminC, 'User with global users.role=system_admin but without FL module role must NOT be FL admin');
    }

    public function test_check_module_permission_supports_compound_permissions(): void
    {
        DB::table('aims_modules')->truncate();
        DB::table('aims_roles')->truncate();
        DB::table('aims_menus')->truncate();
        DB::table('aims_permissions')->truncate();
        DB::table('aims_user_roles')->truncate();
        DB::table('users')->truncate();

        $modId = DB::table('aims_modules')->insertGetId(['slug' => 'field-leadership', 'name' => 'Field Leadership']);
        $menuId = DB::table('aims_menus')->insertGetId(['slug' => 'fls.sap.kehadiran', 'module_id' => $modId]);
        
        $roleCreateOnly = DB::table('aims_roles')->insertGetId(['slug' => 'role_create', 'module_id' => $modId]);
        $roleEditOnly = DB::table('aims_roles')->insertGetId(['slug' => 'role_edit', 'module_id' => $modId]);
        $roleViewOnly = DB::table('aims_roles')->insertGetId(['slug' => 'role_view', 'module_id' => $modId]);

        // Permissions
        DB::table('aims_permissions')->insert([
            ['role_id' => $roleCreateOnly, 'menu_id' => $menuId, 'can_view' => 1, 'can_create' => 1, 'can_edit' => 0],
            ['role_id' => $roleEditOnly, 'menu_id' => $menuId, 'can_view' => 1, 'can_create' => 0, 'can_edit' => 1],
            ['role_id' => $roleViewOnly, 'menu_id' => $menuId, 'can_view' => 1, 'can_create' => 0, 'can_edit' => 0],
        ]);

        $middleware = new CheckModulePermission();

        // User 1: Create Only -> Should pass compound 'can_edit|can_create'
        $u1 = '00000000-0000-0000-0000-000000000011';
        DB::table('users')->insert(['id' => $u1, 'name' => 'U1', 'email' => 'demo.user65@example.com', 'role' => 'user']);
        DB::table('aims_user_roles')->insert(['user_id' => $u1, 'role_id' => $roleCreateOnly]);
        $user1 = \App\Models\User::find($u1);

        $req1 = Request::create('/api/field-leadership/sap/attendance/cell', 'PUT');
        $req1->setUserResolver(fn() => $user1);
        $res1 = $middleware->handle($req1, fn() => response('OK'), 'field-leadership', 'can_edit|can_create', 'fls.sap.kehadiran');
        $this->assertEquals('OK', $res1->getContent());

        // User 2: Edit Only -> Should pass compound 'can_edit|can_create'
        $u2 = '00000000-0000-0000-0000-000000000012';
        DB::table('users')->insert(['id' => $u2, 'name' => 'U2', 'email' => 'demo.user66@example.com', 'role' => 'user']);
        DB::table('aims_user_roles')->insert(['user_id' => $u2, 'role_id' => $roleEditOnly]);
        $user2 = \App\Models\User::find($u2);

        $req2 = Request::create('/api/field-leadership/sap/attendance/cell', 'PUT');
        $req2->setUserResolver(fn() => $user2);
        $res2 = $middleware->handle($req2, fn() => response('OK'), 'field-leadership', 'can_edit|can_create', 'fls.sap.kehadiran');
        $this->assertEquals('OK', $res2->getContent());

        // User 3: View Only -> Must be rejected with 403 Forbidden
        $u3 = '00000000-0000-0000-0000-000000000013';
        DB::table('users')->insert(['id' => $u3, 'name' => 'U3', 'email' => 'demo.user67@example.com', 'role' => 'user']);
        DB::table('aims_user_roles')->insert(['user_id' => $u3, 'role_id' => $roleViewOnly]);
        $user3 = \App\Models\User::find($u3);

        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        $req3 = Request::create('/api/field-leadership/sap/attendance/cell', 'PUT');
        $req3->setUserResolver(fn() => $user3);
        $middleware->handle($req3, fn() => response('OK'), 'field-leadership', 'can_edit|can_create', 'fls.sap.kehadiran');
    }
}
