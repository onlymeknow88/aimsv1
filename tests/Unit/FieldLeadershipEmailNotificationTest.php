<?php

namespace Tests\Unit;

use Modules\FieldLeadership\Http\Controllers\Api\FieldLeadershipApiController;
use Modules\FieldLeadership\Http\Controllers\Api\FieldLeadershipApprovalApiController;
use Tests\TestCase;

class FieldLeadershipEmailNotificationTest extends TestCase
{
    /**
     * Test 1: Template email single Field Leadership (emails.field_leadership) dapat dirender dengan lengkap.
     */
    public function test_fl_single_email_template_renders_successfully(): void
    {
        $mockData = [
            'subject'      => 'AIMS - Field Leadership - Penugasan Review PJA [FL-2026-0001]',
            'title'        => 'Penugasan Review Observasi Field Leadership',
            'message_body' => 'Sebuah observasi Field Leadership baru telah dikirimkan dan membutuhkan review Anda sebagai Penanggung Jawab Area (PJA).',
            'fl_number'    => 'FL-2026-0001',
            'type'         => 'Plan Task Observation (PTO)',
            'date'         => '27 Nov 2026',
            'company'      => 'PT DemoMining Resources',
            'location'     => 'Hauling Road KM 15',
            'pja_name'     => 'Ahmad Fauzi',
            'creator'      => 'John Doe',
            'status'       => 'On Review PJA',
            'notes'        => 'Mohon segera diperiksa kondisi alat berat di lokasi.',
            'action_url'   => 'http://localhost/field-leadership',
            'action_text'  => 'Buka Dokumen di AIMS',
        ];

        $this->assertTrue(view()->exists('emails.field_leadership'), 'View emails.field_leadership wajib ada.');

        $html = view('emails.field_leadership', $mockData)->render();

        $this->assertNotEmpty($html);
        $this->assertStringContainsString('FL-2026-0001', $html);
        $this->assertStringContainsString('Plan Task Observation (PTO)', $html);
        $this->assertStringContainsString('Hauling Road KM 15', $html);
        $this->assertStringContainsString('Ahmad Fauzi', $html);
        $this->assertStringContainsString('On Review PJA', $html);
        $this->assertStringContainsString('Alur Persetujuan (Approval Timeline)', $html);
        $this->assertStringContainsString('Buka Dokumen di AIMS', $html);
    }

    /**
     * Test 2: Controller Field Leadership Approval dan API memiliki method sendFlNotification.
     */
    public function test_controllers_have_send_fl_notification_method(): void
    {
        $approvalController = new FieldLeadershipApprovalApiController();
        $apiController      = new FieldLeadershipApiController();

        $this->assertTrue(
            method_exists($approvalController, 'sendFlNotification'),
            'FieldLeadershipApprovalApiController wajib memiliki method sendFlNotification.'
        );

        $this->assertTrue(
            method_exists($apiController, 'sendFlNotification'),
            'FieldLeadershipApiController wajib memiliki method sendFlNotification.'
        );
    }

    /**
     * Test 3: sendFlNotification menangani trigger submit dan approval tanpa throw exception.
     */
    public function test_send_fl_notification_handles_triggers_safely(): void
    {
        $controller = new FieldLeadershipApprovalApiController();

        $mockFl = (object) [
            'id'               => 'fl-mock-uuid-1',
            'fl_number'        => 'FL-2026-0001',
            'type'             => 'Planned Task Observation',
            'date'             => '2026-11-27',
            'company_id'       => null,
            'detail_company'   => 'PT DemoMining Resources',
            'area_location_id' => null,
            'detail_location'  => 'Workshop Pit 1',
            'pja_id'           => null,
            'created_by'       => 'user-mock-uuid',
            'status'           => 'On Review PJA',
        ];

        // Seluruh trigger alur submit, approval, return, dan reject
        $triggers = [
            'submit_pja',
            'submit_crs',
            'pja_approve_closed',
            'pja_approve_open',
            'pja_reject',
            'crs_approve_closed',
            'crs_reject',
            'crs_reassign_pja',
            'crs_not_followed_up',
            'return_maker',
            'return_pja',
        ];

        foreach ($triggers as $trigger) {
            $controller->sendFlNotification($mockFl, $trigger, [
                'recipient' => 'demo.user52@example.com',
                'notes'     => 'Testing trigger ' . $trigger,
            ]);
        }

        $this->assertTrue(true, 'Seluruh trigger notifikasi FL dieksekusi dengan aman.');
    }

