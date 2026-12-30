<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CronJobService
{
    const CRON_TAG = '# AIMS_SYNC_EMPDB';
    const CRON_TAG_O365 = '# AIMS_REFRESH_O365';

    /**
     * Detect current server operating system and platform.
     */
    public function detectPlatform(): array
    {
        $isAzure = !empty(env('WEBSITE_SITE_NAME')) || is_dir('/home/site');
        $osFamily = PHP_OS_FAMILY; // 'Darwin' on macOS, 'Linux' on Linux/Azure

        $name = 'Linux';
        if ($osFamily === 'Darwin') {
            $name = 'macOS Staging (Lokal)';
        } elseif ($isAzure) {
            $name = 'Linux Azure Web Apps (Production)';
        } else {
            $name = "Linux ({$osFamily})";
        }

        return [
            'os_family' => $osFamily,
            'is_azure'  => $isAzure,
            'name'      => $name,
        ];
    }

    /**
     * Resolve PHP executable binary path (must be CLI php, never php-fpm).
     */
    public function resolvePhpBinary(): string
    {
        // 1. Cek konfigurasi kustom di app_settings jika diisi admin
        $custom = DB::table('app_settings')->where('id', 'sync_empdb_cron_php')->value('val')
            ?: DB::table('app_settings')->where('id', 'office365_cron_php')->value('val');
        if (!empty($custom)) {
            return trim($custom);
        }

        // 2. Di Azure Web Apps Linux / Production Linux, utamakan binary path absolut
        $platform = $this->detectPlatform();
        if ($platform['is_azure']) {
            if (@is_executable('/usr/local/bin/php')) {
                return '/usr/local/bin/php';
            }
            if (@is_executable('/usr/bin/php')) {
                return '/usr/bin/php';
            }
            return '/usr/local/bin/php';
        }

        // 3. Di macOS / local: jika PHP_BINARY mengarah ke php-fpm, konversi ke CLI binary
        if (defined('PHP_BINARY') && !empty(PHP_BINARY)) {
            $bin = PHP_BINARY;
            if (str_contains($bin, 'php-fpm')) {
                // misal: /usr/local/Cellar/php@8.3/8.3.32/sbin/php-fpm -> /usr/local/Cellar/php@8.3/8.3.32/bin/php
                $cliCandidate = str_replace(['/sbin/php-fpm', 'sbin/php-fpm', 'php-fpm'], ['/bin/php', 'bin/php', 'php'], $bin);
                if (@is_executable($cliCandidate)) {
                    return $cliCandidate;
                }
            } elseif (@is_executable($bin)) {
                return $bin;
            }
        }

        $candidates = [
            '/usr/local/bin/php',
            '/usr/bin/php',
            '/opt/homebrew/bin/php',
            '/bin/php',
        ];

        foreach ($candidates as $bin) {
            if (@is_executable($bin)) {
                return $bin;
            }
        }

        return 'php';
    }

    /**
     * Resolve application root folder path.
     * In Azure Linux: default to /home/site/wwwroot/aimsv3 (or configured path).
     */
    public function resolveAppPath(): string
    {
        // 1. Cek konfigurasi kustom di app_settings
        $custom = DB::table('app_settings')->where('id', 'sync_empdb_cron_path')->value('val')
            ?: DB::table('app_settings')->where('id', 'office365_cron_path')->value('val');
        if (!empty($custom)) {
            return trim($custom);
        }

        // 2. Jika di Azure Web Apps, arahkan ke folder deployment
        $platform = $this->detectPlatform();
        if ($platform['is_azure']) {
            return '/home/site/wwwroot/aimsv3';
        }

        return base_path();
    }

    /**
     * Build the standard cronjob line to run every day at 01:00.
     */
    public function buildCronLine(?string $customAppPath = null, ?string $customPhpBin = null): string
    {
        $phpBin   = $customPhpBin ?: $this->resolvePhpBinary();
        $appPath  = $customAppPath ?: $this->resolveAppPath();
        $logPath  = "{$appPath}/storage/logs/cron-empdb.log";
        $tag      = self::CRON_TAG;

        return "0 1 * * * cd {$appPath} && {$phpBin} artisan empdb:sync >> {$logPath} 2>&1 {$tag}";
    }

    /**
     * Read the raw crontab output of current system user.
     */
    public function readRawCrontab(): string
    {
        $output = [];
        $returnVar = 0;
        @exec('crontab -l 2>/dev/null', $output, $returnVar);

        return implode("\n", $output);
    }

    /**
     * Write raw string into user's crontab.
     */
    public function writeRawCrontab(string $content): bool
    {
        // Pastikan PATH crontab menyertakan /usr/local/bin agar binary php selalu ditemukan di Linux/Azure
        $lines = array_filter(array_map('trim', explode("\n", $content)));
        $hasPath = false;
        foreach ($lines as $line) {
            if (str_starts_with($line, 'PATH=')) {
                $hasPath = true;
                break;
            }
        }

        if (!$hasPath) {
            array_unshift($lines, 'PATH=/usr/local/bin:/usr/bin:/bin');
        }

        $formattedContent = implode("\n", $lines) . "\n";

        $tmpFile = tempnam(sys_get_temp_dir(), 'aims_cron_');
        file_put_contents($tmpFile, $formattedContent);

        $output = [];
        $returnVar = 0;
        @exec("crontab " . escapeshellarg($tmpFile) . " 2>&1", $output, $returnVar);

        // Di Azure, startup.sh bisa memuat crontab sebagai root sementara PHP jalan
        // sebagai www-data. Muat juga untuk www-data agar status & job konsisten.
        if ($returnVar !== 0 && is_dir('/home/site') && $this->currentCrontabUser() !== 'www-data') {
            @exec("crontab -u www-data " . escapeshellarg($tmpFile) . " 2>&1", $output, $returnVar);
        }

        @unlink($tmpFile);

        // Di Azure Web Apps: simpan juga cadangan ke /home/site/crontab.txt agar persisten saat reboot container
        if (is_dir('/home/site')) {
            @file_put_contents('/home/site/crontab.txt', $formattedContent);
        }

        // Pastikan daemon cron hidup; kalau tidak, baris crontab tidak akan pernah jalan.
        if ($returnVar === 0) {
            $this->ensureCronDaemon();
        }

        return $returnVar === 0;
    }

    /**
     * User OS yang crontab-nya dibaca/ditulis aplikasi.
     */
    public function currentCrontabUser(): string
    {
        if (function_exists('posix_getpwuid') && function_exists('posix_geteuid')) {
            $user = @posix_getpwuid(posix_geteuid());

            return $user['name'] ?? 'unknown';
        }

        return get_current_user() ?: 'unknown';
    }

    /**
     * Cek apakah daemon cron sedang berjalan.
     */
    public function isCronDaemonRunning(): bool
    {
        if (PHP_OS_FAMILY === 'Darwin') {
            return false;
        }

        $output = [];
        $returnVar = 1;
        @exec('pgrep -x cron 2>/dev/null', $output, $returnVar);
        if ($returnVar === 0 && !empty($output)) {
            return true;
        }

        @exec('service cron status 2>/dev/null', $output, $returnVar);

        return $returnVar === 0;
    }

    /**
     * Nyalakan daemon cron bila belum berjalan (butuh root; diabaikan bila gagal).
     */
    public function ensureCronDaemon(): bool
    {
        if ($this->isCronDaemonRunning()) {
            return true;
        }

        $output = [];
        $returnVar = 1;
        @exec('service cron start 2>&1', $output, $returnVar);
        if ($returnVar !== 0) {
            @exec('cron 2>&1', $output, $returnVar);
        }

        return $this->isCronDaemonRunning();
    }

    /**
     * Calculate next run time at 01:00.
     */
    public function getNextRunTime(): string
    {
        $now = Carbon::now();
        $targetToday = $now->copy()->setTime(1, 0, 0);

        if ($now->greaterThanOrEqualTo($targetToday)) {
            $next = $targetToday->addDay();
        } else {
            $next = $targetToday;
        }

        return $next->translatedFormat('d F Y \p\u\k\u\l H:i:s');
    }

    /**
     * Get detailed status of the cron job.
     */
    public function getStatus(): array
    {
        $platform = $this->detectPlatform();
        $rawCrontab = $this->readRawCrontab();

        $isActive = str_contains($rawCrontab, self::CRON_TAG);
        $settingEnabled = DB::table('app_settings')->where('id', 'sync_empdb_cron_enabled')->value('val') === 'true';

        // Filter baris cron yang aktif
        $installedLine = null;
        if ($isActive) {
            foreach (explode("\n", $rawCrontab) as $line) {
                if (str_contains($line, self::CRON_TAG)) {
                    $installedLine = trim($line);
                    break;
                }
            }
        }

        return [
            'is_active'       => $isActive || $settingEnabled,
            'is_in_crontab'   => $isActive,
            'setting_enabled' => $settingEnabled,
            'app_path'        => $this->resolveAppPath(),
            'php_bin'         => $this->resolvePhpBinary(),
            'installed_line'  => $installedLine ?: $this->buildCronLine(),
            'schedule_human'  => 'Setiap hari pukul 01:00',
            'next_run_human'  => $this->getNextRunTime(),
            'platform'        => $platform,
            'cron_daemon_running' => $this->isCronDaemonRunning(),
            'crontab_user'    => $this->currentCrontabUser(),
            'log_file'        => $this->resolveAppPath() . '/storage/logs/cron-empdb.log',
        ];
    }

    /**
     * Install / enable cronjob at 01:00.
     */
    public function install(?string $customAppPath = null, ?string $customPhpBin = null): array
    {
        if ($customAppPath) {
            DB::table('app_settings')->updateOrInsert(
                ['id' => 'sync_empdb_cron_path'],
                ['name' => 'Sync Employee DB Cron App Path', 'val' => trim($customAppPath), 'updated_at' => now()]
            );
        }

        if ($customPhpBin) {
            DB::table('app_settings')->updateOrInsert(
                ['id' => 'sync_empdb_cron_php'],
                ['name' => 'Sync Employee DB Cron PHP Binary', 'val' => trim($customPhpBin), 'updated_at' => now()]
            );
        }

        $newLine = $this->buildCronLine($customAppPath, $customPhpBin);
        $rawCrontab = $this->readRawCrontab();

        // Bersihkan entri lama jika ada
        $cleanLines = [];
        foreach (explode("\n", $rawCrontab) as $line) {
            $trimmed = trim($line);
            if (!empty($trimmed) && !str_contains($trimmed, self::CRON_TAG)) {
                $cleanLines[] = $trimmed;
            }
        }

        $cleanLines[] = $newLine;
        $newContent = implode("\n", $cleanLines);

        $written = $this->writeRawCrontab($newContent);

        // Update status di app_settings
        DB::table('app_settings')->updateOrInsert(
            ['id' => 'sync_empdb_cron_enabled'],
            ['name' => 'Sync Employee DB Cron Active', 'val' => 'true', 'updated_at' => now()]
        );

        AdminActivityLogService::log(
            action: 'update',
            resource: 'SyncEmpDbCron',
            resourceId: null,
            description: "Mengaktifkan cron job otomatis jam 01:00 ({$newLine}).",
            newData: [
                'cron_line' => $newLine,
                'status'    => 'installed',
            ]
        );

        return [
            'success'   => true,
            'message'   => 'Cron job berhasil dipasang untuk berjalan setiap hari pukul 01:00.',
            'cron_line' => $newLine,
            'written'   => $written,
            'status'    => $this->getStatus(),
        ];
    }

    /**
     * Uninstall / disable cronjob.
     */
    public function uninstall(): array
    {
        $rawCrontab = $this->readRawCrontab();

        $cleanLines = [];
        foreach (explode("\n", $rawCrontab) as $line) {
            $trimmed = trim($line);
            if (!empty($trimmed) && !str_contains($trimmed, self::CRON_TAG)) {
                $cleanLines[] = $trimmed;
            }
        }

        $newContent = implode("\n", $cleanLines);
        $written = $this->writeRawCrontab($newContent);

        DB::table('app_settings')->updateOrInsert(
            ['id' => 'sync_empdb_cron_enabled'],
            ['name' => 'Sync Employee DB Cron Active', 'val' => 'false', 'updated_at' => now()]
        );

        AdminActivityLogService::log(
            action: 'update',
            resource: 'SyncEmpDbCron',
            resourceId: null,
            description: "Menonaktifkan cron job otomatis jam 01:00.",
            newData: [
                'status' => 'uninstalled',
            ]
        );

        return [
            'success' => true,
            'message' => 'Cron job berhasil dinonaktifkan.',
            'written' => $written,
            'status'  => $this->getStatus(),
        ];
    }

    /**
     * Build the cronjob line to refresh Office 365 token every 30 minutes.
     */
    public function buildO365CronLine(?string $customAppPath = null, ?string $customPhpBin = null, int $configId = 3): string
    {
        $phpBin   = $customPhpBin ?: $this->resolvePhpBinary();
        $appPath  = $customAppPath ?: $this->resolveAppPath();
        $logPath  = "{$appPath}/storage/logs/cron-office365.log";
        $tag      = self::CRON_TAG_O365;

        return "*/30 * * * * cd {$appPath} && {$phpBin} artisan office365:refresh-token --config={$configId} >> {$logPath} 2>&1 {$tag}";
    }

    /**
     * Get detailed status of the Office 365 token refresh cron job.
     */
    public function getO365Status(int $configId = 3): array
    {
        $platform   = $this->detectPlatform();
        $rawCrontab = $this->readRawCrontab();

        $isInCrontab    = str_contains($rawCrontab, self::CRON_TAG_O365);
        $settingVal     = DB::table('app_settings')->where('id', 'office365_cron_enabled')->value('val');
        $settingEnabled = $settingVal !== 'false';

        $installedLine = null;
        if ($isInCrontab) {
            foreach (explode("\n", $rawCrontab) as $line) {
                if (str_contains($line, self::CRON_TAG_O365)) {
                    $installedLine = trim($line);
                    break;
                }
            }
        }

        $appPath = $this->resolveAppPath();
        $phpBin  = $this->resolvePhpBinary();
        $logPath = "{$appPath}/storage/logs/cron-office365.log";

        return [
            'is_active'       => $isInCrontab || $settingEnabled,
            'is_in_crontab'   => $isInCrontab,
            'setting_enabled' => $settingEnabled,
            'app_path'        => $appPath,
            'php_bin'         => $phpBin,
            'installed_line'  => $installedLine ?: $this->buildO365CronLine($appPath, $phpBin, $configId),
            'master_line'     => "* * * * * cd {$appPath} && {$phpBin} artisan schedule:run >> /dev/null 2>&1",
            'schedule_human'  => 'Setiap 30 menit',
            'platform'        => $platform,
            'cron_daemon_running' => $this->isCronDaemonRunning(),
            'crontab_user'    => $this->currentCrontabUser(),
            'log_file'        => $logPath,
        ];
    }

    /**
     * Install / enable Office 365 token refresh cronjob.
     */
    public function installO365(?string $customAppPath = null, ?string $customPhpBin = null, int $configId = 3): array
    {
        if ($customAppPath) {
            DB::table('app_settings')->updateOrInsert(
                ['id' => 'office365_cron_path'],
                ['name' => 'Office 365 Cron App Path', 'val' => trim($customAppPath), 'updated_at' => now()]
            );
        }

        if ($customPhpBin) {
            DB::table('app_settings')->updateOrInsert(
                ['id' => 'office365_cron_php'],
                ['name' => 'Office 365 Cron PHP Binary', 'val' => trim($customPhpBin), 'updated_at' => now()]
            );
        }

        $newLine    = $this->buildO365CronLine($customAppPath, $customPhpBin, $configId);
        $rawCrontab = $this->readRawCrontab();

        $cleanLines = [];
        foreach (explode("\n", $rawCrontab) as $line) {
            $trimmed = trim($line);
            if (!empty($trimmed) && !str_contains($trimmed, self::CRON_TAG_O365)) {
                $cleanLines[] = $trimmed;
            }
        }

        $cleanLines[] = $newLine;
        $newContent = implode("\n", $cleanLines);

        $written = $this->writeRawCrontab($newContent);

        DB::table('app_settings')->updateOrInsert(
            ['id' => 'office365_cron_enabled'],
            ['name' => 'Office 365 Token Refresh Cron Active', 'val' => 'true', 'updated_at' => now()]
        );

        return [
            'success'   => true,
            'message'   => $written
                ? 'Cron job Office 365 berhasil dipasang untuk berjalan setiap 30 menit.'
                : 'Konfigurasi tersimpan, tetapi gagal memuat crontab. Jalankan ulang startup.sh atau cek izin user cron di server.',
            'cron_line' => $newLine,
            'written'   => $written,
            'status'    => $this->getO365Status($configId),
        ];
    }

    /**
     * Uninstall / disable Office 365 token refresh cronjob.
     */
    public function uninstallO365(int $configId = 3): array
    {
        $rawCrontab = $this->readRawCrontab();

        $cleanLines = [];
        foreach (explode("\n", $rawCrontab) as $line) {
            $trimmed = trim($line);
            if (!empty($trimmed) && !str_contains($trimmed, self::CRON_TAG_O365)) {
                $cleanLines[] = $trimmed;
            }
        }

        $newContent = implode("\n", $cleanLines);
        $written    = $this->writeRawCrontab($newContent);

        DB::table('app_settings')->updateOrInsert(
            ['id' => 'office365_cron_enabled'],
            ['name' => 'Office 365 Token Refresh Cron Active', 'val' => 'false', 'updated_at' => now()]
        );

        return [
            'success' => true,
            'message' => 'Cron job Office 365 berhasil dinonaktifkan.',
            'written' => $written,
            'status'  => $this->getO365Status($configId),
        ];
    }
}
