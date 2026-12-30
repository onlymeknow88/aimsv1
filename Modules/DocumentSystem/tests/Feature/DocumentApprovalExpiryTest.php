<?php

namespace Modules\DocumentSystem\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Modules\DocumentSystem\Entities\Document;
use Tests\TestCase;

class DocumentApprovalExpiryTest extends TestCase
{
    use DatabaseTransactions;

    public function test_cannot_approve_to_publish_expired_document()
    {
        $user = User::where('name', 'Mustolih')->first() ?? User::where('email', 'like', '%mustolih%')->first() ?? User::first();

        $doc = Document::create([
            'id'              => (string) Str::uuid(),
            'title'           => 'Dokumen Kedaluwarsa Test',
            'document_number' => 'SOP-MAC-TEST-22-001',
            'doc_created'     => '2022-01-01',
            'document_level'  => 'SOP',
            'status'          => '3',
            'is_obsolate'     => false,
            'user_id'         => $user->id,
        ]);

        $response = $this->actingAs($user)
            ->postJson("/api/document-system/documents/approve/{$doc->id}", [
                'level' => 1,
            ]);

        $response->assertStatus(422);
        $response->assertJsonFragment([
            'status' => 'error',
        ]);
        $this->assertStringContainsString('obsolete', $response->json('meta.message'));

        // Pastikan status dokumen tidak berubah menjadi Active (5)
        $doc->refresh();
        $this->assertNotEquals('5', (string) $doc->status);
    }

    public function test_routing_dc_ims_with_comment_and_attachments()
    {
        $user = User::where('name', 'Mustolih')->first() ?? User::where('email', 'like', '%mustolih%')->first() ?? User::first();

        $doc = Document::create([
            'id'              => (string) Str::uuid(),
            'title'           => 'Dokumen Routing Test',
            'document_number' => 'SOP-MAC-ROUTE-26-001',
            'doc_created'     => now()->format('Y-m-d'),
            'document_level'  => 'SOP',
            'status'          => '1',
            'is_obsolate'     => false,
            'user_id'         => $user->id,
        ]);

        $fakeFile = \Illuminate\Http\UploadedFile::fake()->create('catatan_revisi.pdf', 100, 'application/pdf');

        $response = $this->actingAs($user)
            ->post("/api/document-system/documents/route/{$doc->id}", [
                'comment' => 'Catatan khusus untuk DC-IMS terkait format dokumen',
                'files'   => [$fakeFile],
            ]);

        $response->assertStatus(200);

        // Status dokumen berubah menjadi 6 (routed to DC-IMS)
        $doc->refresh();
        $this->assertEquals('6', (string) $doc->status);

        // Aktivitas tercatat
        $this->assertDatabaseHas('document_system_activities', [
            'document_id' => $doc->id,
            'activity'    => 'Approved by DC IMS: Catatan khusus untuk DC-IMS terkait format dokumen',
        ]);
    }

    public function test_document_control_role_cannot_see_approval_actions()
    {
        $maker = User::factory()->create(['role' => 'user']);
        $dcRole = \DB::table('aims_roles')->where('slug', 'document_control')->first();
        if ($dcRole) {
            \DB::table('aims_user_roles')->insert([
                'user_id' => $maker->id,
                'role_id' => $dcRole->id,
            ]);
        }

        $doc = Document::create([
            'id'              => (string) Str::uuid(),
            'title'           => 'Dokumen Uji Hak Akses DC',
            'document_number' => 'SOP-MAC-DC-26-001',
            'doc_created'     => now()->format('Y-m-d'),
            'document_level'  => 'SOP',
            'status'          => '1',
            'is_obsolate'     => false,
            'user_id'         => (string) Str::uuid(),
        ]);

        // Detail endpoint harus mengembalikan canApproveL1: false dan canApproveL2: false
        $response = $this->actingAs($maker)
            ->getJson("/api/document-system/documents/{$doc->id}");

        $response->assertStatus(200);
        $this->assertFalse($response->json('result.canApproveL1'), 'Role document_control tidak boleh mendapatkan canApproveL1');
        $this->assertFalse($response->json('result.canApproveL2'), 'Role document_control tidak boleh mendapatkan canApproveL2');

        // Panggilan langsung ke endpoint approve harus ditolak (403 Forbidden)
        $approveRes = $this->actingAs($maker)
            ->postJson("/api/document-system/documents/approve/{$doc->id}", ['level' => 1]);
        $approveRes->assertStatus(403);

        // Panggilan langsung ke endpoint route harus ditolak (403 Forbidden)
        $routeRes = $this->actingAs($maker)
            ->postJson("/api/document-system/documents/route/{$doc->id}", ['comment' => 'test']);
        $routeRes->assertStatus(403);
    }