    /**
     * Test 4: Verifikasi konten notifikasi approval pada masing-masing tahapan status.
     */
    public function test_fl_notification_content_and_subjects(): void
    {
        $controller = new class extends FieldLeadershipApprovalApiController {
            public ?array $lastMailData = null;
            public ?string $lastSubject = null;
            public $lastRecipients = null;
            public ?string $lastBody = null;

            protected function sendSimpleEmail($recipients, string $subject, string $body, bool $isHtml = true, $cc = null, $bcc = null, array $attachments = [], int $configId = 3): array
            {
                $this->lastRecipients = $recipients;
                $this->lastSubject    = $subject;
                $this->lastBody       = $body;
                return ['success' => true, 'message' => 'Email sent via mock'];
            }
        };

        $mockFl = (object) [
            'id'               => 'fl-mock-123',
            'fl_number'        => 'FL-2026-0999',
            'type'             => 'Take Time Talk',
            'date'             => '2026-11-27',
            'company_id'       => null,
            'detail_company'   => 'PT DemoMining Resources',
            'area_location_id' => null,
            'detail_location'  => 'Loading Point 3',
            'pja_id'           => null,
            'created_by'       => 'user-mock-uuid',
            'status'           => 'On Review PJA',
        ];

        // 1. Submit PJA
        $controller->sendFlNotification($mockFl, 'submit_pja', ['recipient' => 'demo.user49@example.com']);
        $this->assertEquals(['demo.user49@example.com'], $controller->lastRecipients);
        $this->assertEquals('AIMS - Field Leadership - Penugasan Review PJA [FL-2026-0999]', $controller->lastSubject);
        $this->assertStringContainsString(route('fls.field-leadership'), $controller->lastBody);
        $this->assertStringNotContainsString('review-direct', $controller->lastBody);

        // 2. PJA Reject
        $controller->sendFlNotification($mockFl, 'pja_reject', ['recipient' => 'demo.user53@example.com', 'notes' => 'Area salah']);
        $this->assertEquals(['demo.user53@example.com'], $controller->lastRecipients);
        $this->assertEquals('AIMS - Field Leadership - PJA Menolak Temuan [FL-2026-0999]', $controller->lastSubject);

        // 3. CRS Approve Closed
        $controller->sendFlNotification($mockFl, 'crs_approve_closed', ['recipient' => 'demo.user48@example.com']);
        $this->assertEquals(['demo.user48@example.com'], $controller->lastRecipients);
        $this->assertEquals('AIMS - Field Leadership - Observasi Selesai (Closed) [FL-2026-0999]', $controller->lastSubject);

        // 4. Return Maker
        $controller->sendFlNotification($mockFl, 'return_maker', ['recipient' => 'demo.user48@example.com', 'notes' => 'Foto kurang jelas']);
        $this->assertEquals(['demo.user48@example.com'], $controller->lastRecipients);
        $this->assertEquals('AIMS - Field Leadership - Observasi Dikembalikan ke Maker [FL-2026-0999]', $controller->lastSubject);
    }

