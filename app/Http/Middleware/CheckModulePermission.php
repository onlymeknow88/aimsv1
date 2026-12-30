<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckModulePermission
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @param  string  $moduleSlug  slug of the module (e.g. 'document-system')
     * @param  string|null  $permissionType  action permission (can_view, can_create, can_edit, can_delete, can_approval)
     * @param  string|null  $menuSlug  slug of the specific menu inside the module
     */
    public function handle(Request $request, Closure $next, string $moduleSlug, ?string $permissionType = 'can_view', ?string $menuSlug = null): Response
    {
        $user = $request->user() ?? Auth::guard('admin')->user() ?? Auth::guard('web')->user();

        // 1. Check if user is authenticated
        if (!$user) {
            return redirect()->route('login');
        }

        // 2. Super admin sistem murni (demo.user16@example.com) dapat bypass access.
        // Jangan bypass hanya karena user->role == 'system_admin' yang belum tentu punya hak di modul ini.
        $isPureMasterSuperAdmin = ($user->email === 'demo.user16@example.com' || ($user->username ?? '') === 'superadmin');
        if ($isPureMasterSuperAdmin) {
            return $next($request);
        }

        // 3. Query RBAC permissions checking aims_user_roles, aims_roles, aims_modules, aims_menus, aims_permissions
        $hasPermission = \Cache::remember("user.{$user->id}.perms.{$moduleSlug}.{$menuSlug}.{$permissionType}", 60, function () use ($user, $moduleSlug, $menuSlug, $permissionType) {
            // Check if user has system_admin or super_admin role SPECIFICALLY for this module
            // Untuk field-leadership, role admin modul tetap mengikuti matriks aims_permissions.
            $isModuleAdmin = $moduleSlug !== 'field-leadership' && \DB::table('aims_user_roles')
                ->join('aims_roles', 'aims_user_roles.role_id', '=', 'aims_roles.id')
                ->join('aims_modules', 'aims_roles.module_id', '=', 'aims_modules.id')
                ->where('aims_user_roles.user_id', $user->id)
                ->where('aims_modules.slug', $moduleSlug)
                ->whereIn('aims_roles.slug', ['system_admin', 'super_admin', 'fls_admin'])
                ->exists();
            if ($isModuleAdmin) {
                return true;
            }

            // Khusus approval di document-system: role approval_dc_ims, approval_crs, approval_pja memiliki hak approval
            if ($moduleSlug === 'document-system' && $permissionType === 'can_approval') {
                $hasApprovalRole = \DB::table('aims_user_roles')
                    ->join('aims_roles', 'aims_user_roles.role_id', '=', 'aims_roles.id')
                    ->join('aims_modules', 'aims_roles.module_id', '=', 'aims_modules.id')
                    ->where('aims_user_roles.user_id', $user->id)
                    ->where('aims_modules.slug', $moduleSlug)
                    ->whereIn('aims_roles.slug', ['approval_dc_ims', 'approval_crs', 'approval_pja'])
                    ->exists();
                if ($hasApprovalRole) {
                    return true;
                }
            }

            $query = \DB::table('aims_user_roles')
                ->join('aims_roles', 'aims_user_roles.role_id', '=', 'aims_roles.id')
                ->join('aims_modules', 'aims_roles.module_id', '=', 'aims_modules.id')
                ->join('aims_permissions', 'aims_roles.id', '=', 'aims_permissions.role_id')
                ->join('aims_menus', 'aims_permissions.menu_id', '=', 'aims_menus.id')
                ->where('aims_user_roles.user_id', $user->id)
                ->where('aims_modules.slug', $moduleSlug);

            if ($menuSlug) {
                $menuSlugs = array_map('trim', explode('|', str_replace(',', '|', $menuSlug)));
                $query->where(function ($sub) use ($menuSlugs, $permissionType) {
                    $sub->whereIn('aims_menus.slug', $menuSlugs);
                    // Bila mengecek can_approval, izinkan bila user memiliki can_approval di menu alur dokumen manapun
                    if ($permissionType === 'can_approval') {
                        $sub->orWhereIn('aims_menus.slug', ['doc.approval', 'doc.ongoing', 'doc.maker', 'doc', 'doc.jsa.approval', 'doc.jsa']);
                    }
                });
            }

            // check column boolean e.g. can_view = 1 or compound can_edit|can_create
            if ($permissionType) {
                $permCols = array_map('trim', explode('|', str_replace(',', '|', $permissionType)));
                $query->where(function ($sub) use ($permCols) {
                    foreach ($permCols as $col) {
                        $sub->orWhere("aims_permissions.{$col}", 1);
                    }
                });
            }

            return $query->exists();
        });

        if (!$hasPermission) {
            abort(403, 'Unauthorized. Anda tidak memiliki akses untuk modul atau aksi ini.');
        }

        return $next($request);
    }
}
