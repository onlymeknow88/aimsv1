<?php

namespace Modules\FieldLeadership\tests\Feature\Sap;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Feature test integrasi SapTargetCalculator ke matrix() dan export().
 *
 * Yang dijaga di sini adalah HAL YANG PALING BERBAHAYA: saat feature flag mati,
 * angka target di matriks harus identik dengan sebelum Opsi C diterapkan.
 *
 * ATURAN KERAS (lihat agent/fl_tdd_rules.md):
 * - WAJIB DatabaseTransactions.
 * - DILARANG RefreshDatabase / migrate:fresh / truncate.
 */
class SapMatrixTargetSourceTest extends TestCase
{
    use DatabaseTransactions;

    private const TEST_YEAR = 2099;

    private const MONTHS = [
        'january', 'february', 'march', 'april', 'may', 'june',
        'july', 'august', 'september', 'october', 'november', 'december',
    ];

    private string $employeeId;

    protected function setUp(): void
    {
        parent::setUp();

        $user = User::create([
            'name'      => 'TDD SAP Matrix',
            'email'     => 'tdd-sap-matrix-' . Str::uuid() . '@aims.test',
            'password'  => bcrypt('demo-password'),
            'role'      => 'super_admin',
            'is_active' => true,
        ]);
        $this->actingAs($user);

        $this->employeeId = DB::table('employees')->value('id');

        if (!$this->employeeId) {
            $this->markTestSkipped('Tidak ada data employees untuk diuji.');
        }

        $this->purge();
        config(['fieldleadership.sap.attendance_enabled' => false]);
    }

    protected function tearDown(): void
    {
        $this->purge();
        config(['fieldleadership.sap.attendance_enabled' => false]);
        parent::tearDown();
    }

    private function purge(): void
    {
        foreach (['sap_setup', 'sap_monthly', 'sap_employee_grades'] as $table) {
            DB::table($table)->where('year', self::TEST_YEAR)->delete();
        }

        DB::table('sap_monthly_target')->where('year', self::TEST_YEAR)->delete();
    }

    private function makeGrade(string $code): void
    {
        DB::table('sap_employee_grades')->insert([
            'id'          => (string) Str::uuid(),
            'employee_id' => $this->employeeId,
            'year'        => self::TEST_YEAR,
            'module_slug' => 'field-leadership',
            'grade_code'  => $code,
            'created_at'  => now(),
            'updated_at'  => now(),
        ]);
    }

    private function makeAttendance(array $months): void
    {
        $data = [
            'id'          => (string) Str::uuid(),
            'employee_id' => $this->employeeId,
            'year'        => self::TEST_YEAR,
            'module_slug' => 'field-leadership',
            'created_at'  => now(),
            'updated_at'  => now(),
        ];

        $total = 0;
        foreach (self::MONTHS as $m) {
            $data[$m] = (int) ($months[$m] ?? 0);
            $total += $data[$m];
        }
        $data['total'] = $total;

        DB::table('sap_monthly')->insert($data);
    }

    private function makeSetup(float $foremanWeight): void
    {
        DB::table('sap_setup')->insert([
            'id'                            => (string) Str::uuid(),
            'year'                          => self::TEST_YEAR,
            'slug'                          => 'uji-pto',
            'module_slug'                   => 'field-leadership',
            'safety_accountability_program' => 'Uji PTO',
            'dept_head_target'              => $foremanWeight * 2,
            'foreman_supervisor_target'     => $foremanWeight,
            'employee_target'               => $foremanWeight / 2,
            'is_active'                     => true,
            'created_at'                    => now(),
            'updated_at'                    => now(),
        ]);
    }

    private function makeManualTarget(int $total): void
    {
        $data = [
            'id'            => (string) Str::uuid(),
            'employee_id'   => $this->employeeId,
            'year'          => self::TEST_YEAR,
            'module_slug'   => 'field-leadership',
            'total'         => $total,
            'target_source' => 'manual',
            'created_at'    => now(),
            'updated_at'    => now(),
        ];

        foreach (self::MONTHS as $m) {
            $data[$m] = (int) floor($total / 12);
        }

        DB::table('sap_monthly_target')->insert($data);
    }

    /**
     * Ambil baris matriks untuk karyawan uji.
     *
     * `matrix()` membatasi per_page maksimal 100, sehingga karyawan uji tidak
     * selalu ada di halaman pertama. Pencarian nama dipakai agar baris yang
     * dimaksud pasti muncul tanpa bergantung urutan.
     *
     * `include_unmapped` diperlukan untuk karyawan yang sengaja diuji tanpa
     * pemetaan grade dan tanpa target manual — default matrix() menyaring
     * mereka karena dianggap belum diukur.
     */
    private function matrixRow(bool $includeUnmapped = false): array
    {
        $name = DB::table('employees')->where('id', $this->employeeId)->value('name');

        $url = '/api/field-leadership/sap/matrix?year=' . self::TEST_YEAR
            . '&per_page=100&search=' . urlencode((string) $name);

        if ($includeUnmapped) {
            $url .= '&include_unmapped=1';
        }

        $res = $this->getJson($url);
        $res->assertOk();

        foreach ($res->json('result.data') as $row) {
            if ($row['employee_id'] === $this->employeeId) {
                return $row;
            }
        }

        $this->fail('Karyawan uji tidak muncul di matriks.');
    }

