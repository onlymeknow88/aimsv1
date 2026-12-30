<?php

namespace Tests\Unit;

use Tests\TestCase;

class SchedulerNotificationLogTest extends TestCase
{
    public function test_fl_and_pica_batch_schedulers_write_activity_to_scheduler_notifications_log(): void
    {
        $logPath = storage_path('logs/scheduler-notifications.log');
        @unlink($logPath);

        $this->artisan('fl:notify-batch', [
            '--batch'   => '09:00',
            '--dry-run' => true,
        ])->assertExitCode(0);

        $this->artisan('pica:notify-batch', [
            '--batch'   => '09:00',
            '--sample'  => true,
            '--dry-run' => true,
            '--pja'     => 'demo.user77@example.com',
        ])->assertExitCode(0);

        $this->assertFileExists($logPath);
        $content = file_get_contents($logPath);

        $this->assertStringContainsString('[FIELD_LEADERSHIP] [SKIPPED] [Batch 09:00]', $content);
        $this->assertStringContainsString('[PICA] [DRY-RUN] [Batch 09:00]', $content);
        $this->assertStringContainsString('demo.user77@example.com', $content);
    }
}
