<?php

namespace Modules\Audit\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Modules\Audit\Entities\Audit;
use Modules\Audit\Entities\AuditCriteriaNonConfirmance;
use Modules\Audit\Entities\AuditEvaluator;
use Modules\Audit\Entities\AuditSubCriteria;
use Tests\TestCase;

/**
 * TDD SMKP end-to-end per tahapan audit.
 *
 * User journeys:
 *  - Sebagai auditor SMKP, saya mengisi semua tahapan (plan → schedule →
 *    location → criteria → method/sample → conformance → fix → report →
 *    docs) tanpa error.
 *  - Sebagai auditor, saya menilai criteria (ringkasan & per-lokasi) dengan
 *    status apa pun casing-nya; NCR terbentuk dan tampil di FixPlan payload.
 */
class SmkpStagesTest extends TestCase
{
    use DatabaseTransactions;

    private function admin(): User
    {
        $user = User::create([
            'name' => 'TDD SMKP',
            'email' => 'tdd-smkp-' . Str::uuid() . '@aims.test',
            'password' => bcrypt('demo-password'),
            'role' => 'super_admin',
            'is_active' => true,
        ]);
        $this->actingAs($user);
        return $user;
    }

    private function createBundle(string $title = 'Audit TDD SMKP'): string
    {
        $company = \DB::table('companies')->first();
        $this->assertNotNull($company, 'Butuh 1 company di DB dev.');

        $store = $this->postJson('/api/audit/bundles', [
            'audit_category' => 'SMKP',
            'company_id' => $company->id,
            'title' => $title,
            'audit_type' => 'Audit Internal',
            'start_at' => now()->toDateString(),
            'end_at' => now()->addDays(3)->toDateString(),
        ]);
        $store->assertStatus(201);
        return $store->json('result.id');
    }

    private function firstSub(string $auditId, bool $child = false): string
    {
        $q = AuditSubCriteria::whereHas('criteria.module', fn($q) => $q->where('audit_id', $auditId));
        $child ? $q->whereNotNull('parent_id') : $q->whereNull('parent_id');
        // Form detail hanya untuk leaf: abaikan node yang punya anak non-excluded.
        $id = $q->whereNotExists(function ($sq) {
            $sq->select(\DB::raw(1))->from('audit_sub_criteria as c')
                ->whereColumn('c.parent_id', 'audit_sub_criteria.id')
                ->where('c.excluded', false);
        })->value('id');
        $this->assertNotEmpty($id, 'Snapshot sub-kriteria leaf harus ada.');
        return $id;
    }

    private function firstParent(string $auditId): ?string
    {
        return AuditSubCriteria::whereHas('criteria.module', fn($q) => $q->where('audit_id', $auditId))
            ->whereNull('parent_id')
            ->whereExists(function ($sq) {
                $sq->select(\DB::raw(1))->from('audit_sub_criteria as c')
                    ->whereColumn('c.parent_id', 'audit_sub_criteria.id')
                    ->where('c.excluded', false);
            })->value('id');
    }

    // ── Journey 1: semua tahapan SMKP bisa dibaca/ditulis ────────────────

    public function test_tahapan_plan(): void
    {
        $this->admin();
        $id = $this->createBundle();

        $this->getJson("/api/audit/bundles/{$id}/plan")->assertOk();
        $this->putJson("/api/audit/bundles/{$id}/plan", [
            'address' => 'Jl. TDD No. 1',
            'purpose' => '<p>Tujuan TDD</p>',
            'audit_scope' => '<p>Ruang lingkup</p>',
        ])->assertOk();

        $this->assertDatabaseHas('audit_plan_details', [
            'address' => 'Jl. TDD No. 1',
        ]);
    }

    public function test_tahapan_schedule(): void
    {
        $this->admin();
        $id = $this->createBundle();

        $this->getJson("/api/audit/bundles/{$id}/schedule")->assertOk();

        $date = $this->postJson("/api/audit/bundles/{$id}/schedule/dates", [
            'date' => now()->addDay()->toDateString(),
        ]);
        $date->assertStatus(201);
        $dateId = $date->json('result.id');

        $this->postJson("/api/audit/bundles/{$id}/schedule/dates/{$dateId}/items", [
            'start_time' => '08:00',
            'end_time' => '09:00',
            'schedule_activity_type' => 'aktivitas',
            'title' => 'Pembukaan TDD',
        ])->assertSuccessful();

        $this->postJson("/api/audit/bundles/{$id}/schedule/dates", [])->assertStatus(422);
    }

    public function test_tahapan_location_crud(): void
    {
        $this->admin();
        $id = $this->createBundle();

        $this->getJson("/api/audit/bundles/{$id}/locations")->assertOk();
        $loc = $this->postJson("/api/audit/bundles/{$id}/locations", ['location' => 'Office TDD']);
        $loc->assertStatus(201);
        $locId = $loc->json('result.id');

        $this->putJson("/api/audit/bundles/{$id}/locations/{$locId}", ['location' => 'PIT TDD'])->assertOk();
        $this->deleteJson("/api/audit/bundles/{$id}/locations/{$locId}")->assertOk();
    }

    public function test_tahapan_criteria_read(): void
    {
        $this->admin();
        $id = $this->createBundle();
        $subId = $this->firstSub($id);

        $list = $this->getJson("/api/audit/bundles/{$id}/criteria")->assertOk();
        $criteria = $list->json('result.criteria');
        $this->assertIsArray($criteria);
        $this->assertNotEmpty($criteria);
        $this->assertArrayHasKey('sub_criteria', $criteria[0]);

        $detail = $this->getJson("/api/audit/bundles/{$id}/criteria/{$subId}")->assertOk();
        $this->assertArrayHasKey('sub', $detail->json('result'));
        $this->assertArrayHasKey('location_rows', $detail->json('result'));
    }

    public function test_node_induk_ditolak_dengan_pesan(): void
    {
        $this->admin();
        $id = $this->createBundle();
        $parentId = $this->firstParent($id);
        if (!$parentId) {
            $this->markTestSkipped('Snapshot tidak punya sub induk.');
        }

        // Node dengan anak bersifat agregat — GET & PUT ditolak 400.
        $this->getJson("/api/audit/bundles/{$id}/criteria/{$parentId}")->assertStatus(400);
        $this->putJson("/api/audit/bundles/{$id}/criteria/{$parentId}", [
            'status' => 'Confirmance',
        ])->assertStatus(400);
    }

