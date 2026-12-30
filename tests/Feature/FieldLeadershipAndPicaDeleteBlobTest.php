<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\FieldLeadership\Http\Controllers\Api\FieldLeadershipApiController;
use Modules\Pica\Entities\PicaActivity;
use Modules\Pica\Entities\PicaActivityFile;
use Modules\Pica\Entities\PicaDocument;
use Modules\Pica\Entities\PicaFile;
use Modules\Pica\Http\Controllers\Api\PicaApiController;
use Tests\TestCase;

class FieldLeadershipAndPicaDeleteBlobTest extends TestCase
{
    private const LOGIN_URL = 'https://blob.test/Login';
    private const UPLOAD_URL = 'https://blob.test/api/Attachment/UploadBlobs';
    private const DELETE_URL = 'https://blob.test/api/Attachment/DeleteBlobs';
    private const BLOB_USERNAME = 'demo.user32@example.com';

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        DB::statement('PRAGMA foreign_keys = ON');

        if (!Schema::hasTable('app_settings')) {
            Schema::create('app_settings', function (Blueprint $table) {
                $table->string('id')->primary();
                $table->string('name')->nullable();
                $table->text('val')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('name')->nullable();
                $table->string('email')->nullable();
                $table->string('employee_id')->nullable();
                $table->string('role')->nullable();
                $table->uuid('department_id')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('aims_modules')) {
            Schema::create('aims_modules', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('slug')->nullable();
                $table->string('name')->nullable();
            });
        }

        if (!Schema::hasTable('aims_roles')) {
            Schema::create('aims_roles', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('module_id')->nullable();
                $table->string('slug')->nullable();
                $table->string('name')->nullable();
            });
        }

        if (!Schema::hasTable('aims_user_roles')) {
            Schema::create('aims_user_roles', function (Blueprint $table) {
                $table->uuid('user_id');
                $table->uuid('role_id');
            });
        }

        if (!Schema::hasTable('companies')) {
            Schema::create('companies', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('company_name')->nullable();
                $table->uuid('ccow_id')->nullable();
                $table->string('type')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('field_leadership_categories')) {
            Schema::create('field_leadership_categories', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('name')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('field_leaderships')) {
            Schema::create('field_leaderships', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('fl_number')->nullable();
                $table->date('date')->nullable();
                $table->uuid('ccow_id')->nullable();
                $table->uuid('company_id')->nullable();
                $table->string('detail_company')->nullable();
                $table->uuid('department_id')->nullable();
                $table->uuid('section_id')->nullable();
                $table->uuid('area_location_id')->nullable();
                $table->string('detail_location')->nullable();
                $table->uuid('pja_id')->nullable();
                $table->uuid('pjo_id')->nullable();
                $table->string('type')->nullable();
                $table->string('job')->nullable();
                $table->string('visit_time')->nullable();
                $table->string('personil_on_review')->nullable();
                $table->string('personil_on_review_name')->nullable();
                $table->string('status')->default('Draft');
                $table->string('published')->default('Draft');
                $table->boolean('is_area_suitable')->default(false);
                $table->boolean('is_immediate_action')->default(false);
                $table->string('return_origin')->nullable();
                $table->string('return_target')->nullable();
                $table->timestamp('submitted_at')->nullable();
                $table->timestamp('pja_reviewed_at')->nullable();
                $table->timestamp('closed_at')->nullable();
                $table->string('pja_change_reason')->nullable();
                $table->uuid('pja_id_new')->nullable();
                $table->uuid('user_id')->nullable();
                $table->string('created_by')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('field_leadership_question_ptos')) {
            Schema::create('field_leadership_question_ptos', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('fl_id')->nullable();
                $table->string('question')->nullable();
                $table->string('answer')->nullable();
                $table->text('description')->nullable();
                $table->timestamps();
                $table->foreign('fl_id')->references('id')->on('field_leaderships')->cascadeOnDelete();
            });
        }

        if (!Schema::hasTable('field_leadership_members')) {
            Schema::create('field_leadership_members', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('fl_id')->nullable();
                $table->string('type')->nullable();
                $table->string('employee_id')->nullable();
                $table->timestamps();
                $table->foreign('fl_id')->references('id')->on('field_leaderships')->cascadeOnDelete();
            });
        }

        if (!Schema::hasTable('field_leadership_positives')) {
            Schema::create('field_leadership_positives', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('fl_id')->nullable();
                $table->text('description')->nullable();
                $table->timestamps();
                $table->foreign('fl_id')->references('id')->on('field_leaderships')->cascadeOnDelete();
            });
        }

