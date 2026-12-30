<?php

namespace Modules\FieldLeadership\App\Traits;

use Illuminate\Support\Facades\DB;

/**
 * Helper otorisasi untuk modul Field Leadership.
 *
 * Peran:
 * - Maker       : pembuat dokumen (field_leaderships.created_by = users.id atau employees.id)
 * - PJA         : user pada area_managers.user_id yang ditunjuk di dokumen (pja_id/pja_id_new)
 * - CRS/Admin   : pemilik role super_admin/fls_admin pada modul field-leadership
 *                 (konsisten dengan getCrsEmails())
 */
trait AuthorizesFlActions
{
    /**
     * Dapatkan daftar role user aktif khusus modul Field Leadership.
     *
     * @return array<string>
     */
    protected function flUserRoles(): array
    {
        $uid = auth()->id();
        if (!$uid) return [];

        if (!\Illuminate\Support\Facades\Schema::hasTable('aims_user_roles')) {
            return [];
        }

        return DB::table('aims_user_roles as ur')
            ->join('aims_roles as r', 'ur.role_id', '=', 'r.id')
            ->join('aims_modules as m', 'r.module_id', '=', 'm.id')
            ->where('m.slug', 'field-leadership')
            ->where('ur.user_id', $uid)
            ->pluck('r.slug')
            ->toArray();
    }

    /**
     * Cek apakah user adalah System Admin khusus modul Field Leadership
     * (atau master superadmin demo.user16@example.com).
     * Terisolir murni untuk modul Field Leadership, tidak terpengaruh role modul lain.
     */
    protected function flUserIsGlobalAdmin(): bool
    {
        return $this->flUserIsModuleAdmin();
    }

    /**
     * Cek apakah user adalah Super Admin sistem murni (demo.user16@example.com).
     */
    protected function flIsPureSuperAdmin(): bool
    {
        $user = auth()->user();
        if (!$user) return false;
        if (str_starts_with($user->email ?? '', 'superadmin@') || ($user->username ?? '') === 'superadmin') {
            return true;
        }
        if (!\Illuminate\Support\Facades\Schema::hasTable('aims_user_roles') && in_array($user->role ?? null, ['super_admin', 'system_admin'])) {
            return true;
        }
        return false;
    }

    /**
     * Memeriksa apakah user berhak melihat seluruh data observasi.
     * Role yang dapat melihat semua:
     * - CRS Reviewer (crs_reviewer)
     * - Evaluator OHS (evaluator_ohs)
     * - Module System Admin (system_admin, super_admin, fls_admin, field_leadership_admin)
     * - Super Admin sistem murni
     */
    protected function flUserCanViewAll(): bool
    {
        $uid = auth()->id();
        if (!$uid) return false;

        if ($this->flIsPureSuperAdmin()) {
            return true;
        }

        $userRoles = $this->flUserRoles();
        return (bool) array_intersect($userRoles, [
            'crs_reviewer',
            'evaluator_ohs',
            'system_admin',
            'super_admin',
            'fls_admin',
            'field_leadership_admin',
            'field_leadership_crs',
        ]);
    }

    protected function flUserIsModuleAdmin(): bool
    {
        $uid = auth()->id();
        if (!$uid) return false;

        if ($this->flIsPureSuperAdmin()) {
            return true;
        }

        $userRoles = $this->flUserRoles();
        return (bool) array_intersect($userRoles, ['super_admin', 'fls_admin', 'field_leadership_admin', 'system_admin']);
    }

    /**
     * CRS / Evaluator OHS Ops: pemilik role super_admin, fls_admin, field_leadership_crs, evaluator_ohs, atau crs_reviewer.
     */
    protected function flUserIsCrs(): bool
    {
        $uid = auth()->id();
        if (!$uid) return false;

        if ($this->flUserIsGlobalAdmin() || $this->flIsPureSuperAdmin()) {
            return true;
        }

        $userRoles = $this->flUserRoles();
        return (bool) array_intersect($userRoles, [
            'super_admin',
            'fls_admin',
            'field_leadership_crs',
            'evaluator_ohs',
            'crs_reviewer',
            'system_admin',
        ]);
    }

    protected function flUserIsCreator(object $fl): bool
    {
        $uid = auth()->id();
        if (!$uid) return false;

        if ((string) $fl->created_by === (string) $uid) return true;

        $employeeId = auth()->user()?->employee_id;

        return $employeeId && (string) $fl->created_by === (string) $employeeId;
    }

    protected function flUserIsAssignedPja(object $fl): bool
    {
        $uid = auth()->id();
        if (!$uid) return false;

        $pjaId = $fl->pja_id_new ?: ($fl->pja_id ?? null);
        if (!$pjaId) return false;

        return DB::table('area_managers')
            ->where('id', $pjaId)
            ->where('user_id', $uid)
            ->exists();
    }