    public function test_tahapan_method_sample(): void
    {
        $this->admin();
        $id = $this->createBundle();
        $subId = $this->firstSub($id);

        $methodId = \DB::table('audit_methods')->whereRaw("id REGEXP '^[0-9a-fA-F-]{36}$'")->value('id');
        if (!$methodId) {
            $this->markTestSkipped('Tidak ada master audit_methods ber-UUID.');
        }

        $this->postJson("/api/audit/bundles/{$id}/criteria/{$subId}/samples", [
            'audit_method_id' => $methodId, 'sample' => '<p>Sampel TDD</p>',
        ])->assertStatus(201);

        $this->postJson("/api/audit/bundles/{$id}/criteria/{$subId}/samples", [
            'audit_method_id' => (string) Str::uuid(),
        ])->assertStatus(422);
    }

    public function test_tahapan_conformance_dan_fix(): void
    {
        $this->admin();
        $id = $this->createBundle();
        $subId = $this->firstSub($id);

        $this->putJson("/api/audit/bundles/{$id}/criteria/{$subId}", [
            'status' => 'Confirmance',
            'fix_recommendation' => '<p>Rekomendasi TDD</p>',
        ])->assertOk();

        $confs = $this->getJson("/api/audit/bundles/{$id}/conformances")->assertOk()->json('result');
        $this->assertNotEmpty($confs);

        $this->putJson("/api/audit/bundles/{$id}/conformance", [
            'descriptions' => [$subId => '<p>Keterangan TDD</p>'],
        ])->assertOk();
        $this->assertDatabaseHas('audit_sub_criteria', [
            'id' => $subId, 'description' => '<p>Keterangan TDD</p>',
        ]);

        $this->putJson("/api/audit/bundles/{$id}/fix-recommendation", [
            'recommendations' => [$confs[0]['id'] => '<p>Perbaikan TDD</p>'],
        ])->assertOk();
        $this->assertDatabaseHas('audit_criteria_confirmances', [
            'id' => $confs[0]['id'], 'fix_recommendation' => '<p>Perbaikan TDD</p>',
        ]);
    }

    public function test_tahapan_report_dan_docs_dan_master(): void
    {
        $this->admin();
        $id = $this->createBundle();

        $this->getJson("/api/audit/bundles/{$id}/report")->assertOk();
        $this->getJson("/api/audit/bundles/{$id}/docs/notice-letter")->assertOk();
        $this->postJson("/api/audit/bundles/{$id}/docs/notice-letter", [])->assertStatus(422);
        $this->getJson('/api/audit/master-data')->assertOk();
        $this->getJson('/api/audit/dashboard-stats')->assertOk();
    }

    // ── Journey 2: input penilaian criteria (select status + richtext) ────

    public function test_nilai_ringkasan_non_confirmance_membentuk_ncr(): void
    {
        $this->admin();
        $id = $this->createBundle();
        $subId = $this->firstSub($id);

        $this->putJson("/api/audit/bundles/{$id}/criteria/{$subId}", [
            'status' => 'Non Confirmance',
            'point' => 1,
            'problem_description' => '<p>Masalah TDD</p>',
            'due_date' => now()->addWeek()->toDateString(),
            'auditee' => 'Auditee TDD',
        ])->assertOk();

        $ncr = AuditCriteriaNonConfirmance::where('audit_sub_criteria_id', $subId)->first();
        $this->assertNotNull($ncr, 'Baris NCR harus terbentuk.');
        $this->assertMatchesRegularExpression('/^NCR-\d{4}-SMKP-\d{3}$/', $ncr->non_confirmance_number);
        $this->assertSame('Open', $ncr->status);
        $this->assertSame('<p>Masalah TDD</p>', $ncr->problem_description);

        $sub = AuditSubCriteria::find($subId);
        $this->assertSame('Non Confirmance', $sub->status);
    }

    /**
     * @dataProvider statusCaseProvider
     */
    public function test_status_case_insensitive_dinormalisasi(string $input, string $expected, bool $expectNcr): void
    {
        $this->admin();
        $id = $this->createBundle();
        $subId = $this->firstSub($id);

        $this->putJson("/api/audit/bundles/{$id}/criteria/{$subId}", [
            'status' => $input,
        ])->assertOk();

        $this->assertSame($expected, AuditSubCriteria::find($subId)->status);
        $this->assertSame(
            $expectNcr,
            AuditCriteriaNonConfirmance::where('audit_sub_criteria_id', $subId)->exists()
        );
    }

    public static function statusCaseProvider(): array
    {
        return [
            'lowercase ncr' => ['non confirmance', 'Non Confirmance', true],
            'upper ncr' => ['NON CONFIRMANCE', 'Non Confirmance', true],
            'campur + spasi' => ['  Non Confirmance ', 'Non Confirmance', true],
            'lowercase confirm' => ['confirmance', 'Confirmance', false],
            'lowercase non-relation' => ['non relation', 'Non Relation', false],
        ];
    }

    public function test_status_ngaco_ditolak_tanpa_ncr(): void
    {
        $this->admin();
        $id = $this->createBundle();
        $subId = $this->firstSub($id);

        $this->putJson("/api/audit/bundles/{$id}/criteria/{$subId}", [
            'status' => 'STATUS_NGACO',
        ])->assertStatus(422);

        $this->assertFalse(
            AuditCriteriaNonConfirmance::where('audit_sub_criteria_id', $subId)->exists()
        );
    }

    public function test_tanggal_auditor_auditee_roundtrip(): void
    {
        $this->admin();
        $id = $this->createBundle();
        $subId = $this->firstSub($id);

        $auditorDate = now()->toDateString();
        $auditeeDate = now()->addDay()->toDateString();

        $this->putJson("/api/audit/bundles/{$id}/criteria/{$subId}", [
            'status' => 'Non Confirmance',
            'auditor_date' => $auditorDate,
            'auditee_date' => $auditeeDate,
            'auditee' => 'Auditee TDD',
        ])->assertOk();

        // Regression: tanggal harus terbaca kembali (dulu selalu '' di form).
        $detail = $this->getJson("/api/audit/bundles/{$id}/criteria/{$subId}")->assertOk()->json('result.sub');
        $ncr = $detail['non_confirmance'] ?? $detail['nonConfirmance'] ?? null;
        $this->assertNotNull($ncr);
        $this->assertSame($auditorDate, substr((string) $ncr['auditor_date'], 0, 10));
        $this->assertSame($auditeeDate, substr((string) $ncr['auditee_date'], 0, 10));
    }

