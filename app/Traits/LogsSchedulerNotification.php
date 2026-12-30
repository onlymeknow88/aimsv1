<?php

namespace App\Traits;

use Illuminate\Support\Facades\Log;

trait LogsSchedulerNotification
{
    /**
     * Catat aktivitas eksekusi scheduler notifikasi ke storage/logs/scheduler-notifications.log.
     */
    protected function logSchedulerActivity(string $module, string $status, string $batch, array $context = []): void
    {
        $logger = Log::build([
            'driver' => 'single',
            'path'   => storage_path('logs/scheduler-notifications.log'),
        ]);

        $logger?->info("[{$module}] [{$status}] [Batch {$batch}]", array_merge([
            'module' => $module,
            'status' => $status,
            'batch'  => $batch,
        ], $context));
    }
}
