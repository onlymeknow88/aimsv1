<?php

namespace Modules\FieldLeadership\tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * TDD modul FieldLeadership dengan data dummy.
 *
 * ATURAN KERAS (lihat agent/fl_tdd_rules.md):
 * - WAJIB DatabaseTransactions: tiap test rollback, DB dev tidak tersentuh.
 * - DILARANG RefreshDatabase / migrate:fresh / truncate di suite ini.
 * - DILARANG upload file (memicu uploadToBlobStorage asli ke Azure).
 */
class FieldLeadershipApiDummyTest extends TestCase
{
    use DatabaseTransactions;

    private function user(string $role = 'super_admin'): User
    {
        $user = User::create([
            'name'      => 'TDD FL',
            'email'     => 'tdd-fl-'.Str::uuid().'@aims.test',
            'password'  => bcrypt('demo-password'),
            'role'      => $role,
            'is_active' => true,
        ]);
        $this->actingAs($user);
        return $user;
    }

    /** Jadikan user admin modul FL (untuk aksi CRS). */
    private function grantFlAdmin(User $user): void
    {
        $roleId = DB::table('aims_roles')
            ->join('aims_modules', 'aims_roles.module_id', '=', 'aims_modules.id')
            ->where('aims_modules.slug', 'field-leadership')
            ->where('aims_roles.slug', 'fls_admin')
            ->value('aims_roles.id');
        $this->assertNotNull($roleId, 'Role fls_admin belum di-seed. Jalankan: php artisan module:seed FieldLeadership');
        DB::table('aims_user_roles')->insert(['user_id' => $user->id, 'role_id' => $roleId]);
    }