    public function test_nilai_per_lokasi_case_insensitive(): void
    {
        $this->admin();
        $id = $this->createBundle();
        $subId = $this->firstSub($id);
        $locId = $this->postJson("/api/audit/bundles/{$id}/locations", ['location' => 'Office TDD'])
            ->assertStatus(201)->json('result.id');

        $this->putJson("/api/audit/bundles/{$id}/criteria/{$subId}/locations/{$locId}", [
            'point' => 2,
            'status' => 'non confirmance',
            'problem_description' => '<p>Masalah lokasi TDD</p>',
        ])->assertOk();

        $this->assertDatabaseHas('audit_sub_criteria_locations', [
            'audit_sub_criteria_id' => $subId,
            'audit_location_id' => $locId,
            'status' => 'Non Confirmance',
        ]);
    }

    public function test_get_criteria_memuat_ncr_anak(): void
    {
        $this->admin();
        $id = $this->createBundle();

        // NCR di level anak (depth 2) harus ikut termuat untuk FixPlan.
        try {
            $childId = AuditSubCriteria::whereHas('criteria.module', fn($q) => $q->where('audit_id', $id))
                ->whereNotNull('parent_id')
                ->whereNotExists(function ($sq) {
                    $sq->select(\DB::raw(1))->from('audit_sub_criteria as c')
                        ->whereColumn('c.parent_id', 'audit_sub_criteria.id')
                        ->where('c.excluded', false);
                })
                ->value('id');
            if (!$childId) throw new \Exception('No leaf child');
        } catch (\Throwable $e) {
            $this->markTestSkipped('Snapshot tidak punya sub anak leaf.');
        }

        $this->putJson("/api/audit/bundles/{$id}/criteria/{$childId}", [
            'status' => 'Non Confirmance',
            'problem_description' => '<p>Anak TDD</p>',
        ])->assertOk();

        $payload = $this->getJson("/api/audit/bundles/{$id}/criteria")->assertOk()->json('result.criteria');

        $found = $this->findNcrRecursive($payload, $childId);
        $this->assertNotNull($found, 'NCR anak harus ada di payload getCriteria.');
        $this->assertSame('<p>Anak TDD</p>', $found['problem_description']);
    }

    public function test_balik_status_ncr_lama_tetap_tersimpan(): void
    {
        $this->admin();
        $id = $this->createBundle();
        $subId = $this->firstSub($id);

        $this->putJson("/api/audit/bundles/{$id}/criteria/{$subId}", [
            'status' => 'Non Confirmance',
        ])->assertOk();
        $this->assertTrue(
            AuditCriteriaNonConfirmance::where('audit_sub_criteria_id', $subId)->exists()
        );

        // Balik ke Confirmance: baris NCR dipertahankan (frontend menyembunyikan).
        $this->putJson("/api/audit/bundles/{$id}/criteria/{$subId}", [
            'status' => 'Confirmance',
        ])->assertOk();
        $this->assertTrue(
            AuditCriteriaNonConfirmance::where('audit_sub_criteria_id', $subId)->exists(),
            'Riwayat NCR tidak boleh terhapus saat status dibalik.'
        );
    }

    // ── Regression FIX-003: evaluator yang dilepas harus terhapus ──────
    public function test_evaluator_dilepas_ikut_terhapus(): void
    {
        $this->admin();
        $id = $this->createBundle();
        $mk = fn($n) => User::create([
            'name' => $n, 'email' => Str::uuid() . '@aims.test',
            'password' => bcrypt('demo-password'), 'is_active' => true,
        ])->id;
        $u1 = $mk('Eval Satu'); $u2 = $mk('Eval Dua'); $u3 = $mk('Eval Tiga');

        $this->postJson("/api/audit/bundles/{$id}/status", [
            'status' => 'On Progress', 'evaluator_ids' => [$u1, $u2, $u3],
        ])->assertOk();
        $this->assertSame(3, AuditEvaluator::where('audit_id', $id)->count());

        // Lepas 1 evaluator lalu simpan ulang: harus tinggal 2.
        $this->postJson("/api/audit/bundles/{$id}/status", [
            'status' => 'On Progress', 'evaluator_ids' => [$u1, $u3],
        ])->assertOk();
        $this->assertSame([$u1, $u3], AuditEvaluator::where('audit_id', $id)->orderBy('user_id')->pluck('user_id')->all());

        // Kosongkan semua: ikut terhapus semua.
        $this->postJson("/api/audit/bundles/{$id}/status", [
            'status' => 'On Progress', 'evaluator_ids' => [],
        ])->assertOk();
        $this->assertSame(0, AuditEvaluator::where('audit_id', $id)->count());
    }

    // ── Regression FIX-005: update info umum bundle ───────────────────────
    public function test_update_info_umum_bundle(): void
    {
        $this->admin();
        $id = $this->createBundle();
        $company = \DB::table('companies')->first();

        $this->putJson("/api/audit/bundles/{$id}", [
            'title' => 'Judul Diubah',
            'company_id' => $company->id,
            'audit_type' => 'Audit External',
            'start_at' => now()->toDateString(),
            'end_at' => now()->addDays(5)->toDateString(),
        ])->assertOk();

        $this->assertDatabaseHas('audits', ['id' => $id, 'title' => 'Judul Diubah', 'audit_type' => 'Audit External']);
        // Nomor audit tidak boleh berubah.
        $this->assertNotEmpty(Audit::find($id)->audit_number);
    }

    // ── Regression FIX-001: payload penuh form FE tersimpan ───────────────
    public function test_full_fe_payload_kriteria_tersimpan(): void
    {
        $this->admin();
        $id = $this->createBundle();
        $subId = $this->firstSub($id);
        $teamId = \DB::table('audit_teams')->where('audit_id', $id)->value('id');

        $this->putJson("/api/audit/bundles/{$id}/criteria/{$subId}", [
            'point' => '2',
            'description' => '<p>Ket FE</p>',
            'system_references' => '',
            'current_system_verification' => '',
            'status' => 'Non Confirmance',
            'fix_recommendation' => '',
            'non_confirmance_number' => '',
            'problem_description' => '<p>Masalah FE</p>',
            'area_location_department' => '<p>Area FE</p>',
            'proof' => '<p>Bukti FE</p>',
            'non_confirmance_description' => '<p>Desk FE</p>',
            'category' => 'mayor',
            'due_date' => now()->addWeek()->toDateString(),
            'audit_team_id' => $teamId,
            'auditor_date' => now()->toDateString(),
            'auditee' => 'Auditee FE',
            'auditee_date' => now()->toDateString(),
            'root_cause_investigation' => '<p>Akar FE</p>',
            'fix_action' => '<p>Aksi FE</p>',
            'is_critical' => false,
            'is_critical_done' => false,
        ])->assertOk();

        $this->assertDatabaseHas('audit_sub_criteria', ['id' => $subId, 'point' => 2, 'status' => 'Non Confirmance']);
        $ncr = AuditCriteriaNonConfirmance::where('audit_sub_criteria_id', $subId)->first();
        $this->assertNotNull($ncr);
        $this->assertSame('<p>Masalah FE</p>', $ncr->problem_description);
        $this->assertSame('mayor', $ncr->category);
    }

