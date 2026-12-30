<?php

namespace Tests\Unit;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\FieldLeadership\Http\Controllers\Api\FieldLeadershipApiController;
use Modules\FieldLeadership\Http\Controllers\Api\FieldLeadershipApprovalApiController;
use Modules\Pica\Http\Controllers\Api\PicaApiController;
use Tests\TestCase;

class FieldLeadershipAndPicaUserActivityLogTest extends TestCase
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
        Schema::create('user_activity_logs', function ($t) {
            $t->string('id')->primary();
            $t->string('user_id')->nullable();
            $t->string('user_email')->nullable();
            $t->string('user_name')->nullable();
            $t->string('module');
            $t->string('action');
            $t->string('resource');
            $t->string('resource_id')->nullable();
            $t->text('description')->nullable();
            $t->json('old_data')->nullable();
            $t->json('new_data')->nullable();
            $t->string('ip_address')->nullable();
            $t->text('user_agent')->nullable();
            $t->timestamp('created_at')->nullable();
        });
        Schema::create('field_leaderships', function ($t) {
            $t->string('id')->primary();
            $t->string('fl_number')->nullable();
            $t->string('status')->nullable();
            $t->string('created_by')->nullable();
            $t->timestamps();
        });
        Schema::create('field_leadership_risks', function ($t) {
            $t->string('id')->primary();
            $t->string('fl_id');
            $t->timestamps();
        });
        Schema::create('field_leadership_activities', function ($t) {
            $t->string('id')->primary();
            $t->string('fl_id');
            $t->text('description');
            $t->string('user_id')->nullable();
            $t->timestamps();
        });
        Schema::create('pica_documents', function ($t) {
            $t->string('id')->primary();
            $t->string('identity_id')->nullable();
            $t->string('status')->nullable();
            $t->string('requested')->nullable();
            $t->string('published')->nullable();
            $t->string('rejected_by_stage')->nullable();
            $t->string('source')->nullable();
            $t->string('source_id')->nullable();
            $t->string('created_by')->nullable();
            $t->timestamps();
        });
        Schema::create('pica_files', function ($t) {
            $t->string('id')->primary();
            $t->string('pica_id');
            $t->timestamps();
        });
        Schema::create('pica_activities', function ($t) {
            $t->string('id')->primary();
            $t->string('pica_id');
            $t->text('description')->nullable();
            $t->string('user_id')->nullable();
            $t->timestamps();
        });
        Schema::create('pica_auditors', function ($t) {
            $t->increments('id');
            $t->string('pica_id');
            $t->timestamps();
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
        Schema::create('area_managers', function ($t) {
            $t->string('id')->primary();
            $t->string('user_id')->nullable();
        });

        DB::table('users')->insert([
            'id'       => 'u-super',
            'name'     => 'Super Admin',
            'email'    => 'demo.user16@example.com',
            'username' => 'superadmin',
            'role'     => 'super_admin',
        ]);
        DB::table('field_leaderships')->insert([
            'id'         => 'fl-uuid-1',
            'fl_number'  => 'FL-2026-001',
            'status'     => 'On Review PJA',
            'created_by' => 'u-super',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('pica_documents')->insert([
            'id'          => 'pica-1',
            'identity_id' => 'PICA-2026-001',
            'status'      => 'Draft',
            'created_by'  => 'u-super',
            'created_at'  => now(),
            'updated_at'  => now(),
        ]);
    }

    public function test_field_leadership_approval_logs_to_user_activity_logs(): void
    {
        $this->actingAs(User::find('u-super'));

        $controller = new class extends FieldLeadershipApprovalApiController {
            public function triggerLog(string $flId, string $desc): void
            {
                $this->logActivity($flId, $desc);
            }
        };

        $controller->triggerLog('fl-uuid-1', 'Dokumen disubmit — dikirim ke PJA untuk review');

        $this->assertDatabaseHas('user_activity_logs', [
            'module'      => 'field_leadership',
            'resource'    => 'FieldLeadership',
            'resource_id' => 'fl-uuid-1',
        ]);

        $log = \App\Models\UserActivityLog::where('resource_id', 'fl-uuid-1')->first();
        $this->assertNotNull($log->new_data);
        $this->assertEquals('FL-2026-001', $log->new_data['fl_number']);
    }

    public function test_pica_destroy_logs_to_user_activity_logs(): void
    {
        $this->actingAs(User::find('u-super'));

        $controller = new PicaApiController();
        $res = $controller->destroy('pica-1');
        $this->assertEquals(200, $res->getStatusCode());

        $this->assertDatabaseHas('user_activity_logs', [
            'module'      => 'pica',
            'action'      => 'delete',
            'resource'    => 'PicaDocument',
            'resource_id' => 'pica-1',
        ]);

        $log = \App\Models\UserActivityLog::where('resource_id', 'pica-1')->first();
        $this->assertNotNull($log->old_data);
        $this->assertEquals('PICA-2026-001', $log->old_data['identity_id']);
    }

    public function test_field_leadership_destroy_logs_old_data_to_user_activity_logs(): void
    {
        $this->actingAs(User::find('u-super'));

        $controller = new FieldLeadershipApiController();
        $request = Request::create('/api/field-leadership/observations', 'DELETE', [
            'ids' => ['fl-uuid-1'],
        ]);
        $res = $controller->destroy($request);
        $this->assertEquals(200, $res->getStatusCode());

        $log = \App\Models\UserActivityLog::where('module', 'field_leadership')
            ->where('action', 'delete')
            ->where('resource_id', 'fl-uuid-1')
            ->first();
        $this->assertNotNull($log);
        $this->assertNotNull($log->old_data);
        $this->assertEquals('FL-2026-001', $log->old_data['fl_number']);
    }

    public function test_pica_approval_submit_logs_old_and_new_data_to_user_activity_logs(): void
    {
        $this->actingAs(User::find('u-super'));

        $controller = new PicaApiController();
        $request = Request::create('/api/pica/pica-1/approval', 'POST', [
            'action' => 'submit',
            'note'   => 'Ajukan review',
        ]);
        $res = $controller->approval($request, 'pica-1');
        $this->assertEquals(200, $res->getStatusCode());

        $log = \App\Models\UserActivityLog::where('module', 'pica')
            ->where('action', 'submit')
            ->where('resource_id', 'pica-1')
            ->first();
        $this->assertNotNull($log);
        $this->assertNotNull($log->old_data);
        $this->assertNotNull($log->new_data);
        $this->assertEquals('Draft', $log->old_data['status']);
        $this->assertEquals('On Review PJA', $log->new_data['status']);
    }
}
