<?php

namespace Modules\FieldLeadership\tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class DashboardOverviewKtaParityTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config([
            'database.default'                    => 'mysql',
            'database.connections.mysql.database' => 'new_aims_prod',
        ]);
        DB::purge('mysql');
        DB::connection('mysql')->beginTransaction();
    }

    protected function tearDown(): void
    {
        if (DB::connection('mysql')->transactionLevel() > 0) {
            DB::connection('mysql')->rollBack();
        }
        parent::tearDown();
    }

    private function createAuthenticatedUser(): User
    {
        $user = User::create([
            'name'      => 'Dashboard Tester',
            'email'     => 'dash-tester-' . Str::uuid() . '@aims.test',
            'password'  => bcrypt('demo-password'),
            'role'      => 'super_admin',
            'is_active' => true,
        ]);

        $roleId = DB::table('aims_roles')
            ->join('aims_modules', 'aims_roles.module_id', '=', 'aims_modules.id')
            ->join('aims_permissions', 'aims_roles.id', '=', 'aims_permissions.role_id')
            ->where('aims_modules.slug', 'field-leadership')
            ->where('aims_permissions.can_view', 1)
            ->value('aims_roles.id');

        if ($roleId) {
            DB::table('aims_user_roles')->insert([
                'user_id' => $user->id,
                'role_id' => $roleId,
            ]);
        }

        $this->actingAs($user);

        return $user;
    }

    private function seedCompany(): string
    {
        $companyId = (string) Str::uuid();
        DB::table('companies')->insert([
            'id'           => $companyId,
            'company_name' => 'PT Parity Test ' . Str::random(5),
            'type'         => 'INTERNAL',
            'created_at'   => now(),
            'updated_at'   => now(),
        ]);

        return $companyId;
    }

    private function seedKtaTtaType(string $code, string $name, string $type): string
    {
        $id = (string) Str::uuid();
        DB::table('field_leadership_kta_and_ttas')->insert([
            'id'         => $id,
            'code'       => $code,
            'name'       => $name,
            'type'       => $type,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $id;
    }

    private function seedObservation(string $companyId, string $userId, ?string $date, string $createdAt): string
    {
        $flId = (string) Str::uuid();
        DB::table('field_leaderships')->insert([
            'id'                 => $flId,
            'date'               => $date,
            'company_id'         => $companyId,
            'detail_company'     => 'PT Parity Test',
            'pja_id'             => (string) Str::uuid(),
            'is_area_suitable'   => true,
            'pjo_id'             => (string) Str::uuid(),
            'type'               => 'Planned Task Observation',
            'status'             => 'Open',
            'created_by'         => $userId,
            'created_at'         => $createdAt,
            'updated_at'         => $createdAt,
        ]);

        return $flId;
    }

    private function seedRisk(string $flId, ?string $typeId, string $status = 'Open'): void
    {
        DB::table('field_leadership_risks')->insert([
            'id'             => (string) Str::uuid(),
            'fl_id'          => $flId,
            'risk_condition' => 'Test condition',
            'type_id'        => $typeId,
            'repair_action'  => 'Test action',
            'due_date'       => now()->addDays(7)->toDateString(),
            'status'         => $status,
            'created_at'     => now(),
            'updated_at'     => now(),
        ]);
    }

    public function test_dashboard_overview_excludes_not_applicable_and_na_from_kta_tta_and_findings_status(): void
    {
        $user = $this->createAuthenticatedUser();
        $companyId = $this->seedCompany();

        $today = now()->toDateString();
        $flId = $this->seedObservation($companyId, (string) $user->id, $today, now()->toDateTimeString());

        $validKtaId = $this->seedKtaTtaType('KTA-T1', 'Pencahayaan Kurang', 'KTA');
        $naKtaId = $this->seedKtaTtaType('KTA-NA1', 'Not Applicable', 'Kondisi Tidak Aman');
        $shortNaKtaId = $this->seedKtaTtaType('KTA-NA2', 'N/A', 'KTA');
        $validTtaId = $this->seedKtaTtaType('TTA-T1', 'Tidak Pakai APD', 'TTA');
        $naTtaId = $this->seedKtaTtaType('TTA-NA1', 'Not Applicable', 'Tindakan Tidak Aman');

        $this->seedRisk($flId, $validKtaId, 'Open');
        $this->seedRisk($flId, $naKtaId, 'Open');
        $this->seedRisk($flId, $shortNaKtaId, 'Closed');
        $this->seedRisk($flId, $validTtaId, 'Closed');
        $this->seedRisk($flId, $naTtaId, 'Open');

        $response = $this->getJson("/api/field-leadership/dashboard-overview?company_id={$companyId}&start_date={$today}&end_date={$today}");

        $response->assertOk()
            ->assertJsonPath('result.kpi.kta', 1)
            ->assertJsonPath('result.kpi.tta', 1)
            ->assertJsonPath('result.findings_status.total', 2);
    }

    public function test_dashboard_overview_excludes_not_applicable_from_top_kta_top_tta_and_top_locations(): void
    {
        $user = $this->createAuthenticatedUser();
        $companyId = $this->seedCompany();

        $today = now()->toDateString();
        $flId = $this->seedObservation($companyId, (string) $user->id, $today, now()->toDateTimeString());

        $validKtaId = $this->seedKtaTtaType('KTA-T1', 'Pencahayaan Kurang', 'KTA');
        $naKtaId = $this->seedKtaTtaType('KTA-NA1', 'Not Applicable', 'Kondisi Tidak Aman');
        $validTtaId = $this->seedKtaTtaType('TTA-T1', 'Tidak Pakai APD', 'TTA');
        $naTtaId = $this->seedKtaTtaType('TTA-NA1', 'N/A', 'Tindakan Tidak Aman');

        $this->seedRisk($flId, $validKtaId, 'Open');
        $this->seedRisk($flId, $naKtaId, 'Open');
        $this->seedRisk($flId, $validTtaId, 'Open');
        $this->seedRisk($flId, $naTtaId, 'Open');

        $response = $this->getJson("/api/field-leadership/dashboard-overview?company_id={$companyId}&start_date={$today}&end_date={$today}");

        $response->assertOk()
            ->assertJsonCount(1, 'result.top_kta')
            ->assertJsonPath('result.top_kta.0.name', 'Pencahayaan Kurang')
            ->assertJsonCount(1, 'result.top_tta')
            ->assertJsonPath('result.top_tta.0.name', 'Tidak Pakai APD')
            ->assertJsonPath('result.top_locations.0.kta', 1)
            ->assertJsonPath('result.top_locations.0.tta', 1);
    }

    public function test_dashboard_overview_matches_main_dashboard_stats_for_same_month_and_company(): void
    {
        $user = $this->createAuthenticatedUser();
        $companyId = $this->seedCompany();

        $now = now();
        $monthStart = $now->copy()->startOfMonth()->toDateString();
        $monthEnd = $now->copy()->endOfMonth()->toDateString();
        $flId = $this->seedObservation($companyId, (string) $user->id, $now->toDateString(), $now->toDateTimeString());

        $validKtaId = $this->seedKtaTtaType('KTA-T1', 'Pencahayaan Kurang', 'KTA');
        $validKta2Id = $this->seedKtaTtaType('KTA-T2', 'Lantai Licin', 'Kondisi Tidak Aman');
        $naKtaId = $this->seedKtaTtaType('KTA-NA1', 'Not Applicable', 'KTA');
        $shortNaKtaId = $this->seedKtaTtaType('KTA-NA2', 'N/A', 'Kondisi Tidak Aman');
        $validTtaId = $this->seedKtaTtaType('TTA-T1', 'Tidak Pakai APD', 'TTA');
        $naTtaId = $this->seedKtaTtaType('TTA-NA1', 'Not Applicable', 'Tindakan Tidak Aman');

        $this->seedRisk($flId, $validKtaId, 'Open');
        $this->seedRisk($flId, $validKta2Id, 'Closed');
        $this->seedRisk($flId, $naKtaId, 'Open');
        $this->seedRisk($flId, $shortNaKtaId, 'Open');
        $this->seedRisk($flId, $validTtaId, 'Closed');
        $this->seedRisk($flId, $naTtaId, 'Open');

        $overviewRes = $this->getJson("/api/field-leadership/dashboard-overview?company_id={$companyId}&start_date={$monthStart}&end_date={$monthEnd}");
        $mainRes = $this->getJson("/api/dashboard/field-leadership/stats?companies={$companyId}&years={$now->year}&months={$now->month}");

        $overviewRes->assertOk()
            ->assertJsonPath('result.kpi.kta', 2)
            ->assertJsonPath('result.kpi.tta', 1)
            ->assertJsonPath('result.findings_status.total', 3);

        $mainRes->assertOk()
            ->assertJsonPath('result.kpi.kta', 2)
            ->assertJsonPath('result.kpi.tta', 1)
            ->assertJsonPath('result.findings_status.total', 3);
    }
}