    // ── Regression FIX-007: ubah jadwal & ubah sampel ─────────────────────
    public function test_ubah_jadwal_kegiatan(): void
    {
        $this->admin();
        $id = $this->createBundle();
        $dateId = $this->postJson("/api/audit/bundles/{$id}/schedule/dates", [
            'date' => now()->addDay()->toDateString(),
        ])->assertStatus(201)->json('result.id');

        $item = $this->postJson("/api/audit/bundles/{$id}/schedule/dates/{$dateId}/items", [
            'start_time' => '08:00', 'end_time' => '09:00',
            'schedule_activity_type' => 'aktivitas', 'title' => 'Awal TDD',
        ])->assertStatus(201)->json('result.id');

        $this->putJson("/api/audit/bundles/{$id}/schedule/items/{$item}", [
            'start_time' => '09:00', 'end_time' => '10:30',
            'schedule_activity_type' => 'aktivitas', 'title' => 'Diubah TDD',
            'auditor_ids' => [], 'criteria_ids' => [],
        ])->assertOk();
        $this->assertDatabaseHas('audit_implementation_activity_detail_schedules', [
            'id' => $item, 'title' => 'Diubah TDD', 'start_time' => '09:00',
        ]);

        $this->putJson("/api/audit/bundles/{$id}/schedule/items/00000000-0000-0000-0000-000000000000", [
            'start_time' => '09:00', 'end_time' => '10:00', 'schedule_activity_type' => 'aktivitas',
        ])->assertStatus(404);
        $this->putJson("/api/audit/bundles/{$id}/schedule/items/{$item}", [
            'end_time' => '10:00', 'schedule_activity_type' => 'aktivitas',
        ])->assertStatus(422);
    }

    public function test_ubah_sampel_metode(): void
    {
        $this->admin();
        $id = $this->createBundle();
        $subId = $this->firstSub($id);
        $methodId = \DB::table('audit_methods')->whereRaw("id REGEXP '^[0-9a-fA-F-]{36}$'")->value('id');
        if (!$methodId) $this->markTestSkipped('Tidak ada master metode UUID.');

        $this->postJson("/api/audit/bundles/{$id}/criteria/{$subId}/samples", [
            'audit_method_id' => $methodId, 'sample' => '<p>Awal</p>',
        ])->assertStatus(201);

        $this->putJson("/api/audit/bundles/{$id}/criteria/{$subId}/samples/{$methodId}", [
            'sample' => '<p>Diubah</p>',
        ])->assertOk();
        $this->assertDatabaseHas('audit_sub_criteria_sample_methods', [
            'audit_sub_criteria_id' => $subId, 'audit_method_id' => $methodId, 'sample' => '<p>Diubah</p>',
        ]);

        $this->putJson("/api/audit/bundles/{$id}/criteria/{$subId}/samples/00000000-0000-0000-0000-000000000000", [
            'sample' => 'x',
        ])->assertStatus(404);
    }

    // ── Regression FIX-009: progress per tahapan ──────────────────────────
    public function test_progress_per_tahapan(): void
    {
        $this->admin();
        $id = $this->createBundle();

        $show = $this->getJson("/api/audit/bundles/{$id}")->assertOk()->json('result');
        $this->assertArrayHasKey('progress_detail', $show);
        $detail = collect($show['progress_detail'])->keyBy('key');
        // Bundle baru: info terisi 5/7 (tanpa tim & evaluator), sisanya 0.
        $this->assertEqualsWithDelta(5 / 7 * 100, $detail['info']['pct'], 0.01);
        $this->assertSame(0, $detail['location']['pct']);
        $this->assertSame(0, $detail['plan']['pct']);
        $this->assertSame(0, $detail['schedule']['pct']);
        $this->assertSame(100, $detail['nonconformance']['pct']); // tanpa NCR = 100
        $overall = $show['progress'];
        $this->assertGreaterThan(0, $overall);
        $this->assertLessThan(100, $overall);

        // Tambah lokasi + tim + evaluator: progress naik.
        $this->postJson("/api/audit/bundles/{$id}/locations", ['location' => 'Pit TDD'])->assertStatus(201);
        $roleId = \DB::table('audit_team_roles')->value('id');
        if ($roleId) {
            $this->postJson("/api/audit/bundles/{$id}/teams", [
                'audit_team_role_id' => $roleId, 'name' => 'Auditor TDD',
            ])->assertStatus(201);
        }
        $show2 = $this->getJson("/api/audit/bundles/{$id}")->assertOk()->json('result');
        $detail2 = collect($show2['progress_detail'])->keyBy('key');
        $this->assertSame(100, $detail2['location']['pct']);
        $this->assertGreaterThan($overall, $show2['progress']);
    }

