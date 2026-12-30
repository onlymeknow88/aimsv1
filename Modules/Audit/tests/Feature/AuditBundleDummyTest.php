<?php

namespace Modules\Audit\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Modules\Audit\Entities\AuditGlossary;
use Modules\Audit\Entities\AuditManDays;
use Tests\TestCase;

class AuditBundleDummyTest extends TestCase
{
    use DatabaseTransactions;

    private function admin(): User
    {
        $user = User::create([
            'name' => 'TDD Audit',
            'email' => 'tdd-audit-' . Str::uuid() . '@aims.test',
            'password' => bcrypt('demo-password'),
            'role' => 'super_admin',
            'is_active' => true,
        ]);
        $this->actingAs($user);
        return $user;
    }

    public function test_bundle_store_lalu_status_dan_delete(): void
    {
        $this->admin();
        $company = \DB::table('companies')->first();
        $this->assertNotNull($company, 'Butuh 1 company di DB dev.');

        $store = $this->postJson('/api/audit/bundles', [
            'audit_category' => 'SMKP',
            'company_id' => $company->id,
            'title' => 'Audit TDD',
            'audit_type' => 'Audit Internal',
            'start_at' => now()->toDateString(),
            'end_at' => now()->addDays(3)->toDateString(),
        ]);
        $store->assertStatus(201);
        $id = $store->json('result.id');
        $this->assertNotEmpty($id);

        $this->postJson("/api/audit/bundles/{$id}/status", ['status' => 'ON_GOING'])->assertOk();

        $this->postJson("/api/audit/bundles/{$id}/teams", [
            'audit_team_role_id' => (string) Str::uuid(),
            'name' => 'Auditor TDD',
        ])->assertStatus(422);

        $this->deleteJson("/api/audit/bundles/{$id}")->assertStatus(422);
    }

    public function test_glossary_store_lalu_delete_tanpa_file_ditolak(): void
    {
        $this->admin();
        $this->postJson('/api/audit/glossaries', [
            'audit_category' => 'SMKP',
            'document_name' => 'Glossary TDD',
        ])->assertStatus(422);
        $this->assertNull(AuditGlossary::where('document_name', 'Glossary TDD')->first());
    }

        public function test_glossary_mencatat_penginput(): void
    {        $user = $this->admin();
        $doc = AuditGlossary::create([
            'audit_category' => 'SMKP', 'document_name' => 'Glossary TDD',
            'file' => 'glossary/fake.pdf', 'created_by' => (string) $user->id,
        ]);
        $list = $this->getJson('/api/audit/glossaries?category=SMKP')->assertOk()->json('result.data');
        $found = collect($list)->firstWhere('id', $doc->id);
        $this->assertNotNull($found);
        $this->assertSame('TDD Audit', $found['creator']['name'] ?? null);
        $this->assertNotEmpty($found['created_at']);
    }

    public function test_mandays_validasi_min_max(): void
    {
        $this->admin();
        $this->postJson('/api/audit/mandays', [
            'minimum_people' => 10,
            'maximum_people' => 5,
            'high_risk' => 1,
            'medium_risk' => 1,
            'low_risk' => 1,
        ])->assertStatus(422);
        $this->assertNull(AuditManDays::where('minimum_people', 10)->first());
    }

    public function test_mandays_berurutan_tenaga_kerja(): void
    {
        $this->admin();
        foreach ([[900, 999], [100, 199]] as [$min, $max]) {
            $this->postJson('/api/audit/mandays', [
                'minimum_people' => $min, 'maximum_people' => $max,
                'high_risk' => 9, 'medium_risk' => 8, 'low_risk' => 7,
            ])->assertStatus(201);
        }
        $mins = collect($this->getJson('/api/audit/mandays?limit=100')->assertOk()->json('result.data'))
            ->pluck('minimum_people')->all();
        $sorted = $mins;
        sort($sorted);
        $this->assertSame($sorted, $mins, 'Mandays harus berurutan jumlah tenaga kerja.');
    }