    public function test_approval_dc_ims_role_can_approve_document()
    {
        $approver = User::factory()->create(['role' => 'user']);
        $role = \DB::table('aims_roles')->where('slug', 'approval_dc_ims')->first();
        if ($role) {
            \DB::table('aims_user_roles')->insert([
                'user_id' => $approver->id,
                'role_id' => $role->id,
            ]);
        }

        $doc = Document::create([
            'id'              => (string) Str::uuid(),
            'title'           => 'Dokumen Uji Hak Akses DC IMS Approver',
            'document_number' => 'SOP-MAC-DCIMS-26-001',
            'doc_created'     => now()->format('Y-m-d'),
            'document_level'  => 'SOP',
            'status'          => '1',
            'is_obsolate'     => false,
            'user_id'         => $approver->id, // Bahkan jika approver adalah owner/creator
            'created_by'      => $approver->id,
        ]);

        $response = $this->actingAs($approver)
            ->getJson("/api/document-system/documents/{$doc->id}");

        $response->assertStatus(200);
        $this->assertTrue($response->json('result.canApproveL1'), 'Role approval_dc_ims harus mendapatkan canApproveL1');
        $this->assertTrue($response->json('result.canApproveL2'), 'Role approval_dc_ims harus mendapatkan canApproveL2');

        $routeRes = $this->actingAs($approver)
            ->postJson("/api/document-system/documents/route/{$doc->id}", ['comment' => 'disetujui dc ims']);
        $routeRes->assertStatus(200);
    }

    public function test_dashboard_stats_returns_ccow_chart_data()
    {
        $user = User::where('name', 'Mustolih')->first() ?? User::where('email', 'like', '%mustolih%')->first() ?? User::first();

        $response = $this->actingAs($user)
            ->getJson('/api/document-system/dashboard/stats');

        $response->assertStatus(200);
        $response->assertJsonPath('meta.status', 'success');

        $ccowChart = $response->json('result.ccow_chart');
        $this->assertIsArray($ccowChart);
        $this->assertNotEmpty($ccowChart);

        $firstCcow = $ccowChart[0];
        $this->assertArrayHasKey('id', $firstCcow);
        $this->assertArrayHasKey('ccow_name', $firstCcow);
        $this->assertArrayHasKey('ccow_code', $firstCcow);
        $this->assertArrayHasKey('total', $firstCcow);
        $this->assertArrayHasKey('update', $firstCcow);
        $this->assertArrayHasKey('tidak_update', $firstCcow);
        $this->assertArrayHasKey('levels', $firstCcow);

        $this->assertArrayHasKey('SOP', $firstCcow['levels']);
        $this->assertArrayHasKey('total', $firstCcow['levels']['SOP']);
        $this->assertArrayHasKey('update', $firstCcow['levels']['SOP']);
        $this->assertArrayHasKey('tidak_update', $firstCcow['levels']['SOP']);
        $this->assertArrayHasKey('pct_update', $firstCcow['levels']['SOP']);
    }

    public function test_replace_attachment_at_stage_6_does_not_reset_status()
    {
        $user = User::where('name', 'Mustolih')->first() ?? User::where('email', 'like', '%mustolih%')->first() ?? User::first();

        $doc = Document::create([
            'id'              => (string) Str::uuid(),
            'title'           => 'Dokumen Uji Replace Attachment',
            'document_number' => 'SOP-MAC-REPLACE-26-001',
            'doc_created'     => now()->format('Y-m-d'),
            'document_level'  => 'SOP',
            'status'          => '6', // PREPARE APPROVAL
            'is_obsolate'     => false,
            'user_id'         => $user->id,
        ]);

        $att = \Modules\DocumentSystem\Entities\Attachment::create([
            'id'          => (string) Str::uuid(),
            'document_id' => $doc->id,
            'file_name'   => 'original_lampiran.pdf',
            'file_type'   => 'pdf',
            'file_size'   => 1024,
            'path'        => 'test/path/original_lampiran.pdf',
            'blob_url'    => 'https://blob.test/original_lampiran.pdf',
            'status'      => 1,
        ]);

        $serviceMock = $this->createMock(\Modules\DocumentSystem\Services\DocumentSystemService::class);
        $serviceMock->method('uploadAttachment')->willReturn([
            'fileBlobPathName' => 'test/path/revisi_lampiran.pdf',
            'fileBlobUrl'      => 'https://blob.test/revisi_lampiran.pdf',
            'blobResponse'     => ['status' => 'ok'],
        ]);
        $serviceMock->method('buildUploadPath')->willReturn('test/path');
        $this->app->instance(\Modules\DocumentSystem\Services\DocumentSystemService::class, $serviceMock);

        $fakeFile = \Illuminate\Http\UploadedFile::fake()->create('revisi_lampiran.pdf', 200, 'application/pdf');

        $response = $this->actingAs($user)
            ->post("/api/document-system/attachments/{$att->id}/replace", [
                'file' => $fakeFile,
            ]);

        $response->assertStatus(200);
        $response->assertJsonPath('meta.status', 'success');

        // Status dokumen TIDAK kembali ke draft/review awal (tetap 6)
        $doc->refresh();
        $this->assertEquals('6', (string) $doc->status);

        // Attachment terbarukan
        $att->refresh();
        $this->assertEquals('revisi_lampiran.pdf', $att->file_name);
        $this->assertEquals('test/path/revisi_lampiran.pdf', $att->path);

        // Aktivitas tercatat di dokumen
        $this->assertDatabaseHas('document_system_activities', [
            'document_id' => $doc->id,
            'activity'    => "Mengganti berkas lampiran 'original_lampiran.pdf' menjadi 'revisi_lampiran.pdf'",
        ]);
    }

