<?php

namespace Modules\FieldLeadership\tests\Unit;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\FieldLeadership\App\Services\SapTargetCalculator;
use Tests\TestCase;

/**
 * Unit test SapTargetCalculator.
 *
 * ATURAN KERAS (lihat agent/fl_tdd_rules.md):
 * - WAJIB DatabaseTransactions: tiap test rollback, DB dev tidak tersentuh.
 * - DILARANG RefreshDatabase / migrate:fresh / truncate.
 * - DILARANG upload file.
 */
class SapTargetCalculatorTest extends TestCase
{
    use DatabaseTransactions;

    private const MONTHS = [
        'january', 'february', 'march', 'april', 'may', 'june',
        'july', 'august', 'september', 'october', 'november', 'december',
    ];

    private string $employeeId;

    protected function setUp(): void
    {
        parent::setUp();

        // Pakai karyawan yang sudah ada agar tidak mengubah data master.
        $this->employeeId = DB::table('employees')->value('id');

        if (!$this->employeeId) {
            $this->markTestSkipped('Tidak ada data employees untuk diuji.');
        }

        // Bersihkan sisa data uji untuk karyawan ini (di dalam transaksi).
        $this->purgeEmployeeData();

        config(['fieldleadership.sap.attendance_enabled' => false]);
    }

    private function purgeEmployeeData(): void
    {
        foreach (['sap_monthly', 'sap_monthly_target', 'sap_employee_grades'] as $table) {
            DB::table($table)
                ->where('employee_id', $this->employeeId)
                ->where('year', 2099)
                ->delete();
        }

        DB::table('sap_setup')->where('year', 2099)->delete();
    }

    private function makeSetup(array $rows): void
    {
        foreach ($rows as $row) {
            DB::table('sap_setup')->insert(array_merge([
                'id'                            => (string) Str::uuid(),
                'year'                          => 2099,
                'slug'                          => 'test-program',
                'module_slug'                   => 'field-leadership',
                'safety_accountability_program' => 'Test Program',
                'dept_head_target'              => 0,
                'foreman_supervisor_target'     => 0,
                'employee_target'               => 0,
                'is_active'                     => true,
                'created_at'                    => now(),
                'updated_at'                    => now(),
            ], $row));
        }
    }

    private function makeAttendance(array $months): void
    {
        $data = [
            'id'          => (string) Str::uuid(),
            'employee_id' => $this->employeeId,
            'year'        => 2099,
            'module_slug' => 'field-leadership',
            'created_at'  => now(),
            'updated_at'  => now(),
        ];

        foreach (self::MONTHS as $month) {
            $data[$month] = (int) ($months[$month] ?? 0);
        }

        $data['total'] = array_sum(array_intersect_key($data, array_flip(self::MONTHS)));

        DB::table('sap_monthly')->insert($data);
    }

    private function makeGrade(string $code): void
    {
        DB::table('sap_employee_grades')->insert([
            'id'          => (string) Str::uuid(),
            'employee_id' => $this->employeeId,
            'year'        => 2099,
            'module_slug' => 'field-leadership',
            'grade_code'  => $code,
            'created_at'  => now(),
            'updated_at'  => now(),
        ]);
    }

    private function makeManualTarget(int $total, string $source = 'manual'): void
    {
        $data = [
            'id'            => (string) Str::uuid(),
            'employee_id'   => $this->employeeId,
            'year'          => 2099,
            'module_slug'   => 'field-leadership',
            'total'         => $total,
            'target_source' => $source,
            'created_at'    => now(),
            'updated_at'    => now(),
        ];

        foreach (self::MONTHS as $month) {
            $data[$month] = (int) floor($total / 12);
        }

        DB::table('sap_monthly_target')->insert($data);
    }

    // ── 1. Prioritas ─────────────────────────────────────────────────────────