    /** Buat area manager untuk user (untuk aksi PJA). Mengembalikan pja_id. */
    private function makePja(User $user): string
    {
        $id = (string) Str::uuid();
        DB::table('area_managers')->insert([
            'id'         => $id,
            'user_id'    => $user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        return $id;
    }

    private function dummyMaster(): array
    {
        $ccowId = DB::table('companies')->whereRaw("UPPER(type) = 'INTERNAL'")->value('id');
        if (!$ccowId) {
            $ccowId = (string) Str::uuid();
            DB::table('companies')->insert([
                'id' => $ccowId,
                'company_name' => 'PT CCOW Dummy',
                'type' => 'INTERNAL',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $companyId = $ccowId;

        $deptId = DB::table('departments')->value('id');
        if (!$deptId) {
            $deptId = (string) Str::uuid();
            DB::table('departments')->insert([
                'id' => $deptId,
                'name' => 'Dept Dummy',
                'code' => 'DUMMY',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return [
            'ccow_id' => $ccowId,
            'company_id' => $companyId,
            'department_id' => $deptId,
        ];
    }

    private function payload(array $over = []): array
    {
        $master = $this->dummyMaster();
        return array_merge([
            'date'           => now()->toDateString(),
            'ccow_id'        => $master['ccow_id'],
            'company_id'     => $master['company_id'],
            'department_id'  => $master['department_id'],
            'detail_company' => 'PT Dummy TDD',
            'type'           => 'Hazard Report',
        ], $over);
    }

    private function createFl(User $maker, array $over = []): string
    {
        $pjaId = $over['pja_id'] ?? $this->makePja($maker);
        $res = $this->postJson('/api/field-leadership', $this->payload($over) + ['pja_id' => $pjaId]);
        $res->assertStatus(201);
        return $res->json('result.id');
    }

    // =====================================================================
    // STORE
    // =====================================================================

    public function test_store_membuat_fl_draft_default(): void
    {
        $maker = $this->user();
        $id = $this->createFl($maker);

        $fl = DB::table('field_leaderships')->where('id', $id)->first();
        $this->assertEquals('Draft', $fl->status);
        $this->assertEquals('Draft', $fl->published);
    }

    public function test_store_validasi_field_wajib(): void
    {
        $this->user();
        $res = $this->postJson('/api/field-leadership', []);

        $res->assertStatus(422);
        $res->assertJsonValidationErrors(['date', 'company_id', 'department_id', 'pja_id', 'type']);
    }

    public function test_store_publish_langsung_on_review_pja_dan_menyimpan_risks(): void
    {
        $maker = $this->user();
        $id = $this->createFl($maker, [
            'publish' => 'Publish',
            'risks'   => [
                ['description' => 'Risiko dummy TDD', 'due_date' => now()->addDays(5)->toDateString(), 'repair_action' => 'Aksi dummy'],
            ],
        ]);

        $fl = DB::table('field_leaderships')->where('id', $id)->first();
        $this->assertEquals('On Review PJA', $fl->status);
        $this->assertEquals(1, DB::table('field_leadership_risks')->where('fl_id', $id)->count());
    }

    public function test_show_memuat_observasi(): void
    {
        $maker = $this->user();
        $id = $this->createFl($maker);

        $res = $this->getJson('/api/field-leadership/'.$id);

        $res->assertOk();
        $this->assertEquals($id, $res->json('result.observation.id'));
    }

    // =====================================================================
    // APPROVAL
    // =====================================================================

    public function test_submit_open_menjadi_on_review_pja(): void
    {
        $maker = $this->user();
        $id = $this->createFl($maker, ['publish' => 'Draft']);
        DB::table('field_leaderships')->where('id', $id)->update(['status' => 'Open']);

        $this->postJson("/api/field-leadership/{$id}/submit")->assertOk();

        $this->assertEquals('On Review PJA', DB::table('field_leaderships')->where('id', $id)->value('status'));
    }

    public function test_submit_ditolak_bila_bukan_pembuat(): void
    {
        $maker = $this->user();
        $id = $this->createFl($maker, ['publish' => 'Draft']);
        DB::table('field_leaderships')->where('id', $id)->update(['status' => 'Open']);

        $this->user('employee'); // user lain tanpa hak modul / bukan admin
        $this->postJson("/api/field-leadership/{$id}/submit")->assertStatus(403);
    }

    public function test_pja_review_menyetujui_menjadi_on_review_crs_dan_membuat_pica(): void
    {
        $maker = $this->user();
        $pjaUser = $this->user();
        $pjaId = $this->makePja($pjaUser);
        $id = $this->createFl($maker, [
            'publish' => 'Publish',
            'pja_id'  => $pjaId,
            'risks'   => [
                ['description' => 'Risiko PICA TDD', 'due_date' => now()->addDays(5)->toDateString(), 'repair_action' => 'Perbaiki TDD'],
            ],
        ]);
        $this->postJson("/api/field-leadership/{$id}/submit")->assertOk();

        $this->actingAs($pjaUser);
        $this->postJson("/api/field-leadership/{$id}/pja-review", ['is_area_suitable' => true])->assertOk();

        $this->assertEquals('On Review CRS', DB::table('field_leaderships')->where('id', $id)->value('status'));
        $riskId = DB::table('field_leadership_risks')->where('fl_id', $id)->value('id');
        $this->assertTrue(DB::table('pica_documents')
            ->where('source', 'Field Leadership')->where('source_id', $riskId)->exists());
    }

    public function test_pja_review_area_tidak_sesuai_menjadi_on_review_crs_dan_bisa_reassign_pja(): void
    {
        $maker = $this->user();
        $pjaUser = $this->user();
        $pjaId = $this->makePja($pjaUser);
        $id = $this->createFl($maker, ['publish' => 'Publish', 'pja_id' => $pjaId]);
        $this->postJson("/api/field-leadership/{$id}/submit")->assertOk();

        $this->actingAs($pjaUser);
        $this->postJson("/api/field-leadership/{$id}/pja-review", [
            'is_area_suitable'  => false,
            'pja_change_reason' => 'Salah area kerja',
        ])->assertOk();

        $this->assertEquals('On Review CRS', DB::table('field_leaderships')->where('id', $id)->value('status'));

        // Evaluator OHS Ops menunjuk PJA baru via crs-verify
        $crs = $this->user();
        $this->grantFlAdmin($crs);
        $pjaUserNew = $this->user();
        $pjaIdNew = $this->makePja($pjaUserNew);

        $this->actingAs($crs);
        $this->postJson("/api/field-leadership/{$id}/crs-verify", [
            'action'     => 'reassign_pja',
            'pja_id_new' => $pjaIdNew,
            'reason'     => 'Dialihkan ke PJA yang sesuai',
        ])->assertOk();

        $this->assertEquals('On Review PJA', DB::table('field_leaderships')->where('id', $id)->value('status'));
        $this->assertEquals($pjaIdNew, DB::table('field_leaderships')->where('id', $id)->value('pja_id_new'));
    }

    public function test_crs_action_approve_menjadi_on_review_crs(): void
    {
        $maker = $this->user();
        $crs = $this->user();
        $this->grantFlAdmin($crs);
        $pjaId = $this->makePja($this->user());
        $id = $this->createFl($maker, ['publish' => 'Publish', 'pja_id' => $pjaId]);
        DB::table('field_leaderships')->where('id', $id)->update(['status' => 'Pending CRS']);

        $this->actingAs($crs);
        $this->postJson("/api/field-leadership/{$id}/crs-action", ['action' => 'approve'])->assertOk();

        $this->assertEquals('On Review CRS', DB::table('field_leaderships')->where('id', $id)->value('status'));
    }

    public function test_crs_verify_approve_closed_dan_menutup_pica_turunan(): void
    {
        $maker = $this->user();
        $crs = $this->user();
        $this->grantFlAdmin($crs);
        $pjaUser = $this->user();
        $pjaId = $this->makePja($pjaUser);
        $id = $this->createFl($maker, [
            'publish' => 'Publish',
            'pja_id'  => $pjaId,
            'risks'   => [
                ['description' => 'Risiko close TDD', 'due_date' => now()->addDays(5)->toDateString(), 'repair_action' => 'Aksi close'],
            ],
        ]);
        $this->postJson("/api/field-leadership/{$id}/submit")->assertOk();
        $this->actingAs($pjaUser);
        $this->postJson("/api/field-leadership/{$id}/pja-review", ['is_area_suitable' => true])->assertOk();

        $this->actingAs($crs);
        $this->postJson("/api/field-leadership/{$id}/crs-verify", ['action' => 'approve'])->assertOk();

        $this->assertEquals('Closed', DB::table('field_leaderships')->where('id', $id)->value('status'));
        $riskId = DB::table('field_leadership_risks')->where('fl_id', $id)->value('id');
        $this->assertEquals('Closed', DB::table('field_leadership_risks')->where('id', $riskId)->value('status'));
        $this->assertEquals('Closed', DB::table('pica_documents')
            ->where('source', 'Field Leadership')->where('source_id', $riskId)->value('status'));
    }

    public function test_crs_verify_reject_kembali_ke_pja(): void
    {
        $maker = $this->user();
        $crs = $this->user();
        $this->grantFlAdmin($crs);
        $id = $this->createFl($maker, ['publish' => 'Publish']);
        DB::table('field_leaderships')->where('id', $id)->update(['status' => 'On Review CRS']);

        $this->actingAs($crs);
        $this->postJson("/api/field-leadership/{$id}/crs-verify", ['action' => 'reject', 'reason' => 'Belum sesuai TDD'])->assertOk();

        $this->assertEquals('On Review PJA', DB::table('field_leaderships')->where('id', $id)->value('status'));
    }

    // =====================================================================
    // RISKS
    // =====================================================================

    public function test_risks_index_dan_update_status(): void
    {
        $maker = $this->user();
        $id = $this->createFl($maker, [
            'publish' => 'Publish',
            'risks'   => [
                ['description' => 'Risiko list TDD', 'due_date' => now()->addDays(5)->toDateString()],
            ],
        ]);
        $riskId = DB::table('field_leadership_risks')->where('fl_id', $id)->value('id');

        $this->getJson('/api/field-leadership/risks?limit=100')->assertOk();

        $this->putJson('/api/field-leadership/risks/'.$riskId, ['status' => 'Closed'])->assertOk();
        $this->assertEquals('Closed', DB::table('field_leadership_risks')->where('id', $riskId)->value('status'));
    }

    // =====================================================================
    // UAT SPECIFIC REGRESSION TESTS
    // =====================================================================

    public function test_fl_number_terisi_otomatis_dan_unik(): void
    {
        $maker = $this->user();
        $id1 = $this->createFl($maker);
        $id2 = $this->createFl($maker);

        $fl1 = DB::table('field_leaderships')->where('id', $id1)->first();
        $fl2 = DB::table('field_leaderships')->where('id', $id2)->first();

        $this->assertNotNull($fl1->fl_number);
        $this->assertNotNull($fl2->fl_number);
        $this->assertNotEquals($fl1->fl_number, $fl2->fl_number);
        $this->assertStringStartsWith('FL', $fl1->fl_number);
    }

    public function test_batch_approve_massal(): void
    {
        $maker = $this->user();
        $id1 = $this->createFl($maker, ['publish' => 'Publish']);
        $id2 = $this->createFl($maker, ['publish' => 'Publish']);

        $res = $this->postJson('/api/field-leadership/batch-approve', [
            'ids' => [$id1, $id2],
        ]);
        $res->assertOk();
        $this->assertEquals(2, $res->json('result.approved_count'));

        $this->assertEquals('On Review PJA', DB::table('field_leaderships')->where('id', $id1)->value('status'));
        $this->assertEquals('On Review PJA', DB::table('field_leaderships')->where('id', $id2)->value('status'));
    }

    public function test_return_crs_ke_maker_dan_resubmit_langsung_ke_crs(): void
    {
        $maker = $this->user();
        $crs = $this->user();
        $this->grantFlAdmin($crs);

        $id = $this->createFl($maker, ['publish' => 'Publish']);
        DB::table('field_leaderships')->where('id', $id)->update(['status' => 'On Review CRS']);

        // CRS return ke maker
        $this->actingAs($crs);
        $res = $this->postJson("/api/field-leadership/{$id}/return", [
            'comment' => 'Revisi deskripsi maker',
            'target'  => 'maker',
        ]);
        $res->assertOk();

        $fl = DB::table('field_leaderships')->where('id', $id)->first();
        $this->assertEquals('Open', $fl->status);
        $this->assertEquals('CRS', $fl->return_origin);
        $this->assertEquals('maker', $fl->return_target);

        // Maker resubmit — harus langsung kembali ke CRS
        $this->actingAs($maker);
        $this->postJson("/api/field-leadership/{$id}/submit")->assertOk();

        $this->assertEquals('On Review CRS', DB::table('field_leaderships')->where('id', $id)->value('status'));
    }

    public function test_update_menjaga_pja_id_dan_is_area_suitable_dan_kunci_status(): void
    {
        $maker = $this->user();
        $pjaId = $this->makePja($maker);
        $id = $this->createFl($maker, [
            'publish'          => 'Publish',
            'pja_id'           => $pjaId,
            'is_area_suitable' => true,
        ]);
        DB::table('field_leaderships')->where('id', $id)->update(['status' => 'On Review PJA']);

        // Update tanpa pja_id dan mencoba ubah status
        $this->actingAs($maker);
        $res = $this->putJson("/api/field-leadership/{$id}", [
            'job'    => 'Pekerjaan Baru Terupdate',
            'status' => 'Closed', // status harus dikunci
        ]);
        $res->assertOk();

        $fl = DB::table('field_leaderships')->where('id', $id)->first();
        $this->assertEquals('Pekerjaan Baru Terupdate', $fl->job);
        $this->assertEquals($pjaId, $fl->pja_id, 'pja_id tidak boleh ter-wipe');
        $this->assertEquals(1, $fl->is_area_suitable, 'is_area_suitable tidak boleh ter-reset');
        $this->assertEquals('On Review PJA', $fl->status, 'status tidak boleh berubah lewat update biasa');
    }

    public function test_analytics_endpoint_mengembalikan_agregasi(): void
    {
        $maker = $this->user();
        $this->createFl($maker, ['type' => 'Hazard Report', 'publish' => 'Publish']);
        $this->createFl($maker, ['type' => 'Planned Task Observation', 'publish' => 'Publish']);

        $resHr = $this->getJson('/api/field-leadership/analytics?view=hazard_report');
        $resHr->assertOk();
        $resHr->assertJsonStructure([
            'result' => [
                'by_company', 'by_department', 'by_status', 'by_danger', 'by_kta', 'by_category', 'total'
            ]
        ]);

        $resPto = $this->getJson('/api/field-leadership/analytics?view=pto_ttt');
        $resPto->assertOk();
        $resPto->assertJsonStructure([
            'result' => [
                'by_company', 'by_department', 'by_status', 'by_danger', 'by_kta', 'by_category', 'by_tta', 'by_questions', 'total'
            ]
        ]);
    }

    public function test_pica_status_tergantung_perbaikan_selesai_atau_belum(): void
    {
        $maker = $this->user();
        $pjaUser = $this->user();
        $pjaId = $this->makePja($pjaUser);

        // Kasus 1: Risiko BELUM perbaikan -> PICA harus Open
        $id1 = $this->createFl($maker, [
            'publish' => 'Publish',
            'pja_id'  => $pjaId,
            'risks'   => [
                ['description' => 'Risiko belum diperbaiki', 'due_date' => now()->addDays(5)->toDateString(), 'repair_action' => null],
            ],
        ]);
        $this->postJson("/api/field-leadership/{$id1}/submit")->assertOk();
        $this->actingAs($pjaUser);
        $this->postJson("/api/field-leadership/{$id1}/pja-review", ['is_area_suitable' => true])->assertOk();

        $risk1 = DB::table('field_leadership_risks')->where('fl_id', $id1)->first();
        $pica1 = DB::table('pica_documents')->where('source', 'Field Leadership')->where('source_id', $risk1->id)->first();
        $this->assertEquals('Open', $pica1->status, 'Temuan belum diperbaiki harus masuk PICA status Open');

        // Kasus 2: Risiko SUDAH perbaikan -> PICA harus Closed
        $id2 = $this->createFl($maker, [
            'publish' => 'Publish',
            'pja_id'  => $pjaId,
            'risks'   => [
                ['description' => 'Risiko sudah tuntas', 'due_date' => now()->addDays(5)->toDateString(), 'repair_action' => 'Perbaikan selesai di lapangan'],
            ],
        ]);
        $this->actingAs($maker);
        $this->postJson("/api/field-leadership/{$id2}/submit")->assertOk();
        $this->actingAs($pjaUser);
        $this->postJson("/api/field-leadership/{$id2}/pja-review", ['is_area_suitable' => true])->assertOk();

        $risk2 = DB::table('field_leadership_risks')->where('fl_id', $id2)->first();
        $pica2 = DB::table('pica_documents')->where('source', 'Field Leadership')->where('source_id', $risk2->id)->first();
        $this->assertEquals('Closed', $pica2->status, 'Temuan sudah diperbaiki harus masuk PICA status Closed');
    }

    public function test_fallback_target_dari_limit_parameter_ke_stats(): void
    {
        $this->user();
        DB::table('field_leadership_parameters')->update(['annual_target' => 250]);

        $res = $this->getJson('/api/dashboard/field-leadership/stats');
        $res->assertOk();
        $this->assertEquals(250, $res->json('result.ytd.target'));
    }
}
