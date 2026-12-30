<?php

namespace App\Console\Commands;

use App\Models\Office365;
use App\Services\AzureEmailService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class RefreshOffice365TokenCommand extends Command
{
    protected $signature = 'office365:refresh-token {--config= : ID konfigurasi Office365 tertentu (opsional)}';
    protected $description = 'Perbarui access token Office365 menggunakan refresh token';

    public function handle(): int
    {
        $configId = $this->option('config');

        $query = Office365::query()->whereNotNull('refresh_token');
        if ($configId) {
            $query->where('id', $configId);
        }

        $configs = $query->get();

        if ($configs->isEmpty()) {
            $this->warn('Tidak ada konfigurasi Office365 dengan refresh token.');
            return Command::SUCCESS;
        }

        $now = Carbon::now()->toDateTimeString();
        $this->info("[{$now}] Memulai refresh token Office365...");

        $hasError = false;

        foreach ($configs as $config) {
            try {
                $service = new AzureEmailService($config->id);
                $result  = $service->refreshAccessToken();

                if ($result['success']) {
                    $expiresAt = $result['expires_at'] ?? 'N/A';
                    $msg = "Office365 ID {$config->id} berhasil di-refresh. Berlaku hingga: {$expiresAt}";
                    $this->info(" [OK] {$msg}");
                    Log::info($msg);
                } else {
                    $hasError = true;
                    $msg = "Office365 ID {$config->id} gagal di-refresh: " . ($result['message'] ?? 'Unknown error');
                    $this->error(" [FAIL] {$msg}");
                    Log::error($msg);
                }
            } catch (\Throwable $e) {
                $hasError = true;
                $msg = "Office365 ID {$config->id} exception: " . $e->getMessage();
                $this->error(" [ERR] {$msg}");
                Log::error($msg);
            }
        }

        return $hasError ? Command::FAILURE : Command::SUCCESS;
    }
}
