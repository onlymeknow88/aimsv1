<?php

namespace Modules\FieldLeadership\Http\Controllers\Api;

use App\Helpers\ResponseFormatter;
use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use Modules\FieldLeadership\App\Exports\FieldLeadershipSapRealisasiExport;
use Modules\FieldLeadership\App\Exports\FieldLeadershipSapRealisasiTemplateExport;
use Modules\FieldLeadership\App\Imports\FieldLeadershipSapRealisasiImportService;
use Modules\FieldLeadership\App\Services\SapWeeklyCounter;

class FieldLeadershipSapRealisasiApiController extends Controller
{
    use \Modules\FieldLeadership\App\Traits\AuthorizesFlActions;
    public const PROGRAMS = [
        'ospek' => [
            'name'        => 'OSPEK',
            'full_name'   => 'Observasi Pengendalian Kritis (OSPEK)',
            'description' => 'Input realisasi Observasi Pengendalian Kritis (OSPEK) per minggu (ISO 8601) dengan filter rentang YTD. Data otomatis diagregasikan ke Matriks SAP bulanan.',
        ],
        'smi' => [
            'name'        => 'SMI',
            'full_name'   => 'Senior Management Inspection (SMI)',
            'description' => 'Input realisasi Senior Management Inspection (SMI) per minggu (ISO 8601) dengan filter rentang YTD. Data otomatis diagregasikan ke Matriks SAP bulanan.',
        ],
        'evaluasi-pjp' => [
            'name'        => 'Evaluasi Perusahaan Jasa Pertambangan',
            'full_name'   => 'Evaluasi Perusahaan Jasa Pertambangan (PJP)',
            'description' => 'Input realisasi Evaluasi Perusahaan Jasa Pertambangan per minggu (ISO 8601) dengan filter rentang YTD. Data otomatis diagregasikan ke Matriks SAP bulanan.',
        ],
        'inspeksi-tempat-kerja' => [
            'name'        => 'Inspeksi Tempat Kerja',
            'full_name'   => 'Inspeksi Tempat Kerja',
            'description' => 'Input realisasi Inspeksi Tempat Kerja per minggu (ISO 8601) dengan filter rentang YTD. Data otomatis diagregasikan ke Matriks SAP bulanan.',
        ],
    ];

    private const MONTHS = [
        'january', 'february', 'march', 'april', 'may', 'june',
        'july', 'august', 'september', 'october', 'november', 'december',
    ];

    /**
     * Ambil daftar program Target SAP untuk tahun terkait, mengecualikan program modul sistem (PTO, TTT, HR, JSA).
     */
    public function fetchTargetSapPrograms(int $year): array
    {
        $autoSlugs = ['pto', 'ttt', 'hr', 'jsa'];
        $programs = [];

        if (Schema::hasTable('sap_setup')) {
            $setups = DB::table('sap_setup')
                ->where('year', $year)
                ->where('is_active', true)
                ->when(Schema::hasColumn('sap_setup', 'deleted_at'), fn ($q) => $q->whereNull('deleted_at'))
                ->orderBy('created_at')
                ->get();

            foreach ($setups as $s) {
                $norm = SapWeeklyCounter::normalizeSlug($s->slug ?: $s->safety_accountability_program);
                if ($norm && in_array($norm, $autoSlugs)) {
                    continue;
                }

                $key = $norm ?: ($s->slug ?: Str::slug($s->safety_accountability_program));
                if (!isset($programs[$key])) {
                    $programs[$key] = [
                        'key'         => $key,
                        'slug'        => $s->slug,
                        'name'        => $s->safety_accountability_program,
                        'full_name'   => $s->safety_accountability_program,
                        'description' => "Input realisasi {$s->safety_accountability_program} per minggu (ISO 8601).",
                        'period'      => $s->period ?? 'month',
                    ];
                }
            }
        }

        // Jika tidak ada data di sap_setup untuk tahun aktif, gunakan default PROGRAMS (yang bukan modul)
        if (empty($programs)) {
            foreach (self::PROGRAMS as $k => $info) {
                $programs[$k] = array_merge(['key' => $k, 'slug' => $k], $info);
            }
        }

        return array_values($programs);
    }

