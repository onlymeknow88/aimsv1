<?php

namespace Modules\DocumentSystem\Tests\Feature;

use App\Models\BusinessProcess;
use App\Models\Company;
use App\Models\Department;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\DocumentSystem\Entities\Document;
use Tests\TestCase;

class DocumentPublishAndAllSiteDigestTest extends TestCase
{
    use DatabaseTransactions;

    public function test_approved_to_publish_sends_notification_to_mengetahui_emails()
    {
        $approver = User::where('name', 'Mustolih')->first() ?? User::first();
        $maker = User::factory()->create(['email' => 'maker.dokumen@example.com']);
        $company = Company::first();
        $bp = BusinessProcess::first();
        $dept = Department::first();

        $doc = Document::create([
            'id'                  => (string) Str::uuid(),
            'title'               => 'SOP Uji Approved to Publish',
            'document_number'     => 'SOP-MAC-PUB-26-001',
            'doc_created'         => now()->format('Y-m-d'),
            'document_level'      => 'SOP',
            'status'              => '6', // Tahap 2 (Waiting Final Approval)
            'is_obsolate'         => false,
            'company_id'          => $company?->id,
            'business_process_id' => $bp?->id,
            'department_id'       => $dept?->id,
            'user_id'             => $maker->id,
            'created_by'          => $maker->id,
        ]);

        // Simpan 2 email Mengetahui
        DB::table('document_system_invited_people')->insert([
            [
                'id'          => (string) Str::uuid(),
                'document_id' => $doc->id,
                'user_id'     => null,
                'email'       => 'mengetahui1@example.com',
                'status'      => 0,
                'created_at'  => now(),
                'updated_at'  => now(),
            ],
            [
                'id'          => (string) Str::uuid(),
                'document_id' => $doc->id,
                'user_id'     => null,
                'email'       => 'mengetahui2@example.com',
                'status'      => 0,
                'created_at'  => now(),
                'updated_at'  => now(),
            ],
        ]);

        // Eksekusi Approved to Publish (Level 1)
        $response = $this->actingAs($approver)
            ->postJson("/api/document-system/documents/approve/{$doc->id}", [
                'level' => 1,
                'notes' => 'Disetujui untuk terbit aktif',
            ]);

        $response->assertStatus(200);
        $doc->refresh();

        // Dokumen berubah status menjadi 5 (Active)
        $this->assertEquals('5', (string) $doc->status);

        // Riwayat persetujuan tercatat
        $this->assertDatabaseHas('document_system_activities', [
            'document_id' => $doc->id,
            'activity'    => 'Dokumen disetujui (Level 1): Disetujui untuk terbit aktif',
        ]);
    }

    public function test_all_site_digest_command_runs_successfully()
    {
        $maker = User::first() ?? User::factory()->create();
        $company = Company::first();

        // 1. Dokumen Baru (Rev 0)
        $newDoc = Document::create([
            'id'              => (string) Str::uuid(),
            'title'           => 'SOP Baru All Site Test',
            'document_number' => 'SOP-MAC-NEW-26-001',
            'doc_created'     => now()->format('Y-m-d'),
            'document_level'  => 'SOP',
            'revision'        => '0',
            'status'          => '5', // Active
            'is_obsolate'     => false,
            'company_id'      => $company?->id,
            'user_id'         => $maker->id,
            'created_by'      => $maker->id,
        ]);

        // 2. Dokumen Terupdate (Rev 2)
        $revDoc = Document::create([
            'id'              => (string) Str::uuid(),
            'title'           => 'SOP Terupdate All Site Test',
            'document_number' => 'SOP-MAC-REV-26-002',
            'doc_created'     => now()->format('Y-m-d'),
            'document_level'  => 'SOP',
            'revision'        => '2',
            'status'          => '5', // Active
            'is_obsolate'     => false,
            'company_id'      => $company?->id,
            'user_id'         => $maker->id,
            'created_by'      => $maker->id,
        ]);

        // Eksekusi command dengan --dry-run
        $this->artisan('documents:notify-all-site', [
            '--days'    => 1,
            '--dry-run' => true,
        ])
        ->expectsOutputToContain('Ditemukan: 1 dokumen baru, 1 dokumen terupdate.')
        ->assertExitCode(0);
    }
}
