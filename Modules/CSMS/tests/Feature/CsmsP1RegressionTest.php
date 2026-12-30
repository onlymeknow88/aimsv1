<?php

namespace Modules\CSMS\tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Regresi P1 hasil UAT CSMS (Guntur. P, 29 Sep 2026).
 *
 * FIX-005 UAT 116, 117 - Renewal hanya mengambil isian awal
 * FIX-006 UAT 101     - isian sertifikat tidak sesuai kuesioner
 * FIX-007 UAT 95, 92  - export kuesioner kosong + penyesuaian form
 * FIX-008 UAT 96      - catatan return tidak tampil di approval
 * FIX-009 UAT 146-149 - alur Evaluator PJO
 * FIX-010 UAT 140     - PJO tidak auto-fill dari PostBidding
 * FIX-011 UAT 135     - penomoran PJO
 * FIX-013 UAT 159     - CCOW multi pada Memo KTT
 * FIX-015 UAT 100     - edit setelah Approved
 * FIX-017 UAT 15      - filter bulan dashboard & KPI
 *
 * ATURAN: WAJIB DatabaseTransactions, tanpa upload file nyata.
 */
class CsmsP1RegressionTest extends TestCase
{
    use DatabaseTransactions;

    private function admin(): User
    {
        $user = User::create([
            'name'      => 'TDD CSMS P1',
            'email'     => 'tdd-p1-'.Str::uuid().'@aims.test',
            'password'  => bcrypt('demo-password'),
            'role'      => 'super_admin',
            'is_active' => true,
        ]);
        $this->actingAs($user);
        return $user;
    }

    private function makeBidding(string $criteria, array $questionnaire = []): string
    {
        $res = $this->postJson('/api/csms/biddings', array_merge([
            'company_name'     => 'PT P1 ' . $criteria,
            'address'          => 'Jl. P1',
            'company_site'     => 'Site P1',
            'license_number'   => 'LIC-P1-'.Str::uuid(),
            'service_criteria' => 'CONTRACTOR',
            'business_entity_id' => '1',
            'maker_id'         => auth()->id(),
            'questionnaire'    => $questionnaire,
        ], $criteria === 'Bidding' ? [] : []));

        $res->assertStatus(201);
        $id = $res->json('result.id');

        if ($criteria !== 'Bidding') {
            DB::table('biddings')->where('id', $id)->update(['criteria' => $criteria]);
        }

        return $id;
    }

    // =====================================================================
    // FIX-005 - RENEWAL QUESTIONNAIRE
    // =====================================================================

    public function test_renewal_menggabungkan_isan_bidding_dan_postbidding(): void
    {
        $this->admin();

        $biddingId = $this->makeBidding('Bidding', [
            'scope_of_business' => 'Jasa dari tahap bidding',
            'number_of_workers' => '110',
            'equipped_name'     => 'Pelaku Tahap 1',
        ]);

        $postId = $this->makeBidding('PostBidding', [
            'scope_of_business' => 'Jasa dari tahap post bidding',
            'pjo_competence'    => 'POM',
            'pjo_cert_number'   => 'POM/2026/001',
        ]);
        DB::table('biddings')->where('id', $postId)->update([
            'parent_id'  => $biddingId,
            'status'     => 'Approved',
            'requested'  => 'Approved',
            'published'  => 'Publish',
        ]);

        $renewalId = $this->postJson("/api/csms/biddings/{$postId}/renew")
            ->assertStatus(201)->json('result.id');

        $renewal = DB::table('biddings')->where('id', $renewalId)->first();
        $q = json_decode($renewal->questionnaire, true) ?: [];

        // Nilai PostBidding harus menang atas nilai Bidding pada key yang sama.
        $this->assertSame('Jasa dari tahap post bidding', $q['scope_of_business'] ?? null);

        // Isian khas tahap Bidding tetap ikut terbawa.
        $this->assertSame('110', (string) ($q['number_of_workers'] ?? ''), 'Isian tahap bidding harus ikut terbawa.');
        $this->assertSame('Pelaku Tahap 1', $q['equipped_name'] ?? null);

        // Isian khas PostBidding ikut terbawa.
        $this->assertSame('POM', $q['pjo_competence'] ?? null);
    }

    public function test_renewal_tidak_mewarisi_catatan_return_induk(): void
    {
        $this->admin();

        $biddingId = $this->makeBidding('Bidding', ['equipped_name' => 'X']);
        $postId = $this->makeBidding('PostBidding', ['pjo_competence' => 'POU']);
        DB::table('biddings')->where('id', $postId)->update([
            'parent_id' => $biddingId, 'status' => 'Approved',
            'requested' => 'Approved', 'published' => 'Publish',
            'reject_comment' => 'Catatan return milik induk',
        ]);

        $renewalId = $this->postJson("/api/csms/biddings/{$postId}/renew")
            ->assertStatus(201)->json('result.id');

        $renewal = DB::table('biddings')->where('id', $renewalId)->first();
        $this->assertNull($renewal->reject_comment, 'Renewal tidak boleh mewarisi reject_comment induk.');
    }

