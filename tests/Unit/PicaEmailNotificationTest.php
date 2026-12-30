<?php

namespace Tests\Unit;

use Tests\TestCase;
use Modules\Pica\Http\Controllers\Api\PicaApiController;
use Modules\Pica\Entities\PicaDocument;
use Illuminate\Support\Facades\Log;

class PicaEmailNotificationTest extends TestCase
{
    /**
     * Test 1: View template email pica_notification dapat dirender dengan benar.
     */
    public function test_pica_email_template_renders_successfully(): void
    {
        $mockData = [
            'header_title'     => 'Verifikasi Dokumen PICA',
            'description_text' => 'Sebuah dokumen PICA baru telah diajukan dan membutuhkan tindakan verifikasi Anda.',
            'identity_id'      => 'PICA-202611-0001',
            'source'           => 'Field Leadership',
            'non_compliance'   => 'Pekerja tidak menggunakan helm di area aktif',
            'root_cause'       => 'Kurangnya pengawasan saat pergantian shift',
            'corrective_action'=> 'Sosialisasi APD dan pengetatan inspeksi harian',
            'target_date'      => '2026-12-05',
            'settlement_date'  => null,
            'company'          => 'PT Bukit Makmur Mandiri Utama',
            'location'         => 'Pit North - Disposal Area',
            'pja_name'         => 'Budi Santoso',
            'creator'          => 'Ahmad Dhani',
            'status'           => 'On Review PJA',
            'notes'            => 'Mohon segera ditindaklanjuti sebelum batas waktu.',
            'action_url'       => 'http://localhost/pica/active-document/mock-uuid',
            'action_text'      => 'Buka Dokumen PICA',
            'show_buttons'     => true,
        ];

        // Cek template di modular path dan global path
        $this->assertTrue(view()->exists('pica::email_templates.pica_notification'));
        $this->assertTrue(view()->exists('emails.pica'));

        $html = view('pica::email_templates.pica_notification', $mockData)->render();

        $this->assertNotEmpty($html);
        $this->assertStringContainsString('PICA-202611-0001', $html);
        $this->assertStringContainsString('Pekerja tidak menggunakan helm', $html);
        $this->assertStringContainsString('Budi Santoso', $html);
        $this->assertStringContainsString('On Review PJA', $html);
        $this->assertStringContainsString('Buka Dokumen PICA', $html);
        $this->assertStringContainsString('http://localhost/pica/active-document/mock-uuid', $html);
        $this->assertStringContainsString('Alur Persetujuan (Approval Timeline)', $html);
        $this->assertStringContainsString('Review PJA (Tahap 1)', $html);
        $this->assertStringContainsString('Verifikasi CRS (Tahap 2)', $html);
        $this->assertStringContainsString('Penyelesaian / Penutupan', $html);
    }

    /**
     * Test 2: PicaApiController mengintegrasikan trait SendsEmail dan fungsi resolver.
     */
    public function test_pica_controller_has_email_trait_and_methods(): void
    {
        $ref = new \ReflectionClass(PicaApiController::class);

        // Verifikasi penggunaan trait SendsEmail
        $traits = $ref->getTraitNames();
        $this->assertContains(\App\Traits\SendsEmail::class, $traits, 'PicaApiController wajib menggunakan App\Traits\SendsEmail');

        // Verifikasi fungsi resolver email
        $this->assertTrue($ref->hasMethod('getPicaPjaUser'), 'PicaApiController harus memiliki method getPicaPjaUser');
        $this->assertTrue($ref->hasMethod('getPicaMakerUser'), 'PicaApiController harus memiliki method getPicaMakerUser');
        $this->assertTrue($ref->hasMethod('getPicaCrsEmails'), 'PicaApiController harus memiliki method getPicaCrsEmails');
        $this->assertTrue($ref->hasMethod('sendPicaNotification'), 'PicaApiController harus memiliki method sendPicaNotification');
    }

    /**
     * Test 3: Resolusi email CRS mengembalikan array email yang valid.
     */
    public function test_pica_crs_emails_returns_array(): void
    {
        $controller = new PicaApiController();
        $emails = $controller->getPicaCrsEmails();

        $this->assertIsArray($emails);
    }

    /**
     * Test 4: sendPicaNotification menangani seluruh pemicu alur kerja (workflow triggers) secara aman tanpa crash.
     */
    public function test_send_pica_notification_handles_all_triggers_safely(): void
    {
        $controller = new PicaApiController();

        // Buat mock instance PicaDocument
        $doc = new PicaDocument();
        $doc->id = 'mock-doc-uuid';
        $doc->identity_id = 'PICA-202611-9999';
        $doc->source = 'Field Leadership';
        $doc->non_compliance = 'Uji coba ketidaksesuaian';
        $doc->status = 'On Review PJA';

        $triggers = [
            'submit',
            'approve_pja',
            'reject_pja',
            'approve_crs',
            'reject_crs',
            'submit_corrective',
            'close',
        ];

        foreach ($triggers as $trigger) {
            // Memastikan setiap trigger berjalan aman tanpa melempar exception meskipun data penerima kosong di lingkungan testing
            $exceptionThrown = false;
            try {
                $controller->sendPicaNotification($doc, $trigger, ['note' => 'Catatan testing']);
            } catch (\Throwable $e) {
                $exceptionThrown = true;
            }

            $this->assertFalse($exceptionThrown, "Trigger '{$trigger}' gagal dieksekusi secara aman.");
        }
    }

