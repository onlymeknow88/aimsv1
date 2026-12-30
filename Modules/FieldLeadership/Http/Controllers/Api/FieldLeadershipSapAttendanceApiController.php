<?php

namespace Modules\FieldLeadership\Http\Controllers\Api;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use App\Http\Controllers\Controller;
use App\Helpers\ResponseFormatter;
use Modules\FieldLeadership\App\Services\SapTargetCalculator;
use Modules\FieldLeadership\App\Services\SapWeeklyCounter;
use Modules\FieldLeadership\App\Exports\FieldLeadershipSapAttendanceTemplateExport;
use Modules\FieldLeadership\App\Imports\FieldLeadershipSapAttendanceImportService;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Controller Kehadiran & Roster SAP Field Leadership.
 *
 * Mendukung:
 * 1. Matriks Roster Harian 365 Hari (Full Year Timeline).
 * 2. Matriks Roster Fokus Bulanan (1 Bulan: 28-31 Hari, Bobot K3 & Pencapaian).
 * 3. Pola Roster Site Resmi: 5:2 (35H / 14FB) dan 8:2 (56H / 14FB).
 * 4. Notasi: '1' (Hadir Site), 'FB' (Field Break), 'S' (Sakit), 'DL' (Dinas Luar), 'OFF' (Libur).
 * 5. Corrective Edit: Inline klik sel & modal koreksi rentang tanggal.
 * 6. Otomatis sinkronisasi HE (Sum of '1') ke tabel sap_monthly.
 */
class FieldLeadershipSapAttendanceApiController extends Controller
{
    use \Modules\FieldLeadership\App\Traits\AuthorizesFlActions;
    private const MODULE_SLUG = 'field-leadership';

    public const MONTHS = [
        1  => 'january',
        2  => 'february',
        3  => 'march',
        4  => 'april',
        5  => 'may',
        6  => 'june',
        7  => 'july',
        8  => 'august',
        9  => 'september',
        10 => 'october',
        11 => 'november',
        12 => 'december',
    ];

    public const VALID_STATUSES = ['-', '1', 'FB', 'S', 'DL', 'OFF'];

    /**
     * Ekstrak array ID departemen dari request (mendukung single string/int, comma-separated, atau array).
     */
    protected function extractDepartmentIds(Request $request): array
    {
        $raw = $request->input('department_id') ?: $request->input('department_ids');
        if (is_array($raw)) {
            return array_values(array_filter($raw));
        }
        if (is_string($raw) && trim($raw) !== '') {
            return array_values(array_filter(explode(',', $raw)));
        }
        if (is_numeric($raw)) {
            return [(int) $raw];
        }
        return [];
    }

    /**
     * Matriks kehadiran tahunan ringkas (12 bulan Jan-Des).
     * Endpoint eksisting tetap dipertahankan untuk kompatibilitas.
     */
    public function matrix(Request $request)
    {
        $year = (int) $request->input('year', date('Y'));
        $perPage = max(1, min(100, (int) $request->input('per_page', 25)));
        $search = trim((string) $request->input('search', ''));
        $departmentIds = $this->extractDepartmentIds($request);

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
                'e.roster',
                'e.effective_date_onsite',
                'e.work_schedule',
                'd.name as department_name'
            );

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

        $employees = $query->orderBy('e.name')->paginate($perPage);
        $employeeIds = collect($employees->items())->pluck('id')->all();

        $attendance = collect();
        $grades = collect();

        if (!empty($employeeIds)) {
            $attendance = DB::table('sap_monthly')
                ->whereIn('employee_id', $employeeIds)
                ->where('year', $year)
                ->where('module_slug', self::MODULE_SLUG)
                ->whereNull('deleted_at')
                ->get()
                ->keyBy('employee_id');

            if (Schema::hasTable('sap_employee_grades')) {
                $grades = DB::table('sap_employee_grades')
                    ->whereIn('employee_id', $employeeIds)
                    ->where('year', $year)
                    ->where('module_slug', self::MODULE_SLUG)
                    ->pluck('grade_code', 'employee_id');
            }
        }

        $items = [];
        foreach ($employees->items() as $employee) {
            $row = $attendance->get($employee->id);
            $monthly = [];
            foreach (self::MONTHS as $monthNum => $monthKey) {
                $monthly[$monthKey] = $row ? (int) ($row->{$monthKey} ?? 0) : 0;
            }

            $items[] = [
                'employee_id'     => $employee->id,
                'name'            => $employee->name,
                'employee_number' => $employee->number ?: $employee->id_number,
                'position'        => $employee->position,
                'grade'           => $employee->grade,
                'grade_code'      => $grades->get($employee->id),
                'department_name' => $employee->department_name,
                'monthly'         => $monthly,
                'total'           => $row ? (int) $row->total : 0,
            ];
        }