    public function test_status_enum_ditolak_bila_tak_dikenal(): void
    {
        $this->admin();
        $company = \DB::table('companies')->first();
        $store = $this->postJson('/api/audit/bundles', [
            'audit_category' => 'SMKP',
            'company_id' => $company->id,
            'title' => 'Audit TDD Enum',
            'audit_type' => 'Audit Internal',
            'start_at' => now()->toDateString(),
            'end_at' => now()->addDays(2)->toDateString(),
        ]);
        $store->assertStatus(201);
        $id = $store->json('result.id');

        $this->postJson("/api/audit/bundles/{$id}/status", ['status' => 'STATUS_NGACO'])->assertStatus(422);
        $this->postJson("/api/audit/bundles/{$id}/status", ['status' => 'ON_GOING'])->assertOk();
    }

    public function test_snapshot_dan_import_kriteria(): void
    {
        $this->admin();
        $company = \DB::table('companies')->first();
        $store = $this->postJson('/api/audit/bundles', [
            'audit_category' => 'SMKP',
            'company_id' => $company->id,
            'title' => 'Audit TDD Snapshot',
            'audit_type' => 'Audit Internal',
            'start_at' => now()->toDateString(),
            'end_at' => now()->addDays(2)->toDateString(),
        ]);
        $store->assertStatus(201);
        $id = $store->json('result.id');

        $this->assertTrue(
            \Modules\Audit\Entities\AuditSubCriteria::whereHas('criteria.module', fn($q) => $q->where('audit_id', $id))->exists(),
            'Snapshot kriteria harus terisi saat bundle dibuat.'
        );

        $this->postJson("/api/audit/bundles/{$id}/criteria/import")->assertOk();
    }

    public function test_scoring_lokasi_dan_hapus_sample(): void
    {
        $this->admin();
        $company = \DB::table('companies')->first();
        $store = $this->postJson('/api/audit/bundles', [
            'audit_category' => 'SMKP',
            'company_id' => $company->id,
            'title' => 'Audit TDD Lokasi',
            'audit_type' => 'Audit Internal',
            'start_at' => now()->toDateString(),
            'end_at' => now()->addDays(2)->toDateString(),
        ]);
        $id = $store->json('result.id');

        $loc = $this->postJson("/api/audit/bundles/{$id}/locations", ['location' => 'Pit TDD']);
        $loc->assertStatus(201);
        $locId = $loc->json('result.id');

        $subId = \Modules\Audit\Entities\AuditSubCriteria::whereHas('criteria.module', fn($q) => $q->where('audit_id', $id))->value('id');
        $this->assertNotEmpty($subId);

        $this->putJson("/api/audit/bundles/{$id}/criteria/{$subId}/locations/{$locId}", [
            'point' => 4, 'status' => 'Confirmance', 'description' => 'OK TDD',
        ])->assertOk();

        $this->assertDatabaseHas('audit_sub_criteria_locations', [
            'audit_sub_criteria_id' => $subId, 'audit_location_id' => $locId, 'point' => 4,
        ]);

        $methodId = \DB::table('audit_methods')
            ->whereRaw("id REGEXP '^[0-9a-fA-F-]{36}$'")
            ->value('id');
        if ($methodId) {
            $this->postJson("/api/audit/bundles/{$id}/criteria/{$subId}/samples", [
                'audit_method_id' => $methodId, 'sample' => 'Sampel TDD',
            ])->assertStatus(201);
            $this->deleteJson("/api/audit/bundles/{$id}/criteria/{$subId}/samples/{$methodId}")->assertOk();
        }
    }

    public function test_master_urutan_resmi(): void
    {
        $this->admin();
        $md = $this->getJson('/api/audit/master-data')->assertOk()->json('result');
        $safety = array_column($md['safety_performances'], 'name');
        $this->assertSame('Jumlah Kecelakaan Tambang Berakibat Cidera Ringan', $safety[0]);
        $this->assertSame('Frekuensi Penyakit Akibat Kerja', $safety[9]);
        $this->assertCount(10, $safety);
        $adj = array_column($md['adjustment_factors'], 'name');
        $this->assertCount(7, $adj);
    }
}