    // ── Regression FIX-010: otomatisasi kelayakan ternary ─────────────────
    public function test_otomatisasi_kelayakan_kosong_dulu(): void
    {
        $this->admin();
        $id = $this->createBundle();

        // Simpan sebagian: status otomatis harus tetap null (belum lengkap).
        $this->putJson("/api/audit/bundles/{$id}/report", [
            'fulfillment_of_safety' => 'Tersedia',
        ])->assertOk();
        $detail = \DB::table('audit_implementation_report_details as d')
            ->join('audit_implementation_report_modules as m', 'm.id', '=', 'd.audit_implementation_report_module_id')
            ->where('m.audit_id', $id)->select('d.*')->first();
        $this->assertNull($detail->eligibility_status);
        $this->assertNull($detail->evaluation_of_documentation);

        // Lengkapi semua Laik/Cukup: otomatis terisi positif.
        $this->putJson("/api/audit/bundles/{$id}/report", [
            'organizational_profile' => 'Tersedia', 'risk_profile' => 'Tersedia',
            'safety_performance_data' => 'Tersedia', 'auditi_collaboration' => 'Tersedia',
            'time_availability' => 'Tersedia', 'other_resources_availability' => 'Tersedia',
            'fulfillment_of_safety' => 'Tersedia',
            'element_1' => 'Lengkap', 'element_2' => 'Lengkap', 'element_3' => 'Lengkap',
            'element_4' => 'Lengkap', 'element_5' => 'Lengkap', 'element_6' => 'Lengkap',
            'element_7' => 'Lengkap',
        ])->assertOk();
        $detail = \DB::table('audit_implementation_report_details as d')
            ->join('audit_implementation_report_modules as m', 'm.id', '=', 'd.audit_implementation_report_module_id')
            ->where('m.audit_id', $id)->select('d.*')->first();
        $this->assertSame('Layak', $detail->eligibility_status);
        $this->assertSame('Dapat Dilanjutkan', $detail->evaluation_of_documentation);

        // Satu Tidak Tersedia / Tidak Lengkap: otomatis negatif.
        $this->putJson("/api/audit/bundles/{$id}/report", ['time_availability' => 'Tidak Tersedia'])->assertOk();
        $this->putJson("/api/audit/bundles/{$id}/report", ['element_3' => 'Tidak Lengkap'])->assertOk();
        $detail = \DB::table('audit_implementation_report_details as d')
            ->join('audit_implementation_report_modules as m', 'm.id', '=', 'd.audit_implementation_report_module_id')
            ->where('m.audit_id', $id)->select('d.*')->first();
        $this->assertSame('Tidak Layak', $detail->eligibility_status);
        $this->assertSame('Tidak Dapat Dilanjutkan', $detail->evaluation_of_documentation);

        // Tombol Lanjut Tahap 2: ditolak bila evaluasi belum layak.
        $this->putJson("/api/audit/bundles/{$id}/report", ['unlock_tahap2' => true])->assertOk();
        $this->assertFalse((bool) $this->reportDetail($id)->tahap2_unlocked);

        // Lengkapi kembali lalu unlock: berhasil.
        $this->putJson("/api/audit/bundles/{$id}/report", [
            'time_availability' => 'Tersedia', 'element_3' => 'Lengkap', 'unlock_tahap2' => true,
        ])->assertOk();
        $this->assertTrue((bool) $this->reportDetail($id)->tahap2_unlocked);
    }

    // ── Regression FIX-011: koreksi maks poin master ──────────────────────
    public function test_koreksi_maks_poin_master(): void
    {
        $this->admin();
        $this->seed(\Modules\Audit\Database\Seeders\AuditMasterPointCorrectionSeeder::class);
        foreach ([['IV.5.2 ', 4], ['IV.5.3 ', 4], ['V.1.5 ', 4], ['IV.8.1 ', 2], ['IV.8.2 ', 2], ['IV.8.3 ', 2]] as [$prefix, $max]) {
            $m = \DB::table('audit_master_sub_criteria')->where('title', 'like', $prefix . '%')->first();
            $this->assertNotNull($m, "Master {$prefix} harus ada.");
            $this->assertEquals($max, (int) $m->max_point, "Maks {$prefix} harus {$max}.");
            $top = \DB::table('audit_master_sub_criteria_points')->where('audit_master_sub_criteria_id', $m->id)->max('point');
            $this->assertEquals($max, (int) $top, "Opsi teratas {$prefix} harus {$max}.");
        }
    }

    // ── Regression FIX-012: lokasi susunan multi ──────────────────────────
    public function test_lokasi_susunan_multi(): void
    {
        $this->admin();
        $id = $this->createBundle();
        $locA = $this->postJson("/api/audit/bundles/{$id}/locations", ['location' => 'Pit A'])->assertStatus(201)->json('result.id');
        $locB = $this->postJson("/api/audit/bundles/{$id}/locations", ['location' => 'Pit B'])->assertStatus(201)->json('result.id');
        $dateId = $this->postJson("/api/audit/bundles/{$id}/schedule/dates", [
            'date' => now()->addDay()->toDateString(),
        ])->assertStatus(201)->json('result.id');

        $item = $this->postJson("/api/audit/bundles/{$id}/schedule/dates/{$dateId}/items", [
            'start_time' => '08:00', 'end_time' => '09:00',
            'schedule_activity_type' => 'aktivitas', 'title' => 'Multi TDD',
            'location_ids' => [$locA, $locB],
        ])->assertStatus(201)->json('result.id');
        $this->assertSame(2, \DB::table('audit_schedule_locations')->where('schedule_id', $item)->count());

        // Update: kurangi jadi 1 lokasi (sync, bukan tambah).
        $this->putJson("/api/audit/bundles/{$id}/schedule/items/{$item}", [
            'start_time' => '08:00', 'end_time' => '09:00',
            'schedule_activity_type' => 'aktivitas', 'location_ids' => [$locB],
        ])->assertOk();
        $this->assertSame([$locB], \DB::table('audit_schedule_locations')->where('schedule_id', $item)->pluck('audit_location_id')->all());

        // Lokasi asing ditolak.
        $this->postJson("/api/audit/bundles/{$id}/schedule/dates/{$dateId}/items", [
            'start_time' => '08:00', 'end_time' => '09:00',
            'schedule_activity_type' => 'aktivitas', 'location_ids' => ['00000000-0000-0000-0000-000000000000'],
        ])->assertStatus(422);

        // GET schedule memuat relasi locations.
        $sched = $this->getJson("/api/audit/bundles/{$id}/schedule")->assertOk()->json('result');
        $found = collect($sched['details'][0]['schedules'] ?? [])->firstWhere('id', $item);
        $this->assertCount(1, $found['locations'] ?? []);
    }

    // ── Regression FIX-014: urutan kode romawi ────────────────────────────
    public function test_urutan_kode_romawi(): void
    {
        $cmp = new \ReflectionMethod(
            \Modules\Audit\Http\Controllers\Api\AuditWorkflowApiController::class, 'compareCodes'
        );
        $titles = ['X Foo', 'IX Foo', 'IV Foo', 'II.10 Bar', 'II.2 Bar', 'I.1 A', 'I.10 A', 'I.2 A', 'V Foo'];
        usort($titles, fn($a, $b) => $cmp->invoke(null, $a, $b));
        $this->assertSame(['I.1 A', 'I.2 A', 'I.10 A', 'II.2 Bar', 'II.10 Bar', 'IV Foo', 'V Foo', 'IX Foo', 'X Foo'], $titles);
    }

    public function test_get_criteria_terurut(): void
    {
        $this->admin();
        $id = $this->createBundle();
        $criteria = $this->getJson("/api/audit/bundles/{$id}/criteria")->assertOk()->json('result.criteria');
        $codes = array_map(fn($c) => explode(' ', $c['title'])[0], $criteria);
        $this->assertSame(['I', 'II', 'III', 'IV', 'V', 'VI', 'VII'], $codes);
    }

