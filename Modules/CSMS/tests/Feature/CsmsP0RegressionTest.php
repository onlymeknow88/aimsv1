<?php

namespace Modules\CSMS\tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\CSMS\Entities\CsmsChecklist;
use Modules\CSMS\Entities\CsmsDictionary;
use Tests\TestCase;

/**
 * Regresi P0 hasil UAT CSMS (Guntur. P, 29 Sep 2026).
 *
 * FIX-001  UAT 41-48, 56, 58, 60, 95, 112, 113, 123 - checklist tidak muncul/diisi
 * FIX-002  UAT 105, 106, 119 - approval KTT Renewal gagal "Unknown column 'revision'"
 * FIX-003  UAT 59, 61, 67 - return: perusahaan hilang dari filter Draft, alasan tak tersimpan
 * FIX-004  UAT 178, 182 - Kamus tidak bisa menyimpan istilah
 *
 * ATURAN: WAJIB DatabaseTransactions, RefreshDatabase/truncate dilarang
 * (lihat agent/pica_tdd_rules.md). Tidak ada upload file pada test ini.
 */
class CsmsP0RegressionTest extends TestCase
{
    use DatabaseTransactions;

    private function admin(): User
    {
        $user = User::create([
            'name'      => 'TDD CSMS P0',
            'email'     => 'tdd-p0-'.Str::uuid().'@aims.test',
            'password'  => bcrypt('demo-password'),
            'role'      => 'super_admin',
            'is_active' => true,
        ]);
        $this->actingAs($user);
        return $user;
    }

    private function createBidding(string $companyName): string
    {
        $res = $this->postJson('/api/csms/biddings', [
            'company_name'     => $companyName,
            'address'          => 'Jl. Uji P0',
            'company_site'     => 'Site Uji',
            'license_number'   => 'LIC-P0-'.Str::uuid(),
            'service_criteria' => 'CONTRACTOR',
            'business_entity_id' => '1',
            'maker_id'         => auth()->id(),
        ]);
        $res->assertStatus(201);
        return $res->json('result.id');
    }

    // =====================================================================
    // FIX-001 - CHECKLIST
    // =====================================================================

    public function test_master_checklist_termuat_untuk_semua_kriteria(): void
    {
        $this->admin();

        $res = $this->getJson('/api/csms/master-data');
        $res->assertOk();

        $master = $res->json('result.master_checklists');
        $this->assertNotEmpty($master, 'master_checklists tidak boleh kosong.');

        $byCriteria = collect($master)->groupBy('criteria')->map->count();
        $this->assertGreaterThan(0, $byCriteria->get('Bidding', 0), 'Master criteria Bidding kosong.');
        $this->assertGreaterThan(0, $byCriteria->get('PostBidding', 0), 'Master criteria PostBidding kosong.');
        $this->assertGreaterThan(0, $byCriteria->get('Renewal', 0), 'Master criteria Renewal kosong.');

        // criteria tidak boleh NULL: itu yang membuat filter Create/Edit kosong.
        $this->assertCount(0, collect($master)->filter(fn ($m) => empty($m['criteria'])));
    }

    public function test_bidding_baru_menyalin_checklist_dari_master(): void
    {
        $this->admin();

        $expected = DB::table('csms_master_data_checklists')->where('criteria', 'Bidding')->count();
        $this->assertGreaterThan(0, $expected);

        $id = $this->createBidding('PT Checklist P0');

        $saved = CsmsChecklist::where('bidding_id', $id)->get();
        $this->assertCount($expected, $saved, 'Checklist harus tersalin satu per butir master.');
        $this->assertSame(
            $expected,
            $saved->whereNotNull('ordinal_number')->count(),
            'ordinal_number setiap butir wajib terisi agar urut di Detail benar.'
        );
    }

    public function test_checklist_tampil_dan_terisi_di_halaman_detail(): void
    {
        $this->admin();

        $master = DB::table('csms_master_data_checklists')
            ->where('criteria', 'Bidding')
            ->orderBy('ordinal_number')
            ->get();

        $payload = $master->map(fn ($m, $i) => [
            'id'      => $m->id,
            'value'   => $i === 0 ? 'Ya' : 'Tidak',
            'comment' => $i === 0 ? null : 'Dokumen belum dilampirkan',
        ])->values()->all();

        $res = $this->postJson('/api/csms/biddings', [
            'company_name'     => 'PT Detail P0',
            'address'          => 'Jl.',
            'company_site'     => 'Site',
            'license_number'   => 'LIC-P0-'.Str::uuid(),
            'service_criteria' => 'CONTRACTOR',
            'business_entity_id' => '1',
            'checklists'       => $payload,
        ]);
        $res->assertStatus(201);
        $id = $res->json('result.id');

        $show = $this->getJson("/api/csms/biddings/{$id}");
        $show->assertOk();

        $checklists = $show->json('result.checklists');
        $this->assertCount($master->count(), $checklists);

        // Field yang dibutuhkan frontend harus terisi lewat relasi question.
        $first = collect($checklists)->firstWhere('ordinal_number', 1);
        $this->assertNotNull($first);
        $this->assertNotEmpty($first['crtiteria'], 'crtiteria harus diambil dari master.');
        $this->assertSame('Ya', $first['value']);
        $this->assertSame('Bidding', $first['checklist_criteria']);

        // Nilai Tidak harus ikut tersimpan beserta komentarnya.
        $tidak = collect($checklists)->firstWhere('value', 'Tidak');
        $this->assertNotNull($tidak);
        $this->assertSame('Dokumen belum dilampirkan', $tidak['comment']);

        // Urutan ascending sesuai ordinal master.
        $ordinals = collect($checklists)->pluck('ordinal_number')->all();
        $sorted = $ordinals;
        sort($sorted);
        $this->assertSame($sorted, $ordinals, 'Checklist harus urut berdasarkan ordinal_number.');
    }

