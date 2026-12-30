<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = \Illuminate\Support\Facades\Auth::guard('admin')->user() ?? $request->user();
        $allowedModules = [];

        if ($user) {
            $unscopedAdmin = method_exists($user, 'isScopedByModuleRoles')
                ? ($user->isSystemAdmin() && !$user->isScopedByModuleRoles())
                : (isset($user->role) && $user->role === 'super_admin');
            if ($unscopedAdmin) {
                $allowedModules = ['*'];
            } else {
                $allowedModules = \DB::table('aims_user_roles')
                    ->join('aims_roles', 'aims_user_roles.role_id', '=', 'aims_roles.id')
                    ->join('aims_modules', 'aims_roles.module_id', '=', 'aims_modules.id')
                    ->join('aims_permissions', 'aims_roles.id', '=', 'aims_permissions.role_id')
                    ->where('aims_user_roles.user_id', $user->id)
                    ->where('aims_permissions.can_view', 1)
                    ->distinct()
                    ->pluck('aims_modules.slug')
                    ->toArray();
            }
        }

        // FLS menus, permissions & roles — hanya di-load untuk halaman field-leadership,
        // terisolir khusus modul field-leadership
        $flsMenus = [];
        $flsPermissions = [];
        $flsRoles = [];
        if ($request->is('field-leadership*') && $user) {
            $flsMenus = $this->visibleModuleMenus('field-leadership', $user);
            $flsPermissions = $this->modulePermissions('field-leadership', $user);
            $flsRoles = \DB::table('aims_user_roles')
                ->join('aims_roles', 'aims_user_roles.role_id', '=', 'aims_roles.id')
                ->join('aims_modules', 'aims_roles.module_id', '=', 'aims_modules.id')
                ->where('aims_user_roles.user_id', $user->id)
                ->where('aims_modules.slug', 'field-leadership')
                ->pluck('aims_roles.slug')
                ->toArray();
        }

        // CSMS menus — hanya di-load untuk halaman csms, difilter permission
        $csmsMenus = [];
        if ($request->is('csms*') && $user) {
            $csmsMenus = $this->visibleModuleMenus('csms', $user);
        }

        // PICA menus, permissions & roles — hanya di-load untuk halaman pica,
        // terisolir khusus modul pica
        $picaMenus = [];
        $picaPermissions = [];
        $picaRoles = [];
        if ($request->is('pica*') && $user) {
            $picaMenus = $this->visibleModuleMenus('pica', $user);
            $picaPermissions = $this->modulePermissions('pica', $user);
            $picaRoles = \DB::table('aims_user_roles')
                ->join('aims_roles', 'aims_user_roles.role_id', '=', 'aims_roles.id')
                ->join('aims_modules', 'aims_roles.module_id', '=', 'aims_modules.id')
                ->where('aims_user_roles.user_id', $user->id)
                ->where('aims_modules.slug', 'pica')
                ->pluck('aims_roles.slug')
                ->toArray();
        }

        // Audit menus — hanya di-load untuk halaman audit, difilter permission
        $auditMenus = [];
        if ($request->is('audit*') && $user) {
            $auditMenus = $this->visibleModuleMenus('audit', $user);
        }

        // KO menus — hanya di-load untuk halaman ko, difilter permission
        $koMenus = [];
        if ($request->is('ko*') && $user) {
            $koMenus = $this->visibleModuleMenus('ko', $user);
        }

        // Document System menus & permissions — hanya di-load untuk halaman document-system
        $dsMenus = [];
        $dsPermissions = [];
        $dsRoles = [];
        if ($request->is('document-system*') && $user) {
            $dsMenus = $this->visibleModuleMenus('document-system', $user);
            $dsPermissions = $this->modulePermissions('document-system', $user);
            $dsRoles = \DB::table('aims_user_roles')
                ->join('aims_roles', 'aims_user_roles.role_id', '=', 'aims_roles.id')
                ->join('aims_modules', 'aims_roles.module_id', '=', 'aims_modules.id')
                ->where('aims_user_roles.user_id', $user->id)
                ->where('aims_modules.slug', 'document-system')
                ->pluck('aims_roles.slug')
                ->toArray();

            $isMasterAdmin = ($user->email === 'demo.user16@example.com' || ($user->username ?? '') === 'superadmin');
            if ($isMasterAdmin && !in_array('system_admin', $dsRoles)) {
                $dsRoles[] = 'system_admin';
            }
        }

        // Dashboard Portal menus, permissions & roles — hanya di-load untuk halaman dashboard-portal,
        // terisolir khusus modul dashboard-portal
        $dpMenus = [];
        $dpPermissions = [];
        $dpRoles = [];
        if ($request->is('dashboard-portal*') && $user) {
            $dpMenus = $this->visibleModuleMenus('dashboard-portal', $user);
            $dpPermissions = $this->modulePermissions('dashboard-portal', $user);
            $dpRoles = \DB::table('aims_user_roles')
                ->join('aims_roles', 'aims_user_roles.role_id', '=', 'aims_roles.id')
                ->join('aims_modules', 'aims_roles.module_id', '=', 'aims_modules.id')
                ->where('aims_user_roles.user_id', $user->id)
                ->where('aims_modules.slug', 'dashboard-portal')
                ->pluck('aims_roles.slug')
                ->toArray();
        }

        // CoE menus & permissions — hanya di-load untuk halaman coe
        $coeMenus = [];
        $coePermissions = [];
        if ($request->is('coe*') && $user) {
            $coeMenus = $this->visibleModuleMenus('calender-of-event-coe', $user);
            $coePermissions = $this->modulePermissions('calender-of-event-coe', $user);
        }

        // Backoffice Admin menus & permissions — hanya di-load untuk halaman admin
        $adminMenus = [];
        $adminPermissions = [];
        if ($request->is('admin*') && $user) {
            $adminMenus = $this->visibleModuleMenus('backoffice', $user);
            $adminPermissions = $this->modulePermissions('backoffice', $user);
        }

        // Isolir auth.roles per modul aktif sehingga role dari modul lain tidak bocor ke frontend
        $activeModuleSlug = null;
        if ($request->is('field-leadership*')) {
            $activeModuleSlug = 'field-leadership';
        } elseif ($request->is('document-system*')) {
            $activeModuleSlug = 'document-system';
        } elseif ($request->is('pica*')) {
            $activeModuleSlug = 'pica';
        } elseif ($request->is('dashboard-portal*')) {
            $activeModuleSlug = 'dashboard-portal';
        } elseif ($request->is('csms*')) {
            $activeModuleSlug = 'csms';
        } elseif ($request->is('audit*')) {
            $activeModuleSlug = 'audit';
        } elseif ($request->is('ko*')) {
            $activeModuleSlug = 'ko';
        } elseif ($request->is('coe*')) {
            $activeModuleSlug = 'calender-of-event-coe';
        } elseif ($request->is('admin*')) {
            $activeModuleSlug = 'backoffice';
        }

        $isolatedRoles = [];
        if ($user) {
            $rolesQuery = \DB::table('aims_user_roles')
                ->join('aims_roles', 'aims_user_roles.role_id', '=', 'aims_roles.id');
            if ($activeModuleSlug) {
                $rolesQuery->join('aims_modules', 'aims_roles.module_id', '=', 'aims_modules.id')
                    ->where('aims_modules.slug', $activeModuleSlug);
            }
            $isolatedRoles = $rolesQuery->where('aims_user_roles.user_id', $user->id)
                ->pluck('aims_roles.slug')
                ->toArray();

            // Jika user adalah master super admin (demo.user16@example.com), pastikan super_admin disertakan
            if ($user->email === 'demo.user16@example.com' || ($user->username ?? '') === 'superadmin') {
                if (!in_array('super_admin', $isolatedRoles)) {
                    $isolatedRoles[] = 'super_admin';
                }
            }
        }

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user,
                'modules' => $allowedModules,
                'roles' => $isolatedRoles,
            ],
            'flsMenus'          => $flsMenus,
            'flsPermissions'    => $flsPermissions,
            'flsRoles'          => $flsRoles,
            'csmsMenus'         => $csmsMenus,
            'picaMenus'         => $picaMenus,
            'picaPermissions'   => $picaPermissions,
            'picaRoles'         => $picaRoles,
            'auditMenus'        => $auditMenus,
            'koMenus'           => $koMenus,
            'dsMenus'           => $dsMenus,
            'dsPermissions'     => $dsPermissions,
            'dsRoles'           => $dsRoles,
            'dpMenus'           => $dpMenus,
            'dpPermissions'     => $dpPermissions,
            'dpRoles'           => $dpRoles,
            'coeMenus'          => $coeMenus,
            'coePermissions'    => $coePermissions,
            'adminMenus'        => $adminMenus,
            'adminPermissions'  => $adminPermissions,
            'microsoftLoginUrl'        => env('MICROSOFT_LOGIN_URL'),
            'microsoftRedirectEnabled' => app()->environment('production'),
        ];
    }

    /**
     * Menu modul yang boleh dilihat user (filter can_view).
     * Super admin / system admin melihat semua menu.
     * Parent menu dari child yang diizinkan ikut disertakan agar dropdown tampil.
     */
    private function visibleModuleMenus(string $moduleSlug, $user): array
    {
        $moduleId = \DB::table('aims_modules')->where('slug', $moduleSlug)->value('id');
        if (!$moduleId || !$user) {
            return [];
        }

        $isPureMasterAdmin = ($user->email === 'demo.user16@example.com' || ($user->username ?? '') === 'superadmin');
        // Untuk field-leadership, role admin modul tetap mengikuti matriks aims_permissions
        // agar perubahan checkbox di Role Permission (termasuk uncheck menu) langsung berlaku.
        $isModuleAdmin = $isPureMasterAdmin || ($moduleSlug !== 'field-leadership' && \DB::table('aims_user_roles')
            ->join('aims_roles', 'aims_user_roles.role_id', '=', 'aims_roles.id')
            ->where('aims_user_roles.user_id', $user->id)
            ->where('aims_roles.module_id', $moduleId)
            ->whereIn('aims_roles.slug', ['system_admin', 'super_admin', 'fls_admin'])
            ->exists());
        if ($isModuleAdmin) {
            return \DB::table('aims_menus')
                ->where('module_id', $moduleId)
                ->orderBy('parent_id')
                ->orderBy('order_by')
                ->get()
                ->toArray();
        }

        $allowedMenuIds = \DB::table('aims_user_roles')
            ->join('aims_roles', 'aims_user_roles.role_id', '=', 'aims_roles.id')
            ->join('aims_permissions', 'aims_roles.id', '=', 'aims_permissions.role_id')
            ->where('aims_user_roles.user_id', $user->id)
            ->where('aims_roles.module_id', $moduleId)
            ->where('aims_permissions.can_view', 1)
            ->distinct()
            ->pluck('aims_permissions.menu_id')
            ->toArray();

        if (empty($allowedMenuIds)) {
            return [];
        }

        $parentIds = \DB::table('aims_menus')
            ->whereIn('id', $allowedMenuIds)
            ->pluck('parent_id')
            ->filter()
            ->unique()
            ->toArray();

        return \DB::table('aims_menus')
            ->where('module_id', $moduleId)
            ->whereIn('id', array_unique(array_merge($allowedMenuIds, $parentIds)))
            ->orderBy('parent_id')
            ->orderBy('order_by')
            ->get()
            ->toArray();
    }

    /**
     * Map permission user per slug menu pada modul (can_view, can_create, can_edit, can_delete, can_approval).
     */
    private function modulePermissions(string $moduleSlug, $user): array
    {
        $moduleId = \DB::table('aims_modules')->where('slug', $moduleSlug)->value('id');
        if (!$moduleId || !$user) {
            return [];
        }

        $isPureMasterAdmin = ($user->email === 'demo.user16@example.com' || ($user->username ?? '') === 'superadmin');
        // Untuk field-leadership, role admin modul tetap mengikuti matriks aims_permissions
        // agar perubahan checkbox di Role Permission (termasuk uncheck menu) langsung berlaku.
        $isModuleAdmin = $isPureMasterAdmin || ($moduleSlug !== 'field-leadership' && \DB::table('aims_user_roles')
            ->join('aims_roles', 'aims_user_roles.role_id', '=', 'aims_roles.id')
            ->where('aims_user_roles.user_id', $user->id)
            ->where('aims_roles.module_id', $moduleId)
            ->whereIn('aims_roles.slug', ['system_admin', 'super_admin', 'fls_admin'])
            ->exists());

        $menus = \DB::table('aims_menus')->where('module_id', $moduleId)->get();
        $perms = [];

        if ($isModuleAdmin) {
            foreach ($menus as $m) {
                $perms[$m->slug] = [
                    'can_view'     => true,
                    'can_create'   => true,
                    'can_edit'     => true,
                    'can_delete'   => true,
                    'can_approval' => true,
                ];
            }
            return $perms;
        }

        $userPerms = \DB::table('aims_user_roles')
            ->join('aims_roles', 'aims_user_roles.role_id', '=', 'aims_roles.id')
            ->join('aims_permissions', 'aims_roles.id', '=', 'aims_permissions.role_id')
            ->join('aims_menus', 'aims_permissions.menu_id', '=', 'aims_menus.id')
            ->where('aims_user_roles.user_id', $user->id)
            ->where('aims_roles.module_id', $moduleId)
            ->select(
                'aims_menus.slug',
                \DB::raw('MAX(aims_permissions.can_view) as can_view'),
                \DB::raw('MAX(aims_permissions.can_create) as can_create'),
                \DB::raw('MAX(aims_permissions.can_edit) as can_edit'),
                \DB::raw('MAX(aims_permissions.can_delete) as can_delete'),
                \DB::raw('MAX(aims_permissions.can_approval) as can_approval')
            )
            ->groupBy('aims_menus.slug')
            ->get();

        foreach ($userPerms as $up) {
            $perms[$up->slug] = [
                'can_view'     => (bool) $up->can_view,
                'can_create'   => (bool) $up->can_create,
                'can_edit'     => (bool) $up->can_edit,
                'can_delete'   => (bool) $up->can_delete,
                'can_approval' => (bool) $up->can_approval,
            ];
        }

        return $perms;
    }
}