    // ── Regression FIX-015: pengecualian tetap tampil ─────────────────────
    public function test_pengecualian_tetap_tampil(): void
    {
        $this->admin();
        $id = $this->createBundle();
        $subId = $this->firstSub($id);

        $this->putJson("/api/audit/bundles/{$id}/plan", ['exceptions' => [$subId]])->assertOk();

        // Default: yang dikecualikan disembunyikan dari tree kerja.
        $plain = $this->getJson("/api/audit/bundles/{$id}/criteria")->assertOk()->json('result.criteria');
        $this->assertNull($this->findNcrRecursive($plain, $subId) ?? $this->findNodeRecursive($plain, $subId));

        // include_excluded: tetap ada + bertanda excluded.
        $full = $this->getJson("/api/audit/bundles/{$id}/criteria?include_excluded=1")->assertOk()->json('result.criteria');
        $node = $this->findNodeRecursive($full, $subId);
        $this->assertNotNull($node, 'Sub yang dikecualikan harus tetap tampil.');
        $this->assertTrue((bool) ($node['excluded'] ?? false));
    }

    // ── Regression FIX-016: roundtrip BA bagian B/C ───────────────────────
    public function test_ba_bagian_bc_roundtrip(): void
    {
        $this->admin();
        $id = $this->createBundle();
        $safetyId = \DB::table('audit_master_safety_performances')->value('id');
        $adjId = \DB::table('audit_master_adjustment_factors')->value('id');

        $payload = [
            'risk_of_present_year' => '2025', 'data_audit_1' => 'Data TDD',
            'data_audit_6' => 'Data Tambahan TDD',
            'sampling_plan_number' => 'SP-001', 'proven_by' => 'KTT TDD',
            'initial_implementation_date' => now()->toDateString(),
        ];
        if ($safetyId) $payload['safety_values'] = [$safetyId => '12'];
        if ($adjId) $payload['adjustment_values'] = [$adjId => '1'];
        $this->putJson("/api/audit/bundles/{$id}/report", $payload)->assertOk();

        $rep = $this->getJson("/api/audit/bundles/{$id}/report")->assertOk()->json('result.detail');
        $this->assertSame('2025', $rep['risk_of_present_year']);
        $this->assertSame('Data TDD', $rep['data_audit_1']);
        $this->assertSame('Data Tambahan TDD', $rep['data_audit_6']);
        $this->assertSame('SP-001', $rep['sampling_plan_number']);
        if ($safetyId) {
            $sv = collect($rep['safety_performances'])->firstWhere('id', $safetyId);
            $this->assertSame('12', (string) ($sv['pivot']['value'] ?? null));
        }
        if ($adjId) {
            $av = collect($rep['adjustment_factors'])->firstWhere('id', $adjId);
            $this->assertSame('1', (string) ($av['pivot']['value'] ?? null));
        }
    }

    // ── Regression FIX-020: dashboard SMKP ────────────────────────────────
    public function test_dashboard_smkp_agregat(): void
    {
        $this->admin();
        $id = $this->createBundle();
        $subId = $this->firstSub($id);

        $res = $this->getJson('/api/audit/dashboard-smkp?years=' . date('Y'))->assertOk()->json('result');
        $this->assertArrayHasKey('companies', $res);
        $this->assertArrayHasKey('summary', $res);
        $this->assertGreaterThanOrEqual(1, $res['summary']['audits']);

        // Nilai + 1 NCR minor: agregat ikut berubah.
        $this->putJson("/api/audit/bundles/{$id}/criteria/{$subId}", [
            'status' => 'Non Confirmance', 'point' => 2, 'category' => 'minor',
            'problem_description' => 'x', 'fix_action' => 'y', 'due_date' => now()->addWeek()->toDateString(),
        ])->assertOk();
        $res2 = $this->getJson('/api/audit/dashboard-smkp?years=' . date('Y'))->assertOk()->json('result');
        $this->assertSame($res['summary']['minor'] + 1, $res2['summary']['minor']);
        $this->assertSame($res['summary']['ketidaksesuaian'] + 1, $res2['summary']['ketidaksesuaian']);
        $this->assertGreaterThan(0, $res2['summary']['avg_percent']);
    }

    // ── Regression FIX-019: ekspor PDF & Word ─────────────────────────────
    public function test_ekspor_pdf_dan_word(): void
    {
        $this->admin();
        $id = $this->createBundle();
        foreach (['plan', 'schedule', 'report', 'method'] as $doc) {
            $pdf = $this->get("/api/audit/bundles/{$id}/export/{$doc}/pdf");
            $pdf->assertOk();
            $this->assertStringContainsString('application/pdf', $pdf->headers->get('Content-Type'));

            $word = $this->get("/api/audit/bundles/{$id}/export/{$doc}/doc");
            $word->assertOk();
            $this->assertStringContainsString('msword', $word->headers->get('Content-Type'));
            $this->assertStringContainsString($doc, $word->headers->get('Content-Disposition'));
        }
        $this->get('/api/audit/bundles/00000000-0000-0000-0000-000000000000/export/plan/pdf')->assertStatus(404);
        $this->get("/api/audit/bundles/{$id}/export/plan/xls")->assertStatus(422);
    }