    /**
     * Test 5: Route dan controller direct review via signed URL.
     */
    public function test_fl_direct_review_route_and_signed_url_validation(): void
    {
        $this->assertTrue(
            \Illuminate\Support\Facades\Route::has('fls.review-direct'),
            'Route fls.review-direct wajib terdaftar.'
        );

        $webController = new \Modules\FieldLeadership\Http\Controllers\FieldLeadershipWebController();
        $this->assertTrue(
            method_exists($webController, 'reviewDirect'),
            'FieldLeadershipWebController wajib memiliki method reviewDirect.'
        );

        // Uji pembuatan temporary signed URL
        $flId  = '19d7b9e0-5867-4706-8e19-0095cd475c3a';
        $email = 'demo.user54@example.com';
        $url   = \Illuminate\Support\Facades\URL::temporarySignedRoute(
            'fls.review-direct',
            now()->addHours(24),
            ['id' => $flId, 'email' => $email]
        );

        $this->assertStringContainsString('field-leadership/review-direct/' . $flId, $url);
        $this->assertStringContainsString('signature=', $url);

        // Validasi signature
        $req = \Illuminate\Http\Request::create($url);
        $this->assertTrue($req->hasValidSignature(), 'Signature yang sah harus diterima.');

        // Validasi signature palsu
        $invalidUrl = $url . 'tampered';
        $invalidReq = \Illuminate\Http\Request::create($invalidUrl);
        $this->assertFalse($invalidReq->hasValidSignature(), 'Signature yang dimanipulasi harus ditolak.');
    }