    public function test_delete_attachment_at_stage_6_does_not_reset_status()
    {
        $user = User::where('name', 'Mustolih')->first() ?? User::where('email', 'like', '%mustolih%')->first() ?? User::first();

        $doc = Document::create([
            'id'              => (string) Str::uuid(),
            'title'           => 'Dokumen Uji Delete Attachment',
            'document_number' => 'SOP-MAC-DELATT-26-001',
            'doc_created'     => now()->format('Y-m-d'),
            'document_level'  => 'SOP',
            'status'          => '6', // PREPARE APPROVAL
            'is_obsolate'     => false,
            'user_id'         => $user->id,
        ]);

        $att = \Modules\DocumentSystem\Entities\Attachment::create([
            'id'          => (string) Str::uuid(),
            'document_id' => $doc->id,
            'file_name'   => 'lampiran_dihapus.pdf',
            'file_type'   => 'pdf',
            'file_size'   => 1024,
            'path'        => 'test/path/lampiran_dihapus.pdf',
            'blob_url'    => 'https://blob.test/lampiran_dihapus.pdf',
            'status'      => 1,
        ]);

        $response = $this->actingAs($user)
            ->postJson("/api/document-system/attachments/{$att->id}/delete");

        $response->assertStatus(200);
        $response->assertJsonPath('meta.status', 'success');

        // Status dokumen TIDAK kembali ke draft/review awal (tetap 6)
        $doc->refresh();
        $this->assertEquals('6', (string) $doc->status);

        // Record attachment terhapus
        $this->assertDatabaseMissing('document_system_attachments', [
            'id' => $att->id,
        ]);

        // Aktivitas tercatat di dokumen
        $this->assertDatabaseHas('document_system_activities', [
            'document_id' => $doc->id,
            'activity'    => "Menghapus berkas lampiran 'lampiran_dihapus.pdf'",
        ]);
    }

    public function test_can_modify_attachments_at_stage_4_revision()
    {
        $maker = User::factory()->create(['role' => 'user']);
        $role = \DB::table('aims_roles')->where('slug', 'document_control')->first();
        if ($role) {
            \DB::table('aims_user_roles')->insert([
                'user_id' => $maker->id,
                'role_id' => $role->id,
            ]);
        }

        $doc = Document::create([
            'id'              => (string) Str::uuid(),
            'title'           => 'Dokumen Status 4 Revisi',
            'document_number' => 'SOP-MAC-STAGE4-001',
            'doc_created'     => now()->format('Y-m-d'),
            'document_level'  => 'SOP',
            'status'          => '4', // Revision / Returned
            'is_obsolate'     => false,
            'user_id'         => $maker->id,
            'created_by'      => $maker->id,
        ]);

        $att = \Modules\DocumentSystem\Entities\Attachment::create([
            'id'          => (string) Str::uuid(),
            'document_id' => $doc->id,
            'file_name'   => 'lampiran_revisi.pdf',
            'file_type'   => 'pdf',
            'file_size'   => 1024,
            'path'        => 'test/path/lampiran_revisi.pdf',
            'blob_url'    => 'https://blob.test/lampiran_revisi.pdf',
            'status'      => 1,
        ]);

        $response = $this->actingAs($maker)
            ->postJson("/api/document-system/attachments/{$att->id}/delete");

        $response->assertStatus(200);
        $response->assertJsonPath('meta.status', 'success');

        $this->assertDatabaseMissing('document_system_attachments', [
            'id' => $att->id,
        ]);
    }

