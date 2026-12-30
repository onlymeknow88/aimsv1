<?php

namespace Modules\FieldLeadership\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class FieldLeadershipMenuSeeder extends Seeder
{
    /**
     * Seed aims_modules, aims_menus, aims_roles, dan aims_permissions untuk modul Field Leadership
     * persis sesuai daftar menu dari sidebar layout AIMS:
     *
     * 1. Dashboard                             (fls.dashboard)
     * 2. Field Leadership                      (fls.observations)
     * 3. Penanggung Jawab Area                 (fls.pja)
     *    - Request Review                      (fls.pja.request-review)
     *    - Draft                               (fls.pja.draft)
     * 4. Approval PJA                          (fls.approval-pja)
     * 5. SAP Achievement                      (fls.sap)
     * 6. Master Library                        (fls.master)
     *    - Limit Parameter                     (fls.master.limit-parameter)
     *    - Jenis KTA/TTA                       (fls.master.jenis-kta-tta)
     *    - Potensi Konsekuensi                 (fls.master.potensi-konsekuensi)
     */
    public function run(): void
    {
        $now = now();

        // 1. Ensure Module Field Leadership
        $existingModule = DB::table('aims_modules')->where('slug', 'field-leadership')->first();
        if ($existingModule) {
            $moduleId = $existingModule->id;
        } else {
            $moduleId = DB::table('aims_modules')->insertGetId([
                'name'       => 'Field Leadership',
                'slug'       => 'field-leadership',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // Definisi Menu Hierarkis Field Leadership
        $menuDefinitions = [
            ['name' => 'Dashboard',              'slug' => 'fls.dashboard',                  'parent_slug' => null,         'order' => 1],
            ['name' => 'Field Leadership',       'slug' => 'fls.field-leadership',           'parent_slug' => null,         'order' => 2],
            ['name' => 'Risk Finding',           'slug' => 'fls.risks',                      'parent_slug' => null,         'order' => 3],
            ['name' => 'Penanggung Jawab Area',  'slug' => 'fls.pja',                        'parent_slug' => null,         'order' => 4],
            ['name' => 'Request Review',         'slug' => 'fls.pja.request-review',         'parent_slug' => 'fls.pja',    'order' => 1],
            ['name' => 'Draft',                  'slug' => 'fls.pja.draft',                  'parent_slug' => 'fls.pja',    'order' => 2],
            ['name' => 'Approval PJA',           'slug' => 'fls.approval-pja',               'parent_slug' => null,         'order' => 5],
            ['name' => 'SAP Achievement',        'slug' => 'fls.sap',                        'parent_slug' => null,         'order' => 6],
            ['name' => 'Matrix Achievement',     'slug' => 'fls.sap.matrix',                 'parent_slug' => 'fls.sap',    'order' => 1],
            ['name' => 'Kehadiran SAP',          'slug' => 'fls.sap.kehadiran',              'parent_slug' => 'fls.sap',    'order' => 2],
            ['name' => 'Realisasi SAP',          'slug' => 'fls.realisasi',                  'parent_slug' => 'fls.sap',    'order' => 3],
            ['name' => 'Pemetaan Grade',         'slug' => 'fls.sap.grade',                  'parent_slug' => 'fls.sap',    'order' => 4],
            ['name' => 'Setup Target SAP',       'slug' => 'fls.sap.setup',                  'parent_slug' => 'fls.sap',    'order' => 5],
            ['name' => 'Master Library',         'slug' => 'fls.master',                     'parent_slug' => null,         'order' => 8],
            ['name' => 'Limit Parameter',        'slug' => 'fls.master.limit-parameter',     'parent_slug' => 'fls.master', 'order' => 1],
            ['name' => 'Jenis KTA/TTA',          'slug' => 'fls.master.jenis-kta-tta',       'parent_slug' => 'fls.master', 'order' => 2],
            ['name' => 'Potensi Konsekuensi',    'slug' => 'fls.master.potensi-konsekuensi', 'parent_slug' => 'fls.master', 'order' => 3],
        ];

        $menuIds = [];
        $menuBySlug = [];

        foreach ($menuDefinitions as $m) {
            $parentId = $m['parent_slug'] ? ($menuBySlug[$m['parent_slug']] ?? null) : null;
            $ex = DB::table('aims_menus')
                ->where('module_id', $moduleId)
                ->where('slug', $m['slug'])
                ->first();

            if ($ex) {
                DB::table('aims_menus')->where('id', $ex->id)->update([
                    'parent_id'  => $parentId,
                    'order_by'   => $m['order'],
                    'name'       => $m['name'],
                    'updated_at' => $now,
                ]);
                $menuId = $ex->id;
            } else {
                $menuId = DB::table('aims_menus')->insertGetId([
                    'module_id'  => $moduleId,
                    'parent_id'  => $parentId,
                    'order_by'   => $m['order'],
                    'name'       => $m['name'],
                    'slug'       => $m['slug'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
            $menuIds[] = $menuId;
            $menuBySlug[$m['slug']] = $menuId;
        }

        // Bersihkan menu basi untuk modul ini dan permission yang berelasi dengannya
        $staleMenuIds = DB::table('aims_menus')
            ->where('module_id', $moduleId)
            ->whereNotIn('id', $menuIds)
            ->pluck('id');
        if ($staleMenuIds->isNotEmpty()) {
            DB::table('aims_permissions')->whereIn('menu_id', $staleMenuIds)->delete();
            DB::table('aims_menus')->whereIn('id', $staleMenuIds)->delete();
        }

        // Bersihkan baris yatim di aims_permissions (menu_id yang sudah tidak ada di aims_menus)
        DB::table('aims_permissions')
            ->whereNotExists(function ($q) {
                $q->select(DB::raw(1))
                    ->from('aims_menus')
                    ->whereColumn('aims_menus.id', 'aims_permissions.menu_id');
            })
            ->whereIn('role_id', function ($q) use ($moduleId) {
                $q->select('id')->from('aims_roles')->where('module_id', $moduleId);
            })
            ->delete();

        // 2. Seed Roles
        $roles = [
            ['name' => 'System Admin',              'slug' => 'system_admin', 'is_system' => true],
            ['name' => 'Super Admin',               'slug' => 'super_admin',  'is_system' => true],
            ['name' => 'Field Leadership Admin',    'slug' => 'fls_admin',    'is_system' => true],
            ['name' => 'Evaluator OHS',             'slug' => 'evaluator_ohs','is_system' => true],
            ['name' => 'PJA Reviewer',              'slug' => 'pja_reviewer', 'is_system' => true],
            ['name' => 'Field Leadership Viewer',   'slug' => 'fls_viewer',   'is_system' => true],
        ];

        $roleIds = [];
        foreach ($roles as $r) {
            $existingRole = DB::table('aims_roles')->where('module_id', $moduleId)->where('slug', $r['slug'])->first();
            if ($existingRole) {
                $roleIds[$r['slug']] = $existingRole->id;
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

        // 3. Seed Permissions
        // A. Full Access Roles (System Admin, Super Admin, Field Leadership Admin / CRS)
        $fullAccessRoles = ['system_admin', 'super_admin', 'fls_admin', 'field_leadership_crs'];
        foreach ($fullAccessRoles as $slug) {
            if (!isset($roleIds[$slug])) continue;
            foreach ($menuIds as $menuId) {
                DB::table('aims_permissions')->updateOrInsert(
                    ['role_id' => $roleIds[$slug], 'menu_id' => $menuId],
                    [
                        'can_view'     => true,
                        'can_create'   => true,
                        'can_edit'     => true,
                        'can_delete'   => true,
                        'can_approval' => true,
                        'updated_at'   => $now,
                    ]
                );
            }
        }

        // B. PJA Reviewer — Hak akses terarah sesuai peran Penanggung Jawab Area
        if (isset($roleIds['pja_reviewer'])) {
            $pjaMatrix = [
                // Dashboard: view statistik observasi
                'fls.dashboard'                  => ['view' => true,  'create' => false, 'edit' => false, 'delete' => false, 'approval' => false],
                // Observasi: view dan buat/edit observasi sendiri (tanpa hapus/approval di listing)
                'fls.field-leadership'           => ['view' => true,  'create' => true,  'edit' => true,  'delete' => false, 'approval' => false],
                // Risk Finding: view dan edit temuan
                'fls.risks'                      => ['view' => true,  'create' => false, 'edit' => true,  'delete' => false, 'approval' => false],
                // Header PJA: view agar submenu dapat diakses di sidebar
                'fls.pja'                        => ['view' => true,  'create' => false, 'edit' => false, 'delete' => false, 'approval' => false],
                // Request Review: view, update rencana tindakan, dan approval/review
                'fls.pja.request-review'         => ['view' => true,  'create' => false, 'edit' => true,  'delete' => false, 'approval' => true],
                // Draft PJA: view, create, dan edit draft observasi
                'fls.pja.draft'                  => ['view' => true,  'create' => true,  'edit' => true,  'delete' => false, 'approval' => false],
                // Approval PJA: view dan approval/review
                'fls.approval-pja'               => ['view' => true,  'create' => false, 'edit' => true,  'delete' => false, 'approval' => true],
                // SAP Achievement: view matriks pencapaian SAP
                'fls.sap'                        => ['view' => true,  'create' => false, 'edit' => false, 'delete' => false, 'approval' => false],
                'fls.sap.matrix'                 => ['view' => true,  'create' => false, 'edit' => false, 'delete' => false, 'approval' => false],
                'fls.sap.kehadiran'              => ['view' => true,  'create' => true,  'edit' => true,  'delete' => false, 'approval' => false],
                'fls.sap.ospek'                  => ['view' => true,  'create' => false, 'edit' => false, 'delete' => false, 'approval' => false],
                'fls.sap.grade'                  => ['view' => false, 'create' => false, 'edit' => false, 'delete' => false, 'approval' => false],
                'fls.sap.setup'                  => ['view' => false, 'create' => false, 'edit' => false, 'delete' => false, 'approval' => false],
                // Master Library: di luar wewenang PJA (khusus Admin / CRS)
                'fls.master'                     => ['view' => false, 'create' => false, 'edit' => false, 'delete' => false, 'approval' => false],
                'fls.master.limit-parameter'     => ['view' => false, 'create' => false, 'edit' => false, 'delete' => false, 'approval' => false],
                'fls.master.jenis-kta-tta'       => ['view' => false, 'create' => false, 'edit' => false, 'delete' => false, 'approval' => false],
                'fls.master.potensi-konsekuensi' => ['view' => false, 'create' => false, 'edit' => false, 'delete' => false, 'approval' => false],
            ];

            foreach ($pjaMatrix as $slug => $perm) {
                if (!isset($menuBySlug[$slug])) continue;
                DB::table('aims_permissions')->updateOrInsert(
                    ['role_id' => $roleIds['pja_reviewer'], 'menu_id' => $menuBySlug[$slug]],
                    [
                        'can_view'     => $perm['view'],
                        'can_create'   => $perm['create'],
                        'can_edit'     => $perm['edit'],
                        'can_delete'   => $perm['delete'],
                        'can_approval' => $perm['approval'],
                        'updated_at'   => $now,
                    ]
                );
            }
        }

        // C. Evaluator OHS — Evaluator & Verifikasi OHS Ops
        if (isset($roleIds['evaluator_ohs'])) {
            $evaluatorMatrix = [
                // Dashboard: view statistik
                'fls.dashboard'                  => ['view' => true,  'create' => false, 'edit' => false, 'delete' => false, 'approval' => false],
                // Observasi: view, create, edit, dan verifikasi/approval
                'fls.field-leadership'           => ['view' => true,  'create' => true,  'edit' => true,  'delete' => false, 'approval' => true],
                // Risk Finding: view, create, edit, dan verifikasi
                'fls.risks'                      => ['view' => true,  'create' => true,  'edit' => true,  'delete' => false, 'approval' => true],
                // Header PJA: view
                'fls.pja'                        => ['view' => true,  'create' => false, 'edit' => false, 'delete' => false, 'approval' => false],
                // Request Review: view, update rencana tindakan, dan approval/review
                'fls.pja.request-review'         => ['view' => true,  'create' => false, 'edit' => true,  'delete' => false, 'approval' => true],
                // Draft PJA: view, create, dan edit draft observasi
                'fls.pja.draft'                  => ['view' => true,  'create' => true,  'edit' => true,  'delete' => false, 'approval' => false],
                // Approval PJA: view, edit, dan approval/review
                'fls.approval-pja'               => ['view' => true,  'create' => false, 'edit' => true,  'delete' => false, 'approval' => true],
                // SAP Achievement: view pencapaian SAP
                'fls.sap'                        => ['view' => true,  'create' => false, 'edit' => false, 'delete' => false, 'approval' => false],
                'fls.sap.matrix'                 => ['view' => true,  'create' => false, 'edit' => false, 'delete' => false, 'approval' => false],
                'fls.sap.kehadiran'              => ['view' => true,  'create' => true,  'edit' => true,  'delete' => false, 'approval' => false],
                'fls.sap.ospek'                  => ['view' => true,  'create' => false, 'edit' => false, 'delete' => false, 'approval' => false],
                'fls.sap.grade'                  => ['view' => false, 'create' => false, 'edit' => false, 'delete' => false, 'approval' => false],
                'fls.sap.setup'                  => ['view' => false, 'create' => false, 'edit' => false, 'delete' => false, 'approval' => false],
                // Master Library: view master data referensi
                'fls.master'                     => ['view' => true,  'create' => false, 'edit' => false, 'delete' => false, 'approval' => false],
                'fls.master.limit-parameter'     => ['view' => true,  'create' => false, 'edit' => false, 'delete' => false, 'approval' => false],
                'fls.master.jenis-kta-tta'       => ['view' => true,  'create' => false, 'edit' => false, 'delete' => false, 'approval' => false],
                'fls.master.potensi-konsekuensi' => ['view' => true,  'create' => false, 'edit' => false, 'delete' => false, 'approval' => false],
            ];

            foreach ($evaluatorMatrix as $slug => $perm) {
                if (!isset($menuBySlug[$slug])) continue;
                DB::table('aims_permissions')->updateOrInsert(
                    ['role_id' => $roleIds['evaluator_ohs'], 'menu_id' => $menuBySlug[$slug]],
                    [
                        'can_view'     => $perm['view'],
                        'can_create'   => $perm['create'],
                        'can_edit'     => $perm['edit'],
                        'can_delete'   => $perm['delete'],
                        'can_approval' => $perm['approval'],
                        'updated_at'   => $now,
                    ]
                );
            }
        }

        // D. Field Leadership Viewer — View only dashboard, observasi, dan SAP
        if (isset($roleIds['fls_viewer'])) {
            $viewerAllowedSlugs = ['fls.dashboard', 'fls.field-leadership', 'fls.risks', 'fls.sap', 'fls.sap.matrix'];
            foreach ($menuDefinitions as $m) {
                if (!isset($menuBySlug[$m['slug']])) continue;
                $canView = in_array($m['slug'], $viewerAllowedSlugs, true);
                DB::table('aims_permissions')->updateOrInsert(
                    ['role_id' => $roleIds['fls_viewer'], 'menu_id' => $menuBySlug[$m['slug']]],
                    [
                        'can_view'     => $canView,
                        'can_create'   => false,
                        'can_edit'     => false,
                        'can_delete'   => false,
                        'can_approval' => false,
                        'updated_at'   => $now,
                    ]
                );
            }
        }

        // 4. TIDAK auto-assign role ke user (pola CSMS).
        //    Assign via backoffice (/admin/role-permissions). Auto-assign massal
        //    membuat sidebar tampil semua untuk semua orang; assign ke superadmin
        //    pun membuat akun super_admin ikut ter-scope (isScopedByModuleRoles).

        // Clear permission cache
        \Cache::flush();

        $this->command?->info('FieldLeadership menu and permissions seeded successfully matching sidebar layout exactly.');
    }
}
