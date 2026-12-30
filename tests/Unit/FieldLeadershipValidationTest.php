<?php

namespace Tests\Unit;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Validator;
use Modules\FieldLeadership\Http\Controllers\Api\FieldLeadershipRisksApiController;
use Tests\TestCase;

class FieldLeadershipValidationTest extends TestCase
{
    public function test_visit_time_must_not_exceed_30_minutes(): void
    {
        $rules = [
            'visit_time' => 'required|integer|min:1|max:30',
        ];
        $messages = [
            'visit_time.max' => 'Jumlah waktu kunjungan maksimal 30 menit.',
        ];

        // 31 minutes should fail
        $validatorFail = Validator::make(['visit_time' => 31], $rules, $messages);
        $this->assertTrue($validatorFail->fails());
        $this->assertEquals('Jumlah waktu kunjungan maksimal 30 menit.', $validatorFail->errors()->first('visit_time'));

        // 30 minutes should pass
        $validatorPass = Validator::make(['visit_time' => 30], $rules, $messages);
        $this->assertFalse($validatorPass->fails());

        // 0 minutes should fail
        $validatorZero = Validator::make(['visit_time' => 0], $rules, $messages);
        $this->assertTrue($validatorZero->fails());
    }

    public function test_personil_on_review_must_not_exceed_5(): void
    {
        $rules = [
            'personil_on_review' => 'required|integer|min:0|max:5',
        ];
        $messages = [
            'personil_on_review.max' => 'Jumlah personil yang diamati maksimal 5 orang.',
        ];

        // 6 people should fail
        $validatorFail = Validator::make(['personil_on_review' => 6], $rules, $messages);
        $this->assertTrue($validatorFail->fails());
        $this->assertEquals('Jumlah personil yang diamati maksimal 5 orang.', $validatorFail->errors()->first('personil_on_review'));

        // 5 people should pass
        $validatorPass = Validator::make(['personil_on_review' => 5], $rules, $messages);
        $this->assertFalse($validatorPass->fails());
    }

    public function test_non_crs_cannot_update_risk_due_date(): void
    {
        // Set up in-memory sqlite tables for risks
        if (!Schema::hasTable('field_leadership_risks')) {
            Schema::create('field_leadership_risks', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('fl_id')->nullable();
                $table->text('risk_condition')->nullable();
                $table->string('status')->default('Open');
                $table->date('due_date')->nullable();
                $table->timestamps();
            });
        }

