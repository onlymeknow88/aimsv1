<?php

namespace App\Http\Controllers\Admin\Api;

use App\Helpers\ResponseFormatter;
use App\Http\Controllers\Controller;
use App\Models\AdminActivityLog;
use App\Models\Employee;
use App\Models\User;
use App\Services\CronJobService;
use App\Services\EmpDbSyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SyncEmpDbApiController extends Controller
{
    protected EmpDbSyncService $syncService;
    protected CronJobService   $cronService;

    public function __construct(EmpDbSyncService $syncService, CronJobService $cronService)
    {
        $this->syncService = $syncService;
        $this->cronService = $cronService;
    }

    /**
     * Get cron job status.
     */
    public function getCronStatus(): JsonResponse
    {
        try {
            $status = $this->cronService->getStatus();
            return ResponseFormatter::success($status, 'Status cron job berhasil diambil.');
        } catch (\Exception $e) {
            return ResponseFormatter::error('Gagal mengambil status cron job: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Install cron job to run daily at 01:00.
     */
    public function installCron(Request $request): JsonResponse
    {
        $request->validate([
            'app_path' => 'nullable|string|max:255',
            'php_bin'  => 'nullable|string|max:255',
        ]);

        try {
            $result = $this->cronService->install(
                customAppPath: $request->input('app_path'),
                customPhpBin:  $request->input('php_bin'),
            );
            return ResponseFormatter::success($result, 'Cron job jam 01:00 berhasil dipasang.');
        } catch (\Exception $e) {
            return ResponseFormatter::error('Gagal memasang cron job: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Uninstall cron job.
     */
    public function uninstallCron(): JsonResponse
    {
        try {
            $result = $this->cronService->uninstall();
            return ResponseFormatter::success($result, 'Cron job berhasil dinonaktifkan.');
        } catch (\Exception $e) {
            return ResponseFormatter::error('Gagal menonaktifkan cron job: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Get current sync configuration.
     */
    public function getConfig(): JsonResponse
    {
        try {
            $config = $this->syncService->getConfig();
            return ResponseFormatter::success($config, 'Konfigurasi sync EMPDB berhasil diambil.');
        } catch (\Exception $e) {
            return ResponseFormatter::error('Gagal mengambil konfigurasi: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Update sync configuration (sender, public_key, last_sync).
     */
    public function updateConfig(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'sender'     => 'required|string|max:100',
            'public_key' => 'required|string|max:255',
            'last_sync'  => 'required|string|max:100',
        ]);

        try {
            $this->syncService->updateConfig($validated);
            return ResponseFormatter::success($this->syncService->getConfig(), 'Konfigurasi sync EMPDB berhasil diperbarui.');
        } catch (\Exception $e) {
            return ResponseFormatter::error('Gagal memperbarui konfigurasi: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Trigger direct synchronization from EMPDB into users & employees tables.
     */
    public function triggerSync(Request $request): JsonResponse
    {
        // Berikan waktu eksekusi yang cukup untuk pemrosesan batch besar
        if (!ini_get('safe_mode')) {
            @set_time_limit(300);
            @ini_set('max_execution_time', '300');
            @ini_set('memory_limit', '512M');
        }

        $request->validate([
            'last_sync'  => 'nullable|string|max:100',
            'sender'     => 'nullable|string|max:100',
            'public_key' => 'nullable|string|max:255',
            'ccow'       => 'nullable|string|max:20',
        ]);

        try {
            $user = $request->user() ?? auth('admin')->user() ?? auth('web')->user();

            $result = $this->syncService->sync(
                lastSync:   $request->input('last_sync'),
                sender:     $request->input('sender'),
                publicKey:  $request->input('public_key'),
                adminUser:  $user,
                ccowFilter: $request->input('ccow'),
            );

            return ResponseFormatter::success($result, 'Direct sync ke tabel Users dan Employees AIMSv3 berhasil diselesaikan.');
        } catch (\Exception $e) {
            return ResponseFormatter::error('Sinkronisasi gagal: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Get recent sync execution logs from AdminActivityLog.
     */
    public function history(): JsonResponse
    {
        try {
            $logs = AdminActivityLog::whereIn('resource', ['SyncEmpDb', 'SyncEmpDbDirect', 'SyncEmpDbToAims'])
                ->latest()
                ->limit(20)
                ->get()
                ->map(fn($log) => [
                    'id'          => $log->id,
                    'admin_name'  => $log->admin_name ?? $log->admin_email ?? 'Admin',
                    'action'      => $log->action,
                    'description' => $log->description,
                    'data'        => $log->new_data,
                    'created_at'  => $log->created_at?->format('Y-m-d H:i:s'),
                ]);

            return ResponseFormatter::success($logs, 'Riwayat sinkronisasi berhasil diambil.');
        } catch (\Exception $e) {
            return ResponseFormatter::error('Gagal mengambil riwayat: ' . $e->getMessage(), 500);
        }
    }
}