    /**
     * Memeriksa apakah user saat ini memiliki hak akses can_approval di modul Field Leadership.
     */
    protected function flUserHasApprovalPermission(): bool
    {
        $uid = auth()->id();
        if (!$uid) return false;

        if ($this->flIsPureSuperAdmin()) {
            return true;
        }

        return DB::table('aims_user_roles as ur')
            ->join('aims_roles as r', 'ur.role_id', '=', 'r.id')
            ->join('aims_permissions as p', 'r.id', '=', 'p.role_id')
            ->join('aims_modules as m', 'r.module_id', '=', 'm.id')
            ->where('m.slug', 'field-leadership')
            ->where('ur.user_id', $uid)
            ->where('p.can_approval', 1)
            ->exists();
    }

    /**
     * Hanya PJA yang ditugaskan pada dokumen observasi ini yang memiliki hak akses can_approval,
     * atau admin modul Field Leadership (system_admin, fls_admin, super_admin).
     */
    protected function flCanPjaReview(object $fl): bool
    {
        if ($this->flUserIsModuleAdmin()) {
            return true;
        }

        return $this->flUserIsAssignedPja($fl) && $this->flUserHasApprovalPermission();
    }

    /**
     * Memeriksa apakah user saat ini berhak melakukan approval pada dokumen observasi spesifik ini.
     * - 'On Review PJA': HANYA PJA yang ditugaskan yang berhak.
     * - 'Pending CRS', 'Pending Verifikasi', 'On Review CRS': HANYA Evaluator OHS Ops (CRS).
     * - 'Closed', 'Not Followed Up', 'Open', 'Draft': tidak ada tahap approval aktif.
     */
    protected function flCanApproveObservation(object $fl): bool
    {
        if ($fl->status === 'On Review PJA') {
            return $this->flCanPjaReview($fl);
        }

        if (in_array($fl->status, ['Pending CRS', 'Pending Verifikasi', 'On Review CRS'])) {
            return $this->flUserIsCrs();
        }

        if (in_array($fl->status, ['Closed', 'Not Followed Up', 'Open', 'Draft'])) {
            return false;
        }

        return $this->flUserHasApprovalPermission();
    }

    /**
     * Hak mengedit form observasi:
     * - Maker: status Draft atau Open saja.
     * - Admin modul: selama dokumen belum Closed atau Not Followed Up.
     */
    protected function flCanEditObservation(object $fl): bool
    {
        if (in_array($fl->status, ['Closed', 'Not Followed Up'])) {
            return false;
        }

        if ($this->flUserIsModuleAdmin()) {
            return true;
        }

        if ($this->flUserIsCreator($fl)) {
            return in_array($fl->status, ['Draft', 'Open']);
        }

        return false;
    }

    /**
     * Boleh melihat/mengubah isi dokumen: maker, PJA yang ditugaskan, admin modul, atau Evaluator OHS Ops.
     */
    protected function flCanManage(object $fl): bool
    {
        return $this->flUserIsCreator($fl)
            || $this->flUserIsAssignedPja($fl)
            || $this->flUserIsModuleAdmin()
            || $this->flUserIsCrs();
    }

    /**
     * Resolve user PJA dari area_managers (fl.pja_id merujuk ke area_managers,
     * BUKAN users). Mengembalikan null bila tidak ditemukan / tanpa email.
     */
    protected function flPjaUser(?string $pjaId): ?object
    {
        if (!$pjaId) return null;

        return DB::table('area_managers as am')
            ->join('users as u', 'am.user_id', '=', 'u.id')
            ->where('am.id', $pjaId)
            ->select('u.*')
            ->first();
    }

    /**
     * Dapatkan ID area_managers yang terhubung ke user yang sedang login.
     *
     * @return array<string>
     */
    protected function flUserAmIds(): array
    {
        $uid = auth()->id();
        if (!$uid) return [];

        return DB::table('area_managers')
            ->where('user_id', $uid)
            ->pluck('id')
            ->toArray();
    }

    /**
     * Cek apakah user adalah PJA (terdaftar di area_managers atau memiliki role pja_reviewer).
     */
    protected function flUserIsPjaRoleOrAm(): bool
    {
        $uid = auth()->id();
        if (!$uid) return false;

        if (!empty($this->flUserAmIds())) {
            return true;
        }

        return DB::table('aims_user_roles as ur')
            ->join('aims_roles as r', 'ur.role_id', '=', 'r.id')
            ->join('aims_modules as m', 'r.module_id', '=', 'm.id')
            ->where('m.slug', 'field-leadership')
            ->where('ur.user_id', $uid)
            ->where('r.slug', 'pja_reviewer')
            ->exists();
    }

