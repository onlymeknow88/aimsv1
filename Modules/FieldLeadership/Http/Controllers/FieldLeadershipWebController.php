<?php

namespace Modules\FieldLeadership\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Modules\FieldLeadership\App\Traits\AuthorizesFlActions;

class FieldLeadershipWebController extends Controller
{
    use AuthorizesFlActions;
    /**
     * Dashboard utama modul Field Leadership.
     */
    public function index()
    {
        $baseQuery = DB::table('field_leaderships as fl');
        // Scope observasi tidak diterapkan pada widget ringkasan dashboard agar terbuka untuk semua user seperti Document System
        // $this->flApplyObservationScope($baseQuery);

        $stats = [
            'total'       => (clone $baseQuery)->count(),
            'open'        => (clone $baseQuery)->where('fl.status', 'Open')->count(),
            'closed'      => (clone $baseQuery)->where('fl.status', 'Closed')->count(),
            'overdue'     => (clone $baseQuery)->where('fl.status', 'Overdue')->count(),
            'pto'         => (clone $baseQuery)->where('fl.type', 'Planned Task Observation')->count(),
            'ttt'         => (clone $baseQuery)->where('fl.type', 'Take Time Talk')->count(),
            'hr'          => (clone $baseQuery)->where('fl.type', 'Hazard Report')->count(),
        ];

        $isSystemAdmin = $this->flUserIsGlobalAdmin();

        return inertia('FieldLeadership/Index', [
            'stats'         => $stats,
            'isSystemAdmin' => $isSystemAdmin,
            'canCapture'    => $isSystemAdmin,
        ]);
    }

    /**
     * Listing Field Leadership (Active).
     */
    public function fieldLeadership(Request $request)
    {
        return inertia('FieldLeadership/FieldLeadership/Index', [
            'defaultType' => $request->query('type', ''),
        ]);
    }

    /**
     * Form buat observasi baru.
     * Semua master data di-fetch oleh useObservationForm hook via API.
     */
    public function create()
    {
        return inertia('FieldLeadership/FieldLeadership/Create');
    }

    /**
     * Form edit observasi yang sudah ada.
     * Hanya pass editId — hook fetch semua data via API.
     */
    public function edit($id)
    {
        $fl = DB::table('field_leaderships')->where('id', $id)->first();
        if (!$fl) {
            abort(404);
        }

        if (!$this->flCanEditObservation($fl)) {
            abort(403, 'Anda tidak berwenang mengedit dokumen ini.');
        }

        return inertia('FieldLeadership/FieldLeadership/Create', [
            'editId' => $id,
        ]);
    }

    /**
     * Detail satu observasi.
     */
    public function detail($id)
    {
        $fl = DB::table('field_leaderships')->where('id', $id)->first();
        if (!$fl) {
            abort(404);
        }

        if (!$this->flCanViewObservation($fl)) {
            abort(403, 'Anda tidak berwenang melihat dokumen ini.');
        }

        return inertia('FieldLeadership/FieldLeadership/Detail', [
            'id' => $id,
        ]);
    }

    /**
     * Direct review via signed URL (tanpa menulis session login baru).
     */
    public function reviewDirect(Request $request, string $id)
    {
        $this->authenticateStatelessDirectUser($request);

        $fl = DB::table('field_leaderships')->where('id', $id)->first();
        if (!$fl) {
            abort(404, 'Data Field Leadership tidak ditemukan.');
        }

        $initialData = null;
        try {
            $res = app(\Modules\FieldLeadership\Http\Controllers\Api\FieldLeadershipApiController::class)->show($id);
            $initialData = $res->getData(true)['result'] ?? null;
        } catch (\Throwable) {}

        $signedParams = array_filter([
            'id'    => $id,
            'email' => $request->query('email'),
        ]);

        return inertia('FieldLeadership/FieldLeadership/DirectReview', [
            'id'             => $id,
            'isDirectReview' => true,
            'initialData'    => $initialData,
            'pjaActionUrl'   => \Illuminate\Support\Facades\URL::temporarySignedRoute('fls.review-direct.pja', now()->addDays(14), $signedParams),
            'crsActionUrl'   => \Illuminate\Support\Facades\URL::temporarySignedRoute('fls.review-direct.crs', now()->addDays(14), $signedParams),
        ]);
    }

    public function reviewDirectPjaAction(Request $request, string $id)
    {
        $this->authenticateStatelessDirectUser($request);
        return app(\Modules\FieldLeadership\Http\Controllers\Api\FieldLeadershipApprovalApiController::class)
            ->pjaReview($request, $id);
    }

