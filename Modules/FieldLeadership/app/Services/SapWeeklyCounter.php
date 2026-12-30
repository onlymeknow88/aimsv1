<?php

namespace Modules\FieldLeadership\App\Services;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Service untuk menghitung rincian aktivitas mingguan (Weeks Continue 1..53)
 * dan bulanan per program K3 (PTO, HR, TTT, JSA, OSPEK) per karyawan.
 *
 * Menghasilkan struktur breakdown program yang siap digunakan oleh
 * tampilan matriks expandable / collapse di UI.
 */
class SapWeeklyCounter
{
    public const MONTHS = [
        'january', 'february', 'march', 'april', 'may', 'june',
        'july', 'august', 'september', 'october', 'november', 'december',
    ];

    public const PROGRAM_ORDER = ['pto', 'hr', 'ttt', 'jsa', 'ospek'];

    public const PROGRAM_TITLES = [
        'pto'   => 'Planned Task Observation (PTO)',
        'hr'    => 'FL - HR (Hazard Report)',
        'ttt'   => 'Take Time Talk (TTT)',
        'jsa'   => 'Job Safety Analysis (JSA)',
        'ospek' => 'Observasi Pengendalian Kritis (OSPEK)',
    ];

    /**
     * Hitung nomor minggu dalam satu tahun kalender berbasis konvensi Minggu–Sabtu.
     * - Week 1: 01 Januari s/d Sabtu pertama tahun berjalan.
     * - Week 2..53: Setiap hari Minggu memulai pekan baru dan berakhir pada hari Sabtu.
     *
     * @param Carbon $date
     * @return int
     */
    public static function getWeekNumber(Carbon $date): int
    {
        $year = (int) $date->year;
        $jan1 = Carbon::create($year, 1, 1)->startOfDay();

        // Carbon dayOfWeek: 0 (Sunday) s.d. 6 (Saturday)
        $jan1DayOfWeek = (int) $jan1->dayOfWeek;
        $firstSaturday = (clone $jan1)->addDays(6 - $jan1DayOfWeek);

        if ($date->lte($firstSaturday)) {
            return 1;
        }

        $firstSunday = (clone $firstSaturday)->addDay();
        $diffDays = $firstSunday->diffInDays($date);

        return 2 + (int) floor($diffDays / 7);
    }

    /**
     * Mengembalikan rentang tanggal (start_date s/d end_date) untuk nomor minggu tertentu.
     * Awal pekan selalu hari Minggu (atau 01 Jan), akhir pekan selalu hari Sabtu (atau 31 Des).
     *
     * @param int $year
     * @param int $week
     * @return array{start_date: string, end_date: string}
     */
    public static function getWeekDateRange(int $year, int $week): array
    {
        $jan1 = Carbon::create($year, 1, 1)->startOfDay();
        $jan1DayOfWeek = (int) $jan1->dayOfWeek;
        $firstSaturday = (clone $jan1)->addDays(6 - $jan1DayOfWeek);
        $dec31 = Carbon::create($year, 12, 31)->startOfDay();

        if ($week <= 1) {
            return [
                'start_date' => $jan1->format('Y-m-d'),
                'end_date'   => $firstSaturday->format('Y-m-d'),
            ];
        }

        $startSun = (clone $firstSaturday)->addDays(1 + ($week - 2) * 7);
        $endSat   = (clone $startSun)->addDays(6);

        if ($startSun->gt($dec31)) {
            $startSun = clone $dec31;
        }
        if ($endSat->gt($dec31)) {
            $endSat = clone $dec31;
        }

        return [
            'start_date' => $startSun->format('Y-m-d'),
            'end_date'   => $endSat->format('Y-m-d'),
        ];
    }