    public function test_flag_off_returns_fallback(): void
    {
        config(['fieldleadership.sap.attendance_enabled' => false]);

        $this->makeGrade('foreman_supervisor');
        $this->makeAttendance(['january' => 22]);
        $this->makeSetup([['foreman_supervisor_target' => 8]]);

        $result = SapTargetCalculator::forEmployee($this->employeeId, 2099);

        $this->assertSame('fallback', $result['source']);
        $this->assertSame(100, $result['total']);
    }

    public function test_manual_override_takes_precedence(): void
    {
        config(['fieldleadership.sap.attendance_enabled' => true]);

        $this->makeGrade('foreman_supervisor');
        $this->makeAttendance(['january' => 22]);
        $this->makeSetup([['foreman_supervisor_target' => 8]]);
        $this->makeManualTarget(150);

        $result = SapTargetCalculator::forEmployee($this->employeeId, 2099);

        $this->assertSame('manual', $result['source']);
        $this->assertSame(150, $result['total']);
    }

    public function test_grade_formula_source_is_not_treated_as_override(): void
    {
        config(['fieldleadership.sap.attendance_enabled' => true]);

        $this->makeGrade('foreman_supervisor');
        $this->makeAttendance(['january' => 31]);
        $this->makeSetup([['foreman_supervisor_target' => 10]]);
        $this->makeManualTarget(999, 'grade-formula');

        $result = SapTargetCalculator::forEmployee($this->employeeId, 2099);

        $this->assertSame('grade-formula', $result['source']);
        $this->assertSame(10, $result['monthly']['january']);
    }

    // ── 2. Rumus ─────────────────────────────────────────────────────────────

    public function test_formula_multiplies_weight_by_attendance_ratio(): void
    {
        config(['fieldleadership.sap.attendance_enabled' => true]);

        $this->makeGrade('foreman_supervisor');
        $this->makeAttendance(['january' => 22]); // Januari 31 hari
        $this->makeSetup([['foreman_supervisor_target' => 8]]);

        $result = SapTargetCalculator::forEmployee($this->employeeId, 2099);

        // (22/31) * 8 = 5.677 -> 6
        $this->assertSame(6, $result['monthly']['january']);
    }

    public function test_uses_different_weight_per_grade(): void
    {
        config(['fieldleadership.sap.attendance_enabled' => true]);

        $this->makeAttendance(['january' => 31]);
        $this->makeSetup([[
            'dept_head_target'          => 20,
            'foreman_supervisor_target' => 10,
            'employee_target'           => 5,
        ]]);

        $this->makeGrade('dept_head');
        $this->assertSame(20, SapTargetCalculator::forEmployee($this->employeeId, 2099)['monthly']['january']);

        DB::table('sap_employee_grades')
            ->where('employee_id', $this->employeeId)->where('year', 2099)
            ->update(['grade_code' => 'foreman_supervisor']);
        $this->assertSame(10, SapTargetCalculator::forEmployee($this->employeeId, 2099)['monthly']['january']);

        DB::table('sap_employee_grades')
            ->where('employee_id', $this->employeeId)->where('year', 2099)
            ->update(['grade_code' => 'employee']);
        $this->assertSame(5, SapTargetCalculator::forEmployee($this->employeeId, 2099)['monthly']['january']);
    }

    public function test_sums_multiple_active_programs(): void
    {
        config(['fieldleadership.sap.attendance_enabled' => true]);

        $this->makeGrade('foreman_supervisor');
        $this->makeAttendance(['january' => 31]);
        $this->makeSetup([
            ['slug' => 'program-a', 'foreman_supervisor_target' => 8],
            ['slug' => 'program-b', 'foreman_supervisor_target' => 6],
        ]);

        $result = SapTargetCalculator::forEmployee($this->employeeId, 2099);

        $this->assertSame(14, $result['monthly']['january']);
    }