    /**
     * Test 6 (TDD Slice 1): Notifikasi submit pada FieldLeadershipApiController
     * meng-CC role system_admin & evaluator_crs modul field-leadership serta submitter (via employee_id),
     * mengabaikan user nonaktif/role lain, dan mendepulikasi CC terhadap To.
     */
    public function test_submit_notification_ccs_role_users_and_maker_via_employee_id_with_dedup(): void
    {
        $schema = \Illuminate\Support\Facades\Schema::class;
        $db     = \Illuminate\Support\Facades\DB::class;

        $schema::create('users', function ($t) {
            $t->string('id')->primary();
            $t->string('name');
            $t->string('email')->nullable();
            $t->integer('is_active')->default(1);
            $t->timestamp('deleted_at')->nullable();
        });
        $schema::create('employees', function ($t) {
            $t->string('id')->primary();
            $t->string('user_id');
        });
        $schema::create('area_managers', function ($t) {
            $t->string('id')->primary();
            $t->string('user_id');
        });
        $schema::create('aims_modules', function ($t) {
            $t->increments('id');
            $t->string('slug');
        });
        $schema::create('aims_roles', function ($t) {
            $t->increments('id');
            $t->integer('module_id');
            $t->string('slug');
        });
        $schema::create('aims_user_roles', function ($t) {
            $t->string('user_id');
            $t->integer('role_id');
        });

        $modId      = $db::table('aims_modules')->insertGetId(['slug' => 'field-leadership']);
        $sysAdminId = $db::table('aims_roles')->insertGetId(['module_id' => $modId, 'slug' => 'system_admin']);
        $evalCrsId  = $db::table('aims_roles')->insertGetId(['module_id' => $modId, 'slug' => 'evaluator_crs']);
        $crsRevId   = $db::table('aims_roles')->insertGetId(['module_id' => $modId, 'slug' => 'crs_reviewer']);
        $viewerId   = $db::table('aims_roles')->insertGetId(['module_id' => $modId, 'slug' => 'fls_viewer']);

        $db::table('users')->insert([
            ['id' => 'u-sys', 'name' => 'Sys Admin', 'email' => 'demo.user55@example.com', 'is_active' => 1, 'deleted_at' => null],
            ['id' => 'u-eval', 'name' => 'Eval CRS', 'email' => 'demo.user56@example.com', 'is_active' => 1, 'deleted_at' => null],
            ['id' => 'u-rev', 'name' => 'CRS Reviewer', 'email' => 'demo.user57@example.com', 'is_active' => 1, 'deleted_at' => null],
            ['id' => 'u-inact', 'name' => 'Inactive Admin', 'email' => 'demo.user58@example.com', 'is_active' => 0, 'deleted_at' => null],
            ['id' => 'u-view', 'name' => 'Viewer', 'email' => 'demo.user59@example.com', 'is_active' => 1, 'deleted_at' => null],
            ['id' => 'u-maker', 'name' => 'Maker', 'email' => 'demo.user48@example.com', 'is_active' => 1, 'deleted_at' => null],
            ['id' => 'u-pja', 'name' => 'PJA', 'email' => 'demo.user49@example.com', 'is_active' => 1, 'deleted_at' => null],
        ]);
        $db::table('employees')->insert(['id' => 'emp-maker-1', 'user_id' => 'u-maker']);
        $db::table('area_managers')->insert(['id' => 'pja-1', 'user_id' => 'u-pja']);
        $db::table('aims_user_roles')->insert([
            ['user_id' => 'u-sys', 'role_id' => $sysAdminId],
            ['user_id' => 'u-eval', 'role_id' => $evalCrsId],
            ['user_id' => 'u-rev', 'role_id' => $crsRevId],
            ['user_id' => 'u-inact', 'role_id' => $sysAdminId],
            ['user_id' => 'u-view', 'role_id' => $viewerId],
        ]);

        $controller = new class extends FieldLeadershipApiController {
            public array $sentTo = [];
            public array $sentCc = [];

            protected function sendSimpleEmail($recipients, string $subject, string $body, bool $isHtml = true, $cc = null, $bcc = null, array $attachments = [], int $configId = 3): array
            {
                $this->sentTo = (array) $recipients;
                $this->sentCc = (array) ($cc ?? []);
                return ['success' => true, 'message' => 'mock'];
            }
        };

        $mockFl = (object) [
            'id'               => 'fl-uuid-1',
            'fl_number'        => 'FL-2026-1001',
            'type'             => 'Planned Task Observation',
            'date'             => '2026-12-03',
            'company_id'       => null,
            'detail_company'   => 'PT DemoMining',
            'area_location_id' => null,
            'detail_location'  => 'Pit A',
            'pja_id'           => 'pja-1',
            'created_by'       => 'emp-maker-1',
            'status'           => 'On Review PJA',
        ];

        $controller->sendFlNotification($mockFl, 'submit_pja');

        $this->assertEquals(['demo.user49@example.com'], $controller->sentTo);
        $this->assertEquals([], $controller->sentCc);

        // Tahap 2 (pja_approve_open) mengirim To ke maker dan CC ke evaluator aktif
        $controller->sendFlNotification($mockFl, 'pja_approve_open');
        $this->assertEquals(['demo.user48@example.com'], $controller->sentTo);
        $this->assertContains('demo.user56@example.com', $controller->sentCc);
        $this->assertNotContains('demo.user58@example.com', $controller->sentCc);
        $this->assertNotContains('demo.user59@example.com', $controller->sentCc);
        $this->assertNotContains('demo.user49@example.com', $controller->sentCc);
        $this->assertNotContains('demo.user48@example.com', $controller->sentCc);

        // Penolakan (return_maker) & penutupan (crs_approve_closed) hanya mengirim To ke maker tanpa CC
        $controller->sendFlNotification($mockFl, 'return_maker');
        $this->assertEquals(['demo.user48@example.com'], $controller->sentTo);
        $this->assertEquals([], $controller->sentCc);

        $controller->sendFlNotification($mockFl, 'crs_approve_closed');
        $this->assertEquals(['demo.user48@example.com'], $controller->sentTo);
        $this->assertEquals([], $controller->sentCc);
    }

