<?php

namespace Tests\Unit;

use Tests\TestCase;

class PicaBatchNotificationTest extends TestCase
{
    /**
     * Test 1: Template email batch digest PICA dapat dirender dengan benar.
     */
    public function test_pica_batch_digest_template_renders_successfully(): void
    {
        $mockData = [
            'batch_time' => '09:00',
            'pja_name'   => 'Budi Santoso',
            'area_name'  => 'Workshop Utama',
            'findings'   => [
                [
                    'identity_id'       => 'PICA-2026-0341',
                    'source_or_type'    => 'Inspeksi Bulanan K3',
                    'non_compliance'    => 'Kerusakan guard railing pada area tangga akses lantai 2 workshop, berisiko jatuh dari ketinggian.',
                    'corrective_action' => 'Perbaikan struktur railing dan pemasangan barikade sementara.',
                    'due_date'          => '23 Nov 2026',
                ],
                [
                    'identity_id'       => 'PICA-2026-0342',
                    'source_or_type'    => 'Monitoring Lingkungan Kerja',
                    'non_compliance'    => 'Ceceran oli pelumas di lantai area perbaikan engine unit heavy equipment, licin dan berisiko mencemari lingkungan.',
                    'corrective_action' => 'Pembersihan ceceran dengan absorbent, periksa kebocoran wadah, dan update safety sign.',
                    'due_date'          => '24 Nov 2026',
                ],
            ],
            'action_url'  => 'http://localhost/pica',
            'action_text' => 'Tinjau & Tindak Lanjuti di Sistem PICA',
        ];

        $this->assertTrue(view()->exists('emails.pica_batch_digest'), 'View emails.pica_batch_digest wajib ada.');

        $html = view('emails.pica_batch_digest', $mockData)->render();

        $this->assertNotEmpty($html);
        $this->assertStringContainsString('Halo Budi Santoso (PJA Workshop Utama)', $html);
        $this->assertStringContainsString('Daftar Temuan PICA (Batch 09:00)', $html);
        $this->assertStringContainsString('PICA-2026-0341 — Inspeksi Bulanan K3', $html);
        $this->assertStringContainsString('Kerusakan guard railing pada area tangga akses lantai 2 workshop', $html);
        $this->assertStringContainsString('Perbaikan struktur railing dan pemasangan barikade sementara', $html);
        $this->assertStringContainsString('23 Nov 2026', $html);
        $this->assertStringContainsString('Tinjau & Tindak Lanjuti di Sistem PICA', $html);
        $this->assertStringContainsString('Sistem PICA (Problem Identification and Corrective Action) - OHS Department', $html);
    }

    /**
     * Test 2: Console command pica:notify-batch dapat dijalankan dengan opsi dry-run.
     */
    public function test_pica_notify_batch_command_dry_run(): void
    {
        $this->artisan('pica:notify-batch', [
            '--batch'   => '09:00',
            '--dry-run' => true,
        ])->assertExitCode(0);
    }

    /**
     * Test 3: Console command pica:notify-batch dengan force dan dry-run menampilkan sample temuan.
     */
    public function test_pica_notify_batch_command_force_with_sample(): void
    {
        $this->artisan('pica:notify-batch', [
            '--batch'   => '09:00',
            '--force'   => true,
            '--dry-run' => true,
            '--pja'     => 'demo.user45@example.com',
        ])
        ->expectsOutputToContain('Menjalankan PICA Batch Digest Notification [09:00]')
        ->expectsOutputToContain('[DRY-RUN] Email gabungan siap dikirim via Azure Email Service ke To: [demo.user45@example.com]')
        ->assertExitCode(0);
    }

    /**
     * Test 4: Console command pica:notify-batch dengan opsi --sample menghasilkan subject dan format rekap PICA yang sesuai.
     */
    public function test_pica_notify_batch_command_sample_mode(): void
    {
        $this->artisan('pica:notify-batch', [
            '--batch'   => '09:00',
            '--sample'  => true,
            '--dry-run' => true,
            '--pja'     => 'demo.user21@example.com',
        ])
        ->expectsOutputToContain('Mode sample aktif: menggunakan data rekap sampel temuan PICA...')
        ->expectsOutputToContain('AIMS - PICA - Rekap Temuan PICA - Area Workshop Utama')
        ->assertExitCode(0);
    }
}