    /**
     * Dapatkan daftar program SAP manual untuk dropdown unduh template dan impor.
     */
    public function programs(Request $request)
    {
        $year = (int) $request->input('year', date('Y'));
        $programs = $this->fetchTargetSapPrograms($year);

        return ResponseFormatter::success($programs, 'Daftar program SAP berhasil dimuat.');
    }

    /**
     * Normalisasi program slug dari target SAP aktif.
     */
    private function resolveProgram(?string $program, ?int $year = null): array
    {
        $raw = $program ?: request()->input('program');
        $key = strtolower(trim((string) $raw));
        $effectiveYear = $year ?: (int) request()->input('year', date('Y'));

        $available = $this->fetchTargetSapPrograms($effectiveYear);

        // Cocokkan berdasarkan key, slug, atau normalized slug
        if ($key !== '' && $key !== 'all') {
            foreach ($available as $p) {
                if ($p['key'] === $key || ($p['slug'] ?? '') === $key || SapWeeklyCounter::normalizeSlug($key) === $p['key']) {
                    return $p;
                }
            }

            if (isset(self::PROGRAMS[$key])) {
                return array_merge(['key' => $key, 'slug' => $key], self::PROGRAMS[$key]);
            }
        }

        // Fallback ke program pertama yang tersedia, atau default OSPEK
        if (!empty($available)) {
            return $available[0];
        }

        return array_merge(['key' => 'ospek', 'slug' => 'ospek'], self::PROGRAMS['ospek']);
    }