        $riskId = '11111111-2222-3333-4444-555555555555';
        DB::table('field_leadership_risks')->insert([
            'id' => $riskId,
            'risk_condition' => 'Kabel terkelupas di area workshop',
            'status' => 'Open',
            'due_date' => '2026-11-20',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Regular user without CRS role
        $controller = new FieldLeadershipRisksApiController();
        $request = Request::create("/api/field-leadership/risks/{$riskId}", 'PUT', [
            'due_date' => '2026-12-01',
        ]);

        $response = $controller->update($request, $riskId);

        // Expect 403 Forbidden because caller is not CRS/OHS
        $this->assertEquals(403, $response->getStatusCode());
        $data = $response->getData(true);
        $this->assertEquals(403, $data['meta']['code']);
        $this->assertStringContainsString('CRS / OHS', $data['meta']['message']);
    }

    public function test_crs_can_update_risk_due_date_and_syncs_pica_target_settlement_date(): void
    {
        if (!Schema::hasTable('field_leadership_risks')) {
            Schema::create('field_leadership_risks', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('fl_id')->nullable();
                $table->text('risk_condition')->nullable();
                $table->string('status')->default('Open');
                $table->date('due_date')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('pica_documents')) {
            Schema::create('pica_documents', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('source')->nullable();
                $table->uuid('source_id')->nullable();
                $table->date('target_settlement_date')->nullable();
                $table->timestamps();
            });
        }

        $riskId = '22222222-3333-4444-5555-666666666666';
        DB::table('field_leadership_risks')->insert([
            'id' => $riskId,
            'risk_condition' => 'Temuan bahaya',
            'status' => 'Open',
            'due_date' => '2026-11-20',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $picaId = '33333333-4444-5555-6666-777777777777';
        DB::table('pica_documents')->insert([
            'id' => $picaId,
            'source' => 'Field Leadership',
            'source_id' => $riskId,
            'target_settlement_date' => '2026-11-20',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Login as pure super admin (authorized for CRS action)
        $user = new \App\Models\User([
            'name' => 'Super Admin',
            'email' => 'superadmin@aims.test',
        ]);
        $user->id = '99999999-9999-9999-9999-999999999999';
        $user->role = 'super_admin';
        $this->actingAs($user);

        $controller = new FieldLeadershipRisksApiController();
        $newDueDate = '2026-12-15';
        $request = Request::create("/api/field-leadership/risks/{$riskId}", 'PUT', [
            'due_date' => $newDueDate,
        ]);

        $response = $controller->update($request, $riskId);

        $this->assertEquals(200, $response->getStatusCode());

        // Verify risk table due_date is updated
        $updatedRisk = DB::table('field_leadership_risks')->where('id', $riskId)->first();
        $this->assertEquals($newDueDate, $updatedRisk->due_date);

        // Verify pica_documents target_settlement_date is synchronized
        $updatedPica = DB::table('pica_documents')->where('id', $picaId)->first();
        $this->assertEquals($newDueDate, $updatedPica->target_settlement_date);
    }

    public function test_system_admin_with_role_in_aims_user_roles_can_update_risk_due_date(): void
    {
        if (!Schema::hasTable('field_leadership_risks')) {
            Schema::create('field_leadership_risks', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('fl_id')->nullable();
                $table->text('risk_condition')->nullable();
                $table->string('status')->default('Open');
                $table->date('due_date')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('pica_documents')) {
            Schema::create('pica_documents', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('source')->nullable();
                $table->uuid('source_id')->nullable();
                $table->date('target_settlement_date')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('aims_roles')) {
            Schema::create('aims_roles', function (Blueprint $table) {
                $table->id();
                $table->string('name')->nullable();
                $table->string('slug');
                $table->unsignedBigInteger('module_id')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('aims_user_roles')) {
            Schema::create('aims_user_roles', function (Blueprint $table) {
                $table->id();
                $table->uuid('user_id');
                $table->unsignedBigInteger('role_id');
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('aims_modules')) {
            Schema::create('aims_modules', function (Blueprint $table) {
                $table->id();
                $table->string('name')->nullable();
                $table->string('slug');
                $table->timestamps();
            });
        }

        $riskId = '55555555-6666-7777-8888-999999999999';
        DB::table('field_leadership_risks')->insert([
            'id' => $riskId,
            'risk_condition' => 'Temuan bahaya unit',
            'status' => 'Open',
            'due_date' => '2026-11-20',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $userId = '88888888-7777-6666-5555-444444444444';
        // User has regular role 'user' in users table
        $user = new \App\Models\User([
            'name' => 'System Admin User',
            'email' => 'sysadmin.unscoped@aims.test',
        ]);
        $user->id = $userId;
        $user->role = 'user';
        $this->actingAs($user);

        // Assign system_admin role in aims_user_roles for field-leadership module
        $moduleId = DB::table('aims_modules')->insertGetId([
            'name' => 'Field Leadership',
            'slug' => 'field-leadership',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $roleId = DB::table('aims_roles')->insertGetId([
            'name' => 'System Admin',
            'slug' => 'system_admin',
            'module_id' => $moduleId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('aims_user_roles')->insert([
            'user_id' => $userId,
            'role_id' => $roleId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $controller = new FieldLeadershipRisksApiController();
        $newDueDate = '2026-12-30';
        $request = Request::create("/api/field-leadership/risks/{$riskId}", 'PUT', [
            'due_date' => $newDueDate,
        ]);

        $response = $controller->update($request, $riskId);

        // System Admin must be authorized (200 OK)
        $this->assertEquals(200, $response->getStatusCode());

        $updatedRisk = DB::table('field_leadership_risks')->where('id', $riskId)->first();
        $this->assertEquals($newDueDate, $updatedRisk->due_date);
    }

    public function test_assigned_pja_with_approval_permission_can_update_risk_due_date_during_on_review_pja_only(): void
    {
        if (!Schema::hasTable('field_leaderships')) {
            Schema::create('field_leaderships', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('status')->default('On Review PJA');
                $table->uuid('pja_id')->nullable();
                $table->uuid('pja_id_new')->nullable();
                $table->timestamps();
            });
        }
        if (!Schema::hasTable('field_leadership_risks')) {
            Schema::create('field_leadership_risks', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('fl_id')->nullable();
                $table->text('risk_condition')->nullable();
                $table->string('status')->default('Open');
                $table->date('due_date')->nullable();
                $table->timestamps();
            });
        }
        if (!Schema::hasTable('pica_documents')) {
            Schema::create('pica_documents', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('source')->nullable();
                $table->uuid('source_id')->nullable();
                $table->date('target_settlement_date')->nullable();
                $table->timestamps();
            });
        }
        if (!Schema::hasTable('area_managers')) {
            Schema::create('area_managers', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('user_id');
                $table->timestamps();
            });
        }
        if (!Schema::hasTable('aims_modules')) {
            Schema::create('aims_modules', function (Blueprint $table) {
                $table->id();
                $table->string('name')->nullable();
                $table->string('slug');
                $table->timestamps();
            });
        }
        if (!Schema::hasTable('aims_roles')) {
            Schema::create('aims_roles', function (Blueprint $table) {
                $table->id();
                $table->string('name')->nullable();
                $table->string('slug');
                $table->unsignedBigInteger('module_id')->nullable();
                $table->timestamps();
            });
        }
        if (!Schema::hasTable('aims_permissions')) {
            Schema::create('aims_permissions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('role_id');
                $table->boolean('can_approval')->default(false);
                $table->timestamps();
            });
        }
        if (!Schema::hasTable('aims_user_roles')) {
            Schema::create('aims_user_roles', function (Blueprint $table) {
                $table->id();
                $table->uuid('user_id');
                $table->unsignedBigInteger('role_id');
                $table->timestamps();
            });
        }

        $pjaUserId = 'aaaa1111-1111-1111-1111-111111111111';
        $pjaUser = new \App\Models\User(['name' => 'PJA Reviewer', 'email' => 'pja@aims.test']);
        $pjaUser->id = $pjaUserId;
        $pjaUser->role = 'user';
        $this->actingAs($pjaUser);

        $areaManagerId = 'bbbb2222-2222-2222-2222-222222222222';
        DB::table('area_managers')->insert([
            'id' => $areaManagerId,
            'user_id' => $pjaUserId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $moduleId = DB::table('aims_modules')->insertGetId([
            'name' => 'Field Leadership',
            'slug' => 'field-leadership',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $roleId = DB::table('aims_roles')->insertGetId([
            'name' => 'PJA Reviewer',
            'slug' => 'pja_reviewer',
            'module_id' => $moduleId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('aims_permissions')->insert([
            'role_id' => $roleId,
            'can_approval' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('aims_user_roles')->insert([
            'user_id' => $pjaUserId,
            'role_id' => $roleId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $flId = 'cccc3333-3333-3333-3333-333333333333';
        DB::table('field_leaderships')->insert([
            'id' => $flId,
            'status' => 'On Review PJA',
            'pja_id' => $areaManagerId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $riskId = 'dddd4444-4444-4444-4444-444444444444';
        DB::table('field_leadership_risks')->insert([
            'id' => $riskId,
            'fl_id' => $flId,
            'risk_condition' => 'Safety Glass dilepas',
            'status' => 'Open',
            'due_date' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $controller = new FieldLeadershipRisksApiController();
        $resOk = $controller->update(Request::create("/api/field-leadership/risks/{$riskId}", 'PUT', [
            'due_date' => '2026-12-02',
        ]), $riskId);

        $this->assertEquals(200, $resOk->getStatusCode());
        $this->assertEquals('2026-12-02', DB::table('field_leadership_risks')->where('id', $riskId)->value('due_date'));

        // Once status moves away from On Review PJA, assigned PJA can no longer edit due_date inline
        DB::table('field_leaderships')->where('id', $flId)->update(['status' => 'Open']);
        $resForbidden = $controller->update(Request::create("/api/field-leadership/risks/{$riskId}", 'PUT', [
            'due_date' => '2026-12-05',
        ]), $riskId);

        $this->assertEquals(403, $resForbidden->getStatusCode());
    }

    public function test_system_admin_in_field_leadership_can_pass_fl_can_pja_review_even_when_not_assigned_pja(): void
    {
        if (!Schema::hasTable('aims_modules')) {
            Schema::create('aims_modules', function (Blueprint $table) {
                $table->id();
                $table->string('name')->nullable();
                $table->string('slug');
                $table->timestamps();
            });
        }
        if (!Schema::hasTable('aims_roles')) {
            Schema::create('aims_roles', function (Blueprint $table) {
                $table->id();
                $table->string('name')->nullable();
                $table->string('slug');
                $table->unsignedBigInteger('module_id')->nullable();
                $table->timestamps();
            });
        }
        if (!Schema::hasTable('aims_user_roles')) {
            Schema::create('aims_user_roles', function (Blueprint $table) {
                $table->id();
                $table->uuid('user_id');
                $table->unsignedBigInteger('role_id');
                $table->timestamps();
            });
        }

        $sysAdminId = 'eeee5555-5555-5555-5555-555555555555';
        $sysAdmin = new \App\Models\User(['name' => 'FL System Admin', 'email' => 'fl.sysadmin@aims.test']);
        $sysAdmin->id = $sysAdminId;
        $sysAdmin->role = 'user';
        $this->actingAs($sysAdmin);

        $moduleId = DB::table('aims_modules')->insertGetId([
            'name' => 'Field Leadership',
            'slug' => 'field-leadership',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $roleId = DB::table('aims_roles')->insertGetId([
            'name' => 'System Admin',
            'slug' => 'system_admin',
            'module_id' => $moduleId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('aims_user_roles')->insert([
            'user_id' => $sysAdminId,
            'role_id' => $roleId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $dummyFl = (object) [
            'id' => 'ffff6666-6666-6666-6666-666666666666',
            'status' => 'On Review PJA',
            'pja_id' => 'other-pja-id',
            'pja_id_new' => null,
        ];

        $helper = new class {
            use \Modules\FieldLeadership\App\Traits\AuthorizesFlActions;

            public function canPjaReview(object $fl): bool
            {
                return $this->flCanPjaReview($fl);
            }

            public function canApprove(object $fl): bool
            {
                return $this->flCanApproveObservation($fl);
            }
        };

        $this->assertTrue($helper->canPjaReview($dummyFl));
        $this->assertTrue($helper->canApprove($dummyFl));
    }
}
