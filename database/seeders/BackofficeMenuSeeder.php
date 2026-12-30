<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class BackofficeMenuSeeder extends Seeder
{
    /**
     * Seed aims_modules, aims_menus, aims_roles, aims_permissions untuk modul Backoffice Admin.
     */
    public function run(): void
    {
        $now = now();

        // 1. Ensure aims_modules entry for Backoffice Admin
        $existingModule = DB::table('aims_modules')->where('slug', 'backoffice')->first();
        if ($existingModule) {
            $moduleId = $existingModule->id;
            DB::table('aims_modules')->where('id', $moduleId)->update([
                'name'       => 'Backoffice Admin',
                'updated_at' => $now,
            ]);
        } else {
            $moduleId = DB::table('aims_modules')->insertGetId([
                'name'       => 'Backoffice Admin',
                'slug'       => 'backoffice',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // 2. Clean old menus for Backoffice
        $oldMenuIds = DB::table('aims_menus')->where('module_id', $moduleId)->pluck('id');
        DB::table('aims_permissions')->whereIn('menu_id', $oldMenuIds)->delete();
        DB::table('aims_menus')->where('module_id', $moduleId)->delete();

        $menuIds = [];

        // 3. Main Section Menus
        $mainMenus = [
            ['name' => 'Dashboard',         'slug' => 'admin.dashboard',         'order_by' => 1],
            ['name' => 'Business Entities', 'slug' => 'admin.business-entities', 'order_by' => 2],
            ['name' => 'Roles',             'slug' => 'admin.role-permissions',  'order_by' => 3],
            ['name' => 'Users & Employee',  'slug' => 'admin.users',             'order_by' => 4],
            ['name' => 'Sync Employee DB',  'slug' => 'admin.sync-empdb',        'order_by' => 5],
        ];

        foreach ($mainMenus as $menu) {
            $id = DB::table('aims_menus')->insertGetId([
                'module_id'  => $moduleId,
                'parent_id'  => null,
                'order_by'   => $menu['order_by'],
                'name'       => $menu['name'],
                'slug'       => $menu['slug'],
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $menuIds[$menu['slug']] = $id;
        }

        // 4. Logs (Parent & Children)
        $logsParentId = DB::table('aims_menus')->insertGetId([
            'module_id'  => $moduleId,
            'parent_id'  => null,
            'order_by'   => 6,
            'name'       => 'Logs',
            'slug'       => 'admin.logs',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $menuIds['admin.logs'] = $logsParentId;

        $logChildren = [
            ['name' => 'Login Log',          'slug' => 'admin.login-logs',         'order_by' => 1],
            ['name' => 'Activity Log',       'slug' => 'admin.activity-logs',      'order_by' => 2],
            ['name' => 'User Activity Log',  'slug' => 'admin.user-activity-logs', 'order_by' => 3],
        ];

        foreach ($logChildren as $child) {
            $id = DB::table('aims_menus')->insertGetId([
                'module_id'  => $moduleId,
                'parent_id'  => $logsParentId,
                'order_by'   => $child['order_by'],
                'name'       => $child['name'],
                'slug'       => $child['slug'],
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $menuIds[$child['slug']] = $id;
        }

        // 5. Master Data (Parent & Children)
        $masterParentId = DB::table('aims_menus')->insertGetId([
            'module_id'  => $moduleId,
            'parent_id'  => null,
            'order_by'   => 7,
            'name'       => 'Master Data',
            'slug'       => 'admin.master',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $menuIds['admin.master'] = $masterParentId;

        $masterChildren = [
            ['name' => 'Companies',          'slug' => 'admin.companies',          'order_by' => 1],
            ['name' => 'Departments',        'slug' => 'admin.departments',        'order_by' => 2],
            ['name' => 'Bisnis Proses',      'slug' => 'admin.business-processes', 'order_by' => 3],
            ['name' => 'Sections',           'slug' => 'admin.sections',           'order_by' => 4],
        ];

        foreach ($masterChildren as $child) {
            $id = DB::table('aims_menus')->insertGetId([
                'module_id'  => $moduleId,
                'parent_id'  => $masterParentId,
                'order_by'   => $child['order_by'],
                'name'       => $child['name'],
                'slug'       => $child['slug'],
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $menuIds[$child['slug']] = $id;
        }

        // 6. System (Parent & Children)
        $systemParentId = DB::table('aims_menus')->insertGetId([
            'module_id'  => $moduleId,
            'parent_id'  => null,
            'order_by'   => 8,
            'name'       => 'System',
            'slug'       => 'admin.system',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $menuIds['admin.system'] = $systemParentId;

        $systemChildren = [
            ['name' => 'Office 365 Mailer',  'slug' => 'admin.office365-settings', 'order_by' => 1],
            ['name' => 'AIMS Menu',          'slug' => 'admin.aims-menu',          'order_by' => 2],
            ['name' => 'AIMS Modules',       'slug' => 'admin.modules',            'order_by' => 3],
        ];

        foreach ($systemChildren as $child) {
            $id = DB::table('aims_menus')->insertGetId([
                'module_id'  => $moduleId,
                'parent_id'  => $systemParentId,
                'order_by'   => $child['order_by'],
                'name'       => $child['name'],
                'slug'       => $child['slug'],
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $menuIds[$child['slug']] = $id;
        }

        // 7. Roles
        $roles = [
            ['name' => 'Super Admin',         'slug' => 'super_admin',       'is_system' => true],
            ['name' => 'Admin Master Data',   'slug' => 'admin_master_data', 'is_system' => false],
            ['name' => 'Admin Viewer',        'slug' => 'admin_viewer',      'is_system' => false],
        ];

        $roleIds = [];
        foreach ($roles as $r) {
            $existingRole = DB::table('aims_roles')
                ->where('module_id', $moduleId)
                ->where('slug', $r['slug'])
                ->first();

            if ($existingRole) {
                $roleIds[$r['slug']] = $existingRole->id;
                DB::table('aims_roles')->where('id', $existingRole->id)->update([
                    'name'       => $r['name'],
                    'is_system'  => $r['is_system'],
                    'updated_at' => $now,
                ]);
            } else {
                $roleIds[$r['slug']] = DB::table('aims_roles')->insertGetId([
                    'module_id'  => $moduleId,
                    'name'       => $r['name'],
                    'slug'       => $r['slug'],
                    'is_system'  => $r['is_system'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        // 8. Permissions
        // A. Super Admin — Full Access to everything
        if (isset($roleIds['super_admin'])) {
            foreach ($menuIds as $menuId) {
                DB::table('aims_permissions')->updateOrInsert(
                    ['role_id' => $roleIds['super_admin'], 'menu_id' => $menuId],
                    [
                        'can_view'     => true,
                        'can_create'   => true,
                        'can_edit'     => true,
                        'can_delete'   => true,
                        'can_approval' => true,
                        'created_at'   => $now,
                        'updated_at'   => $now,
                    ]
                );
            }
        }

        // B. Admin Master Data — Access to Dashboard, Master Data, Business Entities
        if (isset($roleIds['admin_master_data'])) {
            $masterAllowedSlugs = [
                'admin.dashboard',
                'admin.business-entities',
                'admin.master',
                'admin.companies',
                'admin.departments',
                'admin.business-processes',
                'admin.sections',
            ];

            foreach ($menuIds as $slug => $menuId) {
                $allowed = in_array($slug, $masterAllowedSlugs);
                DB::table('aims_permissions')->updateOrInsert(
                    ['role_id' => $roleIds['admin_master_data'], 'menu_id' => $menuId],
                    [
                        'can_view'     => $allowed,
                        'can_create'   => $allowed,
                        'can_edit'     => $allowed,
                        'can_delete'   => $allowed,
                        'can_approval' => false,
                        'created_at'   => $now,
                        'updated_at'   => $now,
                    ]
                );
            }
        }

        // C. Admin Viewer — View only on Dashboard, Logs, Master Data
        if (isset($roleIds['admin_viewer'])) {
            $viewerAllowedSlugs = [
                'admin.dashboard',
                'admin.business-entities',
                'admin.logs',
                'admin.login-logs',
                'admin.activity-logs',
                'admin.user-activity-logs',
                'admin.master',
                'admin.companies',
                'admin.departments',
                'admin.business-processes',
                'admin.sections',
            ];

            foreach ($menuIds as $slug => $menuId) {
                $allowed = in_array($slug, $viewerAllowedSlugs);
                DB::table('aims_permissions')->updateOrInsert(
                    ['role_id' => $roleIds['admin_viewer'], 'menu_id' => $menuId],
                    [
                        'can_view'     => $allowed,
                        'can_create'   => false,
                        'can_edit'     => false,
                        'can_delete'   => false,
                        'can_approval' => false,
                        'created_at'   => $now,
                        'updated_at'   => $now,
                    ]
                );
            }
        }

        // 9. Assign users with role 'super_admin' in users table to this backoffice super_admin role
        if (isset($roleIds['super_admin'])) {
            $superAdminUsers = DB::table('users')->where('role', 'super_admin')->pluck('id');
            foreach ($superAdminUsers as $userId) {
                DB::table('aims_user_roles')->updateOrInsert(
                    ['user_id' => $userId, 'role_id' => $roleIds['super_admin']],
                    []
                );
            }
        }
    }
}
