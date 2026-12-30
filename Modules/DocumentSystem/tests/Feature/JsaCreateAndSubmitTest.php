<?php

namespace Modules\DocumentSystem\Tests\Feature;

use App\Models\BusinessProcess;
use App\Models\Company;
use App\Models\Department;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Modules\DocumentSystem\Entities\JsaDocument;
use Tests\TestCase;

class JsaCreateAndSubmitTest extends TestCase
{
    use DatabaseTransactions;

    public function test_jsa_can_be_saved_as_draft_and_submitted_for_review()
    {
        $user = User::first() ?? User::factory()->create();
        $company = Company::first();
        $bp = BusinessProcess::first();
        $dept = Department::first();

        // 1. Simpan JSA sebagai Draft (status = 1)
        $response = $this->actingAs($user)
            ->post('/api/document-system/jsa', [
                'title'               => 'JSA Pengelasan Pipa Gas',
                'work_type'           => 'JSA Pengelasan Pipa Gas',
                'location'            => 'Workshop Pit Central',
                'company_id'          => $company?->id,
                'business_process_id' => $bp?->id,
                'department_id'       => $dept?->id,
                'description'         => '<p>Prosedur keselamatan kerja pengelasan pipa</p>',
                'status'              => '1', // Draft
                'invited_emails'      => ['reviewer.jsa@example.com'],
            ]);

        $response->assertStatus(200);
        $jsaId = $response->json('result.id');
        $this->assertNotNull($jsaId);

        $jsa = JsaDocument::find($jsaId);
        $this->assertNotNull($jsa);
        $this->assertEquals('1', (string) $jsa->status);
        $this->assertEquals('Workshop Pit Central', $jsa->detail_location);
        $this->assertEquals('JSA Pengelasan Pipa Gas', $jsa->title);

        // 2. Submit for Review (status berubah menjadi 2: Pending Review)
        $submitRes = $this->actingAs($user)
            ->postJson("/api/document-system/jsa/{$jsaId}/submit-review");

        $submitRes->assertStatus(200);
        $jsa->refresh();
        $this->assertEquals('2', (string) $jsa->status);

        // Pastikan tercatat dalam aktivitas JSA
        $this->assertDatabaseHas('jsa_document_activities', [
            'document_id'     => $jsa->id,
            'status_document' => 'Submitted for Review',
        ]);
    }

    public function test_jsa_submission_fails_when_required_fields_are_missing()
    {
        $user = User::first() ?? User::factory()->create();

        // Title and company_id are required
        $response = $this->actingAs($user)
            ->postJson('/api/document-system/jsa', [
                'description' => 'Tanpa judul dan company',
            ]);

        $response->assertStatus(422);
        $this->assertArrayHasKey('title', $response->json('errors'));
        $this->assertArrayHasKey('company_id', $response->json('errors'));
        $this->assertArrayHasKey('location', $response->json('errors'));
    }

    public function test_creator_jsa_role_cannot_approve_jsa()
    {
        $creatorUser = User::factory()->create();
        $creatorRole = \DB::table('aims_roles')->where('slug', 'creator_jsa')->first();
        if ($creatorRole) {
            \DB::table('aims_user_roles')->insert([
                'user_id' => $creatorUser->id,
                'role_id' => $creatorRole->id,
            ]);
        }

        $company = Company::first();
        $doc = JsaDocument::create([
            'title'           => 'JSA Testing Approval Permission',
            'detail_location' => 'Location Test',
            'company_id'      => $company?->id,
            'status'          => '2', // Pending Review
            'user_id'         => $creatorUser->id,
            'created_by'      => $creatorUser->id,
        ]);

        $response = $this->actingAs($creatorUser)
            ->getJson("/api/document-system/jsa/{$doc->id}");

        $response->assertStatus(200);
        $this->assertFalse($response->json('result.canApprove'), 'Role creator_jsa tidak boleh memiliki izin approval JSA');
    }

    public function test_reject_jsa_sets_status_to_rejected_and_allows_resubmit()
    {
        $approver = User::factory()->create(['role' => 'system_admin']);
        $company = Company::first();

        $doc = JsaDocument::create([
            'title'           => 'JSA Testing Reject Status',
            'detail_location' => 'Location Test Reject',
            'company_id'      => $company?->id,
            'status'          => JsaDocument::PENDING_REVIEW, // 2
            'user_id'         => $approver->id,
            'created_by'      => $approver->id,
        ]);

        // 1. Reject JSA
        $rejectRes = $this->actingAs($approver)
            ->postJson("/api/document-system/jsa/{$doc->id}/reject", [
                'description' => 'Revisi bagian langkah kerja.',
            ]);

        $rejectRes->assertStatus(200);

        // Status HARUS '3' (REJECTED), bukan '1' (DRAFT)
        $doc->refresh();
        $this->assertEquals(JsaDocument::REJECTED, (string) $doc->status);
        $this->assertEquals('3', (string) $doc->status);

        // 2. Resubmit for review should succeed from REJECTED status
        $resubmitRes = $this->actingAs($approver)
            ->postJson("/api/document-system/jsa/{$doc->id}/submit-review");

        $resubmitRes->assertStatus(200);
        $doc->refresh();
        $this->assertEquals(JsaDocument::PENDING_REVIEW, (string) $doc->status);
    }
}