    public function test_unauthorized_user_cannot_modify_attachments_at_stage_3()
    {
        $unauthorizedUser = User::factory()->create(['role' => 'user']);
        $creator = User::factory()->create(['role' => 'user']);

        $doc = Document::create([
            'id'              => (string) Str::uuid(),
            'title'           => 'Dokumen Belum Masuk Tahap 6',
            'document_number' => 'SOP-MAC-STAGE3-001',
            'doc_created'     => now()->format('Y-m-d'),
            'document_level'  => 'SOP',
            'status'          => '3', // Masih Tahap Review
            'is_obsolate'     => false,
            'user_id'         => $creator->id,
            'created_by'      => $creator->id,
        ]);

        $att = \Modules\DocumentSystem\Entities\Attachment::create([
            'id'          => (string) Str::uuid(),
            'document_id' => $doc->id,
            'file_name'   => 'lampiran_tahap3.pdf',
            'file_type'   => 'pdf',
            'file_size'   => 1024,
            'path'        => 'test/path/lampiran_tahap3.pdf',
            'blob_url'    => 'https://blob.test/lampiran_tahap3.pdf',
            'status'      => 1,
        ]);

        $fakeFile = \Illuminate\Http\UploadedFile::fake()->create('revisi.pdf', 100, 'application/pdf');
        $replaceRes = $this->actingAs($unauthorizedUser)
            ->post("/api/document-system/attachments/{$att->id}/replace", [
                'file' => $fakeFile,
            ]);
        $replaceRes->assertStatus(403);

        $deleteRes = $this->actingAs($unauthorizedUser)
            ->postJson("/api/document-system/attachments/{$att->id}/delete");
        $deleteRes->assertStatus(403);
    }

    public function test_approval_dc_ims_role_can_modify_attachments_at_stage_3()
    {
        $approver = User::factory()->create(['role' => 'user']);
        $role = \DB::table('aims_roles')->where('slug', 'approval_dc_ims')->first();
        if ($role) {
            \DB::table('aims_user_roles')->insert([
                'user_id' => $approver->id,
                'role_id' => $role->id,
            ]);
        }

        $doc = Document::create([
            'id'              => (string) Str::uuid(),
            'title'           => 'Dokumen Tahap 3 Review',
            'document_number' => 'SOP-MAC-STAGE3-002',
            'doc_created'     => now()->format('Y-m-d'),
            'document_level'  => 'SOP',
            'status'          => '3',
            'is_obsolate'     => false,
            'user_id'         => $approver->id,
        ]);

        $att = \Modules\DocumentSystem\Entities\Attachment::create([
            'id'          => (string) Str::uuid(),
            'document_id' => $doc->id,
            'file_name'   => 'lampiran_tahap3_dc.pdf',
            'file_type'   => 'pdf',
            'file_size'   => 1024,
            'path'        => 'test/path/lampiran_tahap3_dc.pdf',
            'blob_url'    => 'https://blob.test/lampiran_tahap3_dc.pdf',
            'status'      => 1,
        ]);

        $deleteRes = $this->actingAs($approver)
            ->postJson("/api/document-system/attachments/{$att->id}/delete");
        $deleteRes->assertStatus(200);
        $deleteRes->assertJsonPath('meta.status', 'success');

        $this->assertDatabaseMissing('document_system_attachments', [
            'id' => $att->id,
        ]);
    }

    public function test_document_control_role_cannot_modify_attachments_at_stage_6()
    {
        $maker = User::factory()->create(['role' => 'user']);
        $role = \DB::table('aims_roles')->where('slug', 'document_control')->first();
        if ($role) {
            \DB::table('aims_user_roles')->insert([
                'user_id' => $maker->id,
                'role_id' => $role->id,
            ]);
        }

        $doc = Document::create([
            'id'              => (string) Str::uuid(),
            'title'           => 'Dokumen Tahap 6 Maker',
            'document_number' => 'SOP-MAC-STAGE6-DC-001',
            'doc_created'     => now()->format('Y-m-d'),
            'document_level'  => 'SOP',
            'status'          => '6', // Tahap 2 (Approval DC IMS)
            'is_obsolate'     => false,
            'user_id'         => $maker->id,
        ]);

        $att = \Modules\DocumentSystem\Entities\Attachment::create([
            'id'          => (string) Str::uuid(),
            'document_id' => $doc->id,
            'file_name'   => 'lampiran_stage6_dc.pdf',
            'file_type'   => 'pdf',
            'file_size'   => 1024,
            'path'        => 'test/path/lampiran_stage6_dc.pdf',
            'blob_url'    => 'https://blob.test/lampiran_stage6_dc.pdf',
            'status'      => 1,
        ]);

        $deleteRes = $this->actingAs($maker)
            ->postJson("/api/document-system/attachments/{$att->id}/delete");
        $deleteRes->assertStatus(403);
    }