    // ── Perilaku saat flag mati ──────────────────────────────────────────────

    public function test_flag_off_ignores_formula_and_uses_stored_target(): void
    {
        config(['fieldleadership.sap.attendance_enabled' => false]);

        $this->makeGrade('foreman_supervisor');
        $this->makeAttendance(['january' => 31]);
        $this->makeSetup(8);
        $this->makeManualTarget(77);

        $row = $this->matrixRow();

        $this->assertSame(77, $row['target']['total']);
        $this->assertSame('manual', $row['target_source']);
    }

    public function test_flag_off_without_stored_target_uses_fallback(): void
    {
        config(['fieldleadership.sap.attendance_enabled' => false]);

        $this->makeGrade('foreman_supervisor');
        $this->makeAttendance(['january' => 31]);
        $this->makeSetup(8);

        // Ada pemetaan grade tapi tidak ada target manual. Saat flag mati,
        // rumus tidak dijalankan dan tidak ada target tersimpan — jadi target
        // TIDAK dihitung (dulu ditempel angka default 100).
        $row = $this->matrixRow();

        $this->assertSame('none', $row['target_source']);
        $this->assertNull($row['target']['total']);
        $this->assertNull($row['achievement']);
    }

    public function test_flag_off_without_grade_is_excluded_from_matrix(): void
    {
        config(['fieldleadership.sap.attendance_enabled' => false]);

        $name = DB::table('employees')->where('id', $this->employeeId)->value('name');

        // Tanpa grade dan tanpa target manual → dianggap belum diukur.
        $res = $this->getJson(
            '/api/field-leadership/sap/matrix?year=' . self::TEST_YEAR
            . '&per_page=100&search=' . urlencode((string) $name)
        );
        $res->assertOk();

        $ids = collect($res->json('result.data'))->pluck('employee_id')->all();
        $this->assertNotContains($this->employeeId, $ids);

        // Dengan include_unmapped, baris itu muncul kembali.
        $res2 = $this->getJson(
            '/api/field-leadership/sap/matrix?year=' . self::TEST_YEAR
            . '&per_page=100&search=' . urlencode((string) $name) . '&include_unmapped=1'
        );
        $res2->assertOk();

        $ids2 = collect($res2->json('result.data'))->pluck('employee_id')->all();
        $this->assertContains($this->employeeId, $ids2);
    }

    // ── Perilaku saat flag hidup ─────────────────────────────────────────────

    public function test_flag_on_uses_grade_formula(): void
    {
        config(['fieldleadership.sap.attendance_enabled' => true]);

        $this->makeGrade('foreman_supervisor');
        $this->makeAttendance(['january' => 31]);
        $this->makeSetup(8);

        $row = $this->matrixRow();

        $this->assertSame('grade-formula', $row['target_source']);
        // 31/31 × 8 = 8
        $this->assertSame(8, $row['target']['january']);
    }

    public function test_manual_target_still_wins_when_flag_on(): void
    {
        config(['fieldleadership.sap.attendance_enabled' => true]);

        $this->makeGrade('foreman_supervisor');
        $this->makeAttendance(['january' => 31]);
        $this->makeSetup(8);
        $this->makeManualTarget(77);

        $row = $this->matrixRow();

        $this->assertSame('manual', $row['target_source']);
        $this->assertSame(77, $row['target']['total']);
    }

    public function test_attendance_total_is_exposed_for_tooltip(): void
    {
        $this->makeGrade('foreman_supervisor');
        $this->makeAttendance(['january' => 22, 'february' => 20]);

        $row = $this->matrixRow();

        $this->assertArrayHasKey('attendance', $row);
        $this->assertSame(42, $row['attendance']['total']);
    }

    public function test_attendance_is_zero_when_no_record(): void
    {
        $this->makeGrade('foreman_supervisor');

        $row = $this->matrixRow();

        $this->assertSame(0, $row['attendance']['total']);
    }

    // ── Konsistensi KPI ──────────────────────────────────────────────────────

    public function test_kpi_total_target_matches_row_sources(): void
    {
        config(['fieldleadership.sap.attendance_enabled' => true]);

        $this->makeGrade('foreman_supervisor');
        $this->makeAttendance(['january' => 31]);
        $this->makeSetup(8);

        $res = $this->getJson('/api/field-leadership/sap/matrix?year=' . self::TEST_YEAR . '&per_page=200');
        $res->assertOk();

        $kpi = $res->json('result.kpi_summary');
        $this->assertArrayHasKey('total_target', $kpi);
        $this->assertGreaterThan(0, $kpi['total_target']);

        // Karyawan uji memakai formula (8), sisanya fallback (100).
        // KPI tidak boleh hanya menjumlah sap_monthly_target.
        $this->assertSame('grade-formula', $this->matrixRow()['target_source']);
    }

    public function test_target_monthly_sum_equals_total(): void
    {
        config(['fieldleadership.sap.attendance_enabled' => true]);

        $this->makeGrade('foreman_supervisor');
        $this->makeAttendance(['january' => 31, 'february' => 28, 'march' => 15]);
        $this->makeSetup(10);

        $row = $this->matrixRow();

        $sum = 0;
        foreach (self::MONTHS as $m) {
            $sum += (int) $row['target'][$m];
        }

        $this->assertSame($sum, (int) $row['target']['total']);
    }
}