    public function test_inactive_program_is_ignored(): void
    {
        config(['fieldleadership.sap.attendance_enabled' => true]);

        $this->makeGrade('foreman_supervisor');
        $this->makeAttendance(['january' => 31]);
        $this->makeSetup([
            ['slug' => 'program-a', 'foreman_supervisor_target' => 8],
            ['slug' => 'program-b', 'foreman_supervisor_target' => 6, 'is_active' => false],
        ]);

        $this->assertSame(8, SapTargetCalculator::forEmployee($this->employeeId, 2099)['monthly']['january']);
    }

    // ── 3. Kasus batas ───────────────────────────────────────────────────────

    public function test_zero_attendance_yields_zero(): void
    {
        config(['fieldleadership.sap.attendance_enabled' => true]);

        $this->makeGrade('foreman_supervisor');
        $this->makeAttendance([]);
        $this->makeSetup([['foreman_supervisor_target' => 8]]);

        $result = SapTargetCalculator::forEmployee($this->employeeId, 2099);

        $this->assertSame(0, $result['total']);
        $this->assertSame(0, $result['monthly']['january']);
    }

    public function test_full_attendance_equals_weight(): void
    {
        config(['fieldleadership.sap.attendance_enabled' => true]);

        $this->makeGrade('employee');
        $this->makeSetup([['employee_target' => 12]]);
        $this->makeAttendance([
            'january'  => 31,
            'february' => 28,
            'december' => 31,
        ]);

        $result = SapTargetCalculator::forEmployee($this->employeeId, 2099);

        $this->assertSame(12, $result['monthly']['january']);
        $this->assertSame(12, $result['monthly']['february']);
        $this->assertSame(12, $result['monthly']['december']);
        $this->assertSame(36, $result['total']);
    }

    public function test_missing_grade_falls_back(): void
    {
        config(['fieldleadership.sap.attendance_enabled' => true]);

        $this->makeAttendance(['january' => 22]);
        $this->makeSetup([['foreman_supervisor_target' => 8]]);

        $this->assertSame('fallback', SapTargetCalculator::forEmployee($this->employeeId, 2099)['source']);
    }

    public function test_unknown_grade_code_falls_back(): void
    {
        config(['fieldleadership.sap.attendance_enabled' => true]);

        $this->makeGrade('kode-tidak-dikenal');
        $this->makeAttendance(['january' => 22]);
        $this->makeSetup([['foreman_supervisor_target' => 8]]);

        $this->assertSame('fallback', SapTargetCalculator::forEmployee($this->employeeId, 2099)['source']);
    }

    public function test_missing_attendance_falls_back(): void
    {
        config(['fieldleadership.sap.attendance_enabled' => true]);

        $this->makeGrade('foreman_supervisor');
        $this->makeSetup([['foreman_supervisor_target' => 8]]);

        $this->assertSame('fallback', SapTargetCalculator::forEmployee($this->employeeId, 2099)['source']);
    }

    public function test_missing_setup_falls_back(): void
    {
        config(['fieldleadership.sap.attendance_enabled' => true]);

        $this->makeGrade('foreman_supervisor');
        $this->makeAttendance(['january' => 22]);

        $this->assertSame('fallback', SapTargetCalculator::forEmployee($this->employeeId, 2099)['source']);
    }

    // ── 4. Bentuk keluaran ───────────────────────────────────────────────────

    public function test_returns_all_twelve_months(): void
    {
        $result = SapTargetCalculator::forEmployee($this->employeeId, 2099);

        $this->assertCount(12, $result['monthly']);

        foreach (self::MONTHS as $month) {
            $this->assertArrayHasKey($month, $result['monthly']);
        }
    }

    public function test_total_equals_sum_of_monthly(): void
    {
        config(['fieldleadership.sap.attendance_enabled' => true]);

        $this->makeGrade('foreman_supervisor');
        $this->makeAttendance(['january' => 22, 'february' => 20, 'march' => 15]);
        $this->makeSetup([['foreman_supervisor_target' => 8]]);

        $result = SapTargetCalculator::forEmployee($this->employeeId, 2099);

        $this->assertSame(array_sum($result['monthly']), $result['total']);
    }
}