    /**
     * Test 7 (TDD Slice 2): Resolusi trigger notifikasi pada alur create/update:
     * Draft tidak mengirim email, On Review CRS & Pending CRS memicu submit_crs,
     * dan On Review PJA memicu submit_pja.
     */
    public function test_submit_trigger_resolution_skips_draft_and_routes_pending_crs_to_submit_crs(): void
    {
        $controller = new class extends FieldLeadershipApiController {
            public function checkTrigger(string $publish, string $status): ?string
            {
                return $this->resolveSubmitNotificationTrigger($publish, $status);
            }
        };

        $this->assertNull($controller->checkTrigger('Draft', 'Draft'));
        $this->assertNull($controller->checkTrigger('Draft', 'On Review PJA'));
        $this->assertEquals('submit_pja', $controller->checkTrigger('Publish', 'On Review PJA'));
        $this->assertEquals('submit_crs', $controller->checkTrigger('Publish', 'On Review CRS'));
        $this->assertEquals('submit_crs', $controller->checkTrigger('Publish', 'Pending CRS'));
    }

    /**
     * Test 8 (TDD): Email pja_approve_open menampilkan Review PJA = Disetujui + tanggal pja_reviewed_at.
     */
    public function test_pja_approve_open_email_shows_pja_approved_status_and_date(): void
    {
        $controller = new class extends FieldLeadershipApprovalApiController {
            public string $lastBody = '';

            protected function sendSimpleEmail($recipients, string $subject, string $body, bool $isHtml = true, $cc = null, $bcc = null, array $attachments = [], int $configId = 3): array
            {
                $this->lastBody = $body;
                return ['success' => true, 'message' => 'mock'];
            }
        };

        $mockFl = (object) [
            'id'               => 'fl-mock-open-1',
            'fl_number'        => 'FL122026-FL000007',
            'type'             => 'Hazard Report',
            'date'             => '2026-12-03',
            'pja_reviewed_at'  => '2026-12-04 09:54:17',
            'closed_at'        => null,
            'company_id'       => null,
            'detail_company'   => 'DemoMining Minerals Indonesia',
            'area_location_id' => null,
            'detail_location'  => 'CPP Plant',
            'pja_id'           => null,
            'created_by'       => 'user-mock-uuid',
            'status'           => 'Open',
        ];

        $controller->sendFlNotification($mockFl, 'pja_approve_open', ['recipient' => 'demo.user48@example.com']);

        $this->assertStringContainsString('Disetujui', $controller->lastBody);
        $this->assertStringContainsString('04 Dec 2026', $controller->lastBody);
    }