        if (!Schema::hasTable('field_leadership_risks')) {
            Schema::create('field_leadership_risks', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('fl_id')->nullable();
                $table->string('risk_condition')->nullable();
                $table->uuid('category_id')->nullable();
                $table->uuid('type_id')->nullable();
                $table->uuid('potency_id')->nullable();
                $table->string('repair_action')->nullable();
                $table->date('due_date')->nullable();
                $table->string('type_action')->nullable();
                $table->string('supervisor')->nullable();
                $table->string('status')->nullable();
                $table->timestamps();
                $table->foreign('fl_id')->references('id')->on('field_leaderships')->cascadeOnDelete();
            });
        }

        if (!Schema::hasTable('field_leadership_risk_files')) {
            Schema::create('field_leadership_risk_files', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('fl_risk_id')->nullable();
                $table->string('file');
                $table->string('type')->nullable();
                $table->string('size')->nullable();
                $table->text('blob_url')->nullable();
                $table->longText('blob_response')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('field_leadership_activities')) {
            Schema::create('field_leadership_activities', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('fl_id')->nullable();
                $table->string('description')->nullable();
                $table->string('user_id')->nullable();
                $table->timestamps();
                $table->foreign('fl_id')->references('id')->on('field_leaderships')->cascadeOnDelete();
            });
        }

        if (!Schema::hasTable('field_leadership_activity_files')) {
            Schema::create('field_leadership_activity_files', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('fl_activity_id')->nullable();
                $table->string('file');
                $table->text('blob_url')->nullable();
                $table->longText('blob_response')->nullable();
                $table->string('type_file')->nullable();
                $table->string('size')->nullable();
                $table->timestamps();
                $table->foreign('fl_activity_id')->references('id')->on('field_leadership_activities')->cascadeOnDelete();
            });
        }

        if (!Schema::hasTable('pica_documents')) {
            Schema::create('pica_documents', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('identity_id')->nullable();
                $table->string('source')->nullable();
                $table->uuid('source_id')->nullable();
                $table->string('type')->nullable();
                $table->date('date')->nullable();
                $table->uuid('ccow_id')->nullable();
                $table->uuid('company_id')->nullable();
                $table->uuid('department_id')->nullable();
                $table->uuid('section_id')->nullable();
                $table->uuid('location_id')->nullable();
                $table->string('location_detail')->nullable();
                $table->string('company_detail')->nullable();
                $table->uuid('pja_id')->nullable();
                $table->uuid('pjo_id')->nullable();
                $table->string('auditor')->nullable();
                $table->text('non_compliance')->nullable();
                $table->text('non_compliance_root_cause')->nullable();
                $table->text('corrective_action')->nullable();
                $table->date('target_settlement_date')->nullable();
                $table->text('remarks')->nullable();
                $table->string('status')->default('Draft');
                $table->string('published')->default('Draft');
                $table->string('requested')->nullable();
                $table->string('rejected_by_stage')->nullable();
                $table->string('created_by')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('pica_files')) {
            Schema::create('pica_files', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('pica_id')->nullable();
                $table->string('file')->nullable();
                $table->string('type')->nullable();
                $table->string('size')->nullable();
                $table->text('blob_url')->nullable();
                $table->longText('blob_response')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('pica_activities')) {
            Schema::create('pica_activities', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('pica_id')->nullable();
                $table->text('description')->nullable();
                $table->string('user_id')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('pica_activity_files')) {
            Schema::create('pica_activity_files', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('pica_activity_id')->nullable();
                $table->string('file');
                $table->string('type_file')->nullable();
                $table->string('size')->nullable();
                $table->text('blob_url')->nullable();
                $table->longText('blob_response')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('pica_auditors')) {
            Schema::create('pica_auditors', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('pica_id')->nullable();
                $table->uuid('user_id')->nullable();
                $table->string('name')->nullable();
                $table->timestamps();
            });
        }

        foreach ([
            'app_settings', 'users', 'aims_user_roles', 'aims_roles', 'aims_modules',
            'field_leadership_activity_files', 'field_leadership_activities',
            'field_leadership_risk_files', 'field_leadership_risks',
            'field_leadership_positives', 'field_leadership_members',
            'field_leadership_question_ptos', 'field_leaderships',
            'pica_auditors', 'pica_activity_files', 'pica_activities',
            'pica_files', 'pica_documents',
        ] as $table) {
            DB::table($table)->delete();
        }

        DB::table('app_settings')->insert([
            ['id' => 'blob_api_login_url', 'name' => 'Login URL', 'val' => self::LOGIN_URL],
            ['id' => 'blob_api_login_username', 'name' => 'Username', 'val' => self::BLOB_USERNAME],
            ['id' => 'blob_api_login_password', 'name' => 'Password', 'val' => 'secret'],
            ['id' => 'blob_api_upload_url', 'name' => 'Upload URL', 'val' => self::UPLOAD_URL],
            ['id' => 'blob_api_delete_url', 'name' => 'Delete URL', 'val' => self::DELETE_URL],
        ]);

        $this->admin = new User();
        $this->admin->id = (string) Str::uuid();
        $this->admin->name = 'Super Admin';
        $this->admin->email = 'demo.user16@example.com';
        $this->admin->role = 'super_admin';
        $this->admin->is_active = true;
        $this->admin->save();

        $this->actingAs($this->admin);
    }

    private function fakeBlobDelete(int $status = 200): void
    {
        Http::fake([
            self::LOGIN_URL => Http::response(['token' => 'jwt-token'], 200),
            self::DELETE_URL => Http::response(['deleted' => $status === 200], $status),
        ]);
    }

    private function assertBlobDeleted(string $path): void
    {
        Http::assertSent(fn ($req) => $req->url() === self::DELETE_URL
            && $req->method() === 'POST'
            && $req->isForm()
            && $req->hasHeader('Authorization', 'Bearer jwt-token')
            && $req['ContainerName'] === 'aims-cntr'
            && $req['FilePath'] === $path
            && $req['UserName'] === self::BLOB_USERNAME);
    }

    private function assertBlobNotDeleted(string $path): void
    {
        Http::assertNotSent(fn ($req) => $req->url() === self::DELETE_URL
            && $req['FilePath'] === $path);
    }

    private function createFl(string $status = 'Draft', string $type = 'Hazard Report'): string
    {
        $id = (string) Str::uuid();
        DB::table('field_leaderships')->insert([
            'id' => $id,
            'fl_number' => 'FL-' . Str::random(5),
            'type' => $type,
            'status' => $status,
            'published' => $status === 'Draft' ? 'Draft' : 'Publish',
            'user_id' => $this->admin->id,
            'created_by' => $this->admin->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $id;
    }

    private function createFlRisk(string $flId): string
    {
        $id = (string) Str::uuid();
        DB::table('field_leadership_risks')->insert([
            'id' => $id,
            'fl_id' => $flId,
            'risk_condition' => 'Risiko',
            'repair_action' => 'Perbaiki',
            'due_date' => now()->addDays(7)->toDateString(),
            'status' => 'Open',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $id;
    }

    private function createFlPositive(string $flId): string
    {
        $id = (string) Str::uuid();
        DB::table('field_leadership_positives')->insert([
            'id' => $id,
            'fl_id' => $flId,
            'description' => 'Positif',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $id;
    }

    private function createFlRiskFile(string $riskOrPosId, string $path, string $type = 'Temuan Risiko'): string
    {
        $id = (string) Str::uuid();
        DB::table('field_leadership_risk_files')->insert([
            'id' => $id,
            'fl_risk_id' => $riskOrPosId,
            'file' => $path,
            'type' => $type,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $id;
    }

    private function createFlActivityFile(string $flId, string $path): string
    {
        $actId = (string) Str::uuid();
        DB::table('field_leadership_activities')->insert([
            'id' => $actId,
            'fl_id' => $flId,
            'description' => 'Act',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $id = (string) Str::uuid();
        DB::table('field_leadership_activity_files')->insert([
            'id' => $id,
            'fl_activity_id' => $actId,
            'file' => $path,
            'type_file' => 'pdf',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $id;
    }

    private function createPica(string $status = 'Draft'): PicaDocument
    {
        return PicaDocument::create([
            'id' => (string) Str::uuid(),
            'identity_id' => 'PICA-' . Str::random(5),
            'source' => 'Audit',
            'non_compliance' => 'NC',
            'corrective_action' => 'CA',
            'target_settlement_date' => now()->addDays(7)->toDateString(),
            'status' => $status,
            'published' => $status === 'Draft' ? 'Draft' : 'Publish',
            'created_by' => $this->admin->id,
        ]);
    }

    // ── FieldLeadership destroy ──────────────────────────────────────────────

    public function test_fl_destroy_deletes_unreferenced_risk_positive_and_activity_blobs(): void
    {
        $flId = $this->createFl('Draft', 'Planned Task Observation');
        $riskId = $this->createFlRisk($flId);
        $posId = $this->createFlPositive($flId);
        $riskFileId = $this->createFlRiskFile($riskId, 'test/fl/risk.pdf', 'Temuan Risiko');
        $posFileId = $this->createFlRiskFile($posId, 'test/fl/pos.jpg', 'Kondisi Positif');
        $this->createFlActivityFile($flId, 'test/fl/act.pdf');
        $this->fakeBlobDelete(200);

        $request = Request::create('/api/field-leadership/observations', 'DELETE', ['ids' => [$flId]]);
        $response = (new FieldLeadershipApiController())->destroy($request);

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertDatabaseMissing('field_leaderships', ['id' => $flId]);
        $this->assertDatabaseMissing('field_leadership_risk_files', ['id' => $riskFileId]);
        $this->assertDatabaseMissing('field_leadership_risk_files', ['id' => $posFileId]);
        $this->assertBlobDeleted('test/fl/risk.pdf');
        $this->assertBlobDeleted('test/fl/pos.jpg');
        $this->assertBlobDeleted('test/fl/act.pdf');
    }

    public function test_fl_destroy_skips_blob_referenced_by_pica_or_other_fl(): void
    {
        $fl1 = $this->createFl();
        $fl2 = $this->createFl();
        $risk1 = $this->createFlRisk($fl1);
        $risk2 = $this->createFlRisk($fl2);
        $this->createFlRiskFile($risk1, 'test/fl/shared-pica.pdf');
        $this->createFlRiskFile($risk1, 'test/fl/shared-fl.pdf');
        $this->createFlRiskFile($risk2, 'test/fl/shared-fl.pdf');
        $this->createFlRiskFile($risk1, 'test/fl/only-fl1.pdf');

        $pica = $this->createPica('Open');
        PicaFile::create([
            'id' => (string) Str::uuid(),
            'pica_id' => $pica->id,
            'file' => 'test/fl/shared-pica.pdf',
        ]);

        $this->fakeBlobDelete(200);

        $request = Request::create('/api/field-leadership/observations', 'DELETE', ['ids' => [$fl1]]);
        $response = (new FieldLeadershipApiController())->destroy($request);

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertBlobDeleted('test/fl/only-fl1.pdf');
        $this->assertBlobNotDeleted('test/fl/shared-pica.pdf');
        $this->assertBlobNotDeleted('test/fl/shared-fl.pdf');
    }

    public function test_fl_destroy_still_deletes_rows_when_blob_delete_fails(): void
    {
        $flId = $this->createFl();
        $riskId = $this->createFlRisk($flId);
        $this->createFlRiskFile($riskId, 'test/fl/fail.pdf');
        $this->fakeBlobDelete(500);

        $request = Request::create('/api/field-leadership/observations', 'DELETE', ['ids' => [$flId]]);
        $response = (new FieldLeadershipApiController())->destroy($request);

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertDatabaseMissing('field_leaderships', ['id' => $flId]);
        $this->assertBlobDeleted('test/fl/fail.pdf');
    }

    // ── FieldLeadership update (replaceChildren) ─────────────────────────────

    public function test_fl_update_deletes_unretained_blobs_and_keeps_retained_or_pica_shared_blobs(): void
    {
        $flId = $this->createFl('Draft', 'Planned Task Observation');
        $riskId = $this->createFlRisk($flId);
        $posId = $this->createFlPositive($flId);
        $keepRiskFile = $this->createFlRiskFile($riskId, 'test/fl/keep-risk.pdf', 'Temuan Risiko');
        $this->createFlRiskFile($riskId, 'test/fl/remove-risk.pdf', 'Temuan Risiko');
        $this->createFlRiskFile($riskId, 'test/fl/shared-risk-pica.pdf', 'Temuan Risiko');
        $this->createFlRiskFile($posId, 'test/fl/remove-pos.jpg', 'Kondisi Positif');

        $pica = $this->createPica('Open');
        PicaFile::create([
            'id' => (string) Str::uuid(),
            'pica_id' => $pica->id,
            'file' => 'test/fl/shared-risk-pica.pdf',
        ]);

        $this->fakeBlobDelete(200);

        $request = Request::create("/api/field-leadership/observations/{$flId}", 'POST', [
            'publish' => 'Draft',
            'type' => 'Planned Task Observation',
            'date' => now()->toDateString(),
            'company_id' => (string) Str::uuid(),
            'pja_id' => (string) Str::uuid(),
            'has_risk_condition' => true,
            'risks' => [
                [
                    'description' => 'Risiko baru',
                    'repair_action' => 'Perbaiki',
                    'due_date' => now()->addDays(5)->toDateString(),
                    'existing_file_ids' => [$keepRiskFile],
                ],
            ],
            'positives' => [],
        ]);

        $response = (new FieldLeadershipApiController())->update($request, $flId);

        $this->assertEquals(200, $response->getStatusCode(), $response->getContent());
        $this->assertBlobDeleted('test/fl/remove-risk.pdf');
        $this->assertBlobDeleted('test/fl/remove-pos.jpg');
        $this->assertBlobNotDeleted('test/fl/keep-risk.pdf');
        $this->assertBlobNotDeleted('test/fl/shared-risk-pica.pdf');
    }

    // ── PICA destroyFile ─────────────────────────────────────────────────────

    public function test_pica_destroy_file_deletes_unreferenced_blob(): void
    {
        $pica = $this->createPica();
        $file = PicaFile::create([
            'id' => (string) Str::uuid(),
            'pica_id' => $pica->id,
            'file' => 'test/pica/one.pdf',
        ]);
        $this->fakeBlobDelete(200);

        $response = (new PicaApiController())->destroyFile($file->id);

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertDatabaseMissing('pica_files', ['id' => $file->id]);
        $this->assertBlobDeleted('test/pica/one.pdf');
    }

    public function test_pica_destroy_file_skips_blob_referenced_by_field_leadership(): void
    {
        $flId = $this->createFl();
        $riskId = $this->createFlRisk($flId);
        $this->createFlRiskFile($riskId, 'test/pica/mirrored.pdf');

        $pica = $this->createPica();
        $file = PicaFile::create([
            'id' => (string) Str::uuid(),
            'pica_id' => $pica->id,
            'file' => 'test/pica/mirrored.pdf',
        ]);
        Http::fake();

        $response = (new PicaApiController())->destroyFile($file->id);

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertDatabaseMissing('pica_files', ['id' => $file->id]);
        Http::assertNothingSent();
    }

    // ── PICA destroy ─────────────────────────────────────────────────────────

    public function test_pica_destroy_deletes_unreferenced_pica_and_activity_blobs(): void
    {
        $pica = $this->createPica('Draft');
        PicaFile::create([
            'id' => (string) Str::uuid(),
            'pica_id' => $pica->id,
            'file' => 'test/pica/doc.pdf',
        ]);
        $act = PicaActivity::create([
            'id' => (string) Str::uuid(),
            'pica_id' => $pica->id,
            'description' => 'Catatan manual',
        ]);
        PicaActivityFile::create([
            'id' => (string) Str::uuid(),
            'pica_activity_id' => $act->id,
            'file' => 'test/pica-activity/act.pdf',
        ]);
        $this->fakeBlobDelete(200);

        $response = (new PicaApiController())->destroy($pica->id);

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertDatabaseMissing('pica_documents', ['id' => $pica->id]);
        $this->assertBlobDeleted('test/pica/doc.pdf');
        $this->assertBlobDeleted('test/pica-activity/act.pdf');
    }

    public function test_pica_destroy_skips_mirrored_blob_and_succeeds_on_blob_failure(): void
    {
        $flId = $this->createFl();
        $riskId = $this->createFlRisk($flId);
        $this->createFlRiskFile($riskId, 'test/pica/shared-with-fl.pdf');

        $pica = $this->createPica('Draft');
        PicaFile::create([
            'id' => (string) Str::uuid(),
            'pica_id' => $pica->id,
            'file' => 'test/pica/shared-with-fl.pdf',
        ]);
        PicaFile::create([
            'id' => (string) Str::uuid(),
            'pica_id' => $pica->id,
            'file' => 'test/pica/fail-delete.pdf',
        ]);
        $this->fakeBlobDelete(500);

        $response = (new PicaApiController())->destroy($pica->id);

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertDatabaseMissing('pica_documents', ['id' => $pica->id]);
        $this->assertBlobDeleted('test/pica/fail-delete.pdf');
        $this->assertBlobNotDeleted('test/pica/shared-with-fl.pdf');
    }

    // ── PICA update deleted_files ────────────────────────────────────────────

    public function test_pica_update_deleted_files_deletes_only_unreferenced_blobs(): void
    {
        $flId = $this->createFl();
        $riskId = $this->createFlRisk($flId);
        $this->createFlRiskFile($riskId, 'test/pica/keep-mirror.pdf');

        $pica = $this->createPica('Draft');
        $delOnly = PicaFile::create([
            'id' => (string) Str::uuid(),
            'pica_id' => $pica->id,
            'file' => 'test/pica/del-only.pdf',
        ]);
        $delMirror = PicaFile::create([
            'id' => (string) Str::uuid(),
            'pica_id' => $pica->id,
            'file' => 'test/pica/keep-mirror.pdf',
        ]);
        $this->fakeBlobDelete(200);

        $request = Request::create("/api/pica/{$pica->id}", 'POST', [
            'source' => 'Audit',
            'non_compliance' => 'NC baru',
            'corrective_action' => 'CA baru',
            'target_settlement_date' => now()->addDays(10)->toDateString(),
            'deleted_files' => [$delOnly->id, $delMirror->id],
        ]);

        $response = (new PicaApiController())->update($request, $pica->id);

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertDatabaseMissing('pica_files', ['id' => $delOnly->id]);
        $this->assertDatabaseMissing('pica_files', ['id' => $delMirror->id]);
        $this->assertBlobDeleted('test/pica/del-only.pdf');
        $this->assertBlobNotDeleted('test/pica/keep-mirror.pdf');
    }

    // ── PICA destroyActivity ─────────────────────────────────────────────────

    public function test_pica_destroy_activity_deletes_unreferenced_blob(): void
    {
        $pica = $this->createPica('Draft');
        $act = PicaActivity::create([
            'id' => (string) Str::uuid(),
            'pica_id' => $pica->id,
            'description' => 'Catatan user',
        ]);
        PicaActivityFile::create([
            'id' => (string) Str::uuid(),
            'pica_activity_id' => $act->id,
            'file' => 'test/pica-activity/only.pdf',
        ]);
        $this->fakeBlobDelete(200);

        $response = (new PicaApiController())->destroyActivity($act->id);

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertDatabaseMissing('pica_activities', ['id' => $act->id]);
        $this->assertBlobDeleted('test/pica-activity/only.pdf');
    }

    public function test_pica_destroy_activity_skips_blob_referenced_by_field_leadership(): void
    {
        $flId = $this->createFl();
        $riskId = $this->createFlRisk($flId);
        $this->createFlRiskFile($riskId, 'test/pica-activity/mirrored.pdf');

        $pica = $this->createPica('Draft');
        $act = PicaActivity::create([
            'id' => (string) Str::uuid(),
            'pica_id' => $pica->id,
            'description' => 'Catatan user',
        ]);
        PicaActivityFile::create([
            'id' => (string) Str::uuid(),
            'pica_activity_id' => $act->id,
            'file' => 'test/pica-activity/mirrored.pdf',
        ]);
        Http::fake();

        $response = (new PicaApiController())->destroyActivity($act->id);

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertDatabaseMissing('pica_activities', ['id' => $act->id]);
        Http::assertNothingSent();
    }
}
