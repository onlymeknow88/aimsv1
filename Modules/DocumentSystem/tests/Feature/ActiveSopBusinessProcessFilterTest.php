<?php

namespace Modules\DocumentSystem\Tests\Feature;

use App\Models\BusinessProcess;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Modules\DocumentSystem\Entities\Document;
use Tests\TestCase;

class ActiveSopBusinessProcessFilterTest extends TestCase
{
    use DatabaseTransactions;

    public function test_get_active_sops_filters_strictly_by_business_process()
    {
        $user = User::first() ?? User::factory()->create();

        $bp1 = BusinessProcess::create([
            'id'            => (string) Str::uuid(),
            'name'          => 'Bisnis Proses 1 Test',
            'code'          => 'BP1',
            'document_code' => 'BP1',
        ]);

        $bp2 = BusinessProcess::create([
            'id'            => (string) Str::uuid(),
            'name'          => 'Bisnis Proses 2 Test',
            'code'          => 'BP2',
            'document_code' => 'BP2',
        ]);

        // SOP 1: belongs to BP 1
        $sop1 = Document::create([
            'id'                  => (string) Str::uuid(),
            'title'               => 'SOP Bisnis Proses 1',
            'document_number'     => 'SOP-MAC-BP1-001',
            'doc_created'         => now()->format('Y-m-d'),
            'document_level'      => 'SOP',
            'status'              => '5',
            'is_obsolate'         => false,
            'business_process_id' => $bp1->id,
            'user_id'             => $user->id,
        ]);

        // SOP 2: belongs to BP 2
        $sop2 = Document::create([
            'id'                  => (string) Str::uuid(),
            'title'               => 'SOP Bisnis Proses 2',
            'document_number'     => 'SOP-MAC-BP2-001',
            'doc_created'         => now()->format('Y-m-d'),
            'document_level'      => 'SOP',
            'status'              => '5',
            'is_obsolate'         => false,
            'business_process_id' => $bp2->id,
            'user_id'             => $user->id,
        ]);

        // SOP 3: legacy / null business process (should NOT leak into BP 1)
        $sopNull = Document::create([
            'id'                  => (string) Str::uuid(),
            'title'               => 'SOP Bisnis Proses Null',
            'document_number'     => 'SOP-MAC-NULL-001',
            'doc_created'         => now()->format('Y-m-d'),
            'document_level'      => 'SOP',
            'status'              => '5',
            'is_obsolate'         => false,
            'business_process_id' => null,
            'department_id'       => null,
            'user_id'             => $user->id,
        ]);

        // Query with business_process_id = bp1
        $response = $this->actingAs($user)
            ->getJson("/api/document-system/active-sops?business_process_id={$bp1->id}");

        $response->assertStatus(200);
        $ids = collect($response->json('result'))->pluck('id')->all();

        $this->assertContains($sop1->id, $ids);
        $this->assertNotContains($sop2->id, $ids);
        $this->assertNotContains($sopNull->id, $ids);

        // Query with legacy department_id parameter
        $responseDept = $this->actingAs($user)
            ->getJson("/api/document-system/active-sops?department_id={$bp2->id}");

        $responseDept->assertStatus(200);
        $deptIds = collect($responseDept->json('result'))->pluck('id')->all();

        $this->assertContains($sop2->id, $deptIds);
        $this->assertNotContains($sop1->id, $deptIds);
        $this->assertNotContains($sopNull->id, $deptIds);
    }
}