    // =====================================================================
    // FIX-002 - RENEWAL APPROVE
    // =====================================================================

    public function test_renewal_approve_menonaktifkan_induk_dan_menaikkan_revision(): void
    {
        $this->admin();

        $parentId = $this->createBidding('PT Induk Renewal P0');
        DB::table('biddings')->where('id', $parentId)->update([
            'criteria'  => 'PostBidding',
            'status'    => 'Approved',
            'requested' => 'Approved',
            'published' => 'Publish',
            'revision'  => '0',
        ]);

        $renewalId = $this->postJson("/api/csms/biddings/{$parentId}/renew")
            ->assertStatus(201)->json('result.id');

        DB::table('biddings')->where('id', $renewalId)->update(['status' => 'On Review KTT']);

        $this->postJson("/api/csms/approval/{$renewalId}", ['action' => 'approve'])
            ->assertOk();

        $parent = DB::table('biddings')->where('id', $parentId)->first();

        // Inilah yang gagal di UAT: "Unknown column 'revision' in 'field list'".
        $this->assertTrue(
            Schema::hasColumn('biddings', 'revision'),
            'Kolom biddings.revision wajib ada. Jalankan php artisan migrate.'
        );
        $this->assertEquals('Inactive', $parent->status);
        $this->assertEquals(1, (int) $parent->is_obsolate);
        $this->assertEquals(1, (int) $parent->revision, 'revision induk harus naik menjadi 1.');
    }

    public function test_revision_terisi_nol_pada_data_lama(): void
    {
        // Migrasi backfill mengisi NULL; nilai ini dipakai (revision + 1).
        $nulls = DB::table('biddings')->whereNull('revision')->count();
        $this->assertSame(0, $nulls, 'Ada biddings.revision NULL; jalankan migrate backfill.');
    }

    // =====================================================================
    // FIX-003 - RETURN / REJECT
    // =====================================================================

    public function test_record_hasil_return_tampil_di_filter_draft(): void
    {
        $this->admin();

        $id = $this->createBidding('PT Tata Wisata P0');
        $this->postJson("/api/csms/approval/{$id}", ['action' => 'submit'])->assertOk();
        $this->postJson("/api/csms/approval/{$id}", [
            'action'  => 'reject',
            'comment' => 'Dokumen KPLH belum dilampirkan',
        ])->assertOk();

        $row = DB::table('biddings')->where('id', $id)->first();
        $this->assertEquals('Draft', $row->status);
        $this->assertEquals('Rejected', $row->requested);

        // UAT: "perusahaan hilang dari daftar, tidak ditemukan saat filter Draft".
        $draft = $this->getJson('/api/csms/biddings?criteria=Bidding&status=Draft&search=Tata Wisata P0');
        $draft->assertOk();
        $this->assertEquals(1, $draft->json('result.total'), 'Record hasil return harus muncul di filter Draft.');

        // Record yang disubmit (bukan return) tidak boleh bocor ke filter Draft.
        $other = $this->createBidding('PT Spear P0');
        $this->postJson("/api/csms/approval/{$other}", ['action' => 'submit'])->assertOk();
        $draftOther = $this->getJson('/api/csms/biddings?criteria=Bidding&status=Draft&search=Spear P0');
        $this->assertEquals(0, $draftOther->json('result.total'));
    }

    public function test_alasan_return_tersimpan_dan_tampil_di_detail(): void
    {
        $this->admin();

        $id = $this->createBidding('PT Return Note P0');
        $this->postJson("/api/csms/approval/{$id}", ['action' => 'submit'])->assertOk();
        $this->postJson("/api/csms/approval/{$id}", [
            'action'  => 'reject',
            'comment' => 'Sertifikat sudah kadaluarsa',
        ])->assertOk();


        $row = DB::table('biddings')->where('id', $id)->first();
        $this->assertNotNull($row->reject_comment, 'Alasan return harus tersimpan.');
        $this->assertNotNull($row->rejected_at);
        $this->assertNotNull($row->rejected_by);

        $show = $this->getJson("/api/csms/biddings/{$id}");
        $show->assertOk();
        $this->assertNotNull(
            $show->json('result.bidding.reject_reason'),
            'Detail harus mengirim alasan return ke frontend.'
        );
        $this->assertNotNull($show->json('result.bidding.reject_by_name'));
    }

    // =====================================================================
    // FIX-004 - KAMUS
    // =====================================================================

    public function test_kamus_bisa_tambah_dan_memberi_pesan_sukses(): void
    {
        $this->admin();

        $res = $this->postJson('/api/csms/dictionaries', [
            'term'       => 'PICA P0',
            'definition' => 'Program Improvement dan Corrective Action',
        ]);
        $res->assertStatus(201);

        // Pesan ini yang ditampilkan FE; tanpa itu penguji tidak tahu berhasil/tidak.
        $this->assertNotEmpty($res->json('meta.message'));
        $this->assertNotNull(CsmsDictionary::find($res->json('result.id')));
    }

    public function test_kamus_menolak_istilah_kosong_dengan_pesan_yang_terbaca(): void
    {
        $this->admin();

        $res = $this->postJson('/api/csms/dictionaries', ['term' => '', 'definition' => '']);
        $res->assertStatus(422);
        $this->assertNotEmpty($res->json('errors.term'), 'Field kosong harus menghasilkan pesan validasi.');
        $this->assertNotEmpty($res->json('errors.definition'));
    }
}
