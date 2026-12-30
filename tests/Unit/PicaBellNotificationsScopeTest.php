<?php

namespace Tests\Unit;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Pica\Http\Controllers\Api\PicaApiController;
use Tests\TestCase;

class PicaBellNotificationsScopeTest extends TestCase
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
            $t->string('department_id')->nullable();
            $t->timestamp('deleted_at')->nullable();
        });
        Schema::create('employees', function ($t) {
            $t->string('id')->primary();
            $t->string('user_id');
            $t->string('department_id')->nullable();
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
        Schema::create('pica_documents', function ($t) {
            $t->string('id')->primary();
            $t->string('identity_id')->nullable();
            $t->string('source')->nullable();
            $t->string('type')->nullable();
            $t->string('status')->nullable();
            $t->string('requested')->nullable();
            $t->string('non_compliance')->nullable();
            $t->string('department_id')->nullable();
            $t->string('pja_id')->nullable();
            $t->string('created_by')->nullable();
            $t->timestamps();
            $t->timestamp('deleted_at')->nullable();
        });

        $modId      = DB::table('aims_modules')->insertGetId(['slug' => 'pica']);
        $viewerId   = DB::table('aims_roles')->insertGetId(['module_id' => $modId, 'slug' => 'pica_viewer']);
        $reviewerId = DB::table('aims_roles')->insertGetId(['module_id' => $modId, 'slug' => 'crs_ohs_reviewer']);

        DB::table('users')->insert([
            ['id' => 'u-user', 'name' => 'User Dept A', 'email' => 'demo.user68@example.com', 'username' => 'u1', 'role' => 'user', 'department_id' => 'dept-a'],
            ['id' => 'u-nodept', 'name' => 'User No Dept', 'email' => 'demo.user69@example.com', 'username' => 'nd', 'role' => 'user', 'department_id' => null],
            ['id' => 'u-admin', 'name' => 'Reviewer', 'email' => 'demo.user70@example.com', 'username' => 'rev', 'role' => 'user', 'department_id' => null],
            ['id' => 'u-other', 'name' => 'Other', 'email' => 'demo.user50@example.com', 'username' => 'other', 'role' => 'user', 'department_id' => 'dept-b'],
        ]);
        DB::table('area_managers')->insert([
            ['id' => 'am-user', 'user_id' => 'u-user'],
            ['id' => 'am-other', 'user_id' => 'u-other'],
        ]);
        DB::table('aims_user_roles')->insert([
            ['user_id' => 'u-user', 'role_id' => $viewerId],
            ['user_id' => 'u-nodept', 'role_id' => $viewerId],
            ['user_id' => 'u-admin', 'role_id' => $reviewerId],
        ]);

        DB::table('pica_documents')->insert([
            [
                'id'             => 'pica-dept',
                'identity_id'    => 'PICA-001',
                'source'         => 'Field Leadership',
                'type'           => 'NC',
                'status'         => 'Open',
                'requested'      => null,
                'non_compliance' => 'Dept A Doc',
                'department_id'  => 'dept-a',
                'pja_id'         => 'am-other',
                'created_by'     => 'u-other',
                'created_at'     => now(),
                'updated_at'     => now(),
            ],
            [
                'id'             => 'pica-pja',
                'identity_id'    => 'PICA-002',
                'source'         => 'Field Leadership',
                'type'           => 'NC',
                'status'         => 'On Review PJA',
                'requested'      => null,
                'non_compliance' => 'Assigned PJA',
                'department_id'  => 'dept-b',
                'pja_id'         => 'am-user',
                'created_by'     => 'u-other',
                'created_at'     => now(),
                'updated_at'     => now(),
            ],
            [
                'id'             => 'pica-other',
                'identity_id'    => 'PICA-003',
                'source'         => 'Field Leadership',
                'type'           => 'NC',
                'status'         => 'Closed',
                'requested'      => null,
                'non_compliance' => 'Other Dept Doc',
                'department_id'  => 'dept-b',
                'pja_id'         => 'am-other',
                'created_by'     => 'u-other',
                'created_at'     => now(),
                'updated_at'     => now(),
            ],
        ]);
    }

    public function test_department_user_only_sees_dept_pja_or_own_pica_notifications(): void
    {
        $this->actingAs(User::find('u-user'));

        $controller = new PicaApiController();
        $payload    = $controller->notifications(Request::create('/api/pica/notifications'))->getData(true);

        $ids = array_column($payload['result'] ?? [], 'source_id');
        sort($ids);

        $this->assertEquals(['pica-dept', 'pica-pja'], $ids);
        $this->assertEquals(2, $payload['meta']['submission_count']);
        $this->assertEquals(0, $payload['meta']['approved_count']);
    }

    public function test_user_without_department_sees_no_unrelated_pica_notifications(): void
    {
        $this->actingAs(User::find('u-nodept'));

        $controller = new PicaApiController();
        $payload    = $controller->notifications(Request::create('/api/pica/notifications'))->getData(true);

        $ids = array_column($payload['result'] ?? [], 'source_id');
        $this->assertEquals([], $ids);
        $this->assertEquals(0, $payload['meta']['submission_count']);
    }

    public function test_reviewer_sees_all_pica_notifications(): void
    {
        $this->actingAs(User::find('u-admin'));

        $controller = new PicaApiController();
        $payload    = $controller->notifications(Request::create('/api/pica/notifications'))->getData(true);

        $ids = array_column($payload['result'] ?? [], 'source_id');
        $this->assertCount(3, $ids);
        $this->assertEquals(2, $payload['meta']['submission_count']);
        $this->assertEquals(1, $payload['meta']['approved_count']);
    }
}