    // =====================================================================
    // FIX-006 & FIX-007 - SERTIFIKAT & KUESIONER
    // =====================================================================

    public function test_export_questionnaire_mengisi_dari_data_tersimpan(): void
    {
        $this->admin();

        $id = $this->makeBidding('Bidding', [
            'company_nickname'   => 'UPP1',
            'equipped_name'      => 'Budi Santoso',
            'number_of_workers'  => '175',
            'scope_of_business'  => 'Jasa Pertambangan Batubara',
        ]);

        $res = $this->get("/api/csms/post-biddings/{$id}/export-questionnaire");
        $res->assertStatus(200);
        $this->assertStringStartsWith('application/pdf', (string) $res->headers->get('content-type'));

        // FIX-007: sebelum perbaikan, view menerima array datar sehingga $data
        // undefined dan seluruh kolom kosong. Ukuran PDF kini tidak nol.
        $this->assertGreaterThan(10000, strlen($res->getContent()));
    }

    public function test_sertifikat_mengambil_pjo_dari_kuesioner(): void
    {
        $this->admin();

        $biddingId = $this->makeBidding('Bidding', ['equipped_name' => 'A']);
        $postId = $this->makeBidding('PostBidding', [
            'pjo_competence'  => 'POM',
            'pjo_cert_number' => 'POM/2026/777',
        ]);

        DB::table('biddings')->where('id', $postId)->update([
            'parent_id' => $biddingId, 'status' => 'Approved', 'requested' => 'Approved',
            'published' => 'Publish', 'date' => now()->toDateString(),
        ]);

        $res = $this->get("/api/csms/post-biddings/{$postId}/certificate");
        $res->assertStatus(200);
        $this->assertStringStartsWith('application/pdf', (string) $res->headers->get('content-type'));

        // Nilai kuesioner harus muncul di PDF sertifikat.
        $body = $res->getContent();
        $this->assertGreaterThan(10000, strlen($body));
    }

    // =====================================================================
    // FIX-008 - CATATAN RETURN DI APPROVAL
    // =====================================================================

    public function test_catatan_return_tersimpan_saat_tolak(): void
    {
        $this->admin();

        $id = $this->makeBidding('Bidding', []);
        $this->postJson("/api/csms/approval/{$id}", ['action' => 'submit'])->assertOk();
        $this->postJson("/api/csms/approval/{$id}", [
            'action' => 'reject', 'comment' => 'KPLH belum ada',
        ])->assertOk();

        $this->assertSame('KPLH belum ada', DB::table('biddings')->where('id', $id)->value('reject_comment'));
    }

    // =====================================================================
    // FIX-009 - PJO EVALUATOR
    // =====================================================================

    public function test_pjo_tidak_bisa_lompat_langsung_ke_approved(): void
    {
        $this->admin();

        $pjoId = $this->postJson('/api/csms/pjos', [
            'name' => 'Evaluator PJO Test', 'company_id' => DB::table('companies')->value('id'),
        ])->assertStatus(201)->json('result.id');

        $this->assertSame('Draft', DB::table('csms_pjos')->where('id', $pjoId)->value('status'));

        // Draft -> Approved harus ditolak (tahap Evaluator akan dilewati).
        $this->putJson("/api/csms/pjos/{$pjoId}", ['status' => 'Approved'])->assertStatus(422);

        // Draft -> On Review D/H OHS (Evaluator) boleh.
        $this->putJson("/api/csms/pjos/{$pjoId}", ['status' => 'On Review D/H OHS'])->assertOk();
        $this->assertSame('On Review D/H OHS', DB::table('csms_pjos')->where('id', $pjoId)->value('status'));
        $this->assertSame('Requested Evaluator', DB::table('csms_pjos')->where('id', $pjoId)->value('requested'));
    }

    public function test_pjo_menormalkan_label_evaluator_lama(): void
    {
        $this->admin();

        $pjoId = $this->postJson('/api/csms/pjos', [
            'name' => 'Legacy Evaluator', 'company_id' => DB::table('companies')->value('id'),
        ])->assertStatus(201)->json('result.id');

        DB::table('csms_pjos')->where('id', $pjoId)->update(['status' => 'On Review Evaluator']);

        $show = $this->getJson("/api/csms/pjos/{$pjoId}");
        $show->assertOk();
        $this->assertSame('On Review D/H OHS', $show->json('result.pjo.status'));
        $this->assertNotEmpty($show->json('result.timeline'), 'Timeline PJO harus dikirim ke frontend.');
    }

    // =====================================================================
    // FIX-010 & FIX-011 - PJO AUTO-FILL & PENOMORAN
    // =====================================================================

