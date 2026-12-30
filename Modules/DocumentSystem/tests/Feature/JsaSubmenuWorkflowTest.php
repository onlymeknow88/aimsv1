<?php

namespace Modules\DocumentSystem\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Modules\DocumentSystem\Entities\JsaDocument;
use Tests\TestCase;

class JsaSubmenuWorkflowTest extends TestCase
{
    use DatabaseTransactions;

    public function test_jsa_web_routes_accessible_for_authorized_users()
    {
        $user = User::where('name', 'Mustolih')->first() ?? User::where('email', 'like', '%mustolih%')->first() ?? User::first();

        // 1. Active JSA
        $resActive = $this->actingAs($user)->get('/document-system/jsa');
        $resActive->assertStatus(200);

        // 2. JSA On Review
        $resOngoing = $this->actingAs($user)->get('/document-system/jsa/ongoing');
        $resOngoing->assertStatus(200);

        // 3. Approval JSA
        $resApproval = $this->actingAs($user)->get('/document-system/jsa/approval');
        $resApproval->assertStatus(200);

        // 4. Draft JSA
        $resDraft = $this->actingAs($user)->get('/document-system/jsa/draft');
        $resDraft->assertStatus(200);

        // 5. Obsolete JSA
        $resObsolete = $this->actingAs($user)->get('/document-system/jsa/obsolete');
        $resObsolete->assertStatus(200);
    }

    public function test_jsa_api_filters_by_submenu_status()
    {
        $user = User::where('name', 'Mustolih')->first() ?? User::where('email', 'like', '%mustolih%')->first() ?? User::first();

        // Create sample JSA documents
        $docActive = JsaDocument::create([
            'id'              => (string) Str::uuid(),
            'title'           => 'JSA Active Sample',
            'document_number' => 'JSA-MAC-ACT-26-001',
            'doc_created'     => now(),
            'status'          => JsaDocument::ACTIVE, // 5
            'is_obsolate'     => false,
            'user_id'         => $user->id,
        ]);

        $docOngoing = JsaDocument::create([
            'id'              => (string) Str::uuid(),
            'title'           => 'JSA On Review Sample',
            'document_number' => 'JSA-MAC-REV-26-001',
            'doc_created'     => now(),
            'status'          => JsaDocument::PENDING_REVIEW, // 2
            'is_obsolate'     => false,
            'user_id'         => $user->id,
        ]);

        $docDraft = JsaDocument::create([
            'id'              => (string) Str::uuid(),
            'title'           => 'JSA Draft Sample',
            'document_number' => 'JSA-MAC-DFT-26-001',
            'doc_created'     => now(),
            'status'          => JsaDocument::DRAFT, // 1
            'is_obsolate'     => false,
            'user_id'         => $user->id,
        ]);

        $docObsolete = JsaDocument::create([
            'id'              => (string) Str::uuid(),
            'title'           => 'JSA Obsolete Sample',
            'document_number' => 'JSA-MAC-OBS-26-001',
            'doc_created'     => now()->subYears(5),
            'status'          => JsaDocument::ACTIVE,
            'is_obsolate'     => true,
            'user_id'         => $user->id,
        ]);

        // 1. Default (Active JSA) -> Only returns status 5 and is_obsolate = false
        $resActive = $this->actingAs($user)->getJson('/api/document-system/jsa?search=JSA Active Sample');
        $resActive->assertStatus(200);
        $idsActive = collect($resActive->json('result.data') ?? $resActive->json('result'))->pluck('id');
        $this->assertTrue($idsActive->contains($docActive->id));
        $this->assertFalse($idsActive->contains($docOngoing->id));
        $this->assertFalse($idsActive->contains($docDraft->id));
        $this->assertFalse($idsActive->contains($docObsolete->id));

        // 2. JSA On Review -> Only returns status 2
        $resOngoing = $this->actingAs($user)->getJson('/api/document-system/jsa?is_ongoing=1&search=JSA On Review Sample');
        $resOngoing->assertStatus(200);
        $idsOngoing = collect($resOngoing->json('result.data') ?? $resOngoing->json('result'))->pluck('id');
        $this->assertTrue($idsOngoing->contains($docOngoing->id));
        $this->assertFalse($idsOngoing->contains($docActive->id));
        $this->assertFalse($idsOngoing->contains($docDraft->id));

        // 3. Approval JSA -> Returns pending review documents
        $resApproval = $this->actingAs($user)->getJson('/api/document-system/jsa?is_approval=1&search=JSA On Review Sample');
        $resApproval->assertStatus(200);
        $idsApproval = collect($resApproval->json('result.data') ?? $resApproval->json('result'))->pluck('id');
        $this->assertTrue($idsApproval->contains($docOngoing->id));

        // 4. Draft JSA -> Returns status 1 and 3
        $resDraft = $this->actingAs($user)->getJson('/api/document-system/jsa?is_draft=1&search=JSA Draft Sample');
        $resDraft->assertStatus(200);
        $idsDraft = collect($resDraft->json('result.data') ?? $resDraft->json('result'))->pluck('id');
        $this->assertTrue($idsDraft->contains($docDraft->id));
        $this->assertFalse($idsDraft->contains($docActive->id));

        // 5. Obsolete JSA -> Returns is_obsolate = true
        $resObsolete = $this->actingAs($user)->getJson('/api/document-system/jsa?is_obsolete=1&search=JSA Obsolete Sample');
        $resObsolete->assertStatus(200);
        $idsObsolete = collect($resObsolete->json('result.data') ?? $resObsolete->json('result'))->pluck('id');
        $this->assertTrue($idsObsolete->contains($docObsolete->id));
        $this->assertFalse($idsObsolete->contains($docActive->id));

        // 6. Merged Draft & On Review: returns both draft and pending review documents in one table
        $resMerged = $this->actingAs($user)->getJson('/api/document-system/jsa?is_ongoing=1');
        $resMerged->assertStatus(200);
        $idsMerged = collect($resMerged->json('result.data') ?? $resMerged->json('result'))->pluck('id');
        $this->assertTrue($idsMerged->contains($docOngoing->id));
        $this->assertTrue($idsMerged->contains($docDraft->id));
        $this->assertFalse($idsMerged->contains($docActive->id));
    }
}