    /**
     * Test 5: sendPicaNotification menggunakan sendSimpleEmail (Azure Email Service) dengan subjek dan penerima yang tepat.
     */
    public function test_pica_notification_uses_send_simple_email_with_correct_recipients_and_subjects(): void
    {
        $controller = new class extends PicaApiController {
            public $lastRecipients = null;
            public ?string $lastSubject = null;
            public $lastCc = null;

            public function getPicaPjaUser(?string $pjaId): ?object
            {
                return (object) ['id' => 'pja-uuid', 'name' => 'Budi Santoso', 'email' => 'demo.user71@example.com'];
            }

            public function getPicaMakerUser(?string $createdBy): ?object
            {
                return (object) ['id' => 'maker-uuid', 'name' => 'John Maker', 'email' => 'demo.user72@example.com'];
            }

            public function getPicaCrsEmails(array $excludeUserIds = []): array
            {
                return ['demo.user73@example.com', 'demo.user74@example.com'];
            }

            protected function sendSimpleEmail($recipients, string $subject, string $body, bool $isHtml = true, $cc = null, $bcc = null, array $attachments = [], int $configId = 3): array
            {
                $this->lastRecipients = $recipients;
                $this->lastSubject    = $subject;
                $this->lastCc         = $cc;
                return ['success' => true, 'message' => 'Email sent via mock Azure service'];
            }
        };

        $doc = new PicaDocument();
        $doc->id = 'mock-doc-123';
        $doc->identity_id = 'PICA-202611-0001';
        $doc->source = 'Field Leadership';
        $doc->pja_id = 'pja-uuid';
        $doc->created_by = 'maker-uuid';
        $doc->non_compliance = 'Tidak memakai rompi keselamatan';
        $doc->status = 'On Review PJA';

        // 1. Submit ke PJA (Tahap 1: To PJA saja, CC kosong)
        $controller->sendPicaNotification($doc, 'submit');
        $this->assertEquals('demo.user71@example.com', $controller->lastRecipients);
        $this->assertEmpty($controller->lastCc);
        $this->assertStringContainsString('PICA-202611-0001', $controller->lastSubject);

        // 2. Approve PJA (Tahap 2: ke CRS Reviewer, CC PJA & Maker)
        $controller->sendPicaNotification($doc, 'approve_pja');
        $this->assertStringContainsString('demo.user73@example.com', $controller->lastRecipients);
        $this->assertStringContainsString('demo.user74@example.com', $controller->lastRecipients);
        $this->assertStringContainsString('Permohonan Verifikasi Dokumen CRS', $controller->lastSubject);

        // 3. Reject PJA (hanya ke Maker, CC kosong)
        $controller->sendPicaNotification($doc, 'reject_pja', ['note' => 'Perbaiki deskripsi lokasi']);
        $this->assertEquals('demo.user72@example.com', $controller->lastRecipients);
        $this->assertEmpty($controller->lastCc);
        $this->assertStringContainsString('Dokumen Dikembalikan oleh PJA', $controller->lastSubject);

        // 4. Approve CRS
        $controller->sendPicaNotification($doc, 'approve_crs');
        $this->assertStringContainsString('demo.user72@example.com', $controller->lastRecipients);
        $this->assertStringContainsString('Dokumen Disetujui oleh CRS', $controller->lastSubject);

        // 5. Reject CRS (hanya ke Maker, CC kosong)
        $controller->sendPicaNotification($doc, 'reject_crs', ['note' => 'Foto bukti tidak sesuai']);
        $this->assertEquals('demo.user72@example.com', $controller->lastRecipients);
        $this->assertEmpty($controller->lastCc);
        $this->assertStringContainsString('Dokumen Dikembalikan oleh CRS', $controller->lastSubject);

        // 6. Close (hanya ke Maker, CC kosong)
        $controller->sendPicaNotification($doc, 'close');
        $this->assertEquals('demo.user72@example.com', $controller->lastRecipients);
        $this->assertEmpty($controller->lastCc);
        $this->assertStringContainsString('Dokumen Telah Diverifikasi & Selesai (Closed)', $controller->lastSubject);
    }