    public function test_unauthorized_user_cannot_modify_attachments_at_stage_6()
    {
        $viewer = User::factory()->create(['role' => 'user']);
        $role = \DB::table('aims_roles')->where('slug', 'coe_viewer')->first();
        if ($role) {
            \DB::table('aims_user_roles')->insert([
                'user_id' => $viewer->id,
                'role_id' => $role->id,
            ]);
        }

        $doc = Document::create([
            'id'              => (string) Str::uuid(),
            'title'           => 'Dokumen Tahap 6 Unauthorized',
            'document_number' => 'SOP-MAC-STAGE6-UNAUTH-001',
            'doc_created'     => now()->format('Y-m-d'),
            'document_level'  => 'SOP',
            'status'          => '6',
            'is_obsolate'     => false,
            'user_id'         => (string) Str::uuid(),
        ]);

        $att = \Modules\DocumentSystem\Entities\Attachment::create([
            'id'          => (string) Str::uuid(),
            'document_id' => $doc->id,
            'file_name'   => 'lampiran_stage6_unauth.pdf',
            'file_type'   => 'pdf',
            'file_size'   => 1024,
            'path'        => 'test/path/lampiran_stage6_unauth.pdf',
            'blob_url'    => 'https://blob.test/lampiran_stage6_unauth.pdf',
            'status'      => 1,
        ]);

        $fakeFile = \Illuminate\Http\UploadedFile::fake()->create('revisi.pdf', 100, 'application/pdf');
        $replaceRes = $this->actingAs($viewer)
            ->post("/api/document-system/attachments/{$att->id}/replace", [
                'file' => $fakeFile,
            ]);
        $replaceRes->assertStatus(403);

        $deleteRes = $this->actingAs($viewer)
            ->postJson("/api/document-system/attachments/{$att->id}/delete");
        $deleteRes->assertStatus(403);
    }

    public function test_invited_emails_are_deduplicated_on_store_and_update()
    {
        $user = User::first() ?? User::factory()->create();
        $company = \App\Models\Company::first();
        $bp = \App\Models\BusinessProcess::first();
        $dept = \App\Models\Department::first();

        $response = $this->actingAs($user)
            ->post('/api/document-system/documents', [
                'title'               => 'Dokumen Uji Deduplikasi Email',
                'document_level'      => 'SOP',
                'status'              => '2',
                'company_id'          => $company?->id,
                'business_process_id' => $bp?->id,
                'department_id'       => $dept?->id,
                'invited_emails'      => [
                    'reviewer@example.com',
                    'REVIEWER@EXAMPLE.COM',
                    ' reviewer@example.com ',
                    'other@example.com',
                ],
            ]);

        $response->assertStatus(200);
        $docId = $response->json('result.id');

        $savedEmails = \DB::table('document_system_invited_people')
            ->where('document_id', $docId)
            ->pluck('email')
            ->toArray();

        $this->assertCount(2, $savedEmails);
        $this->assertContains('reviewer@example.com', $savedEmails);
        $this->assertContains('other@example.com', $savedEmails);
    }

    public function test_cannot_edit_document_when_waiting_review()
    {
        $maker = User::first() ?? User::factory()->create();
        $company = \App\Models\Company::first();
        $doc = Document::create([
            'id'              => (string) Str::uuid(),
            'title'           => 'Dokumen Waiting Review Lock Test',
            'document_number' => 'SOP-MAC-WAIT-26-001',
            'doc_created'     => now()->format('Y-m-d'),
            'document_level'  => 'SOP',
            'status'          => '1', // Waiting Review
            'is_obsolate'     => false,
            'user_id'         => $maker->id,
            'company_id'      => $company?->id,
        ]);

        // 1. Direct Web route edit access redirects to detail
        $webRes = $this->actingAs($maker)->get("/document-system/active/edit/{$doc->id}");
        $webRes->assertRedirect(route('doc.active.detail', $doc->id));

        // 2. Direct API update fails with 403
        $apiRes = $this->actingAs($maker)->postJson("/api/document-system/documents/{$doc->id}", [
            'title'          => 'Judul Diubah Ilegal',
            'document_level' => 'SOP',
            'company_id'     => $doc->company_id,
        ]);
        $apiRes->assertStatus(403);
        $this->assertStringContainsString('tahap review', $apiRes->json('meta.message'));
    }
}
