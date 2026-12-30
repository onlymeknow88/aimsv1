<?php

namespace Tests\Unit;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\FieldLeadership\Http\Controllers\Api\FieldLeadershipApiController;
use Modules\FieldLeadership\Http\Controllers\Api\FieldLeadershipMasterApiController;
use Modules\Pica\Http\Controllers\Api\PicaApiController;
use Tests\TestCase;

class FieldLeadershipAndPicaSoftDeleteTest extends TestCase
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
        Schema::create('companies', function ($t) {
            $t->string('id')->primary();
            $t->string('company_name');
            $t->string('type')->nullable();
            $t->string('document_code')->nullable();
            $t->string('ccow_id')->nullable();
            $t->string('user_id')->nullable();
            $t->timestamp('deleted_at')->nullable();
        });
        Schema::create('departments', function ($t) {
            $t->string('id')->primary();
            $t->string('name');
            $t->timestamp('deleted_at')->nullable();
        });
        Schema::create('sections', function ($t) {
            $t->string('id')->primary();
            $t->string('department_id')->nullable();
            $t->string('name');
            $t->timestamp('deleted_at')->nullable();
        });
        Schema::create('area_locations', function ($t) {
            $t->string('id')->primary();
            $t->string('name');
            $t->timestamp('deleted_at')->nullable();
        });
        Schema::create('pica_documents', function ($t) {
            $t->string('id')->primary();
            $t->string('identity_id')->nullable();
            $t->string('source')->nullable();
            $t->string('type')->nullable();
            $t->string('status')->nullable();
            $t->string('requested')->nullable();
            $t->string('non_compliance')->nullable();
            $t->timestamps();
            $t->timestamp('deleted_at')->nullable();
        });

        DB::table('users')->insert([
            'id'       => 'u-super',
            'name'     => 'Super Admin',
            'email'    => 'demo.user16@example.com',
            'username' => 'superadmin',
            'role'     => 'super_admin',
        ]);
        DB::table('companies')->insert([
            ['id' => 'c-active', 'company_name' => 'PT Aktif', 'type' => 'INTERNAL', 'deleted_at' => null],
            ['id' => 'c-deleted', 'company_name' => 'PT Dihapus', 'type' => 'INTERNAL', 'deleted_at' => now()],
        ]);
        DB::table('departments')->insert([
            ['id' => 'd-active', 'name' => 'Dept Aktif', 'deleted_at' => null],
            ['id' => 'd-deleted', 'name' => 'Dept Dihapus', 'deleted_at' => now()],
        ]);
        DB::table('sections')->insert([
            ['id' => 's-active', 'department_id' => 'd-active', 'name' => 'Sec Aktif', 'deleted_at' => null],
            ['id' => 's-deleted', 'department_id' => 'd-active', 'name' => 'Sec Dihapus', 'deleted_at' => now()],
        ]);
        DB::table('area_locations')->insert([
            ['id' => 'l-active', 'name' => 'Loc Aktif', 'deleted_at' => null],
            ['id' => 'l-deleted', 'name' => 'Loc Dihapus', 'deleted_at' => now()],
        ]);
        DB::table('pica_documents')->insert([
            [
                'id'             => 'p-active',
                'identity_id'    => 'PICA-001',
                'source'         => 'Audit',
                'type'           => 'NC',
                'status'         => 'Open',
                'requested'      => null,
                'non_compliance' => 'Temuan Aktif',
                'created_at'     => now(),
                'updated_at'     => now(),
                'deleted_at'     => null,
            ],
            [
                'id'             => 'p-deleted',
                'identity_id'    => 'PICA-002',
                'source'         => 'Audit',
                'type'           => 'NC',
                'status'         => 'Open',
                'requested'      => null,
                'non_compliance' => 'Temuan Dihapus',
                'created_at'     => now(),
                'updated_at'     => now(),
                'deleted_at'     => now(),
            ],
        ]);
    }

    public function test_field_leadership_master_queries_exclude_soft_deleted_records(): void
    {
        $master = new FieldLeadershipMasterApiController();

        $depts = $master->getDepartments(Request::create('/api/field-leadership/masters/departments'))->getData(true)['result'];
        $secs  = $master->getSections(Request::create('/api/field-leadership/masters/sections'))->getData(true)['result'];
        $locs  = $master->getLocations(Request::create('/api/field-leadership/masters/locations'))->getData(true)['result'];

        $this->assertEquals(['d-active'], array_column($depts, 'id'));
        $this->assertEquals(['s-active'], array_column($secs, 'id'));
        $this->assertEquals(['l-active'], array_column($locs, 'id'));

        $fl = new class extends FieldLeadershipApiController {
            public function fetchCompanies(?string $ccowId = null): array
            {
                return $this->masterCompaniesAndCcows($ccowId);
            }
        };

        $compData = $fl->fetchCompanies();
        $this->assertEquals(['c-active'], array_column($compData['ccows']->toArray(), 'id'));
        $this->assertEquals(['c-active'], array_column($compData['companies']->toArray(), 'id'));
    }

    public function test_pica_notifications_returns_active_documents_for_super_admin(): void
    {
        $this->actingAs(User::find('u-super'));
        $pica = new PicaApiController();
        $payload = $pica->notifications(Request::create('/api/pica/notifications'))->getData(true);

        $ids = array_column($payload['result'] ?? [], 'source_id');
        $this->assertCount(2, $ids);
        $this->assertEquals(2, $payload['meta']['submission_count']);
    }
}
