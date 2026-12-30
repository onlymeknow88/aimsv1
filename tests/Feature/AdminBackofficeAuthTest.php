<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminBackofficeAuthTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('aims_permissions');
        Schema::dropIfExists('aims_user_roles');
        Schema::dropIfExists('aims_roles');
        Schema::dropIfExists('aims_modules');
        Schema::dropIfExists('login_logs');
        Schema::dropIfExists('employees');
        Schema::dropIfExists('users');

        Schema::create('users', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->string('role')->default('user');
            $table->boolean('is_active')->default(true);
            $table->text('google2fa_secret')->nullable();
            $table->boolean('google2fa_enabled')->default(false);
            $table->text('two_factor_recovery_codes')->nullable();
            $table->string('email_otp')->nullable();
            $table->timestamp('email_otp_expires_at')->nullable();
            $table->rememberToken();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('employees', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id')->nullable();
            $table->string('name');
            $table->string('number')->nullable();
            $table->string('employee_status')->nullable();
            $table->date('resign_date')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('login_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id')->nullable();
            $table->string('user_email')->nullable();
            $table->string('user_name')->nullable();
            $table->string('event');
            $table->string('login_method')->nullable();
            $table->string('ip_address')->nullable();
            $table->text('user_agent')->nullable();
            $table->string('browser')->nullable();
            $table->string('os')->nullable();
            $table->string('device_type')->nullable();
            $table->string('session_id')->nullable();
            $table->string('failure_reason')->nullable();
            $table->timestamps();
        });

        Schema::create('aims_modules', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('slug')->unique();
            $table->string('name');
        });

        Schema::create('aims_roles', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('module_id');
            $table->string('slug');
            $table->string('name');
        });

        Schema::create('aims_user_roles', function (Blueprint $table) {
            $table->uuid('user_id');
            $table->uuid('role_id');
        });

        Schema::create('aims_permissions', function (Blueprint $table) {
            $table->uuid('role_id');
            $table->uuid('menu_id')->nullable();
            $table->boolean('can_view')->default(false);
        });
    }

    private function makeSuperAdmin(array $overrides = []): User
    {
        return User::create(array_merge([
            'id' => (string) Str::uuid(),
            'name' => 'Admin Test',
            'email' => 'admin@example.com',
            'password' => Hash::make('demo-password'),
            'role' => 'super_admin',
            'is_active' => true,
            'google2fa_enabled' => false,
        ], $overrides));
    }

    public function test_admin_login_locks_for_15_minutes_after_5_failed_attempts_and_resets(): void
    {
        $this->makeSuperAdmin();

        for ($i = 0; $i < 5; $i++) {
            $response = $this->post('/admin/login', [
                'email' => 'admin@example.com',
                'password' => 'wrong-password',
            ]);
            $response->assertSessionHasErrors('email');
        }

        // Attempt 6 within 15 minutes must be throttled even with correct password
        $this->travel(14)->minutes();
        $locked = $this->post('/admin/login', [
            'email' => 'admin@example.com',
            'password' => 'secret123',
        ]);
        $locked->assertSessionHasErrors('email');
        $this->assertGuest('admin');
        $this->assertFalse((bool) session('admin_2fa_pending'));

        // After 15 minutes lockout resets and valid login proceeds to 2FA challenge
        $this->travel(2)->minutes();
        $unlocked = $this->post('/admin/login', [
            'email' => 'admin@example.com',
            'password' => 'secret123',
        ]);
        $unlocked->assertRedirect(route('admin.two-factor.show'));
        $this->assertGuest('admin');
        $this->assertTrue((bool) session('admin_2fa_pending'));
    }

    public function test_admin_login_throttle_key_is_isolated_from_portal_login(): void
    {
        $this->makeSuperAdmin();

        $portalKey = 'admin@example.com|127.0.0.1';
        for ($i = 0; $i < 5; $i++) {
            RateLimiter::hit($portalKey, 900);
        }

        $response = $this->post('/admin/login', [
            'email' => 'admin@example.com',
            'password' => 'secret123',
        ]);

        $response->assertRedirect(route('admin.two-factor.show'));
        $this->assertTrue((bool) session('admin_2fa_pending'));
    }

    public function test_unauthorized_role_counts_toward_admin_login_lockout(): void
    {
        User::create([
            'id' => (string) Str::uuid(),
            'name' => 'Regular User',
            'email' => 'regular@example.com',
            'password' => Hash::make('demo-password'),
            'role' => 'user',
            'is_active' => true,
        ]);

        for ($i = 0; $i < 5; $i++) {
            $response = $this->post('/admin/login', [
                'email' => 'regular@example.com',
                'password' => 'secret123',
            ]);
            $response->assertSessionHasErrors('email');
            $this->assertGuest('admin');
        }

        $locked = $this->post('/admin/login', [
            'email' => 'regular@example.com',
            'password' => 'secret123',
        ]);
        $locked->assertSessionHasErrors('email');
        $this->assertStringContainsString('15', session('errors')->first('email'));
    }

    public function test_challenge_page_redirects_to_admin_login_without_pending_session(): void
    {
        $response = $this->get(route('admin.two-factor.show'));

        $response->assertRedirect(route('admin.login'));
    }

    public function test_login_always_sends_email_otp_even_when_totp_enabled(): void
    {
        $admin = $this->makeSuperAdmin([
            'google2fa_enabled' => true,
            'google2fa_secret' => 'JBSWY3DPEHPK3PXP',
        ]);

        $login = $this->post('/admin/login', [
            'email' => $admin->email,
            'password' => 'secret123',
        ]);

        $login->assertRedirect(route('admin.two-factor.show'));
        $admin->refresh();
        $this->assertNotNull($admin->email_otp);
        $this->assertNotNull($admin->email_otp_expires_at);
        $this->assertTrue(now()->isBefore($admin->email_otp_expires_at));

        $page = $this->get(route('admin.two-factor.show'));
        $page->assertOk();
        $page->assertInertia(fn ($inertia) => $inertia
            ->component('Admin/TwoFactorChallenge/Index')
            ->missing('hasTotpEnabled')
            ->where('otpSent', true)
        );
    }

    public function test_login_fails_and_does_not_start_2fa_session_when_otp_email_fails(): void
    {
        $admin = $this->makeSuperAdmin(['google2fa_enabled' => false]);

        $mock = \Mockery::mock(\App\Http\Controllers\Admin\AdminTwoFactorController::class)->makePartial();
        $mock->shouldAllowMockingProtectedMethods()
            ->shouldReceive('sendSimpleEmail')
            ->once()
            ->andReturn(['success' => false, 'message' => 'SMTP unavailable']);
        $this->app->instance(\App\Http\Controllers\Admin\AdminTwoFactorController::class, $mock);

        $response = $this->post('/admin/login', [
            'email' => $admin->email,
            'password' => 'secret123',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest('admin');
        $this->assertFalse((bool) session('admin_2fa_pending'));
        $this->assertFalse((bool) session('admin_2fa_otp_sent'));
    }

    public function test_admin_totp_endpoint_is_not_available(): void
    {
        $admin = $this->makeSuperAdmin([
            'google2fa_enabled' => true,
            'google2fa_secret' => 'JBSWY3DPEHPK3PXP',
        ]);

        $response = $this->withSession([
            'admin_2fa_pending' => true,
            'admin_2fa_user_id' => $admin->id,
        ])->post('/admin/two-factor-challenge/totp', [
            'code' => '123456',
        ]);

        $response->assertNotFound();
    }

    public function test_valid_email_otp_authenticates_admin_guard_and_redirects_to_dashboard(): void
    {
        $admin = $this->makeSuperAdmin([
            'email_otp' => Hash::make('demo-password'),
            'email_otp_expires_at' => now()->addMinutes(5),
        ]);

        $response = $this->withSession([
            'admin_2fa_pending' => true,
            'admin_2fa_user_id' => $admin->id,
        ])->post('/admin/two-factor-challenge/otp', [
            'code' => '654321',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin, 'admin');
        $this->assertFalse((bool) session('admin_2fa_pending'));

        $admin->refresh();
        $this->assertNull($admin->email_otp);
        $this->assertNull($admin->email_otp_expires_at);
    }

    public function test_expired_email_otp_is_rejected(): void
    {
        $admin = $this->makeSuperAdmin([
            'email_otp' => Hash::make('demo-password'),
            'email_otp_expires_at' => now()->subMinute(),
        ]);

        $response = $this->withSession([
            'admin_2fa_pending' => true,
            'admin_2fa_user_id' => $admin->id,
        ])->post('/admin/two-factor-challenge/otp', [
            'code' => '654321',
        ]);

        $response->assertSessionHasErrors('code');
        $this->assertGuest('admin');
    }

    public function test_invalid_email_otp_locks_for_15_minutes_after_5_attempts(): void
    {
        $admin = $this->makeSuperAdmin([
            'email_otp' => Hash::make('demo-password'),
            'email_otp_expires_at' => now()->addMinutes(5),
        ]);

        for ($i = 0; $i < 5; $i++) {
            $res = $this->withSession([
                'admin_2fa_pending' => true,
                'admin_2fa_user_id' => $admin->id,
            ])->post('/admin/two-factor-challenge/otp', [
                'code' => '000000',
            ]);
            $res->assertSessionHasErrors('code');
        }

        // Even valid code is blocked during 15-minute lockout
        $this->travel(14)->minutes();
        $locked = $this->withSession([
            'admin_2fa_pending' => true,
            'admin_2fa_user_id' => $admin->id,
        ])->post('/admin/two-factor-challenge/otp', [
            'code' => '654321',
        ]);
        $locked->assertSessionHasErrors('code');
        $this->assertGuest('admin');
    }

    public function test_resend_otp_enforces_cooldown_limit(): void
    {
        $admin = $this->makeSuperAdmin(['google2fa_enabled' => true]);

        for ($i = 0; $i < 3; $i++) {
            $res = $this->withSession([
                'admin_2fa_pending' => true,
                'admin_2fa_user_id' => $admin->id,
            ])->post('/admin/two-factor-challenge/send-otp');
            $res->assertSessionHas('otp_sent', true);
        }

        $throttled = $this->withSession([
            'admin_2fa_pending' => true,
            'admin_2fa_user_id' => $admin->id,
        ])->post('/admin/two-factor-challenge/send-otp');
        $throttled->assertSessionHasErrors('resend');
    }

    public function test_verify_otp_redirects_to_admin_login_without_pending_session(): void
    {
        $response = $this->post('/admin/two-factor-challenge/otp', [
            'code' => '654321',
        ]);

        $response->assertRedirect(route('admin.login'));
    }

    public function test_send_otp_redirects_to_admin_login_without_pending_session(): void
    {
        $response = $this->post('/admin/two-factor-challenge/send-otp');

        $response->assertRedirect(route('admin.login'));
    }

    public function test_verify_otp_rejects_inactive_user_and_clears_pending_session(): void
    {
        $admin = $this->makeSuperAdmin([
            'is_active' => false,
            'email_otp' => Hash::make('demo-password'),
            'email_otp_expires_at' => now()->addMinutes(5),
        ]);

        $response = $this->withSession([
            'admin_2fa_pending' => true,
            'admin_2fa_user_id' => $admin->id,
            'admin_2fa_otp_sent' => true,
        ])->post('/admin/two-factor-challenge/otp', [
            'code' => '654321',
        ]);

        $response->assertRedirect(route('admin.login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest('admin');
        $this->assertFalse((bool) session('admin_2fa_pending'));
    }

    public function test_verify_otp_rejects_resigned_user_and_clears_pending_session(): void
    {
        $admin = $this->makeSuperAdmin([
            'email_otp' => Hash::make('demo-password'),
            'email_otp_expires_at' => now()->addMinutes(5),
        ]);
        \Illuminate\Support\Facades\DB::table('employees')->insert([
            'id' => (string) Str::uuid(),
            'user_id' => $admin->id,
            'name' => 'Admin Resigned',
            'resign_date' => now()->subDay()->toDateString(),
        ]);

        $response = $this->withSession([
            'admin_2fa_pending' => true,
            'admin_2fa_user_id' => $admin->id,
            'admin_2fa_otp_sent' => true,
        ])->post('/admin/two-factor-challenge/otp', [
            'code' => '654321',
        ]);

        $response->assertRedirect(route('admin.login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest('admin');
        $this->assertFalse((bool) session('admin_2fa_pending'));
    }

    public function test_send_otp_rejects_inactive_user_and_clears_pending_session(): void
    {
        $admin = $this->makeSuperAdmin(['is_active' => false]);

        $response = $this->withSession([
            'admin_2fa_pending' => true,
            'admin_2fa_user_id' => $admin->id,
            'admin_2fa_otp_sent' => true,
        ])->post('/admin/two-factor-challenge/send-otp');

        $response->assertRedirect(route('admin.login'));
        $response->assertSessionHasErrors('email');
        $this->assertFalse((bool) session('admin_2fa_pending'));
        $admin->refresh();
        $this->assertNull($admin->email_otp);
    }

    public function test_send_otp_rejects_resigned_user_and_clears_pending_session(): void
    {
        $admin = $this->makeSuperAdmin();
        \Illuminate\Support\Facades\DB::table('employees')->insert([
            'id' => (string) Str::uuid(),
            'user_id' => $admin->id,
            'name' => 'Admin Resigned',
            'resign_date' => now()->subDay()->toDateString(),
        ]);

        $response = $this->withSession([
            'admin_2fa_pending' => true,
            'admin_2fa_user_id' => $admin->id,
            'admin_2fa_otp_sent' => true,
        ])->post('/admin/two-factor-challenge/send-otp');

        $response->assertRedirect(route('admin.login'));
        $response->assertSessionHasErrors('email');
        $this->assertFalse((bool) session('admin_2fa_pending'));
        $admin->refresh();
        $this->assertNull($admin->email_otp);
    }

    public function test_send_otp_returns_error_when_otp_email_fails(): void
    {
        $admin = $this->makeSuperAdmin();

        $mock = \Mockery::mock(\App\Http\Controllers\Admin\AdminTwoFactorController::class)->makePartial();
        $mock->shouldAllowMockingProtectedMethods()
            ->shouldReceive('sendSimpleEmail')
            ->once()
            ->andReturn(['success' => false, 'message' => 'SMTP unavailable']);
        $this->app->instance(\App\Http\Controllers\Admin\AdminTwoFactorController::class, $mock);

        $response = $this->withSession([
            'admin_2fa_pending' => true,
            'admin_2fa_user_id' => $admin->id,
            'admin_2fa_otp_sent' => false,
        ])->post('/admin/two-factor-challenge/send-otp');

        $response->assertSessionHasErrors('resend');
        $this->assertFalse((bool) session('otp_sent'));
        $this->assertFalse((bool) session('admin_2fa_otp_sent'));
    }
}