        return ResponseFormatter::success([
            'year'       => $year,
            'data'       => $items,
            'pagination' => [
                'current_page' => $employees->currentPage(),
                'last_page'    => $employees->lastPage(),
                'per_page'     => $employees->perPage(),
                'total'        => $employees->total(),
            ],
        ], 'Matriks kehadiran berhasil dimuat.');
    }

    /**
     * Matriks Roster Harian Full 1 Tahun (365 Hari / 12 Bulan).
     */
    public function fullYearRoster(Request $request)
    {
        $year = (int) $request->input('year', date('Y'));
        $perPage = max(1, min(100, (int) $request->input('per_page', 25)));
        $search = trim((string) $request->input('search', ''));
        $departmentIds = $this->extractDepartmentIds($request);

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
                'e.roster',
                'e.effective_date_onsite',
                'e.work_schedule',
                'd.name as department_name'
            );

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

        $employees = $query->orderBy('e.name')->paginate($perPage);
        $employeeIds = collect($employees->items())->pluck('id')->all();

        // Resolusi hari transisi: akhir Desember tahun lalu & awal Januari tahun depan (Minggu–Sabtu)
        $jan1 = Carbon::create($year, 1, 1);
        $prevDecDays = [];
        if ($jan1->dayOfWeek > 0) {
            $startPrev = $jan1->copy()->startOfWeek(Carbon::SUNDAY);
            for ($d = $startPrev->copy(); $d->lt($jan1); $d->addDay()) {
                $prevDecDays[] = (int) $d->day;
            }
        } else {
            $prevDecDays = range(25, 31);
        }

        $dec31 = Carbon::create($year, 12, 31);
        $nextJanDays = [];
        if ($dec31->dayOfWeek < 6) {
            $endNext = $dec31->copy()->endOfWeek(Carbon::SATURDAY);
            for ($d = $dec31->copy()->addDay(); $d->lte($endNext); $d->addDay()) {
                $nextJanDays[] = (int) $d->day;
            }
        } else {
            $nextJanDays = range(1, 7);
        }

        // Ambil data roster harian dari sap_daily_rosters
        $dailyRecords = collect();
        $prevDecRecords = collect();
        $nextJanRecords = collect();
        $monthlyTotals = collect();
        $grades = collect();

        if (!empty($employeeIds)) {
            $dailyRecords = DB::table('sap_daily_rosters')
                ->whereIn('employee_id', $employeeIds)
                ->where('year', $year)
                ->where('module_slug', self::MODULE_SLUG)
                ->whereNull('deleted_at')
                ->get()
                ->groupBy('employee_id');

            $prevDecRecords = DB::table('sap_daily_rosters')
                ->whereIn('employee_id', $employeeIds)
                ->where('year', $year - 1)
                ->where('month', 12)
                ->where('module_slug', self::MODULE_SLUG)
                ->whereNull('deleted_at')
                ->get()
                ->keyBy('employee_id');

            $nextJanRecords = DB::table('sap_daily_rosters')
                ->whereIn('employee_id', $employeeIds)
                ->where('year', $year + 1)
                ->where('month', 1)
                ->where('module_slug', self::MODULE_SLUG)
                ->whereNull('deleted_at')
                ->get()
                ->keyBy('employee_id');

            $monthlyTotals = DB::table('sap_monthly')
                ->whereIn('employee_id', $employeeIds)
                ->where('year', $year)
                ->where('module_slug', self::MODULE_SLUG)
                ->whereNull('deleted_at')
                ->get()
                ->keyBy('employee_id');

            if (Schema::hasTable('sap_employee_grades')) {
                $grades = DB::table('sap_employee_grades')
                    ->whereIn('employee_id', $employeeIds)
                    ->where('year', $year)
                    ->where('module_slug', self::MODULE_SLUG)
                    ->pluck('grade_code', 'employee_id');
            }
        }

        $items = [];
        foreach ($employees->items() as $employee) {
            $empDaily = $dailyRecords->get($employee->id, collect())->keyBy('month');
            $empMonthly = $monthlyTotals->get($employee->id);

            $firstDaily = $empDaily->first();
            $empPattern = $firstDaily && $firstDaily->roster_pattern
                ? $firstDaily->roster_pattern
                : ($employee->roster ?: '5:2');

            $workDuration = $empPattern === '8:2' ? 56 : 35;
            $cycleLength  = $workDuration + 14;
            $baseStart = $employee->effective_date_onsite
                ? Carbon::parse($employee->effective_date_onsite)
                : Carbon::create($year, 1, 1);

            // 1. Roster hari transisi Desember tahun lalu
            $prevDecRow = $prevDecRecords->get($employee->id);
            $rawPrevDays = $prevDecRow && !empty($prevDecRow->attendance_days)
                ? (json_decode($prevDecRow->attendance_days, true) ?: [])
                : [];
            $prevStatuses = [];
            foreach ($prevDecDays as $d) {
                $prevStatuses[$d] = (string) ($rawPrevDays[$d] ?? '-');
            }

            // 2. Roster hari transisi Januari tahun depan
            $nextJanRow = $nextJanRecords->get($employee->id);
            $rawNextDays = $nextJanRow && !empty($nextJanRow->attendance_days)
                ? (json_decode($nextJanRow->attendance_days, true) ?: [])
                : [];
            $nextStatuses = [];
            foreach ($nextJanDays as $d) {
                $nextStatuses[$d] = (string) ($rawNextDays[$d] ?? '-');
            }

            $monthsData = [];
            $totalYtdHe = 0;

            for ($m = 1; $m <= 12; $m++) {
                $monthKey = self::MONTHS[$m];
                $daysInMonth = Carbon::create($year, $m, 1)->daysInMonth;
                $dailyRow = $empDaily->get($m);

                $days = [];
                $heCount = 0;
                $fbCount = 0;
                $sickCount = 0;
                $dutyCount = 0;
                $offCount = 0;

                if ($dailyRow && !empty($dailyRow->attendance_days)) {
                    $rawDays = json_decode($dailyRow->attendance_days, true) ?: [];
                    for ($d = 1; $d <= $daysInMonth; $d++) {
                        $st = (string) ($rawDays[$d] ?? '-');
                        $days[$d] = $st;
                        if ($st === '1') $heCount++;
                        elseif ($st === 'FB') $fbCount++;
                        elseif ($st === 'S') $sickCount++;
                        elseif ($st === 'DL') $dutyCount++;
                        elseif ($st === 'OFF') $offCount++;
                    }
                } else {
                    // Default Kosong '-' jika belum diinput atau digenerate
                    for ($d = 1; $d <= $daysInMonth; $d++) {
                        $days[$d] = '-';
                    }
                }

                $totalYtdHe += $heCount;

                $monthsData[$m] = [
                    'month_number' => $m,
                    'month_name'   => $monthKey,
                    'days_count'   => $daysInMonth,
                    'days'         => $days,
                    'he_count'     => $heCount,
                    'fb_count'     => $fbCount,
                    'sick_count'   => $sickCount,
                    'duty_count'   => $dutyCount,
                    'off_count'    => $offCount,
                    'standard_hk'  => $dailyRow ? (int) $dailyRow->standard_hk : 22,
                ];
            }

            $items[] = [
                'employee_id'           => $employee->id,
                'name'                  => $employee->name,
                'employee_number'       => $employee->number ?: $employee->id_number,
                'position'              => $employee->position,
                'grade'                 => $employee->grade,
                'grade_code'            => $grades->get($employee->id),
                'department_name'       => $employee->department_name,
                'roster_pattern'        => $empPattern,
                'empdb_roster'          => $employee->roster,
                'effective_date_onsite' => $employee->effective_date_onsite,
                'work_schedule'         => $employee->work_schedule,
                'transition_prev_days'  => $prevStatuses,
                'transition_next_days'  => $nextStatuses,
                'months'                => $monthsData,
                'total_ytd_he'          => $totalYtdHe,
            ];
        }

        return ResponseFormatter::success([
            'year'            => $year,
            'transition_prev' => [
                'year'  => $year - 1,
                'month' => 12,
                'label' => "Desember " . ($year - 1),
                'days'  => $prevDecDays,
            ],
            'transition_next' => [
                'year'  => $year + 1,
                'month' => 1,
                'label' => "Januari " . ($year + 1),
                'days'  => $nextJanDays,
            ],
            'data'            => $items,
            'pagination'      => [
                'current_page' => $employees->currentPage(),
                'last_page'    => $employees->lastPage(),
                'per_page'     => $employees->perPage(),
                'total'        => $employees->total(),
            ],
        ], 'Roster 365 hari tahunan berhasil dimuat.');
    }

    /**
     * Matriks Roster Fokus Bulanan (1 Bulan: 28-31 Hari, Bobot K3 & Pencapaian).
     */
    public function monthlyRoster(Request $request)
    {
        $year = (int) $request->input('year', date('Y'));
        $month = max(1, min(12, (int) $request->input('month', date('n'))));
        $perPage = max(1, min(100, (int) $request->input('per_page', 25)));
        $search = trim((string) $request->input('search', ''));
        $standardHk = max(1, min(31, (int) $request->input('standard_hk', 22)));
        $departmentIds = $this->extractDepartmentIds($request);
        $monthKey = self::MONTHS[$month];
        $daysInMonth = Carbon::create($year, $month, 1)->daysInMonth;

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
                'e.roster',
                'e.effective_date_onsite',
                'e.work_schedule',
                'd.name as department_name'
            );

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

        $employees = $query->orderBy('e.name')->paginate($perPage);
        $employeeIds = collect($employees->items())->pluck('id')->all();

        $calendarDays = $this->buildCalendarGrid($year, $month);

        $monthsNeeded = collect($calendarDays)->map(fn($cd) => [
            'year'  => (int) $cd['year'],
            'month' => (int) $cd['month'],
        ])->unique(fn($item) => $item['year'] . '-' . $item['month'])->values();

        $dailyRecordsMap = collect();
        $actuals = collect();
        $targetCalculations = [];
        $grades = collect();

        if (!empty($employeeIds)) {
            $dailyQuery = DB::table('sap_daily_rosters')
                ->whereIn('employee_id', $employeeIds)
                ->where('module_slug', self::MODULE_SLUG)
                ->whereNull('deleted_at')
                ->where(function ($query) use ($monthsNeeded) {
                    foreach ($monthsNeeded as $idx => $mn) {
                        if ($idx === 0) {
                            $query->where(function ($sub) use ($mn) {
                                $sub->where('year', $mn['year'])->where('month', $mn['month']);
                            });
                        } else {
                            $query->orWhere(function ($sub) use ($mn) {
                                $sub->where('year', $mn['year'])->where('month', $mn['month']);
                            });
                        }
                    }
                });

            $dailyRecords = $dailyQuery->get();
            $dailyRecordsMap = $dailyRecords->keyBy(fn($r) => $r->employee_id . ':' . $r->year . ':' . $r->month);

            if (Schema::hasTable('sap_monthly_actual')) {
                $actuals = DB::table('sap_monthly_actual')
                    ->whereIn('employee_id', $employeeIds)
                    ->where('year', $year)
                    ->where('module_slug', self::MODULE_SLUG)
                    ->whereNull('deleted_at')
                    ->get()
                    ->keyBy('employee_id');
            }

            if (class_exists(SapTargetCalculator::class)) {
                $targetCalculations = SapTargetCalculator::forEmployees($employeeIds, $year, self::MODULE_SLUG);
            }

            if (Schema::hasTable('sap_employee_grades')) {
                $grades = DB::table('sap_employee_grades')
                    ->whereIn('employee_id', $employeeIds)
                    ->where('year', $year)
                    ->where('module_slug', self::MODULE_SLUG)
                    ->pluck('grade_code', 'employee_id');
            }
        }

        $items = [];
        $sumHe = 0;
        $sumFb = 0;

        foreach ($employees->items() as $employee) {
            $activeMonthRow = $dailyRecordsMap->get($employee->id . ':' . $year . ':' . $month);

            $empPattern = $activeMonthRow && $activeMonthRow->roster_pattern
                ? $activeMonthRow->roster_pattern
                : ($employee->roster ?: '5:2');

            $defaultHk = $empPattern === '8:2' ? 24 : $standardHk;
            $currentHk = $activeMonthRow ? (int) $activeMonthRow->standard_hk : $defaultHk;

            $workDuration = $empPattern === '8:2' ? 56 : 35;
            $cycleLength  = $workDuration + 14;
            $baseStart = $employee->effective_date_onsite
                ? Carbon::parse($employee->effective_date_onsite)
                : Carbon::create($year, 1, 1);

            $calendarStatuses = [];
            $days = [];
            $heCount = 0;
            $fbCount = 0;
            $sickCount = 0;
            $dutyCount = 0;
            $offCount = 0;

            foreach ($calendarDays as $cDay) {
                $cYear = $cDay['year'];
                $cMonth = $cDay['month'];
                $cDayNum = $cDay['day'];
                $cDateStr = $cDay['date'];

                $rowForMonth = $dailyRecordsMap->get($employee->id . ':' . $cYear . ':' . $cMonth);
                $st = '-';

                if ($rowForMonth && !empty($rowForMonth->attendance_days)) {
                    $rawDays = json_decode($rowForMonth->attendance_days, true) ?: [];
                    $st = (string) ($rawDays[$cDayNum] ?? '-');
                } else {
                    $st = '-';
                }

                $calendarStatuses[$cDateStr] = $st;

                if ($cDay['is_current_month']) {
                    $days[$cDayNum] = $st;
                    if ($st === '1') $heCount++;
                    elseif ($st === 'FB') $fbCount++;
                    elseif ($st === 'S') $sickCount++;
                    elseif ($st === 'DL') $dutyCount++;
                    elseif ($st === 'OFF') $offCount++;
                }
            }

            $sumHe += $heCount;
            $sumFb += $fbCount;

            $items[] = [
                'employee_id'           => $employee->id,
                'name'                  => $employee->name,
                'employee_number'       => $employee->number ?: $employee->id_number,
                'position'              => $employee->position,
                'grade'                 => $employee->grade,
                'grade_code'            => $grades->get($employee->id),
                'department_name'       => $employee->department_name,
                'roster_pattern'        => $empPattern,
                'empdb_roster'          => $employee->roster,
                'effective_date_onsite' => $employee->effective_date_onsite,
                'work_schedule'         => $employee->work_schedule,
                'days'                  => $days,
                'calendar_statuses'     => $calendarStatuses,
                'he_count'              => $heCount,
                'fb_count'              => $fbCount,
                'sick_count'            => $sickCount,
                'duty_count'            => $dutyCount,
                'off_count'             => $offCount,
                'standard_hk'           => $currentHk,
                'correction_notes'      => $activeMonthRow ? $activeMonthRow->correction_notes : null,
            ];
        }

        $empCount = max(1, count($items));
        $avgHe = round($sumHe / $empCount, 1);

        return ResponseFormatter::success([
            'year'          => $year,
            'month'         => $month,
            'month_name'    => $monthKey,
            'days_count'    => $daysInMonth,
            'calendar_days' => $calendarDays,
            'data'          => $items,
            'summary'       => [
                'avg_he'          => $avgHe,
                'total_he'        => $sumHe,
                'total_fb'        => $sumFb,
                'total_employees' => $employees->total(),
            ],
            'pagination'    => [
                'current_page' => $employees->currentPage(),
                'last_page'    => $employees->lastPage(),
                'per_page'     => $employees->perPage(),
                'total'        => $employees->total(),
            ],
        ], "Matriks roster kalender bulan {$monthKey} berhasil dimuat.");
    }

    /**
     * Membangun grid penanggalan bulanan kalender (lengkap hari & tanggal):
     * - Meliputi leading days dari akhir bulan sebelumnya untuk melengkapi minggu awal (mulai Senin).
     * - Hari-hari aktif bulan berjalan (1 .. N).
     * - Trailing days dari awal bulan berikutnya untuk melengkapi minggu akhir (sampai Minggu).
     */
    private function buildCalendarGrid(int $year, int $month): array
    {
        $firstDay = Carbon::create($year, $month, 1);
        $lastDay  = Carbon::create($year, $month, 1)->endOfMonth();

        $dayNamesIndo = [
            0 => 'Min',
            1 => 'Sen',
            2 => 'Sel',
            3 => 'Rab',
            4 => 'Kam',
            5 => 'Jum',
            6 => 'Sab',
        ];

        $calendarDays = [];

        // 1. Hari-hari akhir bulan sebelumnya jika tgl 1 bukan Minggu (dayOfWeek > 0)
        $firstDayOfWeek = $firstDay->dayOfWeek; // 0 = Minggu .. 6 = Sabtu
        if ($firstDayOfWeek > 0) {
            $daysBefore = $firstDayOfWeek;
            for ($i = $daysBefore; $i >= 1; $i--) {
                $d = $firstDay->copy()->subDays($i);
                $calendarDays[] = [
                    'date'             => $d->format('Y-m-d'),
                    'year'             => (int) $d->year,
                    'month'            => (int) $d->month,
                    'day'              => (int) $d->day,
                    'day_name'         => $dayNamesIndo[$d->dayOfWeek],
                    'day_of_week'      => $d->dayOfWeek,
                    'iso_week'         => SapWeeklyCounter::getWeekNumber($d),
                    'iso_week_year'    => (int) $d->year,
                    'is_weekend'       => in_array($d->dayOfWeek, [0, 6]),
                    'is_current_month' => false,
                    'is_prev'          => true,
                    'is_next'          => false,
                    'month_label'      => (self::MONTHS[$d->month] ?? $d->format('M')) . ' ' . $d->year,
                ];
            }
        }

        // 2. Hari-hari bulan aktif (1 .. daysInMonth)
        for ($d = 1; $d <= $lastDay->day; $d++) {
            $cur = Carbon::create($year, $month, $d);
            $calendarDays[] = [
                'date'             => $cur->format('Y-m-d'),
                'year'             => $year,
                'month'            => $month,
                'day'              => $d,
                'day_name'         => $dayNamesIndo[$cur->dayOfWeek],
                'day_of_week'      => $cur->dayOfWeek,
                'iso_week'         => SapWeeklyCounter::getWeekNumber($cur),
                'iso_week_year'    => (int) $cur->year,
                'is_weekend'       => in_array($cur->dayOfWeek, [0, 6]),
                'is_current_month' => true,
                'is_prev'          => false,
                'is_next'          => false,
                'month_label'      => (self::MONTHS[$month] ?? $cur->format('M')) . ' ' . $year,
            ];
        }

        // 3. Hari-hari awal bulan berikutnya jika tgl terakhir bukan Sabtu (dayOfWeek < 6)
        $lastDayOfWeek = $lastDay->dayOfWeek;
        if ($lastDayOfWeek < 6) {
            $daysAfter = 6 - $lastDayOfWeek;
            for ($i = 1; $i <= $daysAfter; $i++) {
                $d = $lastDay->copy()->addDays($i);
                $calendarDays[] = [
                    'date'             => $d->format('Y-m-d'),
                    'year'             => (int) $d->year,
                    'month'            => (int) $d->month,
                    'day'              => (int) $d->day,
                    'day_name'         => $dayNamesIndo[$d->dayOfWeek],
                    'day_of_week'      => $d->dayOfWeek,
                    'iso_week'         => SapWeeklyCounter::getWeekNumber($d),
                    'iso_week_year'    => (int) $d->year,
                    'is_weekend'       => in_array($d->dayOfWeek, [0, 6]),
                    'is_current_month' => false,
                    'is_prev'          => false,
                    'is_next'          => true,
                    'month_label'      => (self::MONTHS[$d->month] ?? $d->format('M')) . ' ' . $d->year,
                ];
            }
        }

        return $calendarDays;
    }

    /**
     * Update/Koreksi 1 Sel Tanggal.
     */
    public function updateCell(Request $request)
    {
        $validated = $request->validate([
            'employee_id' => 'required|uuid|exists:employees,id',
            'year'        => 'required|integer|min:2020|max:2100',
            'month'       => 'required|integer|min:1|max:12',
            'day'         => 'required|integer|min:1|max:31',
            'status'      => ['required', 'string', Rule::in(self::VALID_STATUSES)],
            'note'        => 'nullable|string|max:255',
        ]);

        $empId = $validated['employee_id'];
        $year  = (int) $validated['year'];
        $month = (int) $validated['month'];
        $day   = (int) $validated['day'];
        $status= $validated['status'];
        $note  = $validated['note'] ?? null;
        $monthKey = self::MONTHS[$month];
        $daysInMonth = Carbon::create($year, $month, 1)->daysInMonth;

        if ($day > $daysInMonth) {
            return ResponseFormatter::error(null, "Tanggal {$day} tidak valid untuk bulan {$monthKey}.", 422);
        }

        $result = DB::transaction(function () use ($empId, $year, $month, $day, $status, $note, $monthKey, $daysInMonth) {
            $existing = DB::table('sap_daily_rosters')
                ->where('employee_id', $empId)
                ->where('year', $year)
                ->where('month', $month)
                ->where('module_slug', self::MODULE_SLUG)
                ->whereNull('deleted_at')
                ->first();

            $days = [];
            if ($existing) {
                $days = json_decode($existing->attendance_days, true) ?: [];
            } else {
                for ($d = 1; $d <= $daysInMonth; $d++) {
                    $days[$d] = '-';
                }
            }

            $days[$day] = $status;

            // Hitung metrik baru
            $heCount = 0;
            $fbCount = 0;
            $sickCount = 0;
            $dutyCount = 0;
            $offCount = 0;

            foreach ($days as $st) {
                if ($st === '1') $heCount++;
                elseif ($st === 'FB') $fbCount++;
                elseif ($st === 'S') $sickCount++;
                elseif ($st === 'DL') $dutyCount++;
                elseif ($st === 'OFF') $offCount++;
            }

            $standardHk = $existing ? (int) $existing->standard_hk : 22;
            $multiplier = $standardHk > 0 ? round($heCount / $standardHk, 2) : 1.00;

            if ($existing) {
                DB::table('sap_daily_rosters')->where('id', $existing->id)->update([
                    'attendance_days'     => json_encode($days),
                    'he_count'            => $heCount,
                    'fb_count'            => $fbCount,
                    'sick_count'          => $sickCount,
                    'business_trip_count' => $dutyCount,
                    'off_count'           => $offCount,
                    'multiplier'          => $multiplier,
                    'correction_notes'    => $note ?: $existing->correction_notes,
                    'updated_by'          => auth()->id(),
                    'updated_at'          => now(),
                ]);
            } else {
                DB::table('sap_daily_rosters')->insert([
                    'id'                  => (string) Str::uuid(),
                    'employee_id'         => $empId,
                    'user_id'             => DB::table('employees')->where('id', $empId)->value('user_id'),
                    'year'                => $year,
                    'month'               => $month,
                    'module_slug'         => self::MODULE_SLUG,
                    'roster_pattern'      => 'custom',
                    'standard_hk'         => $standardHk,
                    'attendance_days'     => json_encode($days),
                    'he_count'            => $heCount,
                    'fb_count'            => $fbCount,
                    'sick_count'          => $sickCount,
                    'business_trip_count' => $dutyCount,
                    'off_count'           => $offCount,
                    'multiplier'          => $multiplier,
                    'correction_notes'    => $note,
                    'created_by'          => auth()->id(),
                    'updated_by'          => auth()->id(),
                    'created_at'          => now(),
                    'updated_at'          => now(),
                ]);
            }

            // Sinkronkan ke sap_monthly
            $this->syncToSapMonthly($empId, $year, $monthKey, $heCount);

            return [
                'employee_id' => $empId,
                'month'       => $month,
                'day'         => $day,
                'status'      => $status,
                'he_count'    => $heCount,
                'fb_count'    => $fbCount,
                'multiplier'  => $multiplier,
            ];
        });

        return ResponseFormatter::success($result, 'Status tanggal berhasil disimpan & disinkronkan.');
    }

    /**
     * Corrective Edit: Koreksi Rentang Tanggal (Date-Range Correction).
     */
    public function correctRange(Request $request)
    {
        $validated = $request->validate([
            'employee_id' => 'required|uuid|exists:employees,id',
            'start_date'  => 'required|date_format:Y-m-d',
            'end_date'    => 'required|date_format:Y-m-d|after_or_equal:start_date',
            'status'      => ['required', 'string', Rule::in(self::VALID_STATUSES)],
            'reason'      => 'nullable|string|max:500',
        ]);

        $empId     = $validated['employee_id'];
        $startDate = Carbon::parse($validated['start_date']);
        $endDate   = Carbon::parse($validated['end_date']);
        $status    = $validated['status'];
        $reason    = $validated['reason'] ?? 'Koreksi jadwal operasional';

        // Petakan tanggal-tanggal ke dalam bulan-bulannya
        $affectedMonths = [];
        $cursor = $startDate->copy();

        while ($cursor->lte($endDate)) {
            $y = $cursor->year;
            $m = $cursor->month;
            $d = $cursor->day;

            if (!isset($affectedMonths[$y])) {
                $affectedMonths[$y] = [];
            }
            if (!isset($affectedMonths[$y][$m])) {
                $affectedMonths[$y][$m] = [];
            }
            $affectedMonths[$y][$m][] = $d;

            $cursor->addDay();
        }

        DB::transaction(function () use ($empId, $affectedMonths, $status, $reason) {
            foreach ($affectedMonths as $year => $months) {
                foreach ($months as $month => $daysList) {
                    $monthKey = self::MONTHS[$month];
                    $daysInMonth = Carbon::create($year, $month, 1)->daysInMonth;

                    $existing = DB::table('sap_daily_rosters')
                        ->where('employee_id', $empId)
                        ->where('year', $year)
                        ->where('month', $month)
                        ->where('module_slug', self::MODULE_SLUG)
                        ->whereNull('deleted_at')
                        ->first();

                    $days = [];
                    if ($existing) {
                        $days = json_decode($existing->attendance_days, true) ?: [];
                    } else {
                        for ($d = 1; $d <= $daysInMonth; $d++) {
                            $days[$d] = '-';
                        }
                    }

                    foreach ($daysList as $targetDay) {
                        $days[$targetDay] = $status;
                    }

                    $heCount = 0;
                    $fbCount = 0;
                    $sickCount = 0;
                    $dutyCount = 0;
                    $offCount = 0;

                    foreach ($days as $st) {
                        if ($st === '1') $heCount++;
                        elseif ($st === 'FB') $fbCount++;
                        elseif ($st === 'S') $sickCount++;
                        elseif ($st === 'DL') $dutyCount++;
                        elseif ($st === 'OFF') $offCount++;
                    }

                    $standardHk = $existing ? (int) $existing->standard_hk : 22;
                    $multiplier = $standardHk > 0 ? round($heCount / $standardHk, 2) : 1.00;

                    $userName = auth()->user()?->name ?? 'Admin';
                    $noteEntry = date('d/m/Y H:i') . " [{$userName}]: {$reason}";
                    $combinedNotes = $existing && $existing->correction_notes
                        ? $existing->correction_notes . "\n" . $noteEntry
                        : $noteEntry;

                    if ($existing) {
                        DB::table('sap_daily_rosters')->where('id', $existing->id)->update([
                            'attendance_days'     => json_encode($days),
                            'he_count'            => $heCount,
                            'fb_count'            => $fbCount,
                            'sick_count'          => $sickCount,
                            'business_trip_count' => $dutyCount,
                            'off_count'           => $offCount,
                            'multiplier'          => $multiplier,
                            'correction_notes'    => $combinedNotes,
                            'updated_by'          => auth()->id(),
                            'updated_at'          => now(),
                        ]);
                    } else {
                        DB::table('sap_daily_rosters')->insert([
                            'id'                  => (string) Str::uuid(),
                            'employee_id'         => $empId,
                            'user_id'             => DB::table('employees')->where('id', $empId)->value('user_id'),
                            'year'                => $year,
                            'month'               => $month,
                            'module_slug'         => self::MODULE_SLUG,
                            'roster_pattern'      => 'corrective',
                            'standard_hk'         => $standardHk,
                            'attendance_days'     => json_encode($days),
                            'he_count'            => $heCount,
                            'fb_count'            => $fbCount,
                            'sick_count'          => $sickCount,
                            'business_trip_count' => $dutyCount,
                            'off_count'           => $offCount,
                            'multiplier'          => $multiplier,
                            'correction_notes'    => $combinedNotes,
                            'created_by'          => auth()->id(),
                            'updated_by'          => auth()->id(),
                            'created_at'          => now(),
                            'updated_at'          => now(),
                        ]);
                    }

                    $this->syncToSapMonthly($empId, $year, $monthKey, $heCount);
                }
            }
        });

        return ResponseFormatter::success(null, "Koreksi rentang tanggal berhasil diterapkan & disinkronkan.");
    }

    /**
     * Terapkan Pola Roster Site Massal: 5:2 (35H / 14FB) atau 8:2 (56H / 14FB).
     */
    public function applySitePattern(Request $request)
    {
        $validated = $request->validate([
            'pattern'       => ['required', 'string', Rule::in(['5:2', '8:2'])],
            'start_date'    => 'required|date_format:Y-m-d',
            'year'          => 'required|integer|min:2020|max:2100',
            'scope'         => ['required', 'string', Rule::in(['month', 'year'])],
            'month'         => 'nullable|integer|min:1|max:12',
            'employee_ids'  => 'required|array|min:1',
            'employee_ids.*'=> 'uuid|exists:employees,id',
        ]);

        $pattern     = $validated['pattern'];
        $baseStart   = Carbon::parse($validated['start_date']);
        $year        = (int) $validated['year'];
        $scope       = $validated['scope'];
        $targetMonth = !empty($validated['month']) ? (int) $validated['month'] : null;
        $employeeIds = $validated['employee_ids'];

        // Parameter siklus
        // 5:2 -> 35 hari 1, 14 hari FB (siklus 49 hari)
        // 8:2 -> 56 hari 1, 14 hari FB (siklus 70 hari)
        $workDuration = $pattern === '8:2' ? 56 : 35;
        $fbDuration   = 14;
        $cycleLength  = $workDuration + $fbDuration;

        $monthsToProcess = $scope === 'month' && $targetMonth ? [$targetMonth] : range(1, 12);
        // Bila menerapkan setahun penuh, otomatis terapkan juga ke tahun berikutnya agar siklus akhir Des & awal Jan bersambung
        $yearsToProcess = ($scope === 'year') ? [$year, $year + 1] : [$year];

        DB::transaction(function () use ($pattern, $baseStart, $yearsToProcess, $monthsToProcess, $employeeIds, $workDuration, $cycleLength) {
            foreach ($employeeIds as $empId) {
                // Simpan tanggal acuan dan pola roster di tabel employees
                DB::table('employees')->where('id', $empId)->update([
                    'roster'                => $pattern,
                    'effective_date_onsite' => $baseStart->toDateString(),
                    'updated_at'            => now(),
                ]);

                foreach ($yearsToProcess as $procYear) {
                    foreach ($monthsToProcess as $m) {
                        $monthKey = self::MONTHS[$m];
                        $daysInMonth = Carbon::create($procYear, $m, 1)->daysInMonth;

                        $days = [];
                        $heCount = 0;
                        $fbCount = 0;

                        for ($d = 1; $d <= $daysInMonth; $d++) {
                            $currentDate = Carbon::create($procYear, $m, $d);
                            $diffInDays = $baseStart->diffInDays($currentDate, false);

                            // Hitung posisi siklus modulo
                            $cyclePos = (($diffInDays % $cycleLength) + $cycleLength) % $cycleLength;

                            if ($cyclePos < $workDuration) {
                                $days[$d] = '1';
                                $heCount++;
                            } else {
                                $days[$d] = 'FB';
                                $fbCount++;
                            }
                        }

                        $existing = DB::table('sap_daily_rosters')
                            ->where('employee_id', $empId)
                            ->where('year', $procYear)
                            ->where('month', $m)
                            ->where('module_slug', self::MODULE_SLUG)
                            ->whereNull('deleted_at')
                            ->first();

                        $standardHk = $pattern === '8:2' ? 24 : 22;
                        $multiplier = round($heCount / $standardHk, 2);

                        if ($existing) {
                            DB::table('sap_daily_rosters')->where('id', $existing->id)->update([
                                'roster_pattern'      => $pattern,
                                'attendance_days'     => json_encode($days),
                                'he_count'            => $heCount,
                                'fb_count'            => $fbCount,
                                'sick_count'          => 0,
                                'business_trip_count' => 0,
                                'off_count'           => 0,
                                'multiplier'          => $multiplier,
                                'updated_by'          => auth()->id(),
                                'updated_at'          => now(),
                            ]);
                        } else {
                            DB::table('sap_daily_rosters')->insert([
                                'id'                  => (string) Str::uuid(),
                                'employee_id'         => $empId,
                                'user_id'             => DB::table('employees')->where('id', $empId)->value('user_id'),
                                'year'                => $procYear,
                                'month'               => $m,
                                'module_slug'         => self::MODULE_SLUG,
                                'roster_pattern'      => $pattern,
                                'standard_hk'         => $standardHk,
                                'attendance_days'     => json_encode($days),
                                'he_count'            => $heCount,
                                'fb_count'            => $fbCount,
                                'sick_count'          => 0,
                                'business_trip_count' => 0,
                                'off_count'           => 0,
                                'multiplier'          => $multiplier,
                                'created_by'          => auth()->id(),
                                'updated_by'          => auth()->id(),
                                'created_at'          => now(),
                                'updated_at'          => now(),
                            ]);
                        }

                        $this->syncToSapMonthly($empId, $procYear, $monthKey, $heCount);
                    }
                }
            }
        });

        $count = count($employeeIds);
        $scopeName = $scope === 'month' ? "Bulan " . self::MONTHS[$targetMonth] : "Setahun Penuh";

        return ResponseFormatter::success(null, "Pola Roster {$pattern} berhasil diterapkan ({$scopeName}) untuk {$count} personil.");
    }

    /**
     * Update target manual / override.
     */
    public function updateTarget(Request $request)
    {
        $validated = $request->validate([
            'employee_id' => 'required|uuid|exists:employees,id',
            'year'        => 'required|integer|min:2020|max:2100',
            'month'       => ['required', 'string', Rule::in(array_values(self::MONTHS))],
            'value'       => 'required|integer|min:0|max:100',
        ]);

        $month = $validated['month'];
        $val   = (int) $validated['value'];

        DB::transaction(function () use ($validated, $month, $val) {
            $existing = DB::table('sap_monthly_target')
                ->where('employee_id', $validated['employee_id'])
                ->where('year', $validated['year'])
                ->where('module_slug', self::MODULE_SLUG)
                ->whereNull('deleted_at')
                ->first();

            if ($existing) {
                $merged = array_merge((array) $existing, [$month => $val]);
                DB::table('sap_monthly_target')->where('id', $existing->id)->update([
                    $month         => $val,
                    'total'        => $this->sumMonths($merged),
                    'target_source'=> 'manual',
                    'updated_by'   => auth()->id(),
                    'updated_at'   => now(),
                ]);
            } else {
                $data = [
                    'id'            => (string) Str::uuid(),
                    'employee_id'   => $validated['employee_id'],
                    'user_id'       => DB::table('employees')->where('id', $validated['employee_id'])->value('user_id'),
                    'year'          => $validated['year'],
                    'module_slug'   => self::MODULE_SLUG,
                    'target_source' => 'manual',
                    'created_by'    => auth()->id(),
                    'updated_by'    => auth()->id(),
                    'created_at'    => now(),
                    'updated_at'    => now(),
                ];
                foreach (self::MONTHS as $m) {
                    $data[$m] = 0;
                }
                $data[$month] = $val;
                $data['total'] = $val;

                DB::table('sap_monthly_target')->insert($data);
            }
        });

        return ResponseFormatter::success(null, 'Target observasi manual berhasil disimpan.');
    }

    /**
     * Ekspor CSV Roster & Kehadiran SAP.
     */
    public function exportCsv(Request $request)
    {
        $year = (int) $request->input('year', date('Y'));
        $month = $request->input('month') ? (int) $request->input('month') : null;
        $departmentIds = $this->extractDepartmentIds($request);

        $query = DB::table('employees as e')
            ->leftJoin('departments as d', 'e.department_id', '=', 'd.id')
            ->select(
                'e.id',
                'e.name',
                'e.number',
                'e.id_number',
                'e.position',
                'e.grade',
                'd.name as department_name'
            )
            ->orderBy('e.name');

        if (Schema::hasColumn('employees', 'resign_date')) {
            $query->where(function ($q) {
                $q->whereNull('e.resign_date')
                  ->orWhere('e.resign_date', '>', now()->toDateString());
            });
        }

        // Terapkan cakupan departemen (Hanya system_admin yang bisa lihat semua)
        $this->flApplySapDepartmentScope($query, $departmentIds, 'e.department_id');

        $employees = $query->get();
        $employeeIds = $employees->pluck('id')->all();

        $dailyRecords = DB::table('sap_daily_rosters')
            ->whereIn('employee_id', $employeeIds)
            ->where('year', $year)
            ->where('module_slug', self::MODULE_SLUG)
            ->whereNull('deleted_at')
            ->get()
            ->groupBy('employee_id');

        $filename = $month
            ? "Laporan_Roster_SAP_{$year}_Bulan_" . self::MONTHS[$month] . ".csv"
            : "Laporan_Roster_SAP_Full_{$year}.csv";

        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($employees, $dailyRecords, $year, $month) {
            $output = fopen('php://output', 'w');
            fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF)); // UTF-8 BOM

            if ($month) {
                // Ekspor 1 Bulan: Kolom Tgl 1..31 + Summary
                $monthKey = self::MONTHS[$month];
                $daysInMonth = Carbon::create($year, $month, 1)->daysInMonth;

                $headerRow = ['Nama Karyawan', 'NIK', 'Jabatan', 'Departemen'];
                for ($d = 1; $d <= $daysInMonth; $d++) {
                    $headerRow[] = "Tgl {$d}";
                }
                $headerRow[] = 'Total HE (1)';
                $headerRow[] = 'Field Break (FB)';
                $headerRow[] = 'Standar HK';
                $headerRow[] = 'Pengali';

                fputcsv($output, $headerRow);

                foreach ($employees as $emp) {
                    $empRow = $dailyRecords->get($emp->id, collect())->firstWhere('month', $month);
                    $days = $empRow ? (json_decode($empRow->attendance_days, true) ?: []) : [];

                    $row = [
                        $emp->name,
                        $emp->number ?: $emp->id_number,
                        $emp->position ?: $emp->grade,
                        $emp->department_name,
                    ];

                    $he = 0;
                    $fb = 0;
                    for ($d = 1; $d <= $daysInMonth; $d++) {
                        $st = (string) ($days[$d] ?? '1');
                        $row[] = $st;
                        if ($st === '1') $he++;
                        elseif ($st === 'FB') $fb++;
                    }

                    $row[] = $he;
                    $row[] = $fb;
                    $row[] = $empRow ? $empRow->standard_hk : 22;
                    $row[] = $empRow ? $empRow->multiplier : round($he / 22, 2);

                    fputcsv($output, $row);
                }
            } else {
                // Ekspor Full Year: Jan s/d Des
                $headerRow = ['Nama Karyawan', 'NIK', 'Jabatan', 'Departemen'];
                foreach (self::MONTHS as $mNum => $mKey) {
                    $headerRow[] = ucfirst($mKey);
                }
                $headerRow[] = 'Total HE YTD';

                fputcsv($output, $headerRow);

                foreach ($employees as $emp) {
                    $empMonths = $dailyRecords->get($emp->id, collect())->keyBy('month');
                    $row = [
                        $emp->name,
                        $emp->number ?: $emp->id_number,
                        $emp->position ?: $emp->grade,
                        $emp->department_name,
                    ];

                    $totalYtd = 0;
                    for ($m = 1; $m <= 12; $m++) {
                        $mRow = $empMonths->get($m);
                        $he = $mRow ? (int) $mRow->he_count : 0;
                        $row[] = $he;
                        $totalYtd += $he;
                    }
                    $row[] = $totalYtd;

                    fputcsv($output, $row);
                }
            }

            fclose($output);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Sinkronkan HE harian ke tabel sap_monthly.
     */
    private function syncToSapMonthly(string $employeeId, int $year, string $monthKey, int $heCount): void
    {
        $existing = DB::table('sap_monthly')
            ->where('employee_id', $employeeId)
            ->where('year', $year)
            ->where('module_slug', self::MODULE_SLUG)
            ->whereNull('deleted_at')
            ->first();

        if ($existing) {
            $merged = array_merge((array) $existing, [$monthKey => $heCount]);
            DB::table('sap_monthly')->where('id', $existing->id)->update([
                $monthKey    => $heCount,
                'total'      => $this->sumMonths($merged),
                'updated_by' => auth()->id(),
                'updated_at' => now(),
            ]);
        } else {
            $data = [
                'id'          => (string) Str::uuid(),
                'employee_id' => $employeeId,
                'user_id'     => DB::table('employees')->where('id', $employeeId)->value('user_id'),
                'year'        => $year,
                'module_slug' => self::MODULE_SLUG,
                'created_by'  => auth()->id(),
                'updated_by'  => auth()->id(),
                'created_at'  => now(),
                'updated_at'  => now(),
            ];

            foreach (self::MONTHS as $m) {
                $data[$m] = 0;
            }

            $data[$monthKey] = $heCount;
            $data['total'] = $heCount;

            DB::table('sap_monthly')->insert($data);
        }
    }

    /**
     * Jumlahkan 12 kolom bulan dari sebuah baris.
     */
    private function sumMonths(array $row): int
    {
        $total = 0;
        foreach (self::MONTHS as $month) {
            $total += (int) ($row[$month] ?? 0);
        }
        return $total;
    }

    /**
     * Download Excel template untuk Roster Kehadiran SAP.
     */
    public function downloadTemplate(Request $request)
    {
        @ini_set('memory_limit', '512M');
        @set_time_limit(300);

        $year = (int) $request->input('year', date('Y'));
        $month = (int) $request->input('month', 0);
        $departmentIds = $this->extractDepartmentIds($request);

        $query = DB::table('employees as e')
            ->leftJoin('departments as d', 'e.department_id', '=', 'd.id')
            ->select(
                'e.id',
                'e.name',
                DB::raw('COALESCE(e.id_number, e.number) as nik'),
                'd.name as department_name',
                'e.position as position_name'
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

        $employees = $query->get();

        // Ambil data roster yang sudah tersimpan di database jika ada
        $rosters = DB::table('sap_daily_rosters')
            ->where('year', $year)
            ->whereIn('employee_id', $employees->pluck('id'))
            ->get()
            ->groupBy(function ($item) {
                return $item->employee_id . '_' . $item->month;
            });

        $monthSuffix = $month >= 1 && $month <= 12 ? "_Bulan_{$month}" : "_FullYear";
        $fileName = "Rekap_Kehadiran_SAP_{$year}{$monthSuffix}.xlsx";

        return Excel::download(
            new FieldLeadershipSapAttendanceTemplateExport($employees, $year, $month, $rosters),
            $fileName
        );
    }

    /**
     * Import Excel Roster Kehadiran SAP.
     */
    public function importRoster(Request $request, FieldLeadershipSapAttendanceImportService $importService)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv|max:10240',
            'year' => 'nullable|integer|min:2020|max:2099',
            'month' => 'nullable|integer|min:0|max:12',
        ]);

        $file = $request->file('file');
        $year = (int) $request->input('year', date('Y'));
        $month = (int) $request->input('month', 0);

        try {
            $result = $importService->import($file, $year, $month);
            return ResponseFormatter::success($result, 'Roster kehadiran SAP berhasil diimpor.');
        } catch (\Exception $e) {
            return ResponseFormatter::error(null, 'Gagal mengimpor roster: ' . $e->getMessage(), 500);
        }
    }
}