    /**
     * Test 9: Verifikasi aturan To & CC per tahap (Tahap 1, Tahap 2, Penolakan, Penutupan) tanpa koneksi DB.
     */
    public function test_fl_notification_recipient_and_cc_rules_per_stage(): void
    {
        $controller = new class extends FieldLeadershipApiController {
            public array $sentTo = [];
            public array $sentCc = [];

            protected function flMakerUser(?string $createdBy): ?object
            {
                return (object) ['id' => 'maker-1', 'name' => 'Maker User', 'email' => 'demo.user48@example.com'];
            }

            protected function flPjaUser(?string $pjaId): ?object
            {
                return (object) ['id' => 'pja-1', 'name' => 'PJA User', 'email' => 'demo.user49@example.com'];
            }

            protected function getCrsEmails(): array
            {
                return ['demo.user60@example.com', 'demo.user61@example.com'];
            }

            protected function sendSimpleEmail($recipients, string $subject, string $body, bool $isHtml = true, $cc = null, $bcc = null, array $attachments = [], int $configId = 3): array
            {
                $this->sentTo = (array) $recipients;
                $this->sentCc = (array) ($cc ?? []);
                return ['success' => true, 'message' => 'mock'];
            }
        };

        $mockFl = (object) [
            'id'               => 'fl-stage-test',
            'fl_number'        => 'FL-2026-8888',
            'type'             => 'Hazard Report',
            'date'             => '2026-12-10',
            'company_id'       => null,
            'detail_company'   => 'PT DemoMining',
            'area_location_id' => null,
            'detail_location'  => 'Pit A',
            'pja_id'           => 'pja-1',
            'created_by'       => 'maker-1',
            'status'           => 'On Review PJA',
        ];

        // Tahap 1: To PJA saja, CC kosong
        $controller->sendFlNotification($mockFl, 'submit_pja');
        $this->assertEquals(['demo.user49@example.com'], $controller->sentTo);
        $this->assertEquals([], $controller->sentCc);

        // Tahap 2: To Maker, CC Evaluator
        $controller->sendFlNotification($mockFl, 'pja_approve_open');
        $this->assertEquals(['demo.user48@example.com'], $controller->sentTo);
        $this->assertEquals(['demo.user60@example.com', 'demo.user61@example.com'], $controller->sentCc);

        $controller->sendFlNotification($mockFl, 'pja_approve_closed');
        $this->assertEquals(['demo.user48@example.com'], $controller->sentTo);
        $this->assertEquals(['demo.user60@example.com', 'demo.user61@example.com'], $controller->sentCc);

        // Penolakan ke maker: To Maker saja, CC kosong
        $controller->sendFlNotification($mockFl, 'return_maker');
        $this->assertEquals(['demo.user48@example.com'], $controller->sentTo);
        $this->assertEquals([], $controller->sentCc);

        $controller->sendFlNotification($mockFl, 'crs_not_followed_up');
        $this->assertEquals(['demo.user48@example.com'], $controller->sentTo);
        $this->assertEquals([], $controller->sentCc);

        // Penutupan oleh Evaluator: To Maker saja, CC kosong
        $controller->sendFlNotification($mockFl, 'crs_approve_closed');
        $this->assertEquals(['demo.user48@example.com'], $controller->sentTo);
        $this->assertEquals([], $controller->sentCc);
    }

