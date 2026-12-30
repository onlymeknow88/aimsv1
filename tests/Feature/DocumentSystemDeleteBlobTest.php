<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\DocumentSystem\Entities\Attachment;
use Modules\DocumentSystem\Entities\Document;
use Modules\DocumentSystem\Entities\JsaDocument;
use Modules\DocumentSystem\Entities\JsaDocumentAttachment;
use Modules\DocumentSystem\Entities\PtwDocument;
use Modules\DocumentSystem\Entities\PtwDocumentAttachment;
use Modules\DocumentSystem\Http\Controllers\Api\DocumentApiController;
use Modules\DocumentSystem\Http\Controllers\Api\JsaApiController;
use Modules\DocumentSystem\Http\Controllers\Api\PtwController;
use Modules\DocumentSystem\Services\DocumentSystemService;
use Tests\TestCase;

class DocumentSystemDeleteBlobTest extends TestCase
{
    private const LOGIN_URL = 'https://blob.test/Login';
    private const UPLOAD_URL = 'https://blob.test/api/Attachment/UploadBlobs';
    private const DELETE_URL = 'https://blob.test/api/Attachment/DeleteBlobs';
    private const BLOB_USERNAME = 'demo.user32@example.com';

    protected function setUp(): void
    {
        parent::setUp();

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
                $table->string('role')->nullable();
                $table->uuid('department_id')->nullable();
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

        if (!Schema::hasTable('document_system_documents')) {
            Schema::create('document_system_documents', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('user_id')->nullable();
                $table->uuid('created_by')->nullable();
                $table->uuid('department_id')->nullable();
                $table->uuid('mapping_id')->nullable();
                $table->string('status')->default('2');
                $table->string('title')->nullable();
                $table->string('document_number')->nullable();
                $table->string('uncontrolled_file_path')->nullable();
                $table->string('uncontrolled_blob_url', 1000)->nullable();
                $table->longText('uncontrolled_blob_respon')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('document_system_attachments')) {
            Schema::create('document_system_attachments', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('document_id');
                $table->string('file_name')->nullable();
                $table->string('file_type')->nullable();
                $table->unsignedBigInteger('file_size')->nullable();
                $table->string('path')->nullable();
                $table->string('blob_url', 1000)->nullable();
                $table->longText('blob_respon')->nullable();
                $table->integer('status')->default(1);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('document_system_activities')) {
            Schema::create('document_system_activities', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('document_id')->nullable();
                $table->uuid('user_id')->nullable();
                $table->text('activity')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('document_system_activities_attachments')) {
            Schema::create('document_system_activities_attachments', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('activity_id')->nullable();
                $table->string('name')->nullable();
                $table->string('file_type')->nullable();
                $table->unsignedBigInteger('file_size')->nullable();
                $table->string('path')->nullable();
                $table->string('blob_url', 1000)->nullable();
                $table->longText('blob_response')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('jsa_documents')) {
            Schema::create('jsa_documents', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('title')->nullable();
                $table->string('document_number')->nullable();
                $table->string('status')->default('1');
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('jsa_document_attachments')) {
            Schema::create('jsa_document_attachments', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('jsa_document_id');
                $table->string('file_path')->nullable();
                $table->string('blob_url', 1000)->nullable();
                $table->longText('blob_respon')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('ptw_documents')) {
            Schema::create('ptw_documents', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('title')->nullable();
                $table->string('document_number')->nullable();
                $table->string('status')->default('1');
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('ptw_document_attachments')) {
            Schema::create('ptw_document_attachments', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('ptw_document_id');
                $table->string('file_name')->nullable();
                $table->string('file_path')->nullable();
                $table->unsignedBigInteger('file_size')->nullable();
                $table->string('mime_type')->nullable();
                $table->timestamps();
            });
        }

        DB::table('app_settings')->delete();
        DB::table('users')->delete();
        DB::table('aims_user_roles')->delete();
        DB::table('aims_roles')->delete();
        DB::table('aims_modules')->delete();
        DB::table('document_system_activities_attachments')->delete();
        DB::table('document_system_activities')->delete();
        DB::table('document_system_attachments')->delete();
        DB::table('document_system_documents')->delete();
        DB::table('jsa_document_attachments')->delete();
        DB::table('jsa_documents')->delete();
        DB::table('ptw_document_attachments')->delete();
        DB::table('ptw_documents')->delete();

        DB::table('app_settings')->insert([
            ['id' => 'blob_api_login_url', 'name' => 'Login URL', 'val' => self::LOGIN_URL],
            ['id' => 'blob_api_login_username', 'name' => 'Username', 'val' => self::BLOB_USERNAME],
            ['id' => 'blob_api_login_password', 'name' => 'Password', 'val' => 'secret'],
            ['id' => 'blob_api_upload_url', 'name' => 'Upload URL', 'val' => self::UPLOAD_URL],
            ['id' => 'blob_api_delete_url', 'name' => 'Delete URL', 'val' => self::DELETE_URL],
        ]);

        $admin = new User();
        $admin->id = (string) Str::uuid();
        $admin->name = 'Super Admin';
        $admin->email = 'demo.user33@example.com';
        $admin->role = 'super_admin';
        $admin->save();

        $this->actingAs($admin);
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

    private function createDoc(string $status = '2', ?string $uncontrolledPath = null): Document
    {
        return Document::create([
            'id' => (string) Str::uuid(),
            'title' => 'SOP Test',
            'document_number' => 'SOP-' . Str::random(5),
            'status' => $status,
            'uncontrolled_file_path' => $uncontrolledPath,
        ]);
    }

    private function createDocAttachment(Document $doc, ?string $path, string $fileName = 'file.pdf'): Attachment
    {
        return Attachment::create([
            'id' => (string) Str::uuid(),
            'document_id' => $doc->id,
            'file_name' => $fileName,
            'file_type' => 'pdf',
            'file_size' => 1024,
            'path' => $path,
            'status' => 1,
        ]);
    }

    private function createActivityAttachment(Document $doc, string $path, string $name = 'file.pdf'): string
    {
        $actId = (string) Str::uuid();
        DB::table('document_system_activities')->insert([
            'id' => $actId,
            'document_id' => $doc->id,
            'activity' => 'Upload lampiran',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $id = (string) Str::uuid();
        DB::table('document_system_activities_attachments')->insert([
            'id' => $id,
            'activity_id' => $actId,
            'name' => $name,
            'path' => $path,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $id;
    }

    private function createJsa(): JsaDocument
    {
        return JsaDocument::create([
            'id' => (string) Str::uuid(),
            'title' => 'JSA Test',
            'document_number' => 'JSA-' . Str::random(5),
            'status' => '1',
        ]);
    }

    private function createPtw(): PtwDocument
    {
        return PtwDocument::create([
            'id' => (string) Str::uuid(),
            'title' => 'PTW Test',
            'document_number' => 'PTW-' . Str::random(5),
            'status' => '1',
        ]);
    }

    private function bindFakeUploadService(?array $result): void
    {
        $fake = new class($result) extends DocumentSystemService {
            public function __construct(private ?array $result) {}

            public function buildUploadPath($mappingId): string
            {
                return 'document-systems-files/general';
            }

            public function uploadAttachment($file, string $path = 'document-systems-files/general')
            {
                return $this->result;
            }
        };

        $this->app->instance(DocumentSystemService::class, $fake);
    }

    // ── Document deleteAttachment ────────────────────────────────────────────

    public function test_document_delete_attachment_deletes_unreferenced_blob(): void
    {
        $doc = $this->createDoc();
        $att = $this->createDocAttachment($doc, 'test/doc/unreferenced.pdf');
        $this->fakeBlobDelete(200);

        $response = (new DocumentApiController())->deleteAttachment($att->id);

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertDatabaseMissing('document_system_attachments', ['id' => $att->id]);
        $this->assertBlobDeleted('test/doc/unreferenced.pdf');
    }

    public function test_document_delete_attachment_still_deletes_row_when_blob_delete_fails(): void
    {
        $doc = $this->createDoc();
        $att = $this->createDocAttachment($doc, 'test/doc/fail.pdf');
        $this->fakeBlobDelete(500);

        $response = (new DocumentApiController())->deleteAttachment($att->id);

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertDatabaseMissing('document_system_attachments', ['id' => $att->id]);
        $this->assertBlobDeleted('test/doc/fail.pdf');
    }

    public function test_document_delete_attachment_skips_blob_delete_when_shared_by_another_attachment(): void
    {
        $doc1 = $this->createDoc();
        $doc2 = $this->createDoc();
        $att1 = $this->createDocAttachment($doc1, 'test/doc/shared.pdf');
        $this->createDocAttachment($doc2, 'test/doc/shared.pdf');
        Http::fake();

        $response = (new DocumentApiController())->deleteAttachment($att1->id);

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertDatabaseMissing('document_system_attachments', ['id' => $att1->id]);
        Http::assertNothingSent();
    }

    public function test_document_delete_attachment_skips_blob_delete_when_referenced_by_activity_history(): void
    {
        $doc = $this->createDoc();
        $att = $this->createDocAttachment($doc, 'test/doc/in-activity.pdf');
        $actAttId = $this->createActivityAttachment($doc, 'test/doc/in-activity.pdf');
        Http::fake();

        $response = (new DocumentApiController())->deleteAttachment($att->id);

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertDatabaseMissing('document_system_attachments', ['id' => $att->id]);
        $this->assertDatabaseHas('document_system_activities_attachments', ['id' => $actAttId]);
        Http::assertNothingSent();
    }

    // ── Document replaceAttachment ───────────────────────────────────────────

    public function test_document_replace_attachment_deletes_old_unreferenced_blob_after_upload(): void
    {
        $doc = $this->createDoc();
        $att = $this->createDocAttachment($doc, 'test/doc/old-replace.pdf', 'old.pdf');
        $this->fakeBlobDelete(200);
        $this->bindFakeUploadService([
            'fileBlobPathName' => 'test/doc/new-replace.pdf',
            'fileBlobUrl' => 'https://blob.test/aims-cntr/test/doc/new-replace.pdf',
            'blobResponse' => [['fileName' => 'test/doc/new-replace.pdf']],
        ]);

        $request = Request::create(
            '/api/document-system/attachments/' . $att->id . '/replace',
            'POST',
            [],
            [],
            ['file' => UploadedFile::fake()->create('new.pdf', 100, 'application/pdf')]
        );

        $response = (new DocumentApiController())->replaceAttachment($request, $att->id);

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertEquals('test/doc/new-replace.pdf', $att->fresh()->path);
        $this->assertBlobDeleted('test/doc/old-replace.pdf');
    }

    public function test_document_replace_attachment_skips_old_blob_when_referenced_by_activity_history(): void
    {
        $doc = $this->createDoc();
        $att = $this->createDocAttachment($doc, 'test/doc/old-history.pdf', 'old.pdf');
        $this->createActivityAttachment($doc, 'test/doc/old-history.pdf', 'old.pdf');
        Http::fake();
        $this->bindFakeUploadService([
            'fileBlobPathName' => 'test/doc/new-history.pdf',
            'fileBlobUrl' => 'https://blob.test/aims-cntr/test/doc/new-history.pdf',
            'blobResponse' => [['fileName' => 'test/doc/new-history.pdf']],
        ]);

        $request = Request::create(
            '/api/document-system/attachments/' . $att->id . '/replace',
            'POST',
            [],
            [],
            ['file' => UploadedFile::fake()->create('new.pdf', 100, 'application/pdf')]
        );

        $response = (new DocumentApiController())->replaceAttachment($request, $att->id);

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertEquals('test/doc/new-history.pdf', $att->fresh()->path);
        Http::assertNothingSent();
    }

    public function test_document_replace_attachment_does_not_delete_old_blob_when_upload_fails(): void
    {
        $doc = $this->createDoc();
        $att = $this->createDocAttachment($doc, 'test/doc/old-safe.pdf', 'old.pdf');
        Http::fake();
        $this->bindFakeUploadService(null);

        $request = Request::create(
            '/api/document-system/attachments/' . $att->id . '/replace',
            'POST',
            [],
            [],
            ['file' => UploadedFile::fake()->create('broken.pdf', 100, 'application/pdf')]
        );

        $response = (new DocumentApiController())->replaceAttachment($request, $att->id);

        $this->assertEquals(500, $response->getStatusCode());
        $this->assertEquals('test/doc/old-safe.pdf', $att->fresh()->path);
        Http::assertNothingSent();
    }

    // ── Document destroy ─────────────────────────────────────────────────────

    public function test_document_destroy_deletes_unreferenced_attachment_and_uncontrolled_blobs(): void
    {
        $doc = $this->createDoc('5', 'test/uncontrolled/final.pdf');
        $this->createDocAttachment($doc, 'test/doc/destroy.pdf');
        $this->fakeBlobDelete(200);

        $request = Request::create('/api/document-system/documents/destroy', 'POST', [
            'ids' => [$doc->id],
        ]);

        $response = (new DocumentApiController())->destroy($request);

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertDatabaseMissing('document_system_documents', ['id' => $doc->id]);
        $this->assertBlobDeleted('test/doc/destroy.pdf');
        $this->assertBlobDeleted('test/uncontrolled/final.pdf');
    }

    public function test_document_destroy_deletes_shared_blob_when_all_referencing_docs_are_deleted(): void
    {
        $doc1 = $this->createDoc();
        $doc2 = $this->createDoc();
        $this->createDocAttachment($doc1, 'test/doc/both-deleted.pdf');
        $this->createDocAttachment($doc2, 'test/doc/both-deleted.pdf');
        $this->fakeBlobDelete(200);

        $request = Request::create('/api/document-system/documents/destroy', 'POST', [
            'ids' => [$doc1->id, $doc2->id],
        ]);

        $response = (new DocumentApiController())->destroy($request);

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertBlobDeleted('test/doc/both-deleted.pdf');
        // Login (1) + single DeleteBlobs (1) for the deduplicated path
        Http::assertSentCount(2);
    }

    public function test_document_destroy_skips_blob_referenced_by_surviving_doc_or_activity(): void
    {
        $deletedDoc = $this->createDoc('5', 'test/uncontrolled/shared-uncontrolled.pdf');
        $survivingDoc = $this->createDoc('5', 'test/uncontrolled/shared-uncontrolled.pdf');
        $this->createDocAttachment($deletedDoc, 'test/doc/surviving.pdf');
        $this->createDocAttachment($survivingDoc, 'test/doc/surviving.pdf');
        $this->createDocAttachment($deletedDoc, 'test/doc/history-only.pdf');
        $this->createActivityAttachment($deletedDoc, 'test/doc/history-only.pdf');
        Http::fake();

        $request = Request::create('/api/document-system/documents/destroy', 'POST', [
            'ids' => [$deletedDoc->id],
        ]);

        $response = (new DocumentApiController())->destroy($request);

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertDatabaseMissing('document_system_documents', ['id' => $deletedDoc->id]);
        Http::assertNothingSent();
    }

    // ── JSA ──────────────────────────────────────────────────────────────────

    public function test_jsa_delete_attachment_deletes_unreferenced_blob(): void
    {
        $jsa = $this->createJsa();
        $att = JsaDocumentAttachment::create([
            'id' => (string) Str::uuid(),
            'jsa_document_id' => $jsa->id,
            'file_path' => 'test/jsa/one.pdf',
        ]);
        $this->fakeBlobDelete(200);

        $response = (new JsaApiController())->deleteAttachment($att->id);

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertDatabaseMissing('jsa_document_attachments', ['id' => $att->id]);
        $this->assertBlobDeleted('test/jsa/one.pdf');
    }

    public function test_jsa_delete_attachment_skips_shared_blob(): void
    {
        $jsa1 = $this->createJsa();
        $jsa2 = $this->createJsa();
        $att1 = JsaDocumentAttachment::create([
            'id' => (string) Str::uuid(),
            'jsa_document_id' => $jsa1->id,
            'file_path' => 'test/jsa/shared.pdf',
        ]);
        JsaDocumentAttachment::create([
            'id' => (string) Str::uuid(),
            'jsa_document_id' => $jsa2->id,
            'file_path' => 'test/jsa/shared.pdf',
        ]);
        Http::fake();

        $response = (new JsaApiController())->deleteAttachment($att1->id);

        $this->assertEquals(200, $response->getStatusCode());
        Http::assertNothingSent();
    }

    public function test_jsa_destroy_deletes_unreferenced_blobs_and_still_succeeds_on_failure(): void
    {
        $jsa = $this->createJsa();
        JsaDocumentAttachment::create([
            'id' => (string) Str::uuid(),
            'jsa_document_id' => $jsa->id,
            'file_path' => 'test/jsa/destroy-fail.pdf',
        ]);
        $this->fakeBlobDelete(500);

        $response = (new JsaApiController())->destroy($jsa->id);

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertDatabaseMissing('jsa_documents', ['id' => $jsa->id]);
        $this->assertBlobDeleted('test/jsa/destroy-fail.pdf');
    }

    // ── PTW ──────────────────────────────────────────────────────────────────

    public function test_ptw_delete_attachment_deletes_unreferenced_blob(): void
    {
        $ptw = $this->createPtw();
        $att = PtwDocumentAttachment::create([
            'id' => (string) Str::uuid(),
            'ptw_document_id' => $ptw->id,
            'file_name' => 'ptw.pdf',
            'file_path' => 'test/ptw/one.pdf',
        ]);
        $this->fakeBlobDelete(200);

        $response = (new PtwController())->deleteAttachment($att->id);

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertDatabaseMissing('ptw_document_attachments', ['id' => $att->id]);
        $this->assertBlobDeleted('test/ptw/one.pdf');
    }

    public function test_ptw_delete_attachment_skips_shared_blob(): void
    {
        $ptw1 = $this->createPtw();
        $ptw2 = $this->createPtw();
        $att1 = PtwDocumentAttachment::create([
            'id' => (string) Str::uuid(),
            'ptw_document_id' => $ptw1->id,
            'file_name' => 'ptw.pdf',
            'file_path' => 'test/ptw/shared.pdf',
        ]);
        PtwDocumentAttachment::create([
            'id' => (string) Str::uuid(),
            'ptw_document_id' => $ptw2->id,
            'file_name' => 'ptw.pdf',
            'file_path' => 'test/ptw/shared.pdf',
        ]);
        Http::fake();

        $response = (new PtwController())->deleteAttachment($att1->id);

        $this->assertEquals(200, $response->getStatusCode());
        Http::assertNothingSent();
    }

    public function test_ptw_destroy_deletes_unreferenced_blob(): void
    {
        $ptw = $this->createPtw();
        PtwDocumentAttachment::create([
            'id' => (string) Str::uuid(),
            'ptw_document_id' => $ptw->id,
            'file_name' => 'ptw.pdf',
            'file_path' => 'test/ptw/destroy.pdf',
        ]);
        $this->fakeBlobDelete(200);

        $response = (new PtwController())->destroy($ptw->id);

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertDatabaseMissing('ptw_documents', ['id' => $ptw->id]);
        $this->assertBlobDeleted('test/ptw/destroy.pdf');
    }

    public function test_ptw_bulk_destroy_deletes_only_unreferenced_blobs(): void
    {
        $ptw1 = $this->createPtw();
        $ptw2 = $this->createPtw();
        PtwDocumentAttachment::create([
            'id' => (string) Str::uuid(),
            'ptw_document_id' => $ptw1->id,
            'file_name' => 'only.pdf',
            'file_path' => 'test/ptw/only.pdf',
        ]);
        PtwDocumentAttachment::create([
            'id' => (string) Str::uuid(),
            'ptw_document_id' => $ptw1->id,
            'file_name' => 'keep.pdf',
            'file_path' => 'test/ptw/keep.pdf',
        ]);
        PtwDocumentAttachment::create([
            'id' => (string) Str::uuid(),
            'ptw_document_id' => $ptw2->id,
            'file_name' => 'keep.pdf',
            'file_path' => 'test/ptw/keep.pdf',
        ]);
        $this->fakeBlobDelete(200);

        $request = Request::create('/api/document-system/ptw/destroy', 'POST', [
            'ids' => [$ptw1->id],
        ]);

        $response = (new PtwController())->bulkDestroy($request);

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertDatabaseMissing('ptw_documents', ['id' => $ptw1->id]);
        $this->assertBlobDeleted('test/ptw/only.pdf');
        $this->assertBlobNotDeleted('test/ptw/keep.pdf');
    }
}