    /**
     * Matriks realisasi mingguan: karyawan bertarget SAP x minggu terfilter (start_week..end_week).
     * Disajikan dalam bentuk data personil dengan child programs untuk tampilan collapse/expandable table.
     */
    public function matrix(Request $request, ?string $program = null)
    {
        $year      = (int) $request->input('year', date('Y'));
        $startWeek = max(1, min(53, (int) $request->input('start_week', 1)));
        $endWeek   = max(1, min(53, (int) $request->input('end_week', 53)));
        $perPage   = max(1, min(100, (int) $request->input('per_page', 25)));
        $search    = trim((string) $request->input('search', ''));

        // Handle single department_id or array of department_ids
        $rawDept = $request->input('department_id') ?: $request->input('department_ids');
        $departmentIds = [];
        if (is_array($rawDept)) {
            $departmentIds = array_values(array_filter($rawDept));
        } elseif (is_string($rawDept) && trim($rawDept) !== '') {
            $departmentIds = array_values(array_filter(explode(',', $rawDept)));
        }

        $query = DB::table('employees as e')
            ->leftJoin('departments as d', 'e.department_id', '=', 'd.id')
            ->select(
                'e.id',
                'e.user_id',
                'e.name',
                'e.number',
                'e.id_number',
                'e.position',
                'e.grade',
                'd.name as department_name'
            );

        if (Schema::hasColumn('employees', 'deleted_at')) {
            $query->whereNull('e.deleted_at');
        }

        if (Schema::hasColumn('employees', 'resign_date')) {
            $query->where(function ($q) {
                $q->whereNull('e.resign_date')
                  ->orWhere('e.resign_date', '>', now()->toDateString());
            });
        }

        // FILTER CAKUPAN TARGET SAP — Karyawan yang tidak ada target SAP otomatis HIDE
        $query->where(function ($q) use ($year) {
            $q->whereExists(function ($sub) use ($year) {
                $sub->select(DB::raw(1))
                    ->from('sap_employee_grades as sg')
                    ->whereColumn('sg.employee_id', 'e.id')
                    ->where('sg.year', $year)
                    ->where('sg.module_slug', 'field-leadership');
            })->orWhereExists(function ($sub) use ($year) {
                $sub->select(DB::raw(1))
                    ->from('sap_monthly_target as st')
                    ->whereColumn('st.employee_id', 'e.id')
                    ->where('st.year', $year)
                    ->where('st.module_slug', 'field-leadership')
                    ->whereNull('st.deleted_at');
            });
        });

        // Terapkan cakupan departemen (Hanya system_admin yang bisa lihat semua)
        $this->flApplySapDepartmentScope($query, $departmentIds, 'e.department_id');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('e.name', 'like', "%{$search}%")
                  ->orWhere('e.number', 'like', "%{$search}%")
                  ->orWhere('e.id_number', 'like', "%{$search}%")
                  ->orWhere('e.position', 'like', "%{$search}%");
            });
        }

        $employees = $query->orderBy('e.name')->paginate($perPage);
        $employeeIds = collect($employees->items())->pluck('id')->all();

        // Ambil rincian program K3 mingguan (Weeks Continue) per karyawan via SapWeeklyCounter
        $weeklyPrograms = !empty($employeeIds)
            ? SapWeeklyCounter::forEmployees($employeeIds, $year)
            : [];

        // Ambil pemetaan grade yang tersimpan di sap_employee_grades
        $grades = collect();
        if (!empty($employeeIds) && Schema::hasTable('sap_employee_grades')) {
            $grades = DB::table('sap_employee_grades')
                ->whereIn('employee_id', $employeeIds)
                ->where('year', $year)
                ->where('module_slug', 'field-leadership')
                ->pluck('grade_code', 'employee_id');
        }

        $now = Carbon::now();
        $currentYear = (int) $now->year;
        $currentIsoWeek = SapWeeklyCounter::getWeekNumber($now);

        $items = [];
        foreach ($employees->items() as $employee) {
            $empProgs = $weeklyPrograms[$employee->id] ?? [];
            $gradeCode = ($grades ? $grades->get($employee->id) : null)
                ?: SapWeeklyCounter::detectGradeCode($employee->position, $employee->grade);

            $totalMonthlyTarget = 0;
            $ytdTotal = 0;
            $annualTotal = 0;

            $programsFormatted = [];
            foreach ($empProgs as $prog) {
                $pSlug = $prog['slug'];
                $pPeriod = $prog['period'] ?? 'month';
                $pTargetValue = (int) ($prog['target_value'] ?? $prog['target_monthly'] ?? 0);
                $pTargetMonthly = (int) ($prog['target_monthly'] ?? $pTargetValue);
                $totalMonthlyTarget += $pTargetMonthly;

                $pWeeks = $prog['weeks'] ?? [];
                $pYtd = 0;
                $pAnnual = (int) ($prog['actual_total'] ?? 0);

                foreach ($pWeeks as $wNum => $wVal) {
                    if ($wNum >= $startWeek && $wNum <= $endWeek) {
                        $pYtd += (int) $wVal;
                    }
                }

                $ytdTotal += $pYtd;
                $annualTotal += $pAnnual;

                // % Capaian Program YTD
                $totalWeeksRange = max(1, ($endWeek - $startWeek + 1));
                if ($pPeriod === 'week') {
                    $pYtdTarget = $pTargetValue * $totalWeeksRange;
                } else {
                    $pYtdTarget = round(($pTargetMonthly / 4.33) * $totalWeeksRange);
                }
                $pAch = $pYtdTarget > 0 ? round(($pYtd / $pYtdTarget) * 100, 1) : null;

                $isManual = !in_array($pSlug, ['pto', 'ttt', 'hr', 'jsa']);

                $programsFormatted[] = [
                    'slug'           => $pSlug,
                    'name'           => $prog['name'] ?? strtoupper($pSlug),
                    'period'         => $pPeriod,
                    'target_value'   => $pTargetValue,
                    'target_monthly' => $pTargetMonthly,
                    'target_annual'  => (int) ($prog['target_annual'] ?? ($pPeriod === 'week' ? $pTargetValue * 52 : $pTargetMonthly * 12)),
                    'actual_total'   => $pAnnual,
                    'ytd_total'      => $pYtd,
                    'achievement'    => $pAch,
                    'is_manual'      => $isManual,
                    'weeks'          => $pWeeks,
                ];
            }

            // Capaian persentase total terhadap target YTD akumulasi seluruh program
            $totalWeeksRange = max(1, ($endWeek - $startWeek + 1));
            $ytdTargetCalc = round(($totalMonthlyTarget / 4.33) * $totalWeeksRange);
            $achievementPct = $ytdTargetCalc > 0 ? round(($ytdTotal / $ytdTargetCalc) * 100, 1) : null;

            $items[] = [
                'employee_id'          => $employee->id,
                'name'                 => $employee->name,
                'employee_number'      => $employee->number ?: $employee->id_number,
                'position'             => $employee->position ?? '-',
                'grade'                => $employee->grade ?? '-',
                'grade_code'           => $gradeCode,
                'target_monthly_total' => $totalMonthlyTarget,
                'department_name'      => $employee->department_name ?? '-',
                'programs'             => $programsFormatted,
                'ytd_total'            => $ytdTotal,
                'annual_total'         => $annualTotal,
                'achievement'          => $achievementPct,
            ];
        }

        return ResponseFormatter::success([
            'year'               => $year,
            'start_week'         => $startWeek,
            'end_week'           => $endWeek,
            'current_year'       => $currentYear,
            'current_iso_week'   => $currentIsoWeek,
            'available_programs' => $this->fetchTargetSapPrograms($year),
            'data'               => $items,
            'pagination'         => [
                'current_page' => $employees->currentPage(),
                'last_page'    => $employees->lastPage(),
                'per_page'     => $employees->perPage(),
                'total'        => $employees->total(),
            ],
        ], "Matriks realisasi SAP hierarkis berhasil dimuat.");
    }

    /**
     * Simpan satu sel realisasi program (satu karyawan, satu minggu) dengan proteksi minggu lampau.
     */
    public function update(Request $request, ?string $program = null)
    {
        $progRaw  = $request->input('program', $program);
        $progInfo = $this->resolveProgram($progRaw);
        $progKey  = $progInfo['key'];

        $validated = $request->validate([
            'employee_id' => 'required|uuid|exists:employees,id',
            'year'        => 'required|integer|min:2020|max:2100',
            'week_number' => 'required|integer|min:1|max:53',
            'value'       => 'required|integer|min:0|max:999',
            'program'     => 'nullable|string',
        ]);

        $employeeId = $validated['employee_id'];
        $year       = (int) $validated['year'];
        $weekNumber = (int) $validated['week_number'];
        $value      = (int) $validated['value'];

        // PROTEKSI MINGGU LAMPAU (Past Week Lock)
        $now = Carbon::now();
        $currentYear = (int) $now->year;
        $currentIsoWeek = SapWeeklyCounter::getWeekNumber($now);

        if ($year < $currentYear || ($year === $currentYear && $weekNumber < $currentIsoWeek)) {
            return ResponseFormatter::error(
                null,
                "Tidak dapat mengubah data realisasi untuk minggu yang sudah berlalu (Week {$weekNumber}).",
                422
            );
        }

        DB::transaction(function () use ($employeeId, $year, $weekNumber, $value, $progKey) {
            $existing = DB::table('sap_weekly_actual')
                ->where('employee_id', $employeeId)
                ->where('year', $year)
                ->where('week_number', $weekNumber)
                ->where('module_slug', $progKey)
                ->first();

            if ($existing) {
                DB::table('sap_weekly_actual')->where('id', $existing->id)->update([
                    'value'      => $value,
                    'deleted_at' => null,
                    'updated_at' => now(),
                ]);
            } else {
                $employee = DB::table('employees')->where('id', $employeeId)->first();
                DB::table('sap_weekly_actual')->insert([
                    'id'          => (string) Str::uuid(),
                    'employee_id' => $employeeId,
                    'user_id'     => $employee->user_id ?? null,
                    'module_slug' => $progKey,
                    'year'        => $year,
                    'week_number' => $weekNumber,
                    'value'       => $value,
                    'created_at'  => now(),
                    'updated_at'  => now(),
                ]);
            }

            // Sinkronkan ke sap_monthly_actual
            $this->syncMonthlyActual($employeeId, $year, $progKey);
        });

        return ResponseFormatter::success(null, "Realisasi {$progInfo['name']} Week {$weekNumber} berhasil disimpan.");
    }

    /**
     * Isi satu kolom minggu untuk banyak karyawan sekaligus dengan proteksi minggu lampau.
     */
    public function bulkUpdate(Request $request, ?string $program = null)
    {
        $progInfo = $this->resolveProgram($program);
        $progKey  = $progInfo['key'];

        $validated = $request->validate([
            'year'           => 'required|integer|min:2020|max:2100',
            'week_number'    => 'required|integer|min:1|max:53',
            'value'          => 'required|integer|min:0|max:999',
            'employee_ids'   => 'required|array|min:1',
            'employee_ids.*' => 'uuid|exists:employees,id',
        ]);

        $weekNumber = (int) $validated['week_number'];
        $value      = (int) $validated['value'];
        $year       = (int) $validated['year'];

        // PROTEKSI MINGGU LAMPAU (Past Week Lock)
        $now = Carbon::now();
        $currentYear = (int) $now->year;
        $currentIsoWeek = SapWeeklyCounter::getWeekNumber($now);

        if ($year < $currentYear || ($year === $currentYear && $weekNumber < $currentIsoWeek)) {
            return ResponseFormatter::error(
                null,
                "Tidak dapat mengubah data realisasi untuk minggu yang sudah berlalu (Week {$weekNumber}).",
                422
            );
        }

        DB::transaction(function () use ($validated, $weekNumber, $value, $year, $progKey) {
            foreach ($validated['employee_ids'] as $employeeId) {
                $existing = DB::table('sap_weekly_actual')
                    ->where('employee_id', $employeeId)
                    ->where('year', $year)
                    ->where('week_number', $weekNumber)
                    ->where('module_slug', $progKey)
                    ->first();

                if ($existing) {
                    DB::table('sap_weekly_actual')->where('id', $existing->id)->update([
                        'value'      => $value,
                        'deleted_at' => null,
                        'updated_at' => now(),
                    ]);
                } else {
                    $employee = DB::table('employees')->where('id', $employeeId)->first();
                    DB::table('sap_weekly_actual')->insert([
                        'id'          => (string) Str::uuid(),
                        'employee_id' => $employeeId,
                        'user_id'     => $employee->user_id ?? null,
                        'module_slug' => $progKey,
                        'year'        => $year,
                        'week_number' => $weekNumber,
                        'value'       => $value,
                        'created_at'  => now(),
                        'updated_at'  => now(),
                    ]);
                }

                $this->syncMonthlyActual($employeeId, $year, $progKey);
            }
        });

        return ResponseFormatter::success(null, "Realisasi {$progInfo['name']} massal Week {$weekNumber} berhasil disimpan.");
    }

    /**
     * Unduh Template Excel Realisasi Mingguan.
     */
    public function downloadTemplate(Request $request)
    {
        $year      = (int) $request->input('year', date('Y'));
        $progInfo  = $this->resolveProgram($request->input('program'), $year);
        $progKey   = $progInfo['key'];
        $startWeek = max(1, min(53, (int) $request->input('start_week', 1)));
        $endWeek   = max(1, min(53, (int) $request->input('end_week', 53)));
        $rawDept   = $request->input('department_id') ?: $request->input('department_ids');
        $departmentIds = [];
        if (is_array($rawDept)) {
            $departmentIds = array_values(array_filter($rawDept));
        } elseif (is_string($rawDept) && $rawDept !== '') {
            $departmentIds = array_values(array_filter(explode(',', $rawDept)));
        }

        $query = DB::table('employees as e')
            ->leftJoin('departments as d', 'e.department_id', '=', 'd.id')
            ->select(
                'e.id',
                'e.name',
                DB::raw('COALESCE(e.id_number, e.number) as nik'),
                'd.name as department_name',
                'e.position as position_name',
                'e.grade'
            )
            ->orderBy('d.name')
            ->orderBy('e.name');

        if (Schema::hasColumn('employees', 'is_active')) {
            $query->where('e.is_active', true);
        }
        if (Schema::hasColumn('employees', 'deleted_at')) {
            $query->whereNull('e.deleted_at');
        }
        if (Schema::hasColumn('employees', 'resign_date')) {
            $query->where(function ($q) {
                $q->whereNull('e.resign_date')
                  ->orWhere('e.resign_date', '>', now()->toDateString());
            });
        }

        // FILTER CAKUPAN TARGET SAP — Karyawan yang tidak ada target SAP otomatis HIDE
        $query->where(function ($q) use ($year) {
            $q->whereExists(function ($sub) use ($year) {
                $sub->select(DB::raw(1))
                    ->from('sap_employee_grades as sg')
                    ->whereColumn('sg.employee_id', 'e.id')
                    ->where('sg.year', $year)
                    ->where('module_slug', 'field-leadership');
            })->orWhereExists(function ($sub) use ($year) {
                $sub->select(DB::raw(1))
                    ->from('sap_monthly_target as st')
                    ->whereColumn('st.employee_id', 'e.id')
                    ->where('st.year', $year)
                    ->where('module_slug', 'field-leadership')
                    ->whereNull('st.deleted_at');
            });
        });

        // Terapkan cakupan departemen (Hanya system_admin yang bisa lihat semua)
        $this->flApplySapDepartmentScope($query, $departmentIds, 'e.department_id');

        $employees = $query->get();

        // Cari setup target program ini untuk menghitung target_monthly per karyawan
        $setupTargetRow = null;
        if (Schema::hasTable('sap_setup')) {
            $setups = DB::table('sap_setup')
                ->where('year', $year)
                ->where('is_active', true)
                ->when(Schema::hasColumn('sap_setup', 'deleted_at'), fn ($q) => $q->whereNull('deleted_at'))
                ->get();

            foreach ($setups as $s) {
                $norm = SapWeeklyCounter::normalizeSlug($s->slug ?: $s->safety_accountability_program);
                if ($norm === $progKey || $s->slug === $progKey || ($s->slug && $s->slug === ($progInfo['slug'] ?? ''))) {
                    $setupTargetRow = $s;
                    break;
                }
            }
        }

        // Pasangkan target bulanan ke masing-masing karyawan
        foreach ($employees as $emp) {
            $gradeCode = SapWeeklyCounter::detectGradeCode($emp->position_name, $emp->grade ?? null);
            $target = 0;
            if ($setupTargetRow) {
                $target = match ($gradeCode) {
                    'dept_head'          => (float) ($setupTargetRow->dept_head_target ?? 0),
                    'section_head'       => (float) ($setupTargetRow->section_head_target ?? 0),
                    'foreman_supervisor' => (float) ($setupTargetRow->foreman_supervisor_target ?? 0),
                    default              => (float) ($setupTargetRow->non_staff_target ?? $setupTargetRow->employee_target ?? 0),
                };
            }
            $emp->target_monthly = $target;
        }

        // Ambil data realisasi yang sudah ada
        $existingWeekly = [];
        if (Schema::hasTable('sap_weekly_actual')) {
            $rows = DB::table('sap_weekly_actual')
                ->whereIn('employee_id', $employees->pluck('id'))
                ->where('year', $year)
                ->where('module_slug', $progKey)
                ->whereNull('deleted_at')
                ->get();

            foreach ($rows as $r) {
                $existingWeekly[$r->employee_id][(int) $r->week_number] = (int) $r->value;
            }
        }

        $safeProgName = Str::slug($progInfo['name'] ?? $progKey);
        $fileName = "Template_Realisasi_{$safeProgName}_{$year}_W{$startWeek}-W{$endWeek}.xlsx";

        return Excel::download(
            new FieldLeadershipSapRealisasiTemplateExport($employees, $year, $progInfo, $startWeek, $endWeek, $existingWeekly),
            $fileName
        );
    }

    /**
     * Export Data Realisasi Mingguan ke Excel.
     */
    public function export(Request $request)
    {
        $progInfo  = $this->resolveProgram($request->input('program'));
        $progKey   = $progInfo['key'];
        $year      = (int) $request->input('year', date('Y'));
        $startWeek = max(1, min(53, (int) $request->input('start_week', 1)));
        $endWeek   = max(1, min(53, (int) $request->input('end_week', 53)));
        $search    = trim((string) $request->input('search', ''));
        $rawDept   = $request->input('department_id') ?: $request->input('department_ids');
        $departmentIds = [];
        if (is_array($rawDept)) {
            $departmentIds = array_values(array_filter($rawDept));
        } elseif (is_string($rawDept) && $rawDept !== '') {
            $departmentIds = array_values(array_filter(explode(',', $rawDept)));
        }

        $query = DB::table('employees as e')
            ->leftJoin('departments as d', 'e.department_id', '=', 'd.id')
            ->select(
                'e.id',
                'e.name',
                DB::raw('COALESCE(e.id_number, e.number) as employee_number'),
                'e.position',
                'e.grade',
                'd.name as department_name'
            )
            ->orderBy('d.name')
            ->orderBy('e.name');

        if (Schema::hasColumn('employees', 'is_active')) {
            $query->where('e.is_active', true);
        }
        if (Schema::hasColumn('employees', 'deleted_at')) {
            $query->whereNull('e.deleted_at');
        }
        if (Schema::hasColumn('employees', 'resign_date')) {
            $query->where(function ($q) {
                $q->whereNull('e.resign_date')
                  ->orWhere('e.resign_date', '>', now()->toDateString());
            });
        }
        // Terapkan cakupan departemen (Hanya system_admin yang bisa lihat semua)
        $this->flApplySapDepartmentScope($query, $departmentIds, 'e.department_id');
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('e.name', 'like', "%{$search}%")
                  ->orWhere('e.number', 'like', "%{$search}%")
                  ->orWhere('e.id_number', 'like', "%{$search}%");
            });
        }

        $employees = $query->get();
        $employeeIds = $employees->pluck('id')->all();

        $weeklyData = [];
        if (!empty($employeeIds) && Schema::hasTable('sap_weekly_actual')) {
            $rows = DB::table('sap_weekly_actual')
                ->whereIn('employee_id', $employeeIds)
                ->where('year', $year)
                ->where('module_slug', $progKey)
                ->whereNull('deleted_at')
                ->get();

            foreach ($rows as $r) {
                $weeklyData[$r->employee_id][(int) $r->week_number] = (int) $r->value;
            }
        }

        $setupTargetRow = null;
        if (Schema::hasTable('sap_setup')) {
            $setups = DB::table('sap_setup')
                ->where('year', $year)
                ->where('is_active', true)
                ->when(Schema::hasColumn('sap_setup', 'deleted_at'), fn ($q) => $q->whereNull('deleted_at'))
                ->get();

            foreach ($setups as $s) {
                $norm = SapWeeklyCounter::normalizeSlug($s->slug ?: $s->safety_accountability_program);
                if ($norm === $progKey || $s->slug === $progKey) {
                    $setupTargetRow = $s;
                    break;
                }
            }
        }

        $items = [];
        foreach ($employees as $employee) {
            $empWeeks = $weeklyData[$employee->id] ?? [];
            $ytdTotal = 0;
            foreach ($empWeeks as $wNum => $val) {
                if ($wNum >= $startWeek && $wNum <= $endWeek) {
                    $ytdTotal += (int) $val;
                }
            }

            $gradeCode = SapWeeklyCounter::detectGradeCode($employee->position, $employee->grade);
            $targetMonthly = 0;
            if ($setupTargetRow) {
                $targetMonthly = match ($gradeCode) {
                    'dept_head'          => (float) ($setupTargetRow->dept_head_target ?? 0),
                    'section_head'       => (float) ($setupTargetRow->section_head_target ?? 0),
                    'foreman_supervisor' => (float) ($setupTargetRow->foreman_supervisor_target ?? 0),
                    default              => (float) ($setupTargetRow->non_staff_target ?? $setupTargetRow->employee_target ?? 0),
                };
            }

            $isWeeklyProg = strtolower((string) ($setupTargetRow->period ?? 'month')) === 'week';
            $totalWeeksRange = max(1, ($endWeek - $startWeek + 1));
            $ytdTargetCalc = $isWeeklyProg
                ? round($targetMonthly * $totalWeeksRange)
                : round(($targetMonthly / 4.33) * $totalWeeksRange);
            $achievementPct = $ytdTargetCalc > 0 ? round(($ytdTotal / $ytdTargetCalc) * 100, 1) : null;

            $items[] = [
                'employee_number' => $employee->employee_number,
                'name'            => $employee->name,
                'department_name' => $employee->department_name,
                'position'        => $employee->position,
                'target_monthly'  => (int) round($targetMonthly),
                'weeks'           => $empWeeks,
                'ytd_total'       => $ytdTotal,
                'achievement'     => $achievementPct,
            ];
        }

        $fileName = "Rekap_Realisasi_{$progInfo['name']}_{$year}_W{$startWeek}-W{$endWeek}.xlsx";

        return Excel::download(
            new FieldLeadershipSapRealisasiExport($items, $year, $progInfo, $startWeek, $endWeek),
            $fileName
        );
    }

    /**
     * Import Excel Realisasi Mingguan Program K3.
     */
    public function import(Request $request, FieldLeadershipSapRealisasiImportService $importService)
    {
        $request->validate([
            'file'    => 'required|file|mimes:xlsx,xls,csv|max:10240',
            'year'    => 'nullable|integer|min:2020|max:2099',
            'program' => 'nullable|string|max:100',
        ]);

        $file     = $request->file('file');
        $year     = (int) $request->input('year', date('Y'));
        $progInfo = $this->resolveProgram($request->input('program'), $year);

        try {
            $result = $importService->import($file, $year, $progInfo['key'], auth()->id());
            return ResponseFormatter::success($result, $result['message']);
        } catch (\Exception $e) {
            return ResponseFormatter::error(null, 'Gagal mengimpor realisasi: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Sinkronkan akumulasi mingguan ke tabel `sap_monthly_actual`.
     */
    private function syncMonthlyActual(string $employeeId, int $year, string $progKey): void
    {
        $weeklyRows = DB::table('sap_weekly_actual')
            ->where('employee_id', $employeeId)
            ->where('year', $year)
            ->where('module_slug', $progKey)
            ->whereNull('deleted_at')
            ->get();

        $monthlyTotals = array_fill_keys(self::MONTHS, 0);
        $annualTotal = 0;

        foreach ($weeklyRows as $row) {
            $val = (int) $row->value;
            $m = $this->getMonthForWeek($year, (int) $row->week_number);
            if ($m && isset($monthlyTotals[$m])) {
                $monthlyTotals[$m] += $val;
                $annualTotal += $val;
            }
        }

        $existing = DB::table('sap_monthly_actual')
            ->where('employee_id', $employeeId)
            ->where('year', $year)
            ->where('module_slug', $progKey)
            ->first();

        $payload = array_merge($monthlyTotals, [
            'total'      => $annualTotal,
            'updated_at' => now(),
        ]);

        if ($existing) {
            DB::table('sap_monthly_actual')
                ->where('id', $existing->id)
                ->update($payload);
        } else {
            $employee = DB::table('employees')->where('id', $employeeId)->first();
            DB::table('sap_monthly_actual')->insert(array_merge($payload, [
                'id'          => (string) Str::uuid(),
                'employee_id' => $employeeId,
                'user_id'     => $employee->user_id ?? null,
                'module_slug' => $progKey,
                'year'        => $year,
                'created_at'  => now(),
            ]));
        }
    }

    /**
     * Tentukan nama bulan (january..december) berdasarkan hari tengah pekan (Rabu / mid-week) Minggu–Sabtu.
     */
    private function getMonthForWeek(int $year, int $week): ?string
    {
        try {
            $range = SapWeeklyCounter::getWeekDateRange($year, $week);
            $midDate = Carbon::parse($range['start_date'])->addDays(3);
            $mNum = (int) $midDate->month;
            return self::MONTHS[$mNum - 1] ?? null;
        } catch (\Throwable $e) {
            return null;
        }
    }
}
