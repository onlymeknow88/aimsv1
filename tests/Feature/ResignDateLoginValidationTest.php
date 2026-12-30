<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class ResignDateLoginValidationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_user_without_resign_date_can_login_normally()
    {
        $user = User::create([
            'id'        => (string) Str::uuid(),
            'name'      => 'Active Employee User',
            'email'     => 'demo.user34@example.com', // Domain demomining.com langsung login ke dashboard
            'password'  => Hash::make('demo-password'),
            'role'      => 'user',
            'is_active' => true,
        ]);

        Employee::create([
            'id'              => (string) Str::uuid(),
            'user_id'         => $user->id,
            'name'            => 'Active Employee User',
            'number'          => 'EMP-ACTIVE-01',
            'employee_status' => 'Active',
            'resign_date'     => null,
        ]);

        $response = $this->post('/login', [
            'email'    => 'demo.user34@example.com',
            'password' => 'password123',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_user_with_future_resign_date_can_still_login()
    {
        $user = User::create([
            'id'        => (string) Str::uuid(),
            'name'      => 'Future Resign User',
            'email'     => 'demo.user35@example.com',
            'password'  => Hash::make('demo-password'),
            'role'      => 'user',
            'is_active' => true,
        ]);

        Employee::create([
            'id'              => (string) Str::uuid(),
            'user_id'         => $user->id,
            'name'            => 'Future Resign User',
            'number'          => 'EMP-FUTURE-01',
            'employee_status' => 'Active',
            'resign_date'     => now()->addDays(30)->toDateString(), // 30 hari ke depan
        ]);

        $response = $this->post('/login', [
            'email'    => 'demo.user35@example.com',
            'password' => 'password123',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_user_with_past_resign_date_cannot_login()
    {
        $user = User::create([
            'id'        => (string) Str::uuid(),
            'name'      => 'Resigned Employee User',
            'email'     => 'demo.user36@example.com',
            'password'  => Hash::make('demo-password'),
            'role'      => 'user',
            'is_active' => true,
        ]);

        Employee::create([
            'id'              => (string) Str::uuid(),
            'user_id'         => $user->id,
            'name'            => 'Resigned Employee User',
            'number'          => 'EMP-RESIGNED-01',
            'employee_status' => 'Inactive',
            'resign_date'     => now()->subDay()->toDateString(), // Kemarin
        ]);

        $response = $this->post('/login', [
            'email'    => 'demo.user36@example.com',
            'password' => 'password123',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();

        // Pesan error menyebutkan resign date
        $errorMessage = session('errors')->first('email');
        $this->assertStringContainsString('Resign', $errorMessage);
    }

    public function test_resigned_user_cannot_request_otp()
    {
        $user = User::create([
            'id'        => (string) Str::uuid(),
            'name'      => 'Resigned OTP User',
            'email'     => 'demo.user37@example.com',
            'password'  => Hash::make('demo-password'),
            'role'      => 'user',
            'is_active' => true,
        ]);

        Employee::create([
            'id'              => (string) Str::uuid(),
            'user_id'         => $user->id,
            'name'            => 'Resigned OTP User',
            'number'          => 'EMP-RESIGNED-02',
            'employee_status' => 'Inactive',
            'resign_date'     => now()->subDays(5)->toDateString(),
        ]);

        $response = $this->postJson('/otp/send', [
            'email' => 'demo.user37@example.com',
        ]);

        $response->assertStatus(403);
        $this->assertStringContainsString('Resign', $response->json('meta.message'));
    }

    public function test_resigned_admin_cannot_login_to_backoffice()
    {
        $admin = User::create([
            'id'        => (string) Str::uuid(),
            'name'      => 'Resigned Admin User',
            'email'     => 'demo.user38@example.com',
            'password'  => Hash::make('demo-password'),
            'role'      => 'super_admin',
            'is_active' => true,
        ]);

        Employee::create([
            'id'              => (string) Str::uuid(),
            'user_id'         => $admin->id,
            'name'            => 'Resigned Admin User',
            'number'          => 'EMP-ADMIN-RESIGNED',
            'employee_status' => 'Inactive',
            'resign_date'     => now()->subDays(2)->toDateString(),
        ]);

        $response = $this->post('/admin/login', [
            'email'    => 'demo.user38@example.com',
            'password' => 'password123',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest('admin');

        $errorMessage = session('errors')->first('email');
        $this->assertStringContainsString('Resign', $errorMessage);
    }
}