    public function reviewDirectCrsAction(Request $request, string $id)
    {
        $this->authenticateStatelessDirectUser($request);
        return app(\Modules\FieldLeadership\Http\Controllers\Api\FieldLeadershipApprovalApiController::class)
            ->crsVerify($request, $id);
    }

    private function authenticateStatelessDirectUser(Request $request): void
    {
        if (!$request->hasValidSignature()) {
            abort(403, 'Tautan persetujuan tidak valid atau sudah kedaluwarsa.');
        }

        $email = $request->query('email');
        if (!Auth::check() && $email) {
            $user = User::where('email', $email)->first();
            if ($user) {
                Auth::onceUsingId($user->id);
            }
        }
    }

    /**
     * Penanggung Jawab Area - Request Review.
     */
    public function pjaRequestReview()
    {
        return inertia('FieldLeadership/Pja/Index', [
            'defaultStatus' => 'On Review PJA',
            'title'         => 'PJA — Request Review',
            'statusOptions' => ['On Review PJA', 'Closed', 'Open', 'Overdue'],
        ]);
    }

    /**
     * Penanggung Jawab Area - Draft.
     */
    public function pjaDraft()
    {
        return inertia('FieldLeadership/Pja/Index', [
            'defaultStatus' => 'Draft',
            'title'         => 'PJA — Draft',
            'statusOptions' => ['Draft', 'On Review PJA', 'Closed', 'Open', 'Overdue'],
        ]);
    }

    /**
     * Approval PJA.
     */
    public function approvalPja()
    {
        return inertia('FieldLeadership/Pja/Index', [
            'defaultStatus' => 'On Review PJA',
            'title'         => 'Approval PJA',
            'statusOptions' => ['On Review PJA', 'Closed', 'Open', 'Overdue'],
        ]);
    }

    /**
     * Master Library (Limit Parameter, Jenis KTA/TTA, Potensi Konsekuensi).
     */
    public function master(Request $request)
    {
        return inertia('FieldLeadership/Master/Index');
    }

    /**
     * Risk Finding listing.
     */
    public function risks(Request $request)
    {
        return inertia('FieldLeadership/Risks/Index', [
            'defaultType' => $request->query('type', ''),
        ]);
    }

    /**
     * Dapatkan daftar departemen yang boleh dilihat oleh user aktif.
     * Jika system_admin: seluruh departemen.
     * Jika user biasa: hanya departemen miliknya.
     */
    protected function flGetScopedDepartments()
    {
        $isSystemAdmin = $this->flUserIsGlobalAdmin();
        $userDeptId = $this->flUserDepartmentId();

        $deptQuery = DB::table('departments')->whereNull('deleted_at')->select('id', 'name')->orderBy('name');
        if (!$isSystemAdmin) {
            if ($userDeptId) {
                $deptQuery->where('id', $userDeptId);
            } else {
                $deptQuery->whereRaw('0 = 1');
            }
        }

        return $deptQuery->get();
    }

    /**
     * Halaman SAP Achievement (Target vs Aktual K3).
     */
    public function sap(Request $request)
    {
        $departments = $this->flGetScopedDepartments();
        $isSystemAdmin = $this->flUserIsGlobalAdmin();
        $userDeptId = $this->flUserDepartmentId();

        return inertia('FieldLeadership/Sap/Index', [
            'departments'      => $departments,
            'isSystemAdmin'    => $isSystemAdmin,
            'userDepartmentId' => $userDeptId,
            'defaultYear'      => (int) date('Y'),
            'sapEnabled'       => self::sapCalculationEnabled(),
        ]);
    }

