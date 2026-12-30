<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BackofficeRolePermissionTest extends TestCase
{
    public function test_backoffice_module_and_menus_seeded(): void
    {
        $module = DB::table('aims_modules')->where('slug', 'backoffice')->first();
        $this->assertNotNull($module, 'Modul backoffice harus ada di aims_modules.');

        $menuCount = DB::table('aims_menus')->where('module_id', $module->id)->count();
        $this->assertGreaterThanOrEqual(18, $menuCount, 'Menu backoffice minimal 18 menu.');

        $dashboardMenu = DB::table('aims_menus')
            ->where('module_id', $module->id)
            ->where('slug', 'admin.dashboard')
            ->first();
        $this->assertNotNull($dashboardMenu);
    }

    public function test_backoffice_roles_and_permissions_seeded(): void
    {
        $module = DB::table('aims_modules')->where('slug', 'backoffice')->first();
        $this->assertNotNull($module);

        $superAdminRole = DB::table('aims_roles')
            ->where('module_id', $module->id)
            ->where('slug', 'super_admin')
            ->first();
        $this->assertNotNull($superAdminRole);

        $superAdminPerms = DB::table('aims_permissions')
            ->where('role_id', $superAdminRole->id)
            ->where('can_view', 1)
            ->count();
        $this->assertGreaterThanOrEqual(18, $superAdminPerms);

        $masterRole = DB::table('aims_roles')
            ->where('module_id', $module->id)
            ->where('slug', 'admin_master_data')
            ->first();
        $this->assertNotNull($masterRole);
    }

    public function test_role_permission_api_includes_backoffice(): void
    {
        $module = DB::table('aims_modules')->where('slug', 'backoffice')->first();
        $superAdmin = User::where('role', 'super_admin')->first();

        if ($superAdmin && $module) {
            $response = $this->actingAs($superAdmin, 'admin')
                ->getJson("/api/admin/role-permissions?module_id={$module->id}");

            $response->assertStatus(200);
            $response->assertJsonPath('result.selectedModuleId', $module->id);
            $this->assertNotEmpty($response->json('result.menus'));
            $this->assertNotEmpty($response->json('result.roles'));
        }
    }

    public function test_non_backoffice_user_blocked_from_admin_dashboard(): void
    {
        $regularUser = User::where('role', '!=', 'super_admin')->first();
        if ($regularUser) {
            $response = $this->actingAs($regularUser, 'admin')
                ->get('/admin/dashboard');

            $response->assertRedirect(route('admin.login'));
        }
    }
}
