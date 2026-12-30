<?php

namespace Modules\FieldLeadership\App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Penghitung target SAP per karyawan.
 *
 * PRIORITAS PERHITUNGAN (dari tertinggi ke terendah):
 *
 *   1. Override manual   → sap_monthly_target.target_source = 'manual'
 *   2. Bobot grade       → sap_setup x rasio kehadiran (sap_monthly)
 *   3. Fallback          → field_leadership_parameters.annual_target
 *
 * Alasan override manual tetap di atas: tabel sap_monthly_target sudah berisi
 * data yang diset admin. Bila rumus baru didahulukan, semua target yang sudah
 * disepakati akan berubah diam-diam saat fitur diaktifkan.
 *
 * Feature flag `fieldleadership.sap.attendance_enabled` mengendalikan langkah 2.
 * Saat false, fungsi ini berperilaku persis seperti sebelum Opsi C diterapkan.
 *
 * KINERJA
 * -------
 * `forEmployees()` memuat seluruh data pendukung dengan 4 query untuk berapa pun
 * jumlah karyawan. Ini yang dipakai `matrix()` dan `export()` yang menampilkan
 * ratusan baris sekaligus. `forEmployee()` hanya pembungkus untuk satu baris.
 */
class SapTargetCalculator
{
    private const MODULE_SLUG = 'field-leadership';

    public const MONTHS = [
        'january', 'february', 'march', 'april', 'may', 'june',
        'july', 'august', 'september', 'october', 'november', 'december',
    ];

    /**
     * Peta kategori jabatan → kolom bobot pada sap_setup.
     *
     * Kuncinya sengaja memakai nama yang sama dengan kolomnya (tanpa akhiran
     * `_target`), supaya tidak perlu menghafal singkatan. Sebelumnya dipakai
     * `pjo` / `pja` / `maker` yang tidak jelas bagi pengguna.
     */
    public const GRADE_CODES = ['dept_head', 'foreman_supervisor', 'section_head', 'non_staff'];

    private const GRADE_TO_COLUMN = [
        'dept_head'          => 'dept_head_target',
        'foreman_supervisor' => 'foreman_supervisor_target',
        'section_head'       => 'section_head_target',
        'non_staff'          => 'non_staff_target',
        'employee'           => 'non_staff_target', // alias legacy
    ];

    /**
     * Target bulanan standar sesuai matriks acuan resmi bila setup belum lengkap.
     */
    public const DEFAULT_MONTHLY_WEIGHTS = [
        'dept_head'          => 1,  // SMI 1
        'foreman_supervisor' => 10, // JSA 2 + Inspeksi 2 + PTO 4 + OSPEK 2
        'section_head'       => 8,  // Inspeksi 2 + PTO 4 + OSPEK 2
        'non_staff'          => 4,  // FL - HR 4
        'employee'           => 4,
    ];

    public static function isEnabled(): bool
    {
        return (bool) config('fieldleadership.sap.attendance_enabled', false);
    }

    /**
     * Hitung target untuk satu karyawan pada satu tahun.
     *
     * @return array{total:int, monthly:array<string,int>, source:string}
     */
    public static function forEmployee(string $employeeId, int $year, ?string $moduleSlug = null): array
    {
        $all = self::forEmployees([$employeeId], $year, $moduleSlug);

        return $all[$employeeId] ?? self::fallback($year);
    }