    // ── Regression FIX-021: scoping mitra vs AMI ───────────────────────────
    public function test_mitra_hanya_lihat_miliknya(): void
    {
        $admin = $this->admin();
        $compA = (string) Str::uuid();
        $compB = (string) Str::uuid();
        \DB::table('companies')->insert([
            ['id' => $compA, 'company_name' => 'Mitra TDD', 'type' => 'Contractor', 'created_at' => now(), 'updated_at' => now()],
            ['id' => $compB, 'company_name' => 'Internal TDD', 'type' => 'INTERNAL', 'created_at' => now(), 'updated_at' => now()],
        ]);
        $idA = $this->createBundle('Audit Mitra TDD');
        Audit::find($idA)->update(['company_id' => $compA]);
        $idB = $this->createBundle('Audit Internal TDD');
        Audit::find($idB)->update(['company_id' => $compB]);

        $mu = User::create(['name' => 'User Mitra', 'email' => Str::uuid() . '@aims.test',
            'password' => bcrypt('demo-password'), 'is_active' => true]);
        \DB::table('employees')->insert(['id' => (string) Str::uuid(), 'user_id' => $mu->id,
            'company_id' => $compA, 'name' => 'User Mitra', 'created_at' => now(), 'updated_at' => now()]);
        // Beri hak modul audit (can_view/edit) agar lolos middleware permission;
        // scoping data diuji terpisah dari hak menu.
        $modId = \DB::table('aims_modules')->where('slug', 'audit')->value('id');
        $roleId = \DB::table('aims_roles')->insertGetId(['module_id' => $modId, 'name' => 'Mitra TDD',
            'slug' => 'mitra_tdd', 'is_system' => false, 'created_at' => now(), 'updated_at' => now()]);
        \DB::table('aims_user_roles')->insert(['user_id' => $mu->id, 'role_id' => $roleId]);
        $menuIds = \DB::table('aims_menus')->where('module_id', $modId)
            ->whereIn('slug', ['audit.smkp', 'audit.smkp.plan'])->pluck('id');
        foreach ($menuIds as $menuId) {
            \DB::table('aims_permissions')->insert(['role_id' => $roleId, 'menu_id' => $menuId,
                'can_view' => true, 'can_create' => true, 'can_edit' => true,
                'can_delete' => false, 'can_approval' => false, 'created_at' => now(), 'updated_at' => now()]);
        }
        \Cache::flush();
        $this->actingAs($mu);

        $ids = collect($this->getJson('/api/audit/bundles')->assertOk()->json('result.data'))->pluck('id')->all();
        $this->assertContains($idA, $ids);
        $this->assertNotContains($idB, $ids);

        $this->getJson("/api/audit/bundles/{$idB}")->assertStatus(403);
        $this->getJson("/api/audit/bundles/{$idA}")->assertOk();
        $this->putJson("/api/audit/bundles/{$idB}/plan", ['purpose' => 'x'])->assertStatus(403);
        $this->postJson('/api/audit/bundles', ['audit_category' => 'SMKP', 'company_id' => $compB,
            'title' => 'Ditolak', 'audit_type' => 'Audit Internal',
            'start_at' => now()->toDateString(), 'end_at' => now()->addDay()->toDateString()])->assertStatus(403);

        // AMI (tanpa employee) melihat semuanya.
        $this->actingAs($admin);
        $ids = collect($this->getJson('/api/audit/bundles')->assertOk()->json('result.data'))->pluck('id')->all();
        $this->assertContains($idA, $ids);
        $this->assertContains($idB, $ids);
    }

    public function test_resipien_notifikasi_audit(): void
    {        $admin = $this->admin();
        $id = $this->createBundle();
        $roleId = \DB::table('audit_team_roles')->value('id');
        $this->postJson("/api/audit/bundles/{$id}/status", [
            'status' => 'On Progress', 'evaluator_ids' => [$admin->id],
        ])->assertOk();
        if ($roleId) {
            $this->postJson("/api/audit/bundles/{$id}/teams", [
                'audit_team_role_id' => $roleId, 'name' => $admin->name,
            ])->assertStatus(201);
        }
        $ctrl = app(\Modules\Audit\Http\Controllers\Api\AuditBundleApiController::class);
        $m = new \ReflectionMethod($ctrl, 'auditNotifyRecipients');
        $to = $m->invoke($ctrl, $id);
        $this->assertContains($admin->email, $to);
    }

    // ── Regression FIX-022: optimistic locking ────────────────────────────
    public function test_optimistic_locking_kriteria(): void
    {
        $this->admin();
        $id = $this->createBundle();
        $subId = $this->firstSub($id);

        $loadedAt = $this->getJson("/api/audit/bundles/{$id}/criteria/{$subId}")->assertOk()->json('result.sub.updated_at');
        $this->assertNotEmpty($loadedAt);

        // Simpan pihak lain mengubah updated_at (jeda agar detik berubah;
        // granularity lock = 1 detik).
        sleep(1);
        $this->putJson("/api/audit/bundles/{$id}/criteria/{$subId}", ['status' => 'Confirmance'])->assertOk();

        // Simpan dengan expected basi -> 409, data tidak tertimpa.
        $this->putJson("/api/audit/bundles/{$id}/criteria/{$subId}", [
            'status' => 'Non Relation', 'expected_updated_at' => $loadedAt,
        ])->assertStatus(409);
        $this->assertSame('Confirmance', AuditSubCriteria::find($subId)->status);

        // Simpan dengan expected segar -> lolos.
        $fresh = $this->getJson("/api/audit/bundles/{$id}/criteria/{$subId}")->assertOk()->json('result.sub.updated_at');
        $this->putJson("/api/audit/bundles/{$id}/criteria/{$subId}", [
            'status' => 'Non Relation', 'expected_updated_at' => $fresh,
        ])->assertOk();
        $this->assertSame('Non Relation', AuditSubCriteria::find($subId)->status);
    }

    // ── Regression FIX-025: rumus mandays Ref 2 ───────────────────────────
    public function test_rumus_mandays_dengan_auditor(): void
    {
        $this->admin();
        $sev = \DB::table('audit_risk_severities')->where('name', 'like', '%High%')->value('id');
        $this->assertNotEmpty($sev);
        // Total = Dasar + Penyesuaian (cap 10%); Hari = Total / Auditor (Lampiran II).
        // manPower 5000 -> dasar 28 (High), cap 2.8 -> adjustment 2 lolos penuh.
        $r = $this->getJson('/api/audit/manday-calc?manPower=5000&severity=' . $sev . '&auditor=5&adjustment=2')
            ->assertOk()->json('result');
        $this->assertEqualsWithDelta($r['mandays'] + 2, $r['final'], 0.001);
        $this->assertEqualsWithDelta($r['final'] / 5, $r['days'], 0.001);
        $this->assertEqualsWithDelta(round($r['final'] * 0.1, 1), $r['first_step'], 0.001);
        $this->assertEqualsWithDelta(round($r['final'] * 0.9, 1), $r['second_step'], 0.001);
        $this->assertNotEmpty($r['mandays_label']);

        // Cap: adjustment 99 pada dasar 28 -> faktor dibatasi 2.8.
        $r2 = $this->getJson('/api/audit/manday-calc?manPower=5000&severity=' . $sev . '&auditor=5&adjustment=99')
            ->assertOk()->json('result');
        $this->assertEqualsWithDelta(2.8, $r2['adjustment_factor'], 0.001);

        // Pengurangan sertifikasi: 28 + 2 - 2.8 = 27.2.
        $r3 = $this->getJson('/api/audit/manday-calc?manPower=5000&severity=' . $sev . '&auditor=5&adjustment=2&reduction=1')
            ->assertOk()->json('result');
        $this->assertEqualsWithDelta(2.8, $r3['adjustment_reduced'], 0.001);
        $this->assertEqualsWithDelta(27.2, $r3['final'], 0.001);
    }

