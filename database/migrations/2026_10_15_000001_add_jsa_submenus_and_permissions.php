<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $moduleId = DB::table('aims_modules')->where('slug', 'document-system')->value('id') ?? 1;
        $jsaParent = DB::table('aims_menus')->where('module_id', $moduleId)->where('slug', 'jsa')->first();
        if (!$jsaParent) {
            return;
        }

        // 1. Insert JSA On Review menu
        $ongoingMenu = DB::table('aims_menus')->where('module_id', $moduleId)->where('slug', 'doc.jsa.ongoing')->first();
        if (!$ongoingMenu) {
            $ongoingMenuId = DB::table('aims_menus')->insertGetId([
                'module_id'   => $moduleId,
                'parent_id'   => $jsaParent->id,
                'order_by'    => 10,
                'name'        => 'JSA On Review',
                'slug'        => 'doc.jsa.ongoing',
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);
        } else {
            $ongoingMenuId = $ongoingMenu->id;
        }

        // 2. Insert Approval JSA menu
        $approvalMenu = DB::table('aims_menus')->where('module_id', $moduleId)->where('slug', 'doc.jsa.approval')->first();
        if (!$approvalMenu) {
            $approvalMenuId = DB::table('aims_menus')->insertGetId([
                'module_id'   => $moduleId,
                'parent_id'   => $jsaParent->id,
                'order_by'    => 11,
                'name'        => 'Approval JSA',
                'slug'        => 'doc.jsa.approval',
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);
        } else {
            $approvalMenuId = $approvalMenu->id;
        }

        // 3. Update order_by for obsolete & draft JSA
        DB::table('aims_menus')->where('module_id', $moduleId)->where('slug', 'doc.jsa.obsolete')->update(['order_by' => 12]);
        DB::table('aims_menus')->where('module_id', $moduleId)->where('slug', 'doc.jsa.draft')->update(['order_by' => 13]);

        // 4. Duplicate permissions from doc.ongoing (menu_id: 7) to doc.jsa.ongoing
        $docOngoingMenu = DB::table('aims_menus')->where('module_id', $moduleId)->where('slug', 'doc.ongoing')->first();
        if ($docOngoingMenu) {
            $ongoingPerms = DB::table('aims_permissions')->where('menu_id', $docOngoingMenu->id)->get();
            foreach ($ongoingPerms as $perm) {
                DB::table('aims_permissions')->updateOrInsert(
                    ['role_id' => $perm->role_id, 'menu_id' => $ongoingMenuId],
                    [
                        'can_view'     => $perm->can_view,
                        'can_create'   => $perm->can_create,
                        'can_edit'     => $perm->can_edit,
                        'can_delete'   => $perm->can_delete,
                        'can_approval' => $perm->can_approval,
                        'updated_at'   => now(),
                    ]
                );
            }
        }

        // 5. Duplicate permissions from doc.approval (menu_id: 10) to doc.jsa.approval
        $docApprovalMenu = DB::table('aims_menus')->where('module_id', $moduleId)->where('slug', 'doc.approval')->first();
        if ($docApprovalMenu) {
            $approvalPerms = DB::table('aims_permissions')->where('menu_id', $docApprovalMenu->id)->get();
            foreach ($approvalPerms as $perm) {
                DB::table('aims_permissions')->updateOrInsert(
                    ['role_id' => $perm->role_id, 'menu_id' => $approvalMenuId],
                    [
                        'can_view'     => $perm->can_view,
                        'can_create'   => $perm->can_create,
                        'can_edit'     => $perm->can_edit,
                        'can_delete'   => $perm->can_delete,
                        'can_approval' => $perm->can_approval,
                        'updated_at'   => now(),
                    ]
                );
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $moduleId = DB::table('aims_modules')->where('slug', 'document-system')->value('id') ?? 1;

        $menuIds = DB::table('aims_menus')
            ->where('module_id', $moduleId)
            ->whereIn('slug', ['doc.jsa.ongoing', 'doc.jsa.approval'])
            ->pluck('id');

        if ($menuIds->isNotEmpty()) {
            DB::table('aims_permissions')->whereIn('menu_id', $menuIds)->delete();
            DB::table('aims_menus')->whereIn('id', $menuIds)->delete();
        }

        DB::table('aims_menus')->where('module_id', $moduleId)->where('slug', 'doc.jsa.obsolete')->update(['order_by' => 10]);
        DB::table('aims_menus')->where('module_id', $moduleId)->where('slug', 'doc.jsa.draft')->update(['order_by' => 11]);
    }
};