    /**
     * Hitung target untuk banyak karyawan sekaligus.
     *
     * @param  array<int, string>  $employeeIds
     * @return array<string, array{total:int, monthly:array<string,int>, source:string}>
     */
    public static function forEmployees(array $employeeIds, int $year, ?string $moduleSlug = null): array
    {
        $moduleSlug = $moduleSlug ?: self::MODULE_SLUG;
        $employeeIds = array_values(array_unique(array_filter($employeeIds)));

        if (empty($employeeIds)) {
            return [];
        }

        $fallback = self::fallback($year);

        // Tanpa override, tanpa tabel, atau flag mati: semua jatuh ke fallback.
        $overrides = self::loadOverrides($employeeIds, $year, $moduleSlug);

        $grades = Schema::hasTable('sap_employee_grades')
            ? self::loadGrades($employeeIds, $year, $moduleSlug)
            : [];
        $setups = Schema::hasTable('sap_setup')
            ? self::loadSetups($year, $moduleSlug)
            : collect();

        $attendance = (self::isEnabled() && Schema::hasTable('sap_monthly'))
            ? self::loadAttendance($employeeIds, $year, $moduleSlug)
            : [];

        $result = [];

        foreach ($employeeIds as $employeeId) {
            $override = $overrides[$employeeId] ?? null;

            if ($override !== null) {
                $result[$employeeId] = $override;
                continue;
            }

            $gradeCode = $grades[$employeeId] ?? null;

            if ($gradeCode === null || !isset(self::GRADE_TO_COLUMN[$gradeCode])) {
                $result[$employeeId] = $fallback;
                continue;
            }

            $attendanceRow = $attendance[$employeeId] ?? null;

            if (self::isEnabled() && $attendanceRow !== null) {
                $calcRes = self::computeFromFormula(
                    $attendanceRow,
                    self::GRADE_TO_COLUMN[$gradeCode],
                    $setups,
                    $year
                );
                $calcRes['grade_code'] = $gradeCode;
                $result[$employeeId] = $calcRes;
            } else {
                $calcRes = self::computeFixedTarget(
                    $gradeCode,
                    $setups,
                    $year
                );
                $calcRes['grade_code'] = $gradeCode;
                $result[$employeeId] = $calcRes;
            }
        }

        return $result;
    }

    /**
     * Hitung target bulanan tetap berdasarkan akumulasi target program di sap_setup
     * untuk kategori grade yang bersangkutan.
     */
    public static function computeFixedTarget(string $gradeCode, $setups, int $year): array
    {
        $weightColumn = self::GRADE_TO_COLUMN[$gradeCode] ?? 'non_staff_target';
        $defaultWeight = self::DEFAULT_MONTHLY_WEIGHTS[$gradeCode] ?? 4;

        $totalWeight = 0.0;
        if ($setups && $setups->isNotEmpty()) {
            foreach ($setups as $setup) {
                $w = (float) ($setup->{$weightColumn} ?? 0);
                if ($w <= 0 && $weightColumn === 'non_staff_target') {
                    $w = (float) ($setup->employee_target ?? 0);
                }
                if ($w > 0) {
                    $totalWeight += $w;
                }
            }
        }

        if ($totalWeight <= 0) {
            $totalWeight = (float) $defaultWeight;
        }

        $monthlyWeight = (int) round($totalWeight);
        $monthly = array_fill_keys(self::MONTHS, $monthlyWeight);
        $total = $monthlyWeight * 12;

        return [
            'total'          => $total,
            'monthly'        => $monthly,
            'source'         => 'grade-target',
            'grade_code'     => $gradeCode,
            'monthly_target' => $monthlyWeight,
        ];
    }

    /**
     * Rumus inti: untuk setiap bulan, jumlahkan (hadir ÷ hari dalam bulan) × bobot
     * dari seluruh program aktif, lalu bulatkan.
     *
     * Bobot dijumlahkan lebih dulu baru dikalikan rasio, bukan dibulatkan per
     * program, supaya pembulatan tidak menumpuk galat saat ada banyak program.
     */
    private static function computeFromFormula(object $attendance, string $weightColumn, $setups, int $year): array
    {
        $monthly = [];
        $total = 0;

        foreach (self::MONTHS as $index => $month) {
            $daysInMonth = Carbon::create($year, $index + 1, 1)->daysInMonth;
            $present = (int) ($attendance->{$month} ?? 0);

            $monthTarget = 0.0;

            if ($present > 0 && $daysInMonth > 0) {
                $totalWeight = 0.0;

                foreach ($setups as $setup) {
                    $weight = (float) ($setup->{$weightColumn} ?? 0);

                    if ($weight > 0) {
                        $totalWeight += $weight;
                    }
                }

                $monthTarget = ($present / $daysInMonth) * $totalWeight;
            }

            $rounded = (int) round($monthTarget);
            $monthly[$month] = $rounded;
            $total += $rounded;
        }

        return [
            'total'   => $total,
            'monthly' => $monthly,
            'source'  => 'grade-formula',
        ];
    }