    // ── Regression FIX-023/024: tabel dinamis & pemangku kepentingan ──────
    public function test_tabel_dinamis_roundtrip(): void
    {
        $this->admin();
        $id = $this->createBundle();
        $this->putJson("/api/audit/bundles/{$id}/report", [
            'data_tables' => [
                'top_risks_present' => [
                    ['activity' => 'Hauling', 'risk' => 'Jalan licin', 'risk_value' => 'Tinggi'],
                    ['activity' => 'Blasting', 'risk' => 'Fly rock', 'risk_value' => 'Kritikal'],
                ],
                'stakeholder_inputs' => [
                    ['stakeholder_input' => 'Perbaiki APD'],
                ],
            ],
        ])->assertOk();

        $tables = $this->getJson("/api/audit/bundles/{$id}/report")->assertOk()->json('result.detail.data_tables');
        $this->assertCount(2, $tables['top_risks_present']);
        $this->assertSame('Hauling', $tables['top_risks_present'][0]['activity']);
        $this->assertSame('Perbaiki APD', $tables['stakeholder_inputs'][0]['stakeholder_input']);
    }

    // ── Regression: tim AMI & INTERNAL case-insensitive melihat semua ────
    public function test_ami_dan_internal_melihat_semua(): void
    {
        $this->admin();
        $compMitra = (string) Str::uuid();
        $compInternal = (string) Str::uuid();
        \DB::table('companies')->insert([
            ['id' => $compMitra, 'company_name' => 'Mitra AMITDD', 'type' => 'Contractor', 'created_at' => now(), 'updated_at' => now()],
            ['id' => $compInternal, 'company_name' => 'Internal AMITDD', 'type' => 'Internal', 'created_at' => now(), 'updated_at' => now()],
        ]);
        $idA = $this->createBundle('Audit AMITDD A');
        Audit::find($idA)->update(['company_id' => $compMitra]);
        $idB = $this->createBundle('Audit AMITDD B');
        Audit::find($idB)->update(['company_id' => $compInternal]);

        $modId = \DB::table('aims_modules')->where('slug', 'audit')->value('id');
        $mkUser = function (string $name, string $companyId, string $roleSlug) use ($modId) {
            $u = User::create(['name' => $name, 'email' => Str::uuid() . '@aims.test',
                'password' => bcrypt('demo-password'), 'is_active' => true]);
            \DB::table('employees')->insert(['id' => (string) Str::uuid(), 'user_id' => $u->id,
                'company_id' => $companyId, 'name' => $name, 'created_at' => now(), 'updated_at' => now()]);
            $roleId = \DB::table('aims_roles')->where('module_id', $modId)->where('slug', $roleSlug)->value('id');
            $this->assertNotNull($roleId, "Role {$roleSlug} harus ada.");
            \DB::table('aims_user_roles')->insert(['user_id' => $u->id, 'role_id' => $roleId]);
            foreach (\DB::table('aims_menus')->where('module_id', $modId)->where('slug', 'audit.smkp')->pluck('id') as $menuId) {
                \DB::table('aims_permissions')->insert(['role_id' => $roleId, 'menu_id' => $menuId,
                    'can_view' => true, 'can_create' => true, 'can_edit' => true,
                    'can_delete' => false, 'can_approval' => false, 'created_at' => now(), 'updated_at' => now()]);
            }
            \Cache::flush();
            return $u;
        };

        // Auditor AMI di perusahaan mitra: tetap lihat semua.
        $this->actingAs($mkUser('Auditor AMI', $compMitra, 'audit_auditor'));
        $ids = collect($this->getJson('/api/audit/bundles')->assertOk()->json('result.data'))->pluck('id')->all();
        $this->assertContains($idA, $ids);
        $this->assertContains($idB, $ids);

        // Viewer di perusahaan 'Internal' (case-insensitive): lihat semua.
        $this->actingAs($mkUser('Viewer Internal', $compInternal, 'audit_viewer'));
        $ids = collect($this->getJson('/api/audit/bundles')->assertOk()->json('result.data'))->pluck('id')->all();
        $this->assertContains($idA, $ids);
        $this->assertContains($idB, $ids);
    }

    // ── Regression: kategori NCR dibatasi critical/mayor/minor ────────────
    public function test_kategori_ncr_dibatasi(): void
    {
        $this->admin();
        $id = $this->createBundle();
        $subId = $this->firstSub($id);
        $this->putJson("/api/audit/bundles/{$id}/criteria/{$subId}", [
            'status' => 'Non Confirmance', 'category' => 'Kritikal',
        ])->assertStatus(422);
        $this->putJson("/api/audit/bundles/{$id}/criteria/{$subId}", [
            'status' => 'Non Confirmance', 'category' => '0',
        ])->assertStatus(422);
        $this->assertFalse(AuditCriteriaNonConfirmance::where('audit_sub_criteria_id', $subId)->exists());
    }

    // ── helper ────────────────────────────────────────────────────────────

    private function reportDetail(string $auditId)
    {
        return \DB::table('audit_implementation_report_details as d')
            ->join('audit_implementation_report_modules as m', 'm.id', '=', 'd.audit_implementation_report_module_id')
            ->where('m.audit_id', $auditId)->select('d.*')->first();
    }

    private function findNcrRecursive(array $criteria, string $subId): ?array
    {
        foreach ($criteria as $c) {
            $found = $this->visitNodes($c['sub_criteria'] ?? [], $subId);
            if ($found) return $found;
        }
        return null;
    }

    private function visitNodes(array $nodes, string $subId): ?array
    {
        foreach ($nodes as $s) {
            if (($s['id'] ?? null) === $subId) {
                return $s['non_confirmance'] ?? $s['nonConfirmance'] ?? null;
            }
            $found = $this->visitNodes($s['children'] ?? [], $subId);
            if ($found) return $found;
        }
        return null;
    }

    private function findNodeRecursive(array $criteria, string $subId): ?array
    {
        foreach ($criteria as $c) {
            $found = $this->visitAny($c['sub_criteria'] ?? [], $subId);
            if ($found) return $found;
        }
        return null;
    }

    private function visitAny(array $nodes, string $subId): ?array
    {
        foreach ($nodes as $s) {
            if (($s['id'] ?? null) === $subId) return $s;
            foreach (['children', 'all_children'] as $k) {
                $found = $this->visitAny($s[$k] ?? [], $subId);
                if ($found) return $found;
            }
        }
        return null;
    }
}
