<?php

namespace Tests\Unit;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\DocumentSystem\Http\Controllers\Api\DocumentApiController;
use Tests\TestCase;

class DocumentSystemUpdateAuthorizationTest extends TestCase
{
    private function setUpTables(): void
    {
        config(['cache.default' => 'array']);

        if (!Schema::hasTable('document_system_documents')) {
            Schema::create('document_system_documents', function (Blueprint $table) {
                $table->id();
                $table->string('document_number')->nullable();
                $table->string('title')->nullable();
                $table->string('status')->default('8');
                $table->uuid('user_id')->nullable();
                $table->uuid('created_by')->nullable();
                $table->uuid('department_id')->nullable();
                $table->timestamps();
                $table->softDeletes();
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

        if (!Schema::hasTable('aims_user_roles')) {
            Schema::create('aims_user_roles', function (Blueprint $table) {
                $table->id();
                $table->uuid('user_id');
                $table->unsignedBigInteger('role_id');
                $table->timestamps();
            });
        }
    }

    private function assignDocumentSystemRole(string $userId, string $roleSlug): void
    {
        $moduleId = DB::table('aims_modules')->where('slug', 'document-system')->value('id');
        if (!$moduleId) {
            $moduleId = DB::table('aims_modules')->insertGetId([
                'name' => 'Document System',
                'slug' => 'document-system',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $roleId = DB::table('aims_roles')
            ->where('module_id', $moduleId)
            ->where('slug', $roleSlug)
            ->value('id');
        if (!$roleId) {
            $roleId = DB::table('aims_roles')->insertGetId([
                'name' => $roleSlug,
                'slug' => $roleSlug,
                'module_id' => $moduleId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        DB::table('aims_user_roles')->insert([
            'user_id' => $userId,
            'role_id' => $roleId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function makeUser(string $id, ?string $departmentId, string $role = 'super_admin'): User
    {
        $user = new User([
            'name' => 'Test User',
            'email' => $id . '@aims.test',
        ]);
        $user->id = $id;
        $user->role = $role;
        $user->department_id = $departmentId;
        $this->actingAs($user);

        return $user;
    }

    public function test_document_control_passes_authorization_when_document_department_id_is_null(): void
    {
        $this->setUpTables();

        $docId = DB::table('document_system_documents')->insertGetId([
            'document_number' => 'AMI-MIS-07',
            'title' => 'AMI-MIS-07 Application Change Request_Rev00',
            'status' => '8',
            'user_id' => 'creator-0000-0000-0000-000000000001',
            'created_by' => 'creator-0000-0000-0000-000000000001',
            'department_id' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $dcUserId = 'dc-00000000-0000-0000-0000-000000000001';
        $this->makeUser($dcUserId, 'dept-it-0000-0000-0000-000000000001');
        $this->assignDocumentSystemRole($dcUserId, 'document_control');

        $controller = new DocumentApiController();
        // Omit required fields to verify authorization passes (422 validation, not 403)
        $request = Request::create("/api/document-system/{$docId}", 'PUT', []);
        $response = $controller->update($request, $docId);

        $this->assertNotEquals(403, $response->getStatusCode());
        $this->assertEquals(422, $response->getStatusCode());
    }

    public function test_document_control_is_forbidden_when_document_belongs_to_different_department(): void
    {
        $this->setUpTables();

        $docId = DB::table('document_system_documents')->insertGetId([
            'document_number' => 'AMI-FIN-01',
            'title' => 'Finance SOP',
            'status' => '8',
            'user_id' => 'creator-0000-0000-0000-000000000002',
            'created_by' => 'creator-0000-0000-0000-000000000002',
            'department_id' => 'dept-fin-0000-0000-0000-000000000002',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $dcUserId = 'dc-00000000-0000-0000-0000-000000000002';
        $this->makeUser($dcUserId, 'dept-it-0000-0000-0000-000000000001');
        $this->assignDocumentSystemRole($dcUserId, 'document_control');

        $controller = new DocumentApiController();
        $request = Request::create("/api/document-system/{$docId}", 'PUT', []);
        $response = $controller->update($request, $docId);

        $this->assertEquals(403, $response->getStatusCode());
    }

    public function test_regular_user_is_forbidden_even_when_document_department_id_is_null(): void
    {
        $this->setUpTables();

        $docId = DB::table('document_system_documents')->insertGetId([
            'document_number' => 'AMI-MIS-08',
            'title' => 'Other Doc',
            'status' => '8',
            'user_id' => 'creator-0000-0000-0000-000000000003',
            'created_by' => 'creator-0000-0000-0000-000000000003',
            'department_id' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $regularUserId = 'user-000000-0000-0000-0000-000000000003';
        $this->makeUser($regularUserId, 'dept-it-0000-0000-0000-000000000001', 'user');

        $controller = new DocumentApiController();
        $request = Request::create("/api/document-system/{$docId}", 'PUT', []);
        $response = $controller->update($request, $docId);

        $this->assertEquals(403, $response->getStatusCode());
    }
}