    /**
     * Target manual per karyawan.
     *
     * Baris dengan target_source selain 'manual' (mis. 'grade-formula' dari
     * perhitungan sebelumnya) TIDAK dianggap override, agar bisa dihitung ulang.
     *
     * @return array<string, array{total:int, monthly:array<string,int>, source:string}>
     */
    private static function loadOverrides(array $employeeIds, int $year, string $moduleSlug): array
    {
        if (!Schema::hasTable('sap_monthly_target')) {
            return [];
        }

        $hasSource = Schema::hasColumn('sap_monthly_target', 'target_source');
        $hasDeletedAt = Schema::hasColumn('sap_monthly_target', 'deleted_at');

        $query = DB::table('sap_monthly_target')
            ->whereIn('employee_id', $employeeIds)
            ->where('year', $year)
            ->where('module_slug', $moduleSlug);

        if ($hasDeletedAt) {
            $query->whereNull('deleted_at');
        }

        // Kolom target_source baru ditambahkan di Fase 1; bila belum ada
        // (deployment lama), semua baris dianggap manual.
        if ($hasSource) {
            $query->where(function ($q) {
                $q->where('target_source', 'manual')
                    ->orWhereNull('target_source');
            });
        }

        $overrides = [];

        foreach ($query->get() as $row) {
            $monthly = [];
            foreach (self::MONTHS as $month) {
                $monthly[$month] = (int) ($row->{$month} ?? 0);
            }

            $overrides[$row->employee_id] = [
                'total'   => (int) $row->total,
                'monthly' => $monthly,
                'source'  => 'manual',
            ];
        }

        return $overrides;
    }

    /**
     * @return array<string, object>
     */
    private static function loadAttendance(array $employeeIds, int $year, string $moduleSlug): array
    {
        $query = DB::table('sap_monthly')
            ->whereIn('employee_id', $employeeIds)
            ->where('year', $year)
            ->where('module_slug', $moduleSlug);

        if (Schema::hasColumn('sap_monthly', 'deleted_at')) {
            $query->whereNull('deleted_at');
        }

        return $query->get()->keyBy('employee_id')->all();
    }

    /**
     * @return array<string, string>
     */
    private static function loadGrades(array $employeeIds, int $year, string $moduleSlug): array
    {
        $mapped = DB::table('sap_employee_grades')
            ->whereIn('employee_id', $employeeIds)
            ->where('year', $year)
            ->where('module_slug', $moduleSlug)
            ->pluck('grade_code', 'employee_id')
            ->all();

        $unmappedIds = array_diff($employeeIds, array_keys($mapped));
        if (!empty($unmappedIds)) {
            $empRows = DB::table('employees')
                ->whereIn('id', $unmappedIds)
                ->select('id', 'position', 'grade')
                ->get();

            foreach ($empRows as $emp) {
                $mapped[$emp->id] = SapWeeklyCounter::detectGradeCode($emp->position, $emp->grade);
            }
        }

        return $mapped;
    }

    private static function loadSetups(int $year, string $moduleSlug)
    {
        $query = DB::table('sap_setup')
            ->where('year', $year)
            ->where(function ($q) use ($moduleSlug) {
                $q->where('module_slug', $moduleSlug)
                  ->orWhereNull('module_slug');
            })
            ->where('is_active', true);

        if (Schema::hasColumn('sap_setup', 'deleted_at')) {
            $query->whereNull('deleted_at');
        }

        return $query->get();
    }

    /**
     * Target cadangan: parameter tahunan dibagi rata 12 bulan.
     *
     * @return array{total:int, monthly:array<string,int>, source:string}
     */
    public static function fallback(int $year): array
    {
        $annual = 100;

        if (Schema::hasTable('field_leadership_parameters')) {
            $parameter = DB::table('field_leadership_parameters')->first();
            if ($parameter && isset($parameter->annual_target)) {
                $annual = (int) $parameter->annual_target;
            }
        }

        $perMonth = (int) floor($annual / 12);
        $remainder = $annual % 12;

        $monthly = [];
        foreach (self::MONTHS as $index => $month) {
            $monthly[$month] = $perMonth + ($index < $remainder ? 1 : 0);
        }

        return [
            'total'   => $annual,
            'monthly' => $monthly,
            'source'  => 'fallback',
        ];
    }
}
