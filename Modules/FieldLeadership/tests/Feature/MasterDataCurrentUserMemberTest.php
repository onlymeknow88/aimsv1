<?php

namespace Modules\FieldLeadership\tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class MasterDataCurrentUserMemberTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config([
            'database.default'                    => 'mysql',
            'database.connections.mysql.database' => 'new_aims_prod',
        ]);
        DB::purge('mysql');
        DB::connection('mysql')->beginTransaction();
    }

    protected function tearDown(): void
    {
        if (DB::connection('mysql')->transactionLevel() > 0) {
            DB::connection('mysql')->rollBack();
        }
        parent::tearDown();
    }

    public function test_master_data_returns_current_user_member_for_internal_employee(): void
    {
        $companyId = (string) Str::uuid();
        DB::table('companies')->insert([
            'id'           => $companyId,
            'company_name' => 'PT Internal Test',
            'type'         => 'INTERNAL',
            'created_at'   => now(),
            'updated_at'   => now(),
        ]);

        $user = User::create([
            'name'      => 'Internal Observer',
            'email'     => 'internal-' . Str::uuid() . '@aims.test',
            'password'  => bcrypt('demo-password'),
            'role'      => 'super_admin',
            'is_active' => true,
        ]);

        $employeeId = (string) Str::uuid();
        DB::table('employees')->insert([
            'id'         => $employeeId,
            'user_id'    => $user->id,
            'company_id' => $companyId,
            'name'       => 'Internal Observer',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $roleId = DB::table('aims_roles')
            ->join('aims_modules', 'aims_roles.module_id', '=', 'aims_modules.id')
            ->join('aims_permissions', 'aims_roles.id', '=', 'aims_permissions.role_id')
            ->where('aims_modules.slug', 'field-leadership')
            ->where('aims_permissions.can_view', 1)
            ->value('aims_roles.id');
        if ($roleId) {
            DB::table('aims_user_roles')->insert(['user_id' => $user->id, 'role_id' => $roleId]);
        }

        $this->actingAs($user);

        $response = $this->getJson('/api/field-leadership/master-data');

        $response->assertOk()
            ->assertJsonPath('result.current_user_member.type', 'Internal')
            ->assertJsonPath('result.current_user_member.employee_id', $employeeId);
    }

    public function test_master_data_maps_external_company_types_correctly(): void
    {
        $cases = [
            ['CONTRACTOR', 'Contractor'],
            ['Sub-Contractor', 'Subcontractor'],
            ['SUB-SUBCONTRACTOR', 'Subsubcontractor'],
        ];

        foreach ($cases as [$companyType, $expectedType]) {
            $companyId = (string) Str::uuid();
            DB::table('companies')->insert([
                'id'           => $companyId,
                'company_name' => 'PT ' . $expectedType,
                'type'         => $companyType,
                'created_at'   => now(),
                'updated_at'   => now(),
            ]);

            $user = User::create([
                'name'      => $expectedType . ' Observer',
                'email'     => strtolower($expectedType) . '-' . Str::uuid() . '@aims.test',
                'password'  => bcrypt('demo-password'),
                'role'      => 'super_admin',
                'is_active' => true,
            ]);

            $employeeId = (string) Str::uuid();
            DB::table('employees')->insert([
                'id'         => $employeeId,
                'user_id'    => $user->id,
                'company_id' => $companyId,
                'name'       => $expectedType . ' Observer',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $this->grantFlView($user);
            $this->actingAs($user);

            $this->getJson('/api/field-leadership/master-data')
                ->assertOk()
                ->assertJsonPath('result.current_user_member.type', $expectedType)
                ->assertJsonPath('result.current_user_member.employee_id', $employeeId);
        }
    }

    public function test_master_data_returns_null_when_user_has_no_employee(): void
    {
        $user = User::create([
            'name'      => 'Superadmin No Employee',
            'email'     => 'noemp-' . Str::uuid() . '@aims.test',
            'password'  => bcrypt('demo-password'),
            'role'      => 'super_admin',
            'is_active' => true,
        ]);

        $this->grantFlView($user);
        $this->actingAs($user);

        $this->getJson('/api/field-leadership/master-data')
            ->assertOk()
            ->assertJsonPath('result.current_user_member', null);
    }

    private function grantFlView(User $user): void
    {
        $roleId = DB::table('aims_roles')
            ->join('aims_modules', 'aims_roles.module_id', '=', 'aims_modules.id')
            ->join('aims_permissions', 'aims_roles.id', '=', 'aims_permissions.role_id')
            ->where('aims_modules.slug', 'field-leadership')
            ->where('aims_permissions.can_view', 1)
            ->value('aims_roles.id');
        if ($roleId) {
            DB::table('aims_user_roles')->insert(['user_id' => $user->id, 'role_id' => $roleId]);
        }
    }
}