    /**
     * Hitung breakdown program mingguan dan bulanan untuk sekumpulan karyawan.
     *
     * @param  array<int, string>  $employeeIds
     * @param  int                 $year
     * @param  string|null         $startDate
     * @param  string|null         $endDate
     * @return array<string, array<int, array<string, mixed>>>
     */
    public static function forEmployees(array $employeeIds, int $year, ?string $startDate = null, ?string $endDate = null): array
    {
        $employeeIds = array_values(array_unique(array_filter($employeeIds)));
        if (empty($employeeIds)) {
            return [];
        }

        // 1. Ambil setup target per program untuk tahun aktif
        $setupTargets = self::loadSetupTargets($year);

        // 2. Ambil pemetaan grade karyawan (dept_head, foreman_supervisor, employee)
        $grades = self::loadGrades($employeeIds, $year);

        // 3. Ambil data mingguan & bulanan FL (PTO, TTT, HR)
        $flData = self::loadFlWeekly($employeeIds, $year, $startDate, $endDate);

        // 4. Ambil data mingguan & bulanan JSA
        $jsaData = self::loadJsaWeekly($employeeIds, $year, $startDate, $endDate);

        // 5. Cache data program realisasi (OSPEK, SMI, Inspeksi, dll)
        $realisasiCache = [];

        // Tentukan daftar program yang diiterasi: dari setup bila ada, atau fallback acuan
        $programKeys = !empty($setupTargets)
            ? array_keys($setupTargets)
            : self::PROGRAM_ORDER;

        // 6. Susun rincian program per karyawan
        $result = [];

        foreach ($employeeIds as $empId) {
            $gradeCode = $grades[$empId] ?? 'non_staff';
            $empPrograms = [];

            foreach ($programKeys as $slug) {
                $setup = $setupTargets[$slug] ?? null;
                $targetMonthly = 0.0;

                if ($setup) {
                    if ($gradeCode === 'dept_head') {
                        $targetMonthly = (float) ($setup['dept_head_target'] ?? 0);
                    } elseif ($gradeCode === 'foreman_supervisor') {
                        $targetMonthly = (float) ($setup['foreman_supervisor_target'] ?? 0);
                    } elseif ($gradeCode === 'section_head') {
                        $targetMonthly = (float) ($setup['section_head_target'] ?? 0);
                    } else {
                        // Grade 'non_staff' / 'employee'
                        $targetMonthly = (float) ($setup['non_staff_target'] ?? $setup['employee_target'] ?? 0);
                    }
                } else {
                    // Fallback sesuai matriks acuan resmi bila setup belum ada
                    $targetMonthly = match ($slug) {
                        'pto'   => in_array($gradeCode, ['foreman_supervisor', 'section_head']) ? 4.0 : 0.0,
                        'hr'    => in_array($gradeCode, ['non_staff', 'employee']) ? 4.0 : 0.0,
                        'ttt'   => in_array($gradeCode, ['foreman_supervisor', 'section_head']) ? 2.0 : 0.0,
                        'jsa'   => $gradeCode === 'foreman_supervisor' ? 2.0 : 0.0,
                        'ospek' => in_array($gradeCode, ['foreman_supervisor', 'section_head']) ? 2.0 : 0.0,
                        default => 0.0,
                    };
                }

                // Ambil data aktual mingguan dan bulanan sesuai program
                $normalizedSlug = $setup['normalized_slug'] ?? self::normalizeSlug($slug) ?? $slug;

                if ($normalizedSlug === 'pto') {
                    $programActual = $flData[$empId]['pto'] ?? self::emptyProgramData();
                } elseif ($normalizedSlug === 'hr') {
                    $programActual = $flData[$empId]['hr'] ?? self::emptyProgramData();
                } elseif ($normalizedSlug === 'ttt') {
                    $programActual = $flData[$empId]['ttt'] ?? self::emptyProgramData();
                } elseif ($normalizedSlug === 'jsa') {
                    $programActual = $jsaData[$empId] ?? self::emptyProgramData();
                } else {
                    if (!isset($realisasiCache[$normalizedSlug])) {
                        $realisasiCache[$normalizedSlug] = self::loadRealisasiWeekly($employeeIds, $year, $normalizedSlug);
                    }
                    $programActual = $realisasiCache[$normalizedSlug][$empId] ?? self::emptyProgramData();
                }

                $actualTotal = (int) ($programActual['total'] ?? 0);

                // ATURAN PENYARINGAN KARYAWAN:
                // Program ditampilkan bila karyawan memiliki target > 0 ATAU aktivitas aktual > 0
                $isVisible = ($targetMonthly > 0) || ($actualTotal > 0);
                if (!$isVisible) {
                    continue;
                }

                $programName = $setup['name'] ?? self::PROGRAM_TITLES[$slug] ?? strtoupper($slug);
                $period = $setup['period'] ?? 'month';
                $isWeekly = $period === 'week';

                $targetValue = $targetMonthly > 0 ? (int) round($targetMonthly) : 0;
                $targetAnnual = $isWeekly
                    ? (int) round($targetValue * 52)
                    : (int) round($targetValue * 12);
                $monthlyEq = $isWeekly
                    ? (int) round($targetValue * 4.33)
                    : $targetValue;

                $empPrograms[] = [
                    'slug'           => $normalizedSlug ?: $slug,
                    'name'           => $programName,
                    'period'         => $period,
                    'target_value'   => $targetValue,
                    'target_monthly' => $monthlyEq,
                    'target_annual'  => $targetAnnual,
                    'actual_total'   => $actualTotal,
                    'monthly'        => $programActual['monthly'] ?? array_fill_keys(self::MONTHS, 0),
                    'weeks'          => $programActual['weeks'] ?? [],
                ];
            }

            $result[$empId] = $empPrograms;
        }

        return $result;
    }