    /**
     * Halaman Kehadiran SAP — input hari hadir per karyawan per bulan.
     *
     * SELALU dapat diakses, termasuk saat feature flag mati.
     *
     * MENGAPA TIDAK DIBLOKIR FLAG
     * ---------------------------
     * Feature flag mengendalikan PERHITUNGAN (apakah bobot grade dipakai), bukan
     * HAK AKSES halaman. Versi sebelumnya mengalihkan halaman ini ke matriks saat
     * flag mati, sehingga muncul jalan buntu:
     *
     *   flag mati → halaman grade tidak bisa dibuka → data grade tidak bisa diisi
     *            → flag tidak boleh dinyalakan (semua jatuh ke fallback)
     *            → halaman tetap tidak bisa dibuka
     *
     * Admin justru harus bisa mengisi setup, grade, dan kehadiran LEBIH DULU,
     * baru menyalakan flag. Karena itu halaman tetap terbuka; status flag
     * dikirim sebagai prop `sapEnabled` agar UI bisa menampilkan keterangan.
     */
    public function sapAttendance(Request $request)
    {
        $departments = $this->flGetScopedDepartments();
        $isSystemAdmin = $this->flUserIsGlobalAdmin();
        $userDeptId = $this->flUserDepartmentId();

        // Cek izin edit/create khusus menu kehadiran SAP (atau admin modul)
        $user = auth()->user();
        $canEdit = $isSystemAdmin;
        if (!$canEdit && $user) {
            $canEdit = DB::table('aims_user_roles as ur')
                ->join('aims_roles as r', 'ur.role_id', '=', 'r.id')
                ->join('aims_modules as m', 'r.module_id', '=', 'm.id')
                ->join('aims_permissions as p', 'r.id', '=', 'p.role_id')
                ->join('aims_menus as menu', 'p.menu_id', '=', 'menu.id')
                ->where('ur.user_id', $user->id)
                ->where('m.slug', 'field-leadership')
                ->where('menu.slug', 'fls.sap.kehadiran')
                ->where(function ($q) {
                    $q->where('p.can_edit', 1)->orWhere('p.can_create', 1);
                })
                ->exists();
        }

        return inertia('FieldLeadership/Sap/Attendance', [
            'departments'      => $departments,
            'isSystemAdmin'    => $isSystemAdmin,
            'canEdit'          => (bool) $canEdit,
            'userDepartmentId' => $userDeptId,
            'defaultYear'      => (int) $request->input('year', date('Y')),
            'sapEnabled'       => self::sapCalculationEnabled(),
        ]);
    }

    /**
     * Halaman Pemetaan Grade SAP — menetapkan kategori pjo/pja/maker per karyawan.
     *
     * Wajib ada: `employees.grade` berisi jenjang jabatan, bukan kategori SAP,
     * sehingga pemetaan tidak bisa dilakukan otomatis.
     *
     * Selalu dapat diakses — lihat penjelasan di `sapAttendance()`.
     */
    public function sapGrade(Request $request)
    {
        return inertia('FieldLeadership/Sap/Grade', [
            'defaultYear' => (int) $request->input('year', date('Y')),
            'sapEnabled'  => self::sapCalculationEnabled(),
        ]);
    }

    /**
     * Halaman Realisasi Program K3 Terpadu (Single Menu Realisasi).
     */
    public function sapRealisasi(Request $request, ?string $program = null)
    {
        $programs = \Modules\FieldLeadership\Http\Controllers\Api\FieldLeadershipSapRealisasiApiController::PROGRAMS;
        $slug = $program ? strtolower(trim($program)) : 'ospek';

        $programData = isset($programs[$slug])
            ? array_merge(['key' => $slug], $programs[$slug])
            : array_merge(['key' => 'ospek'], $programs['ospek']);

        $departments = $this->flGetScopedDepartments();
        $isSystemAdmin = $this->flUserIsGlobalAdmin();
        $userDeptId = $this->flUserDepartmentId();

        return inertia('FieldLeadership/Sap/Realisasi/Index', [
            'departments'       => $departments,
            'isSystemAdmin'     => $isSystemAdmin,
            'userDepartmentId'  => $userDeptId,
            'defaultYear'       => (int) $request->input('year', date('Y')),
            'program'           => $programData,
            'availablePrograms' => $programs,
        ]);
    }

    /**
     * Halaman Realisasi Program K3 (OSPEK, SMI, Evaluasi PJP, Inspeksi Tempat Kerja).
     */
    public function realisasi(Request $request, string $program = 'ospek')
    {
        return $this->sapRealisasi($request, $program);
    }

    /**
     * Halaman Realisasi OSPEK — legacy forwarder ke realisasi('ospek').
     */
    public function sapOspek(Request $request)
    {
        return $this->realisasi($request, 'ospek');
    }

    /**
     * Halaman Setup Target SAP — bobot target per program dan per grade.
     *
     * Selalu dapat diakses — lihat penjelasan di `sapAttendance()`.
     */
    public function sapSetup(Request $request)
    {
        return inertia('FieldLeadership/Sap/Setup', [
            'defaultYear' => (int) $request->input('year', date('Y')),
            'sapEnabled'  => self::sapCalculationEnabled(),
        ]);
    }

    /**
     * Apakah perhitungan target berbasis grade sedang aktif.
     *
     * Ini HANYA memengaruhi cara target dihitung, bukan boleh-tidaknya membuka
     * halaman pengisian data.
     */
    private static function sapCalculationEnabled(): bool
    {
        return (bool) config('fieldleadership.sap.attendance_enabled', false);
    }
}
