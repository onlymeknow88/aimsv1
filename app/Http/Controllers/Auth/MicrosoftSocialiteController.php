<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Office365;
use App\Models\User;
use App\Services\LoginLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Response;
use Laravel\Socialite\Facades\Socialite;

class MicrosoftSocialiteController extends Controller
{
    /**
     * Inject Azure config from office365s table into Socialite.
     * Redirect URI is built dynamically from APP_URL and must match
     * the redirect URI registered in Entra ID:
     * https://aims.example.com/auth/azure/callback
     */
    private function injectConfig(): void
    {
        $o365 = Office365::find((int) env('OFFICE365_CONFIG_ID', 4));

        config([
            'services.azure.client_id'     => $o365?->client_id,
            'services.azure.client_secret' => $o365?->client_secret,
            'services.azure.redirect'      => rtrim(config('app.url'), '/') . '/auth/azure/callback',
            'services.azure.tenant'        => $o365?->tenant_id,
        ]);
    }

    /**
     * Redirect to Microsoft Azure AD OAuth page.
     * Only available in production environment.
     */
    public function redirect(): RedirectResponse
    {
        if (! app()->environment('production')) {
            abort(403, 'Direct Microsoft SSO is only available in production. Use CMS handover flow on local.');
        }

        $this->injectConfig();

        if (! config('services.azure.client_id')) {
            return redirect()->route('login')
                ->withErrors(['email' => 'Microsoft SSO belum dikonfigurasi. Hubungi administrator.']);
        }

        return Socialite::driver('azure')->stateless()->redirect();
    }

    /**
     * Handle the Microsoft OAuth callback.
     * Only available in production environment.
     */
    public function callback(Request $request)
    {
        // ── Cek apakah callback ini berasal dari permintaan /getcode atau otorisasi Office 365 ──
        $state = (string) $request->query('state', '');
        $isOffice365Auth = str_starts_with($state, 'office365') || $request->session()->has('office365_auth_id');

        if ($isOffice365Auth) {
            $id = 3;
            if (preg_match('/^office365_(\d+)$/', $state, $matches)) {
                $id = (int) $matches[1];
            } else {
                $id = (int) $request->session()->pull('office365_auth_id', 3);
            }

            $redirectUri = $request->session()->pull('office365_auth_redirect_uri') ?: 'https://aims.example.com/auth/azure/callback';

            if ($request->has('error')) {
                $errorDesc = $request->query('error_description', $request->query('error'));
                \Illuminate\Support\Facades\Log::error("Office365 OAuth Callback Error: {$errorDesc}");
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

            try {
                $service = new \App\Services\AzureEmailService($id);
                $result  = $service->exchangeCodeForToken($code, $request->query('session_state'), $redirectUri);

                if ($result['success']) {
                    $config = Office365::find($id);
                    // Sinkronkan token ke ID pasangannya jika client_id sama
                    Office365::where('id', '!=', $id)->where('client_id', $config->client_id)->update([
                        'access_token'  => $config->access_token,
                        'refresh_token' => $config->refresh_token,
                        'expires_at'    => $config->expires_at,
                    ]);

                    return response()->view('office365_result', [
                        'success'    => true,
                        'message'    => "Token Office365 (ID: {$id}) berhasil diperbarui melalui callback Azure!",
                        'expires_at' => $config->expires_at,
                        'config_id'  => $id,
                    ]);
                }

                return response()->view('office365_result', [
                    'success' => false,
                    'message' => 'Gagal menukar code dengan token: ' . ($result['message'] ?? 'Unknown error'),
                ], 400);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::error("Office365 Callback Exception: " . $e->getMessage());
                return response()->view('office365_result', [
                    'success' => false,
                    'message' => 'Terjadi kesalahan sistem: ' . $e->getMessage(),
                ], 500);
            }
        }

        if (! app()->environment('production')) {
            abort(403, 'Direct Microsoft SSO is only available in production. Use CMS handover flow on local.');
        }

        $this->injectConfig();

        try {
            $azureUser = Socialite::driver('azure')->stateless()->user();
        } catch (\Exception $e) {
            return redirect()->route('login')
                ->withErrors(['email' => 'Login Microsoft gagal: ' . $e->getMessage()]);
        }

        // Try multiple email fields from Azure AD response
        $raw   = $azureUser->getRaw();
        $email = $raw['mail'] ?? $raw['userPrincipalName'] ?? $azureUser->getEmail() ?? null;

        if (! $email) {
            return redirect()->route('login')
                ->withErrors(['email' => 'Microsoft tidak mengembalikan alamat email. Pastikan akun Anda memiliki email terdaftar.']);
        }

        $user = User::where('email', $email)->first();

        if ($user) {
            if (! $user->is_active) {
                return redirect()->route('login')
                    ->withErrors(['email' => 'Akun Anda belum diaktifkan atau dinonaktifkan. Silakan hubungi administrator.']);
            }

            if ($user->hasResigned()) {
                $resignDate = $user->getResignDateFormatted();
                return redirect()->route('login')
                    ->withErrors(['email' => "Akun Anda tidak dapat digunakan untuk masuk karena masa kerja telah berakhir (Tanggal Resign: {$resignDate}). Silakan hubungi bagian HRD."]);
            }

            // Update Microsoft fields
            $user->update([
                'microsoft_id'    => $azureUser->getId(),
                'microsoft_token' => $azureUser->token,
                'azure_tenant_id' => $raw['tid'] ?? null,
            ]);

            Auth::login($user);
            $request->session()->regenerate();
            $request->session()->put('2fa_verified', true);

            LoginLogService::record('login_success', $request, $user, null, 'Microsoft');

            return redirect()->intended(route('dashboard', absolute: false));
        }

        // Email belum terdaftar di tabel users — tolak tanpa membuat akun baru
        return redirect()->route('login')
            ->withErrors(['email' => 'Email Microsoft Anda belum terdaftar. Hubungi administrator untuk didaftarkan.']);
    }
}
