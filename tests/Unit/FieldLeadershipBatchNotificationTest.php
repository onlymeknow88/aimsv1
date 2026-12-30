<?php

namespace Tests\Unit;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class FieldLeadershipBatchNotificationTest extends TestCase
{
    /**
     * Test 1: Template email batch digest Field Leadership dapat dirender dengan benar.
     */
    public function test_fl_batch_digest_template_renders_successfully(): void
    {
        $mockData = [
            'batch_time' => '12:00',
            'pja_name'   => 'Ahmad Fauzi',
            'area_name'  => 'Hauling Road KM 15',
            'findings'   => [
                [
                    'fl_number' => 'FL-2026-0412',
                    'type'      => 'Plan Task Observation (PTO)',
                    'category'  => 'Tindakan Tidak Aman (TTA) & Kesesuaian Prosedur',
                    'condition' => 'Operator excavator tidak mengenakan seatbelt saat beroperasi di area loading point.',
                    'due_date'  => '22 Nov 2026',
                ],
                [
                    'fl_number' => 'FL-2026-0413',
                    'type'      => 'Take Time Talk (TTT)',
                    'category'  => 'Kondisi Tidak Aman (KTA)',
                    'condition' => 'Penerangan terbatas di jalur persimpangan area dumping saat shift malam.',
                    'due_date'  => '23 Nov 2026',
                ],
                [
                    'fl_number' => 'FL-2026-0414',
                    'type'      => 'Hazard Report (HR)',
                    'category'  => 'Kondisi Tidak Aman (KTA)',
                    'condition' => 'Terdapat lubang (pothole) cukup dalam di bahu jalan hauling KM 15.2 yang membahayakan unit sarana.',
                    'due_date'  => '22 Nov 2026',
                ],
            ],
            'action_url'  => 'http://localhost/field-leadership',
            'action_text' => 'Buka Dokumen di AIMS',
        ];

        $this->assertTrue(view()->exists('emails.field_leadership_batch_digest'), 'View emails.field_leadership_batch_digest wajib ada.');

        $html = view('emails.field_leadership_batch_digest', $mockData)->render();

        $this->assertNotEmpty($html);
        $this->assertStringContainsString('Halo Ahmad Fauzi (PJA Area Hauling Road KM 15)', $html);
        $this->assertStringContainsString('Daftar Temuan Field Leadership (Batch 12:00)', $html);
        $this->assertStringContainsString('FL-2026-0412 — Plan Task Observation (PTO)', $html);
        $this->assertStringContainsString('Tindakan Tidak Aman (TTA)', $html);
        $this->assertStringContainsString('Operator excavator tidak mengenakan seatbelt', $html);
        $this->assertStringContainsString('22 Nov 2026', $html);
        $this->assertStringContainsString('Buka Dokumen di AIMS', $html);
    }

    /**
     * Test 2: Console command fl:notify-batch dapat dijalankan dengan opsi dry-run.
     */
    public function test_fl_notify_batch_command_dry_run(): void
    {
        $this->artisan('fl:notify-batch', [
            '--batch'   => '12:00',
            '--dry-run' => true,
        ])->assertExitCode(0);
    }

    /**
     * Test 3: Console command fl:notify-batch dengan force dan dry-run menampilkan sample temuan.
     */
    public function test_fl_notify_batch_command_force_with_sample(): void
    {
        $this->artisan('fl:notify-batch', [
            '--batch'   => '12:00',
            '--force'   => true,
            '--dry-run' => true,
            '--pja'     => 'demo.user45@example.com',
        ])
        ->expectsOutputToContain('Menjalankan Field Leadership Batch Digest [12:00]')
        ->expectsOutputToContain('[DRY-RUN] Email gabungan siap dikirim via Azure Email Service ke To: [demo.user45@example.com]')
        ->assertExitCode(0);
    }

    /**
     * Test 4: Console command fl:notify-batch dengan opsi --sample menghasilkan subject dan format rekap PTO, TTT, HR.
     */
    public function test_fl_notify_batch_command_sample_mode(): void
    {
        $this->artisan('fl:notify-batch', [
            '--batch'   => '12:00',
            '--sample'  => true,
            '--dry-run' => true,
            '--pja'     => 'demo.user45@example.com',
        ])
        ->expectsOutputToContain('Mode sample aktif: menggunakan data rekap sampel temuan (PTO, TTT, HR)...')
        ->expectsOutputToContain('AIMS - Field Leadership - [Batch 12:00] Rekap Temuan PTO, TTT, HR - Area Hauling Road KM 15')
        ->assertExitCode(0);
    }

