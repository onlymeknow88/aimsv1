<?php

namespace Modules\FieldLeadership\tests\Feature\Sap;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Feature test endpoint Setup Target SAP dan Kehadiran SAP.
 *
 * ATURAN KERAS (lihat agent/fl_tdd_rules.md):
 * - WAJIB DatabaseTransactions: tiap test rollback, DB dev tidak tersentuh.
 * - DILARANG RefreshDatabase / migrate:fresh / truncate.
 * - DILARANG upload file.
 *
 * Semua data uji memakai tahun 2099 agar tidak bertabrakan dengan data nyata.
 */
class SapSetupAttendanceApiTest extends TestCase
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
            'name'      => 'TDD SAP',
            'email'     => 'tdd-sap-' . Str::uuid() . '@aims.test',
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
    }

    protected function tearDown(): void
    {
        $this->purge();
        parent::tearDown();
    }

    private function purge(): void
    {
        foreach (['sap_setup', 'sap_monthly', 'sap_employee_grades'] as $table) {
            DB::table($table)->where('year', self::TEST_YEAR)->delete();
        }
    }

    private function baseUrl(string $path = ''): string
    {
        return '/api/field-leadership/sap' . $path;
    }

    private function setupPayload(array $overrides = []): array
    {
        return array_merge([
            'year'                          => self::TEST_YEAR,
            'rows'                          => [[
                'slug'                          => 'uji-pto',
                'safety_accountability_program' => 'Uji PTO',
                'dept_head_target'              => 12,
                'foreman_supervisor_target'     => 8,
                'employee_target'               => 4,
                'is_active'                     => true,
            ]],
        ], $overrides);
    }

    // ── Setup Target ─────────────────────────────────────────────────────────

    public function test_bulk_upsert_creates_programs(): void
    {
        $res = $this->postJson($this->baseUrl('/setup/bulk'), $this->setupPayload());

        $res->assertOk()->assertJsonPath('meta.status', 'success');
        $this->assertSame(1, DB::table('sap_setup')->where('year', self::TEST_YEAR)->count());

        $row = DB::table('sap_setup')->where('year', self::TEST_YEAR)->first();
        $this->assertEquals(12, $row->dept_head_target);
        $this->assertEquals(8, $row->foreman_supervisor_target);
        $this->assertEquals(4, $row->employee_target);
    }

    public function test_bulk_upsert_is_idempotent(): void
    {
        $this->postJson($this->baseUrl('/setup/bulk'), $this->setupPayload())->assertOk();
        $this->postJson($this->baseUrl('/setup/bulk'), $this->setupPayload())->assertOk();

        $this->assertSame(1, DB::table('sap_setup')->where('year', self::TEST_YEAR)->count());
    }

    public function test_bulk_upsert_rejects_duplicate_slug(): void
    {
        $payload = $this->setupPayload([
            'rows' => [
                ['slug' => 'sama', 'safety_accountability_program' => 'A', 'dept_head_target' => 1, 'foreman_supervisor_target' => 1, 'employee_target' => 1],
                ['slug' => 'sama', 'safety_accountability_program' => 'B', 'dept_head_target' => 2, 'foreman_supervisor_target' => 2, 'employee_target' => 2],
            ],
        ]);

        $this->postJson($this->baseUrl('/setup/bulk'), $payload)->assertStatus(422);
        $this->assertSame(0, DB::table('sap_setup')->where('year', self::TEST_YEAR)->count());
    }

    public function test_bulk_upsert_rejects_negative_weight(): void
    {
        $payload = $this->setupPayload();
        $payload['rows'][0]['dept_head_target'] = -5;

        $this->postJson($this->baseUrl('/setup/bulk'), $payload)->assertStatus(422);
    }

    public function test_bulk_upsert_soft_deletes_removed_programs(): void
    {
        $this->postJson($this->baseUrl('/setup/bulk'), $this->setupPayload())->assertOk();

        $payload = $this->setupPayload([
            'rows' => [[
                'slug'                          => 'uji-ttt',
                'safety_accountability_program' => 'Uji TTT',
                'dept_head_target'              => 5,
                'foreman_supervisor_target'     => 3,
                'employee_target'               => 1,
            ]],
        ]);
        $this->postJson($this->baseUrl('/setup/bulk'), $payload)->assertOk();

        $this->assertSame(0, DB::table('sap_setup')->where('year', self::TEST_YEAR)->whereNull('deleted_at')->where('slug', 'uji-pto')->count());
        $this->assertSame(1, DB::table('sap_setup')->where('year', self::TEST_YEAR)->whereNull('deleted_at')->count());
    }

    public function test_index_returns_only_active_year(): void
    {
        $this->postJson($this->baseUrl('/setup/bulk'), $this->setupPayload())->assertOk();

        $res = $this->getJson($this->baseUrl('/setup?year=' . self::TEST_YEAR));
        $res->assertOk();
        $this->assertCount(1, $res->json('result.data'));
    }

    public function test_toggle_active_flips_status(): void
    {
        $this->postJson($this->baseUrl('/setup/bulk'), $this->setupPayload())->assertOk();
        $id = DB::table('sap_setup')->where('year', self::TEST_YEAR)->value('id');

        $this->putJson($this->baseUrl("/setup/{$id}/toggle"))->assertOk();

        $this->assertFalse((bool) DB::table('sap_setup')->where('id', $id)->value('is_active'));
    }

    // ── Kehadiran ────────────────────────────────────────────────────────────

    public function test_attendance_update_saves_single_cell(): void
    {
        $res = $this->putJson($this->baseUrl('/attendance'), [
            'employee_id' => $this->employeeId,
            'year'        => self::TEST_YEAR,
            'month'       => 'january',
            'value'       => 22,
        ]);

        $res->assertOk()->assertJsonPath('meta.status', 'success');

        $row = DB::table('sap_monthly')
            ->where('employee_id', $this->employeeId)
            ->where('year', self::TEST_YEAR)
            ->first();

        $this->assertNotNull($row);
        $this->assertSame(22, (int) $row->january);
        $this->assertSame(22, (int) $row->total);
    }

    public function test_attendance_update_rejects_invalid_month_name(): void
    {
        $res = $this->putJson($this->baseUrl('/attendance'), [
            'employee_id' => $this->employeeId,
            'year'        => self::TEST_YEAR,
            'month'       => 'january; DROP TABLE sap_monthly',
            'value'       => 5,
        ]);

        $res->assertStatus(422);
    }

    public function test_attendance_update_rejects_value_above_31(): void
    {
        $res = $this->putJson($this->baseUrl('/attendance'), [
            'employee_id' => $this->employeeId,
            'year'        => self::TEST_YEAR,
            'month'       => 'january',
            'value'       => 99,
        ]);

        $res->assertStatus(422);
    }

    public function test_attendance_update_rejects_negative_value(): void
    {
        $res = $this->putJson($this->baseUrl('/attendance'), [
            'employee_id' => $this->employeeId,
            'year'        => self::TEST_YEAR,
            'month'       => 'january',
            'value'       => -1,
        ]);

        $res->assertStatus(422);
    }

    public function test_attendance_total_always_equals_sum_of_months(): void
    {
        foreach (['january' => 22, 'february' => 20, 'march' => 15] as $month => $value) {
            $this->putJson($this->baseUrl('/attendance'), [
                'employee_id' => $this->employeeId,
                'year'        => self::TEST_YEAR,
                'month'       => $month,
                'value'       => $value,
            ])->assertOk();
        }

        $row = DB::table('sap_monthly')
            ->where('employee_id', $this->employeeId)
            ->where('year', self::TEST_YEAR)
            ->first();

        $sum = 0;
        foreach (self::MONTHS as $m) {
            $sum += (int) $row->{$m};
        }

        $this->assertSame($sum, (int) $row->total);
        $this->assertSame(57, (int) $row->total);
    }

    public function test_bulk_update_fills_one_month_for_many_employees(): void
    {
        $ids = DB::table('employees')->limit(3)->pluck('id')->all();

        $res = $this->putJson($this->baseUrl('/attendance/bulk'), [
            'year'         => self::TEST_YEAR,
            'month'        => 'february',
            'value'        => 20,
            'employee_ids' => $ids,
        ]);

        $res->assertOk();
        $this->assertSame(count($ids), $res->json('result.affected'));

        $this->assertSame(
            count($ids),
            DB::table('sap_monthly')->where('year', self::TEST_YEAR)->where('february', 20)->count()
        );
    }

    public function test_bulk_update_is_idempotent(): void
    {
        $ids = DB::table('employees')->limit(2)->pluck('id')->all();

        $payload = [
            'year'         => self::TEST_YEAR,
            'month'        => 'march',
            'value'        => 18,
            'employee_ids' => $ids,
        ];

        $this->putJson($this->baseUrl('/attendance/bulk'), $payload)->assertOk();
        $this->putJson($this->baseUrl('/attendance/bulk'), $payload)->assertOk();

        // Baris tidak bertambah, dan total tidak menggelembung.
        $this->assertSame(2, DB::table('sap_monthly')->where('year', self::TEST_YEAR)->count());
        $this->assertSame(18, (int) DB::table('sap_monthly')->where('year', self::TEST_YEAR)->value('total'));
    }

    public function test_attendance_matrix_returns_twelve_months_per_row(): void
    {
        $res = $this->getJson($this->baseUrl('/attendance?year=' . self::TEST_YEAR . '&per_page=2'));

        $res->assertOk();

        foreach ($res->json('result.data') as $row) {
            $this->assertCount(12, $row['monthly']);

            foreach (self::MONTHS as $m) {
                $this->assertArrayHasKey($m, $row['monthly']);
            }
        }
    }

    // ── Pemetaan Grade ───────────────────────────────────────────────────────

    public function test_grade_update_assigns_code(): void
    {
        $res = $this->putJson($this->baseUrl('/grades'), [
            'employee_id' => $this->employeeId,
            'year'        => self::TEST_YEAR,
            'grade_code'  => 'foreman_supervisor',
        ]);

        $res->assertOk();
        $this->assertSame('foreman_supervisor', DB::table('sap_employee_grades')
            ->where('employee_id', $this->employeeId)
            ->where('year', self::TEST_YEAR)
            ->value('grade_code'));
    }

    public function test_grade_update_rejects_unknown_code(): void
    {
        $this->putJson($this->baseUrl('/grades'), [
            'employee_id' => $this->employeeId,
            'year'        => self::TEST_YEAR,
            'grade_code'  => 'kode-palsu',
        ])->assertStatus(422);
    }

    public function test_grade_null_removes_mapping(): void
    {
        $this->putJson($this->baseUrl('/grades'), [
            'employee_id' => $this->employeeId,
            'year'        => self::TEST_YEAR,
            'grade_code'  => 'employee',
        ])->assertOk();

        $this->putJson($this->baseUrl('/grades'), [
            'employee_id' => $this->employeeId,
            'year'        => self::TEST_YEAR,
            'grade_code'  => null,
        ])->assertOk();

        $this->assertSame(0, DB::table('sap_employee_grades')
            ->where('employee_id', $this->employeeId)
            ->where('year', self::TEST_YEAR)
            ->count());
    }

    public function test_grade_bulk_by_filter_grade_is_idempotent(): void
    {
        $grade = DB::table('employees')->whereNotNull('grade')->value('grade');
        $this->assertNotNull($grade, 'Tidak ada employees.grade untuk diuji.');

        // Endpoint hanya memetakan karyawan aktif (belum resign), jadi
        // ekspektasi harus memakai filter yang sama.
        $expected = DB::table('employees')
            ->where('grade', $grade)
            ->where(function ($q) {
                $q->whereNull('resign_date')
                    ->orWhere('resign_date', '>', now()->toDateString());
            })
            ->count();

        $payload = [
            'year'          => self::TEST_YEAR,
            'grade_code'    => 'foreman_supervisor',
            'filter_grade'  => $grade,
            'only_unmapped' => true,
        ];

        $first = $this->putJson($this->baseUrl('/grades/bulk'), $payload);
        $first->assertOk();
        $this->assertSame($expected, $first->json('result.affected'));

        // Kali kedua tidak boleh mengubah apa pun karena semua sudah dipetakan.
        $second = $this->putJson($this->baseUrl('/grades/bulk'), $payload);
        $second->assertOk();
        $this->assertSame(0, $second->json('result.affected'));
    }

    public function test_grade_index_reports_mapping_progress(): void
    {
        $res = $this->getJson($this->baseUrl('/grades?year=' . self::TEST_YEAR . '&per_page=5'));

        $res->assertOk();

        $summary = $res->json('result.summary');
        $this->assertArrayHasKey('total_employees', $summary);
        $this->assertArrayHasKey('mapped', $summary);
        $this->assertArrayHasKey('unmapped', $summary);
        $this->assertSame(
            $summary['total_employees'],
            $summary['mapped'] + $summary['unmapped']
        );
    }
}