    /**
     * Memuat setup target dari sap_setup untuk tahun aktif.
     */
    private static function loadSetupTargets(int $year): array
    {
        if (!Schema::hasTable('sap_setup')) {
            return [];
        }

        $query = DB::table('sap_setup')
            ->where('year', $year)
            ->where('is_active', true);

        if (Schema::hasColumn('sap_setup', 'deleted_at')) {
            $query->whereNull('deleted_at');
        }

        $rows = $query->get();
        $map = [];

        foreach ($rows as $row) {
            $normalized = self::normalizeSlug($row->slug ?: $row->safety_accountability_program);
            $slug = $normalized ?: \Illuminate\Support\Str::slug($row->safety_accountability_program);

            $map[$slug] = [
                'id'                        => $row->id,
                'slug'                      => $slug,
                'normalized_slug'           => $normalized,
                'name'                      => $row->safety_accountability_program,
                'period'                    => $row->period ?? 'month',
                'dept_head_target'          => (float) ($row->dept_head_target ?? 0),
                'foreman_supervisor_target' => (float) ($row->foreman_supervisor_target ?? 0),
                'section_head_target'       => (float) ($row->section_head_target ?? 0),
                'non_staff_target'          => (float) ($row->non_staff_target ?? $row->employee_target ?? 0),
            ];
        }

        return $map;
    }

    /**
     * Normalisasi slug dari nama / slug program ke slug standar.
     */
    public static function normalizeSlug(string $text): ?string
    {
        $clean = strtolower(trim(str_replace(['-', '_'], ' ', $text)));
        $rawLower = strtolower(trim($text));

        if (str_contains($clean, 'pto') || str_contains($clean, 'planned task') || str_contains($clean, 'rencana tugas')) {
            return 'pto';
        }
        if (str_contains($clean, 'ttt') || str_contains($clean, 'take time talk') || str_contains($clean, 'takes time talk')) {
            return 'ttt';
        }
        if (str_contains($clean, 'hr') || str_contains($clean, 'hazard report') || str_contains($clean, 'kondisi tidak aman')) {
            return 'hr';
        }
        if (str_contains($clean, 'jsa') || str_contains($clean, 'safety analysis')) {
            return 'jsa';
        }
        if (str_contains($clean, 'ospek') || str_contains($clean, 'pengendalian kritis') || str_contains($clean, 'risiko mayor')) {
            return 'ospek';
        }
        if (str_contains($clean, 'smi') || str_contains($clean, 'senior management inspection')) {
            return 'smi';
        }
        if (str_contains($clean, 'inspeksi tempat kerja') || (str_contains($clean, 'inspeksi') && !str_contains($clean, 'smi'))) {
            return 'inspeksi-tempat-kerja';
        }
        if (str_contains($clean, 'evaluasi') && (str_contains($clean, 'pjp') || str_contains($clean, 'perusahaan jasa'))) {
            return 'evaluasi-pjp';
        }
        if (str_contains($clean, 'evaluasi') && str_contains($clean, 'kontraktor')) {
            return 'evaluasi-kontraktor';
        }
        if (str_contains($clean, 'risk profile') || str_contains($clean, 'profil risiko')) {
            return 'risk-profile';
        }

        return null;
    }

    /**
     * Memuat grade SAP karyawan dari sap_employee_grades.
     * Bila belum dipetakan, fallback cerdas berdasarkan jabatan/posisi di tabel employees.
     */
    private static function loadGrades(array $employeeIds, int $year): Collection
    {
        $mapped = collect();
        if (Schema::hasTable('sap_employee_grades')) {
            $mapped = DB::table('sap_employee_grades')
                ->whereIn('employee_id', $employeeIds)
                ->where('year', $year)
                ->where('module_slug', 'field-leadership')
                ->pluck('grade_code', 'employee_id');
        }

        $unmappedIds = array_diff($employeeIds, $mapped->keys()->all());
        if (!empty($unmappedIds)) {
            $empRows = DB::table('employees')
                ->whereIn('id', $unmappedIds)
                ->select('id', 'position', 'grade')
                ->get();

            foreach ($empRows as $emp) {
                $mapped[$emp->id] = self::detectGradeCode($emp->position, $emp->grade);
            }
        }

        return $mapped;
    }

