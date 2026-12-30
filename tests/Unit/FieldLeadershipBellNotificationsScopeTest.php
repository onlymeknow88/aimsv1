<?php

namespace Tests\Unit;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\FieldLeadership\Http\Controllers\Api\FieldLeadershipApiController;
use Tests\TestCase;

class FieldLeadershipBellNotificationsScopeTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('users', function ($t) {
            $t->string('id')->primary();
            $t->string('name');
            $t->string('email')->nullable();
            $t->string('username')->nullable();
            $t->string('role')->nullable();
            $t->timestamp('deleted_at')->nullable();
        });
        Schema::create('employees', function ($t) {
            $t->string('id')->primary();
            $t->string('user_id');
            $t->timestamp('deleted_at')->nullable();
        });
        Schema::create('area_managers', function ($t) {
            $t->string('id')->primary();
            $t->string('user_id');
            $t->timestamp('deleted_at')->nullable();
        });
        Schema::create('aims_modules', function ($t) {
            $t->increments('id');
            $t->string('slug');
        });
        Schema::create('aims_roles', function ($t) {
            $t->increments('id');
            $t->integer('module_id');
            $t->string('slug');
        });
        Schema::create('aims_user_roles', function ($t) {
            $t->string('user_id');
            $t->integer('role_id');
        });
        Schema::create('field_leaderships', function ($t) {
            $t->string('id')->primary();
            $t->string('fl_number')->nullable();
            $t->string('job')->nullable();
            $t->string('type')->nullable();
            $t->string('status')->nullable();
            $t->string('pja_id')->nullable();
            $t->string('pja_id_new')->nullable();
            $t->string('return_origin')->nullable();
            $t->string('return_target')->nullable();
            $t->string('created_by')->nullable();
            $t->timestamps();
            $t->timestamp('deleted_at')->nullable();
        });

        $modId      = DB::table('aims_modules')->insertGetId(['slug' => 'field-leadership']);
        $viewerId   = DB::table('aims_roles')->insertGetId(['module_id' => $modId, 'slug' => 'fls_viewer']);
        $pjaRoleId  = DB::table('aims_roles')->insertGetId(['module_id' => $modId, 'slug' => 'pja_reviewer']);
        $evalRoleId = DB::table('aims_roles')->insertGetId(['module_id' => $modId, 'slug' => 'evaluator_ohs']);

        DB::table('users')->insert([
            ['id' => 'u-maker', 'name' => 'Maker Biasa', 'email' => 'demo.user48@example.com', 'username' => 'maker', 'role' => 'user'],
            ['id' => 'u-pja', 'name' => 'PJA Satu', 'email' => 'demo.user49@example.com', 'username' => 'pja1', 'role' => 'user'],
            ['id' => 'u-other', 'name' => 'Other User', 'email' => 'demo.user50@example.com', 'username' => 'other', 'role' => 'user'],
            ['id' => 'u-eval', 'name' => 'Evaluator', 'email' => 'demo.user51@example.com', 'username' => 'eval', 'role' => 'user'],
        ]);
        DB::table('employees')->insert([
            ['id' => 'emp-maker', 'user_id' => 'u-maker'],
        ]);
        DB::table('area_managers')->insert([
            ['id' => 'am-pja', 'user_id' => 'u-pja'],
            ['id' => 'am-other', 'user_id' => 'u-other'],
        ]);
        DB::table('aims_user_roles')->insert([
            ['user_id' => 'u-maker', 'role_id' => $viewerId],
            ['user_id' => 'u-pja', 'role_id' => $pjaRoleId],
            ['user_id' => 'u-eval', 'role_id' => $evalRoleId],
        ]);

        DB::table('field_leaderships')->insert([
            [
                'id'         => 'fl-maker-1',
                'fl_number'  => 'FL-001',
                'job'        => 'Milik Maker',
                'type'       => 'Hazard Report',
                'status'     => 'Open',
                'pja_id'     => 'am-other',
                'created_by' => 'emp-maker',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id'         => 'fl-pja-1',
                'fl_number'  => 'FL-002',
                'job'        => 'Tugas PJA Satu',
                'type'       => 'Planned Task Observation',
                'status'     => 'On Review PJA',
                'pja_id'     => 'am-pja',
                'created_by' => 'u-other',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id'         => 'fl-other-1',
                'fl_number'  => 'FL-003',
                'job'        => 'Milik Orang Lain',
                'type'       => 'Take Time Talk',
                'status'     => 'Closed',
                'pja_id'     => 'am-other',
                'created_by' => 'u-other',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    public function test_regular_user_only_sees_own_notifications(): void
    {
        $this->actingAs(User::find('u-maker'));

        $controller = new FieldLeadershipApiController();
        $res        = $controller->notifications(Request::create('/api/field-leadership/notifications', 'GET'));
        $payload    = $res->getData(true);

        $ids = array_column($payload['result'] ?? [], 'source_id');
        $this->assertEquals(['fl-maker-1'], $ids);
        $this->assertEquals(1, $payload['meta']['submission_count']);
        $this->assertEquals(0, $payload['meta']['approved_count']);
    }

    public function test_pja_only_sees_assigned_or_own_notifications(): void
    {
        $this->actingAs(User::find('u-pja'));

        $controller = new FieldLeadershipApiController();
        $res        = $controller->notifications(Request::create('/api/field-leadership/notifications', 'GET'));
        $payload    = $res->getData(true);

        $ids = array_column($payload['result'] ?? [], 'source_id');
        $this->assertEquals(['fl-pja-1'], $ids);
        $this->assertEquals(1, $payload['meta']['submission_count']);
        $this->assertEquals(0, $payload['meta']['approved_count']);
    }

    public function test_evaluator_sees_all_notifications(): void
    {
        $this->actingAs(User::find('u-eval'));

        $controller = new FieldLeadershipApiController();
        $res        = $controller->notifications(Request::create('/api/field-leadership/notifications', 'GET'));
        $payload    = $res->getData(true);

        $ids = array_column($payload['result'] ?? [], 'source_id');
        $this->assertCount(3, $ids);
        $this->assertEquals(2, $payload['meta']['submission_count']);
        $this->assertEquals(1, $payload['meta']['approved_count']);
    }
}
