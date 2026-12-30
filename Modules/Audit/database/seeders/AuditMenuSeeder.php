<?php

namespace Modules\Audit\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AuditMenuSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $existing = DB::table('aims_modules')->where('slug', 'audit')->first();
        $moduleId = $existing ? $existing->id : DB::table('aims_modules')->insertGetId([
            'name' => 'Audit SMKP/SMK3/ISO',
            'slug' => 'audit',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('aims_menus')->where('module_id', $moduleId)->delete();
        $menuIds = [];

        $menuIds[] = DB::table('aims_menus')->insertGetId([
            'module_id' => $moduleId, 'parent_id' => null, 'order_by' => 1,
            'name' => 'Dashboard', 'slug' => 'audit.dashboard',
            'created_at' => $now, 'updated_at' => $now,
        ]);

        // Mirror sidebar-smkp (15 items) sebagai parent SMKP + anak per slug route
        $standards = [
            'SMKP' => ['slug' => 'audit.smkp', 'children' => ['plan', 'schedule', 'location', 'method', 'criteria', 'conformance', 'nonconformance', 'fixplan', 'fix', 'report', 'opening', 'closing', 'response', 'reportresult', 'attachment']],
            'SMK3' => ['slug' => 'audit.smk3', 'children' => ['plan', 'schedule', 'criteria', 'conformance', 'nonconformance', 'fixplan', 'fix', 'noticeletter', 'response', 'reportresult', 'opening', 'closing', 'attachment']],
            'ISO45001' => ['slug' => 'audit.iso45001', 'children' => ['plan', 'schedule', 'criteria', 'conformance', 'nonconformance', 'fixplan', 'fix', 'noticeletter', 'response', 'reportresult', 'opening', 'closing', 'attachment']],
            'ISO9001' => ['slug' => 'audit.iso9001', 'children' => ['plan', 'schedule', 'criteria', 'conformance', 'nonconformance', 'fixplan', 'fix', 'noticeletter', 'response', 'reportresult', 'opening', 'closing', 'attachment']],
            'ISO14001' => ['slug' => 'audit.iso14001', 'children' => ['plan', 'schedule', 'criteria', 'conformance', 'nonconformance', 'fixplan', 'fix', 'noticeletter', 'response', 'reportresult', 'opening', 'closing', 'attachment']],
        ];
        $order = 2;
        foreach ($standards as $name => $cfg) {
            $parentId = DB::table('aims_menus')->insertGetId([
                'module_id' => $moduleId, 'parent_id' => null, 'order_by' => $order++,
                'name' => $name, 'slug' => $cfg['slug'],
                'created_at' => $now, 'updated_at' => $now,
            ]);
            $menuIds[] = $parentId;
            $childOrder = 1;
            foreach (['dashboard', ...$cfg['children']] as $child) {
                $menuIds[] = DB::table('aims_menus')->insertGetId([
                    'module_id' => $moduleId, 'parent_id' => $parentId, 'order_by' => $childOrder++,
                    'name' => ucfirst($child), 'slug' => $cfg['slug'] . '.' . $child,
                    'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }

        $menuIds[] = DB::table('aims_menus')->insertGetId([
            'module_id' => $moduleId, 'parent_id' => null, 'order_by' => $order++,
            'name' => 'Master Mandays', 'slug' => 'audit.mandays',
            'created_at' => $now, 'updated_at' => $now,
        ]);
        // Glossary parent persis newaims (dropdown 5 kategori)
        $glossaryParentId = DB::table('aims_menus')->insertGetId([
            'module_id' => $moduleId, 'parent_id' => null, 'order_by' => $order++,
            'name' => 'Glossary', 'slug' => 'audit.glossary',
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $menuIds[] = $glossaryParentId;
        $glossaryOrder = 1;
        foreach (['SMKP' => 'smkp', 'SMK3' => 'smk3', 'ISO45001' => 'iso45001', 'ISO14001' => 'iso14001', 'ISO9001' => 'iso9001'] as $label => $slug) {
            $menuIds[] = DB::table('aims_menus')->insertGetId([
                'module_id' => $moduleId, 'parent_id' => $glossaryParentId, 'order_by' => $glossaryOrder++,
                'name' => $label, 'slug' => 'audit.glossary.' . $slug,
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        $roles = [
            ['name' => 'Audit Admin', 'slug' => 'audit_admin', 'is_system' => true],
            ['name' => 'Lead Auditor', 'slug' => 'audit_lead_auditor', 'is_system' => true],
            ['name' => 'Auditor', 'slug' => 'audit_auditor', 'is_system' => true],
            ['name' => 'Auditee Viewer', 'slug' => 'audit_viewer', 'is_system' => true],
            ['name' => 'System Admin', 'slug' => 'system_admin', 'is_system' => false],
        ];
        $roleIds = [];
        foreach ($roles as $r) {
            $ex = DB::table('aims_roles')->where('module_id', $moduleId)->where('slug', $r['slug'])->first();
            $roleIds[$r['slug']] = $ex ? $ex->id : DB::table('aims_roles')->insertGetId([
                'module_id' => $moduleId, 'name' => $r['name'], 'slug' => $r['slug'],
                'is_system' => $r['is_system'], 'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        foreach (['audit_admin', 'audit_lead_auditor', 'system_admin'] as $slug) {
            foreach ($menuIds as $menuId) {
                DB::table('aims_permissions')->updateOrInsert(
                    ['role_id' => $roleIds[$slug], 'menu_id' => $menuId],
                    ['can_view' => true, 'can_create' => true, 'can_edit' => true, 'can_delete' => true, 'can_approval' => true, 'updated_at' => $now]
                );
            }
        }
        foreach (['audit_auditor'] as $slug) {
            foreach ($menuIds as $menuId) {
                DB::table('aims_permissions')->updateOrInsert(
                    ['role_id' => $roleIds[$slug], 'menu_id' => $menuId],
                    ['can_view' => true, 'can_create' => true, 'can_edit' => true, 'can_delete' => false, 'can_approval' => false, 'updated_at' => $now]
                );
            }
        }
        foreach (['audit_viewer'] as $slug) {
            foreach ($menuIds as $menuId) {
                DB::table('aims_permissions')->updateOrInsert(
                    ['role_id' => $roleIds[$slug], 'menu_id' => $menuId],
                    ['can_view' => true, 'can_create' => false, 'can_edit' => false, 'can_delete' => false, 'can_approval' => false, 'updated_at' => $now]
                );
            }
        }

        \Cache::flush();
        $this->command->info('Audit menu and permissions seeded successfully.');
    }
}