    /**
     * Deteksi otomatis grade_code dari posisi/jabatan atau grade karyawan.
     */
    public static function detectGradeCode(?string $position, ?string $grade): string
    {
        $text = strtolower(trim(($position ?? '') . ' ' . ($grade ?? '')));
        if (str_contains($text, 'dept') || str_contains($text, 'div head') || str_contains($text, 'division')) {
            return 'dept_head';
        }
        if (str_contains($text, 'section head') || str_contains($text, 'sec head') || str_contains($text, 'superintendent')) {
            return 'section_head';
        }
        if (str_contains($text, 'foreman') || str_contains($text, 'supervisor') || str_contains($text, 'spv') || str_contains($text, 'pengawas')) {
            return 'foreman_supervisor';
        }
        return 'non_staff';
    }

    /**
     * Memuat data aktivitas mingguan & bulanan FL (PTO, TTT, HR).
     */
    private static function loadFlWeekly(array $employeeIds, int $year, ?string $startDate, ?string $endDate): array
    {
        $result = [];
        foreach ($employeeIds as $id) {
            $result[$id] = [
                'pto' => self::emptyProgramData(),
                'hr'  => self::emptyProgramData(),
                'ttt' => self::emptyProgramData(),
            ];
        }

        [$idToEmployee, $searchIds] = self::resolveFlIdentifiers($employeeIds);

        $rows = collect();

        // 1. Dokumen yang dibuat sendiri
        if (!empty($searchIds)) {
            $q1 = DB::table('field_leaderships as fl')
                ->whereIn('fl.created_by', $searchIds);

            if ($startDate && $endDate) {
                $q1->whereBetween('fl.date', [$startDate, $endDate]);
            } else {
                $q1->whereYear('fl.date', $year);
            }

            $rows = $rows->concat(
                $q1->select('fl.id', 'fl.date', 'fl.type', 'fl.created_by')
                    ->get()
                    ->map(fn ($r) => (object) [
                        'employee_id' => $idToEmployee[$r->created_by] ?? null,
                        'id'          => $r->id,
                        'date'        => (string) $r->date,
                        'type'        => $r->type,
                    ])
            );
        }

        // 2. Dokumen orang lain yang diikuti sebagai anggota tim
        $q2 = DB::table('field_leadership_members as m')
            ->join('field_leaderships as fl', 'fl.id', '=', 'm.fl_id')
            ->whereIn('m.employee_id', $employeeIds);

        if ($startDate && $endDate) {
            $q2->whereBetween('fl.date', [$startDate, $endDate]);
        } else {
            $q2->whereYear('fl.date', $year);
        }

        $rows = $rows->concat(
            $q2->select('m.employee_id', 'fl.id', 'fl.date', 'fl.type')
                ->get()
                ->map(fn ($r) => (object) [
                    'employee_id' => $r->employee_id,
                    'id'          => $r->id,
                    'date'        => (string) $r->date,
                    'type'        => $r->type,
                ])
        );

        $seen = [];

        foreach ($rows as $row) {
            if (empty($row->employee_id) || empty($row->date)) {
                continue;
            }

            $uniqueKey = $row->employee_id . '|' . $row->id;
            if (isset($seen[$uniqueKey])) {
                continue;
            }
            $seen[$uniqueKey] = true;

            $slug = self::normalizeSlug((string) $row->type);
            if (!$slug || !isset($result[$row->employee_id][$slug])) {
                continue;
            }

            $carbon = Carbon::parse($row->date);
            $week = self::getWeekNumber($carbon);
            $monthIndex = (int) $carbon->month - 1;
            $monthKey = self::MONTHS[$monthIndex] ?? 'january';

            $result[$row->employee_id][$slug]['weeks'][$week] = ($result[$row->employee_id][$slug]['weeks'][$week] ?? 0) + 1;
            $result[$row->employee_id][$slug]['monthly'][$monthKey] = ($result[$row->employee_id][$slug]['monthly'][$monthKey] ?? 0) + 1;
            $result[$row->employee_id][$slug]['total']++;
        }

        return $result;
    }