    /**
     * Test 6: Route dan controller direct review PICA via signed URL.
     */
    public function test_pica_direct_review_route_and_signed_url(): void
    {
        $this->assertTrue(
            \Illuminate\Support\Facades\Route::has('pica.review-direct'),
            'Route pica.review-direct wajib terdaftar.'
        );

        $webController = new \Modules\Pica\Http\Controllers\PicaController();
        $this->assertTrue(
            method_exists($webController, 'reviewDirect'),
            'PicaController wajib memiliki method reviewDirect.'
        );

        $docId = 'mock-doc-uuid';
        $email = 'demo.user71@example.com';
        $url   = \Illuminate\Support\Facades\URL::temporarySignedRoute(
            'pica.review-direct',
            now()->addHours(24),
            ['id' => $docId, 'email' => $email]
        );

        $this->assertStringContainsString('pica/review-direct/' . $docId, $url);
        $this->assertStringContainsString('signature=', $url);

        $req = \Illuminate\Http\Request::create($url);
        $this->assertTrue($req->hasValidSignature(), 'Signature yang sah harus diterima.');

        $invalidReq = \Illuminate\Http\Request::create($url . 'tampered');
        $this->assertFalse($invalidReq->hasValidSignature(), 'Signature yang dimanipulasi harus ditolak.');
    }

    public function test_pica_notification_deduplicates_cc_against_to_recipients_by_email(): void
    {
        $controller = new class extends PicaApiController {
            public $lastRecipients = null;
            public $lastCc = null;

            public function getPicaPjaUser(?string $pjaId): ?object
            {
                return (object) ['id' => 'pja-1', 'name' => 'PJA', 'email' => 'demo.user75@example.com'];
            }
            public function getPicaMakerUser(?string $createdBy): ?object
            {
                return (object) ['id' => 'maker-1', 'name' => 'Maker', 'email' => 'demo.user48@example.com'];
            }
            public function getPicaCrsEmails(array $excludeUserIds = []): array
            {
                return ['demo.user75@example.com', 'demo.user53@example.com'];
            }
            protected function sendSimpleEmail($recipients, string $subject, string $body, bool $isHtml = true, $cc = null, $bcc = null, array $attachments = [], int $configId = 3): array
            {
                $this->lastRecipients = $recipients;
                $this->lastCc = $cc;
                return ['success' => true, 'message' => 'mock'];
            }
        };

        $doc = new PicaDocument();
        $doc->id = 'doc-dedup-1';
        $doc->identity_id = 'PICA-202612-0001';
        $doc->status = 'On Review CRS';

        $controller->sendPicaNotification($doc, 'approve_pja');

        $this->assertEquals('demo.user75@example.com;demo.user53@example.com', $controller->lastRecipients);
        $this->assertEquals('demo.user48@example.com', $controller->lastCc);
    }

    public function test_pica_notification_uses_stage_specific_action_urls(): void
    {
        $controller = new class extends PicaApiController {
            public string $lastBody = '';
            public function getPicaPjaUser(?string $pjaId): ?object { return (object) ['id' => 'pja-1', 'name' => 'PJA', 'email' => 'demo.user49@example.com']; }
            public function getPicaMakerUser(?string $createdBy): ?object { return (object) ['id' => 'maker-1', 'name' => 'Maker', 'email' => 'demo.user48@example.com']; }
            public function getPicaCrsEmails(array $excludeUserIds = []): array { return ['demo.user53@example.com']; }
            protected function sendSimpleEmail($recipients, string $subject, string $body, bool $isHtml = true, $cc = null, $bcc = null, array $attachments = [], int $configId = 3): array
            {
                $this->lastBody = $body;
                return ['success' => true, 'message' => 'mock'];
            }
        };

        $doc = new PicaDocument();
        $doc->id = 'doc-url-1';
        $doc->identity_id = 'PICA-202612-0002';

        $doc->status = 'On Review PJA';
        $controller->sendPicaNotification($doc, 'submit');
        $this->assertStringContainsString(route('pica.active-document'), $controller->lastBody);

        $doc->status = 'On Review CRS';
        $controller->sendPicaNotification($doc, 'submit');
        $this->assertStringContainsString(route('pica.review-crs'), $controller->lastBody);

        $doc->status = 'On Review CRS';
        $controller->sendPicaNotification($doc, 'approve_pja');
        $this->assertStringContainsString(route('pica.review-crs'), $controller->lastBody);

        $doc->status = 'Open';
        $controller->sendPicaNotification($doc, 'reject_pja', ['note' => 'Revisi']);
        $this->assertStringContainsString(route('pica.return-document'), $controller->lastBody);

        $doc->status = 'Open';
        $controller->sendPicaNotification($doc, 'reject_crs', ['note' => 'Revisi CRS']);
        $this->assertStringContainsString(route('pica.return-document'), $controller->lastBody);

        $doc->status = 'On Review CRS';
        $controller->sendPicaNotification($doc, 'submit_corrective');
        $this->assertStringContainsString(route('pica.review-crs'), $controller->lastBody);

        $doc->status = 'Open';
        $controller->sendPicaNotification($doc, 'approve_crs');
        $this->assertStringContainsString(route('pica.active-document'), $controller->lastBody);

        $doc->status = 'Closed';
        $controller->sendPicaNotification($doc, 'close');
        $this->assertStringContainsString(route('pica.active-document'), $controller->lastBody);
    }
}
