<?php

namespace App\Http\Middleware;

use App\Helpers\ResponseFormatter;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class AdminMiddleware
{
    /**
     * Memastikan user memiliki hak akses ke backoffice admin dan menu/aksi terkait.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::guard('admin')->user();

        if (! $user) {
            return $request->expectsJson()
                ? ResponseFormatter::error('Unauthenticated.', 401)
                : redirect()->route('admin.login');
        }

        if (! $this->hasBackofficeAccess($user)) {
            Auth::guard('admin')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return $request->expectsJson()
                ? ResponseFormatter::error('Akun Anda tidak memiliki hak akses administrator.', 403)
                : redirect()->route('admin.login')->withErrors(['email' => 'Akun Anda tidak memiliki hak akses administrator.']);
        }

        // Super admin bypass semua pemeriksaan menu
        if ($user->role === 'super_admin') {
            return $next($request);
        }

        // Cek permission per menu untuk non-super_admin
        if (! $this->authorizeMenuAccess($request, $user)) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return ResponseFormatter::error('Unauthorized. Anda tidak memiliki hak akses untuk aksi atau menu ini.', 403);
            }
            abort(403, 'Unauthorized. Anda tidak memiliki akses ke halaman ini.');
        }

        return $next($request);
    }

    private function hasBackofficeAccess($user): bool
    {
        if ($user->role === 'super_admin') {
            return true;
        }

        return DB::table('aims_user_roles')
            ->join('aims_roles', 'aims_user_roles.role_id', '=', 'aims_roles.id')
            ->join('aims_modules', 'aims_roles.module_id', '=', 'aims_modules.id')
            ->join('aims_permissions', 'aims_roles.id', '=', 'aims_permissions.role_id')
            ->where('aims_user_roles.user_id', $user->id)
            ->where('aims_modules.slug', 'backoffice')
            ->where('aims_permissions.can_view', 1)
            ->exists();
    }

    private function authorizeMenuAccess(Request $request, $user): bool
    {
        $menuSlug = $this->resolveMenuSlug($request);
        if (! $menuSlug) {
            return true;
        }

        $action = $this->resolveActionType($request);

        return DB::table('aims_user_roles')
            ->join('aims_roles', 'aims_user_roles.role_id', '=', 'aims_roles.id')
            ->join('aims_modules', 'aims_roles.module_id', '=', 'aims_modules.id')
            ->join('aims_permissions', 'aims_roles.id', '=', 'aims_permissions.role_id')
            ->join('aims_menus', 'aims_permissions.menu_id', '=', 'aims_menus.id')
            ->where('aims_user_roles.user_id', $user->id)
            ->where('aims_modules.slug', 'backoffice')
            ->where('aims_menus.slug', $menuSlug)
            ->where("aims_permissions.{$action}", 1)
            ->exists();
    }

    private function resolveMenuSlug(Request $request): ?string
    {
        $routeName = $request->route()?->getName();
        if ($routeName && str_starts_with($routeName, 'admin.')) {
            $exceptions = [
                'admin.users.template' => 'admin.users',
                'admin.office365.index' => 'admin.office365-settings',
                'admin.office365.authorize' => 'admin.office365-settings',
                'admin.office365.update' => 'admin.office365-settings',
            ];
            return $exceptions[$routeName] ?? $routeName;
        }

        if ($request->is('api/admin/*')) {
            $segments = $request->segments();
            $sub = $segments[2] ?? null;
            if ($sub) {
                return 'admin.' . $sub;
            }
        }

        return null;
    }

    private function resolveActionType(Request $request): string
    {
        $method = $request->method();
        $path = $request->path();

        if (str_ends_with($path, '/delete') || $method === 'DELETE') {
            return 'can_delete';
        }

        if (str_ends_with($path, '/update') || in_array($method, ['PUT', 'PATCH'])) {
            return 'can_edit';
        }

        if ($method === 'POST') {
            return 'can_create';
        }

        return 'can_view';
    }
}

