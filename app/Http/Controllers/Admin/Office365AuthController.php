<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Office365;
use App\Services\AzureEmailService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class Office365AuthController extends Controller
{
    /**
     * Tampilkan daftar konfigurasi Office365 dan status tokennya.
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
                'has_secret'    => !empty($c->client_secret),
                'has_token'     => !empty($c->access_token),
                'has_refresh'   => !empty($c->refresh_token),
                'expires_at'    => $c->expires_at ? Carbon::parse($c->expires_at)->toDateTimeString() : null,
                'is_valid'      => $isValid,
            ];
        });

        return response()->json([
            'status'  => 'success',
            'configs' => $configs,
        ]);
    }

    /**
     * Redirect admin ke halaman login & consent Microsoft OAuth untuk men-generate token baru.
     */
    public function authorizeO365(Request $request, $id = 3)
    {
        $config = Office365::find($id);
        if (!$config) {
            return response()->json(['status' => 'error', 'message' => "Office365 config ID {$id} tidak ditemukan."], 404);
        }

        // Manual hardcode callback resmi yang terdaftar di Azure Entra ID
        $redirectUri = 'https://aims.example.com/auth/azure/callback';
        $state       = 'office365_' . $config->id;

        // Pastikan di database juga terupdate
        if ($config->redirect_uri !== $redirectUri) {
            $config->redirect_uri = $redirectUri;
            $config->save();
        }

        session([
            'office365_auth_id'           => $config->id,
            'office365_auth_redirect_uri' => $redirectUri,
        ]);

        $service = new AzureEmailService($config->id);
        $authUrl = $service->getAuthorizationUrl($redirectUri, $state);

        return redirect()->away($authUrl);
    }

    /**
     * Menerima callback dari Microsoft OAuth setelah user login dan setuju (consent).
     */
    public function callback(Request $request)
    {
        if ($request->has('error')) {
            $errorDesc = $request->query('error_description', $request->query('error'));
            Log::error("Office365 OAuth Callback Error: {$errorDesc}");
            return response()->view('office365_result', [
                'success' => false,
                'message' => 'Login Microsoft Gagal: ' . $errorDesc,
            ], 400);
        }

        $code = $request->query('code');
        if (!$code) {
            return response()->view('office365_result', [
                'success' => false,
                'message' => 'Authorization code tidak ditemukan pada respon Microsoft.',
            ], 400);
        }

        $id = session('office365_auth_id', 3);
        $redirectUri = session('office365_auth_redirect_uri');

        try {
            $service = new AzureEmailService($id);
            $result  = $service->exchangeCodeForToken($code, $request->query('session_state'), $redirectUri);

            if ($result['success']) {
                $config = Office365::find($id);
                return response()->view('office365_result', [
                    'success'    => true,
                    'message'    => "Token Office365 (ID: {$id}) berhasil diperbarui dan disimpan!",
                    'expires_at' => $config->expires_at,
                    'config_id'  => $id,
                ]);
            }

            return response()->view('office365_result', [
                'success' => false,
                'message' => 'Gagal menukar code dengan token: ' . ($result['message'] ?? 'Unknown error'),
            ], 400);
        } catch (\Throwable $e) {
            Log::error("Office365 exchangeCodeForToken Exception: " . $e->getMessage());
            return response()->view('office365_result', [
                'success' => false,
                'message' => 'Terjadi kesalahan sistem: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Update client_secret atau kredensial lain dari Office365 config.
     */
    public function update(Request $request, $id)
    {
        $config = Office365::findOrFail($id);

        $validated = $request->validate([
            'client_id'     => 'nullable|string',
            'client_secret' => 'nullable|string',
            'tenant_id'     => 'nullable|string',
            'redirect_uri'  => 'nullable|string',
        ]);

        $config->update(array_filter($validated));

        return response()->json([
            'status'  => 'success',
            'message' => "Konfigurasi Office365 ID {$id} berhasil diperbarui.",
            'config'  => [
                'id'           => $config->id,
                'client_id'    => $config->client_id,
                'tenant_id'    => $config->tenant_id,
                'redirect_uri' => $config->redirect_uri,
            ],
        ]);
    }
}