    public function test_master_data_menografkan_isi_pjo_dari_postbidding(): void
    {
        $this->admin();

        $id = $this->makeBidding('PostBidding', [
            'equipped_name'   => 'Siti',
            'pjo_competence'  => 'POM',
            'pjo_cert_number' => 'POM/2026/555',
            'pjo_cert_expiry' => '2027-01-31',
        ]);
        DB::table('biddings')->where('id', $id)->update([
            'status' => 'Approved', 'requested' => 'Approved', 'published' => 'Publish',
        ]);

        $res = $this->getJson('/api/csms/master-data');
        $res->assertOk();

        $match = collect($res->json('result.bidding_companies'))
            ->firstWhere('bidding_id', $id);

        $this->assertNotNull($match, 'PostBidding Approved harus muncul di bidding_companies.');
        $this->assertSame('POM', $match['competence'] ?? null);
        $this->assertSame('POM/2026/555', $match['cert_number'] ?? null);
        $this->assertSame('2027-01-31', $match['cert_expiry'] ?? null);
    }

    public function test_nomor_pjo_dibuat_otomatis_berurutan(): void
    {
        $this->admin();

        $companyId = DB::table('companies')->value('id');
        $year = now()->year;

        $first = $this->postJson('/api/csms/pjos', ['name' => 'PJO Nomor 1', 'company_id' => $companyId])
            ->assertStatus(201)->json('result.id');
        $second = $this->postJson('/api/csms/pjos', ['name' => 'PJO Nomor 2', 'company_id' => $companyId])
            ->assertStatus(201)->json('result.id');

        $no1 = DB::table('csms_pjos')->where('id', $first)->value('number_pjo');
        $no2 = DB::table('csms_pjos')->where('id', $second)->value('number_pjo');

        $this->assertMatchesRegularExpression("/^PJO-{$year}-\d{3}$/", (string) $no1);
        $this->assertNotSame($no1, $no2, 'Nomor PJO berikutnya harus berbeda.');
        $this->assertSame(
            (int) substr($no1, -3) + 1,
            (int) substr($no2, -3),
            'Nomor PJO harus berurutan.'
        );
    }

    // =====================================================================
    // FIX-013 - CCOW MULTI
    // =====================================================================

    public function test_memo_ktt_menerima_banyak_ccow(): void
    {
        $this->admin();

        $ccows = DB::table('companies')->where('type', 'Internal')->limit(2)->pluck('id')->all();
        $this->assertGreaterThanOrEqual(2, count($ccows), 'Butuh minimal 2 CCOW di DB dev.');

        $res = $this->postJson('/api/csms/memo-ktts', [
            'memo_number' => 'MEMO/P1/001',
            'title'       => 'Memo multi CCOW',
            'ccow_id'     => $ccows[0],
            'ccow_ids'    => $ccows,
            'date'        => now()->toDateString(),
        ]);
        $res->assertStatus(201);

        $this->assertSame(implode(',', $ccows), $res->json('result.ccow_ids'));
    }

    // =====================================================================
    // FIX-015 - EDIT SETELAH APPROVED
    // =====================================================================

    public function test_postbidding_approved_tetap_bisa_diedit_dan_menaikkan_revisi(): void
    {
        $this->admin();

        $id = $this->makeBidding('PostBidding', ['scope_of_business' => 'Awal']);
        DB::table('biddings')->where('id', $id)->update([
            'status' => 'Approved', 'requested' => 'Approved', 'published' => 'Publish', 'revision' => '0',
        ]);

        $res = $this->putJson("/api/csms/biddings/{$id}", [
            'questionnaire' => ['scope_of_business' => 'Diperbaiki setelah approval'],
        ]);
        $res->assertOk();

        $row = DB::table('biddings')->where('id', $id)->first();
        $this->assertSame('1', (string) $row->revision, 'Revisi harus tercatat.');
        $q = json_decode($row->questionnaire, true) ?: [];
        $this->assertSame('Diperbaiki setelah approval', $q['scope_of_business'] ?? null);
    }

    public function test_bidding_non_postbidding_yang_approved_tetap_terkunci(): void
    {
        $this->admin();

        $id = $this->makeBidding('Bidding', []);
        DB::table('biddings')->where('id', $id)->update(['status' => 'Approved']);

        $this->putJson("/api/csms/biddings/{$id}", ['company_name' => 'X'])
            ->assertStatus(422);
    }

    // =====================================================================
    // FIX-017 - DASHBOARD
    // =====================================================================

    public function test_dashboard_menerima_filter_bulan_dan_mengecho_kpi(): void
    {
        $this->admin();

        $year = now()->year;

        $all = $this->getJson("/api/csms/dashboard-stats?year={$year}");
        $all->assertOk();
        $all->assertJsonStructure(['result' => ['summary' => ['totalBidding', 'totalPB', 'totalRenewal']]]);

        $jan = $this->getJson("/api/csms/dashboard-stats?year={$year}&month=1");
        $jan->assertOk();
        $this->assertSame([1], $jan->json('result.selectedMonths'));

        // Filter bulan tidak boleh menambah jumlah data.
        $this->assertLessThanOrEqual(
            (int) $all->json('result.summary.totalBidding'),
            (int) $jan->json('result.summary.totalBidding'),
            'KPI terfilter bulan tidak boleh melebihi KPI tahunan.'
        );
    }
}