    /**
     * Test 5 (TDD): Batch scheduler menggunakan pja_id_new bila ada dan hanya memproses status On Review PJA.
     */
    public function test_fl_notify_batch_uses_reassigned_pja_and_skips_draft_or_closed(): void
    {
        Schema::create('users', function ($t) {
            $t->string('id')->primary();
            $t->string('name');
            $t->string('email')->nullable();
            $t->timestamp('deleted_at')->nullable();
        });
        Schema::create('area_managers', function ($t) {
            $t->string('id')->primary();
            $t->string('user_id');
            $t->timestamp('deleted_at')->nullable();
        });
        Schema::create('area_locations', function ($t) {
            $t->string('id')->primary();
            $t->string('name');
            $t->timestamp('deleted_at')->nullable();
        });
        Schema::create('field_leadership_categories', function ($t) {
            $t->string('id')->primary();
            $t->string('name');
        });
        Schema::create('field_leadership_kta_and_ttas', function ($t) {
            $t->string('id')->primary();
            $t->string('name');
        });
        Schema::create('field_leaderships', function ($t) {
            $t->string('id')->primary();
            $t->string('fl_number')->nullable();
            $t->string('type')->nullable();
            $t->date('date')->nullable();
            $t->string('status')->nullable();
            $t->string('area_location_id')->nullable();
            $t->string('pja_id')->nullable();
            $t->string('pja_id_new')->nullable();
            $t->timestamps();
        });
        Schema::create('field_leadership_risks', function ($t) {
            $t->string('id')->primary();
            $t->string('fl_id');
            $t->string('category_id')->nullable();
            $t->string('type_id')->nullable();
            $t->string('risk_condition')->nullable();
            $t->string('repair_action')->nullable();
            $t->date('due_date')->nullable();
            $t->string('status')->nullable();
            $t->timestamps();
        });

        DB::table('users')->insert([
            ['id' => 'u-old', 'name' => 'PJA Lama', 'email' => 'demo.user46@example.com'],
            ['id' => 'u-new', 'name' => 'PJA Baru', 'email' => 'demo.user47@example.com'],
        ]);
        DB::table('area_managers')->insert([
            ['id' => 'am-old', 'user_id' => 'u-old'],
            ['id' => 'am-new', 'user_id' => 'u-new'],
        ]);
        DB::table('area_locations')->insert(['id' => 'loc-1', 'name' => 'Pit Alpha']);

        DB::table('field_leaderships')->insert([
            [
                'id'               => 'fl-1',
                'fl_number'        => 'FL-001',
                'type'             => 'Planned Task Observation',
                'date'             => now()->toDateString(),
                'status'           => 'On Review PJA',
                'area_location_id' => 'loc-1',
                'pja_id'           => 'am-old',
                'pja_id_new'       => 'am-new',
                'created_at'       => now(),
                'updated_at'       => now(),
            ],
            [
                'id'               => 'fl-2',
                'fl_number'        => 'FL-002',
                'type'             => 'Hazard Report',
                'date'             => now()->toDateString(),
                'status'           => 'Draft',
                'area_location_id' => 'loc-1',
                'pja_id'           => 'am-old',
                'pja_id_new'       => null,
                'created_at'       => now(),
                'updated_at'       => now(),
            ],
            [
                'id'               => 'fl-3',
                'fl_number'        => 'FL-003',
                'type'             => 'Take Time Talk',
                'date'             => now()->toDateString(),
                'status'           => 'Closed',
                'area_location_id' => 'loc-1',
                'pja_id'           => 'am-old',
                'pja_id_new'       => null,
                'created_at'       => now(),
                'updated_at'       => now(),
            ],
        ]);
        DB::table('field_leadership_risks')->insert([
            ['id' => 'r-1', 'fl_id' => 'fl-1', 'risk_condition' => 'Temuan aktif', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 'r-2', 'fl_id' => 'fl-2', 'risk_condition' => 'Temuan draft', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 'r-3', 'fl_id' => 'fl-3', 'risk_condition' => 'Temuan closed', 'created_at' => now(), 'updated_at' => now()],
        ]);

        Log::spy();

        $this->artisan('fl:notify-batch', [
            '--batch'   => '12:00',
            '--dry-run' => true,
        ])
        ->expectsOutputToContain('To: [demo.user47@example.com]')
        ->doesntExpectOutputToContain('demo.user46@example.com')
        ->assertExitCode(0);

        Log::shouldHaveReceived('info')
            ->once()
            ->withArgs(function (string $message, array $context = []) {
                return str_contains($message, 'FL Batch Notification [DRY-RUN]')
                    && in_array('demo.user47@example.com', $context['to'] ?? [], true)
                    && in_array('FL-001', $context['fl_numbers'] ?? [], true);
            });
    }
}