    /**
     * Terapkan scope visibilitas observasi pada query field_leaderships.
     * Aturan:
     * - Role CRS Reviewer, Evaluator OHS, dan System Admin: dapat melihat SEMUA data.
     * - Role PJA Reviewer (Area Manager): dapat melihat dokumen yang ditugaskan kepadanya
     *   (pja_id / pja_id_new) ATAU dokumen yang dibuat oleh dirinya sendiri.
     * - Role Field Leadership (Maker): HANYA dapat melihat dokumen yang dibuat oleh dirinya sendiri (created_by).
     */
    protected function flApplyObservationScope($query): void
    {
        $user = auth()->user();
        if (!$user) return;

        // CRS Reviewer, Evaluator OHS, dan System Admin boleh melihat semua data
        if ($this->flUserCanViewAll()) {
            return;
        }

        $uid        = $user->id;
        $employeeId = $user->employee_id
            ?? DB::table('employees')->where('user_id', $uid)->value('id');
        $userAmIds  = $this->flUserAmIds();
        $isPja      = $this->flUserIsPjaRoleOrAm();

        if ($isPja) {
            $query->where(function ($q) use ($userAmIds, $uid, $employeeId) {
                if (!empty($userAmIds)) {
                    $q->whereIn('fl.pja_id_new', $userAmIds)
                      ->orWhere(function ($sub) use ($userAmIds) {
                          $sub->whereNull('fl.pja_id_new')
                              ->whereIn('fl.pja_id', $userAmIds);
                      });
                } else {
                    $q->whereRaw('0 = 1');
                }
                if ($uid) {
                    $q->orWhere('fl.created_by', (string) $uid);
                    if ($employeeId) {
                        $q->orWhere('fl.created_by', (string) $employeeId);
                    }
                }
            });
            return;
        }

        // Pengguna Field Leadership standar hanya bisa melihat dokumen ciptaannya sendiri
        $query->where(function ($q) use ($uid, $employeeId) {
            $q->where('fl.created_by', (string) $uid);
            if ($employeeId) {
                $q->orWhere('fl.created_by', (string) $employeeId);
            }
        });
    }

    /**
     * Alias backward compatibility untuk flApplyObservationScope.
     */
    protected function flApplyPjaScope($query): void
    {
        $this->flApplyObservationScope($query);
    }

    /**
     * Cek apakah user boleh melihat detail observasi.
     * - Role CRS Reviewer, Evaluator OHS, Admin: boleh melihat semua dokumen.
     * - Creator: selalu boleh melihat dokumennya sendiri.
     * - Assigned PJA: boleh melihat dokumen yang ditugaskan kepadanya.
     * - User Field Leadership lain: tidak boleh melihat dokumen orang lain.
     */
    protected function flCanViewObservation(object $fl): bool
    {
        if ($this->flUserCanViewAll()) {
            return true;
        }

        if ($this->flUserIsCreator($fl)) {
            return true;
        }

        if ($this->flUserIsAssignedPja($fl)) {
            return true;
        }

        return false;
    }

    /**
     * Dapatkan department_id milik user yang sedang aktif.
     * Mengambil dari users.department_id atau dari employees.department_id.
     */
    protected function flUserDepartmentId(): ?string
    {
        $user = auth()->user();
        if (!$user) return null;

        if (!empty($user->department_id)) {
            return (string) $user->department_id;
        }

        $empDept = DB::table('employees')
            ->where('user_id', $user->id)
            ->value('department_id');

        return $empDept ? (string) $empDept : null;
    }

    /**
     * Terapkan pembatasan cakupan departemen pada query SAP (Matrix, Kehadiran, Realisasi).
     * - System Admin (global admin): bebas melihat semua departemen atau memfilter departemen manapun.
     * - Non-System Admin (user/employee biasa): HANYA BISA melihat data departemennya sendiri.
     *
     * @param \Illuminate\Database\Query\Builder|\Illuminate\Database\Eloquent\Builder $query
     * @param array $requestedDeptIds
     * @param string $deptColumn
     * @return void
     */
    protected function flApplySapDepartmentScope($query, array $requestedDeptIds = [], string $deptColumn = 'e.department_id'): void
    {
        // Jika user adalah System Admin / Global Admin, izinkan melihat semua atau sesuai filter yang diminta
        if ($this->flUserIsGlobalAdmin()) {
            if (!empty($requestedDeptIds)) {
                $query->whereIn($deptColumn, $requestedDeptIds);
            }
            return;
        }

        // Untuk user non-system admin, wajib dibatasi ke departemen miliknya
        $userDeptId = $this->flUserDepartmentId();

        if ($userDeptId) {
            // Jika user mengirimkan filter departemen, pastikan hanya departemen miliknya yang diizinkan
            if (!empty($requestedDeptIds)) {
                if (in_array($userDeptId, $requestedDeptIds)) {
                    $query->where($deptColumn, $userDeptId);
                } else {
                    // Mencoba memfilter departemen lain yang bukan miliknya -> kosongkan hasil
                    $query->whereRaw('0 = 1');
                }
            } else {
                $query->where($deptColumn, $userDeptId);
            }
        } else {
            // User tidak memiliki asosiasi departemen sama sekali -> tidak boleh melihat data siapa pun
            $query->whereRaw('0 = 1');
        }
    }
}