    /**
     * Memuat data aktivitas mingguan & bulanan JSA.
     */
    private static function loadJsaWeekly(array $employeeIds, int $year, ?string $startDate, ?string $endDate): array
    {
        $result = [];
        foreach ($employeeIds as $id) {
            $result[$id] = self::emptyProgramData();
        }

        if (!SapJsaCounter::available()) {
            return $result;
        }

        $docs = SapJsaCounter::documents($employeeIds, $year, $startDate, $endDate);

        foreach ($docs as $doc) {
            $empId = $doc->employee_id ?? null;
            if (!$empId || !isset($result[$empId])) {
                continue;
            }

            $dateStr = $doc->doc_date ?? null;
            $carbon = $dateStr ? Carbon::parse($dateStr) : Carbon::create($year, $doc->month ?? 1, 1);
            $week = self::getWeekNumber($carbon);
            $monthIndex = (int) ($doc->month ? $doc->month - 1 : $carbon->month - 1);
            $monthKey = self::MONTHS[$monthIndex] ?? 'january';

            $result[$empId]['weeks'][$week] = ($result[$empId]['weeks'][$week] ?? 0) + 1;
            $result[$empId]['monthly'][$monthKey] = ($result[$empId]['monthly'][$monthKey] ?? 0) + 1;
            $result[$empId]['total']++;
        }

        return $result;
    }

    /**
     * Memuat data aktivitas mingguan & bulanan dari sap_weekly_actual & sap_monthly_actual.
     */
    private static function loadRealisasiWeekly(array $employeeIds, int $year, string $moduleSlug): array
    {
        $result = [];
        foreach ($employeeIds as $id) {
            $result[$id] = self::emptyProgramData();
        }

        $slugs = array_values(array_unique(array_filter([$moduleSlug, self::normalizeSlug($moduleSlug)])));

        if (Schema::hasTable('sap_weekly_actual')) {
            $weeklyRows = DB::table('sap_weekly_actual')
                ->whereIn('employee_id', $employeeIds)
                ->where('year', $year)
                ->whereIn('module_slug', $slugs)
                ->when(Schema::hasColumn('sap_weekly_actual', 'deleted_at'), fn ($q) => $q->whereNull('deleted_at'))
                ->get();

            foreach ($weeklyRows as $r) {
                $empId = $r->employee_id;
                $w = (int) $r->week_number;
                $val = (int) $r->value;

                if ($val > 0 && isset($result[$empId])) {
                    $result[$empId]['weeks'][$w] = ($result[$empId]['weeks'][$w] ?? 0) + $val;
                    $result[$empId]['total'] += $val;
                }
            }
        }

        // Ambil bulanan dari sap_monthly_actual bila ada
        if (Schema::hasTable('sap_monthly_actual')) {
            $monthlyRows = DB::table('sap_monthly_actual')
                ->whereIn('employee_id', $employeeIds)
                ->where('year', $year)
                ->whereIn('module_slug', $slugs)
                ->when(Schema::hasColumn('sap_monthly_actual', 'deleted_at'), fn ($q) => $q->whereNull('deleted_at'))
                ->get()
                ->keyBy('employee_id');

            foreach ($employeeIds as $id) {
                if (isset($monthlyRows[$id])) {
                    $row = (array) $monthlyRows[$id];
                    foreach (self::MONTHS as $m) {
                        $result[$id]['monthly'][$m] = (int) ($row[$m] ?? 0);
                    }
                    if ($result[$id]['total'] === 0 && isset($row['total'])) {
                        $result[$id]['total'] = (int) $row['total'];
                    }
                }
            }
        }

        return $result;
    }

    /**
     * Memuat data aktivitas mingguan & bulanan OSPEK dari sap_weekly_actual & sap_monthly_actual.
     */
    private static function loadOspekWeekly(array $employeeIds, int $year): array
    {
        return self::loadRealisasiWeekly($employeeIds, $year, 'ospek');
    }

    /**
     * Struktur kosong untuk data program.
     */
    private static function emptyProgramData(): array
    {
        return [
            'total'   => 0,
            'monthly' => array_fill_keys(self::MONTHS, 0),
            'weeks'   => [],
        ];
    }

    /**
     * Resolusi identifier untuk employees.
     */
    private static function resolveFlIdentifiers(array $employeeIds): array
    {
        $employees = DB::table('employees')
            ->whereIn('id', $employeeIds)
            ->select('id', 'user_id')
            ->get();

        $idToEmployee = [];
        $searchIds = [];

        foreach ($employees as $e) {
            $idToEmployee[$e->id] = $e->id;
            $searchIds[] = $e->id;

            if (!empty($e->user_id)) {
                $idToEmployee[$e->user_id] = $e->id;
                $searchIds[] = $e->user_id;
            }
        }

        return [$idToEmployee, array_values(array_unique($searchIds))];
    }
}