    /**
     * Test 10 (TDD): FieldLeadershipApprovalApiController::getCrsEmails() mengabaikan
     * user nonaktif (is_active = 0) dan soft-deleted (deleted_at != null), serta mencakup
     * role system_admin dan evaluator_crs.
     */
    public function test_approval_controller_crs_emails_excludes_inactive_and_deleted_users(): void
    {
        $schema = \Illuminate\Support\Facades\Schema::class;
        $db     = \Illuminate\Support\Facades\DB::class;

        if (!$schema::hasTable('users')) {
            $schema::create('users', function ($t) {
                $t->string('id')->primary();
                $t->string('name');
                $t->string('email')->nullable();
                $t->integer('is_active')->default(1);
                $t->timestamp('deleted_at')->nullable();
            });
        }
        if (!$schema::hasTable('aims_modules')) {
            $schema::create('aims_modules', function ($t) {
                $t->increments('id');
                $t->string('slug');
            });
        }
        if (!$schema::hasTable('aims_roles')) {
            $schema::create('aims_roles', function ($t) {
                $t->increments('id');
                $t->integer('module_id');
                $t->string('slug');
            });
        }
        if (!$schema::hasTable('aims_user_roles')) {
            $schema::create('aims_user_roles', function ($t) {
                $t->string('user_id');
                $t->integer('role_id');
            });
        }

        $modId      = $db::table('aims_modules')->insertGetId(['slug' => 'field-leadership']);
        $evalId     = $db::table('aims_roles')->insertGetId(['module_id' => $modId, 'slug' => 'evaluator_ohs']);
        $evalCrsId  = $db::table('aims_roles')->insertGetId(['module_id' => $modId, 'slug' => 'evaluator_crs']);
        $sysAdminId = $db::table('aims_roles')->insertGetId(['module_id' => $modId, 'slug' => 'system_admin']);

        $db::table('users')->insert([
            ['id' => 'u-t1-active', 'name' => 'Active Eval', 'email' => 'demo.user62@example.com', 'is_active' => 1, 'deleted_at' => null],
            ['id' => 'u-t1-inact', 'name' => 'Inactive Eval', 'email' => 'demo.user58@example.com', 'is_active' => 0, 'deleted_at' => null],
            ['id' => 'u-t1-del', 'name' => 'Deleted Eval', 'email' => 'demo.user63@example.com', 'is_active' => 1, 'deleted_at' => '2026-12-01 00:00:00'],
            ['id' => 'u-t1-crs', 'name' => 'Eval CRS', 'email' => 'demo.user56@example.com', 'is_active' => 1, 'deleted_at' => null],
            ['id' => 'u-t1-sys', 'name' => 'Sys Admin', 'email' => 'demo.user64@example.com', 'is_active' => 1, 'deleted_at' => null],
        ]);
        $db::table('aims_user_roles')->insert([
            ['user_id' => 'u-t1-active', 'role_id' => $evalId],
            ['user_id' => 'u-t1-inact', 'role_id' => $evalId],
            ['user_id' => 'u-t1-del', 'role_id' => $evalId],
            ['user_id' => 'u-t1-crs', 'role_id' => $evalCrsId],
            ['user_id' => 'u-t1-sys', 'role_id' => $sysAdminId],
        ]);

        $controller = new class extends FieldLeadershipApprovalApiController {
            public array $sentTo = [];

            protected function sendSimpleEmail($recipients, string $subject, string $body, bool $isHtml = true, $cc = null, $bcc = null, array $attachments = [], int $configId = 3): array
            {
                $this->sentTo = (array) $recipients;
                return ['success' => true, 'message' => 'mock'];
            }
        };

        $mockFl = (object) [
            'id'               => 'fl-1',
            'fl_number'        => 'FL-1',
            'type'             => 'Hazard Report',
            'date'             => '2026-12-10',
            'company_id'       => null,
            'detail_company'   => 'PT DemoMining',
            'area_location_id' => null,
            'detail_location'  => 'Pit',
            'pja_id'           => null,
            'created_by'       => null,
            'status'           => 'On Review CRS',
        ];

        $controller->sendFlNotification($mockFl, 'submit_crs');

        $this->assertContains('demo.user62@example.com', $controller->sentTo);
        $this->assertContains('demo.user56@example.com', $controller->sentTo);
        $this->assertContains('demo.user64@example.com', $controller->sentTo);
        $this->assertNotContains('demo.user58@example.com', $controller->sentTo);
        $this->assertNotContains('demo.user63@example.com', $controller->sentTo);
    }

    /**
     * Test 11 (TDD Task 2): Kondisi pengiriman notifikasi saat update mencakup resubmit dari Open (return),
     * Draft -> Publish, dan Closed -> On Review PJA, serta mengabaikan status tidak berubah atau Draft.
     */
    public function test_update_notification_condition_covers_resubmit_from_open_and_skips_unchanged_or_draft(): void
    {
        $controller = new class extends FieldLeadershipApiController {
            public function checkShouldNotify(string $prevPub, string $prevStatus, string $publish, string $effStatus): bool
            {
                return $this->shouldSendUpdateNotification($prevPub, $prevStatus, $publish, $effStatus);
            }
        };

        $this->assertTrue($controller->checkShouldNotify('Draft', 'Draft', 'Publish', 'On Review PJA'));
        $this->assertTrue($controller->checkShouldNotify('Publish', 'Open', 'Publish', 'On Review PJA'));
        $this->assertTrue($controller->checkShouldNotify('Publish', 'Open', 'Publish', 'On Review CRS'));
        $this->assertTrue($controller->checkShouldNotify('Publish', 'Closed', 'Publish', 'On Review PJA'));
        $this->assertFalse($controller->checkShouldNotify('Publish', 'On Review PJA', 'Publish', 'On Review PJA'));
        $this->assertFalse($controller->checkShouldNotify('Draft', 'Draft', 'Draft', 'Draft'));
        $this->assertFalse($controller->checkShouldNotify('Publish', 'Open', 'Draft', 'Draft'));
    }
}
