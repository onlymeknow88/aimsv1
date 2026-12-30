<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\ResponseFormatter;
use App\Http\Controllers\Controller;
use App\Models\Office365;
use App\Services\AzureEmailService;
use App\Services\CronJobService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;

class Office365SettingController extends Controller
{
    protected CronJobService $cronService;

    public function __construct(CronJobService $cronService)
    {
        $this->cronService = $cronService;
    }

    /**
     * Tampilkan halaman manajemen Office365 & Cronjob di Backoffice.
     */
    public function index()
    {
        $configs = Office365::all()->map(function ($c) {
            $isValid = !empty($c->access_token) && $c->expires_at && Carbon::now()->lt($c->expires_at);
            return [
                'id'            => $c->id,
                'client_id'     => $c->client_id,
                'tenant_id'     => $c->tenant_id,
                'redirect_uri'  => $c->redirect_uri,
                'client_secret' => $c->client_secret ? (substr($c->client_secret, 0, 6) . '...' . substr($c->client_secret, -4)) : '',
                'has_secret'    => !empty($c->client_secret),
                'has_token'     => !empty($c->access_token),
                'has_refresh'   => !empty($c->refresh_token),
                'expires_at'    => $c->expires_at ? Carbon::parse($c->expires_at)->toDateTimeString() : null,
                'is_valid'      => $isValid,
            ];
        });

        $cronStatus = $this->cronService->getO365Status(3);

        $logFile = storage_path('logs/cron-office365.log');
        $recentLogs = '';
        if (file_exists($logFile)) {
            $lines = file($logFile);
            $recentLogs = implode('', array_slice($lines, -50));
        }

        return Inertia::render('Admin/Office365/Index', [
            'configs'                => $configs,
            'recentLogs'             => $recentLogs,
            'cronStatus'             => $cronStatus,
            'cronCommand'            => $cronStatus['installed_line'],
            'masterSchedulerCommand' => $cronStatus['master_line'],
            'appPath'                => $cronStatus['app_path'],
            'phpBin'                 => $cronStatus['php_bin'],
        ]);
    }

    /**
     * Get cron job status via API.
     */
    public function getCronStatus()
    {
        return ResponseFormatter::success($this->cronService->getO365Status(3), 'Status cron job berhasil diambil.');
    }

    /**
     * Pasang / aktifkan cron job Office 365 di crontab Linux server.
     */
    public function installCron(Request $request)
    {
        $appPath = $request->input('app_path');
        $phpBin  = $request->input('php_bin');

        try {
            $result = $this->cronService->installO365($appPath, $phpBin, 3);
            return ResponseFormatter::success($result, 'Cron job Office 365 berhasil dipasang.');
        } catch (\Exception $e) {
            return ResponseFormatter::error('Gagal memasang cron job: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Nonaktifkan cron job Office 365 dari crontab.
     */
    public function uninstallCron()
    {
        try {
            $result = $this->cronService->uninstallO365(3);
            return ResponseFormatter::success($result, 'Cron job Office 365 berhasil dinonaktifkan.');
        } catch (\Exception $e) {
            return ResponseFormatter::error('Gagal menonaktifkan cron job: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Bersihkan log eksekusi cron job Office 365.
     */
    public function clearLog()
    {
        $logFile = storage_path('logs/cron-office365.log');
        if (file_exists($logFile)) {
            @file_put_contents($logFile, '');
        }

        return ResponseFormatter::success(null, 'Log eksekusi cron job berhasil dibersihkan.');
    }

    /**
     * Trigger refresh token manual dari tombol di UI.
     */
    public function refresh(Request $request, $id = 3)
    {
        try {
            $service = new AzureEmailService($id);
            $result  = $service->refreshAccessToken();

            if ($result['success']) {
                $config = Office365::find($id);
                return ResponseFormatter::success([
                    'id'         => $config->id,
                    'expires_at' => $config->expires_at,
                    'is_valid'   => true,
                ], 'Access token berhasil diperbarui!');
            }

            return ResponseFormatter::error($result['message'] ?? 'Gagal refresh token.', 400);
        } catch (\Throwable $e) {
            return ResponseFormatter::error('Error: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Update kredensial konfigurasi Office 365 (Client ID, Secret, Tenant ID, Redirect URI).
     */
    public function update(Request $request, $id = 3)
    {
        $config = Office365::findOrFail($id);

        $validated = $request->validate([
            'client_id'     => 'required|string',
            'client_secret' => 'nullable|string',
            'tenant_id'     => 'required|string',
            'redirect_uri'  => 'required|string',
        ]);

        $updateData = [
            'client_id'    => $validated['client_id'],
            'tenant_id'    => $validated['tenant_id'],
            'redirect_uri' => $validated['redirect_uri'],
        ];

        if (!empty($validated['client_secret']) && !str_contains($validated['client_secret'], '...')) {
            $updateData['client_secret'] = $validated['client_secret'];
        }

        $config->update($updateData);

        return ResponseFormatter::success($config, "Konfigurasi Office 365 ID {$id} berhasil disimpan.");
    }

    /**
     * Kirim email uji coba dari UI.
     */
    public function testEmail(Request $request, $id = 3)
    {
        $validated = $request->validate([
            'email' => 'required|email',
        ]);

        try {
            $service = new AzureEmailService($id);

            $html = '<div style="font-family: Arial, sans-serif; padding: 20px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px;">'
                . '<h3 style="color: #153B73; margin-top: 0;">Uji Coba Pengiriman Email AIMS Backoffice</h3>'
                . '<p>Halo,</p>'
                . '<p>Ini adalah email konfirmasi bahwa <strong>Office 365 Token & Mailer</strong> pada sistem AIMS telah berhasil dikonfigurasi dan aktif.</p>'
                . '<hr style="border: none; border-top: 1px solid #e2e8f0; margin: 16px 0;" />'
                . '<p style="font-size: 12px; color: #64748b;">Waktu Pengujian: ' . Carbon::now()->toDateTimeString() . '</p>'
                . '</div>';

            $result = $service->sendEmail([
                'to'          => $validated['email'],
                'subject'     => '[TEST] Konfirmasi Integrasi Office 365 AIMS (' . date('H:i') . ')',
                'body'        => $html,
                'is_html'     => true,
                'attachments' => [],
            ]);

            if ($result['success']) {
                return ResponseFormatter::success($result, 'Email uji coba berhasil dikirim ke ' . $validated['email']);
            }

            return ResponseFormatter::error($result['message'] ?? 'Gagal mengirim email.', 400);
        } catch (\Throwable $e) {
            return ResponseFormatter::error('Error: ' . $e->getMessage(), 500);
        }
    }
}
