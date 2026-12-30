<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\DashboardPortal\app\Models\NewsAndUpdate;
use Modules\DashboardPortal\Http\Controllers\Api\NewsAndUpdateController;
use Tests\TestCase;

class NewsAndUpdateDeleteBlobTest extends TestCase
{
    private const LOGIN_URL = 'https://blob.test/Login';
    private const UPLOAD_URL = 'https://blob.test/api/Attachment/UploadBlobs';
    private const DELETE_URL = 'https://blob.test/api/Attachment/DeleteBlobs';
    private const CUSTOM_DELETE_URL = 'https://blob.test/api/Attachment/CustomDeleteBlobs';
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

        if (!Schema::hasTable('dashboard_news_and_update')) {
            Schema::create('dashboard_news_and_update', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('user_id')->nullable();
                $table->string('visible')->default('true');
                $table->string('title');
                $table->string('slug')->nullable();
                $table->text('description')->nullable();
                $table->string('attc')->nullable();
                $table->string('url')->nullable();
                $table->text('blob_url')->nullable();
                $table->text('blob_response')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        DB::table('app_settings')->delete();
        DB::table('dashboard_news_and_update')->delete();

        DB::table('app_settings')->insert([
            ['id' => 'blob_api_login_url', 'name' => 'Login URL', 'val' => self::LOGIN_URL],
            ['id' => 'blob_api_login_username', 'name' => 'Username', 'val' => self::BLOB_USERNAME],
            ['id' => 'blob_api_login_password', 'name' => 'Password', 'val' => 'secret'],
            ['id' => 'blob_api_upload_url', 'name' => 'Upload URL', 'val' => self::UPLOAD_URL],
        ]);
    }

    private function createNewsRecord(?string $blobPath = 'test/news-and-update/old.pdf', ?string $attc = 'old.pdf'): NewsAndUpdate
    {
        return NewsAndUpdate::create([
            'id' => (string) Str::uuid(),
            'title' => 'Berita Lama',
            'slug' => 'berita-lama-' . Str::random(6),
            'visible' => 'true',
            'description' => 'Deskripsi lama',
            'attc' => $blobPath ? $attc : null,
            'url' => $blobPath,
            'blob_url' => $blobPath ? 'https://blob.test/aims-cntr/' . $blobPath : null,
            'blob_response' => $blobPath ? [['fileName' => $blobPath]] : null,
        ]);
    }

    public function test_delete_from_blob_storage_uses_explicit_setting_url_and_payload(): void
    {
        DB::table('app_settings')->insert([
            'id' => 'blob_api_delete_url',
            'name' => 'Delete URL',
            'val' => self::CUSTOM_DELETE_URL,
        ]);

        Http::fake([
            self::LOGIN_URL => Http::response(['token' => 'jwt-token'], 200),
            self::CUSTOM_DELETE_URL => Http::response(['deleted' => true], 200),
        ]);

        $this->assertTrue(function_exists('deleteFromBlobStorage'), 'deleteFromBlobStorage helper missing.');
        $result = deleteFromBlobStorage('aims-cntr', 'test/news-and-update/old.pdf');

        $this->assertTrue($result);
        Http::assertSent(function ($request) {
            return $request->url() === self::CUSTOM_DELETE_URL
                && $request->method() === 'POST'
                && $request->isForm()
                && $request->hasHeader('Authorization', 'Bearer jwt-token')
                && $request['ContainerName'] === 'aims-cntr'
                && $request['FilePath'] === 'test/news-and-update/old.pdf'
                && $request['UserName'] === self::BLOB_USERNAME;
        });
    }

    public function test_delete_from_blob_storage_falls_back_to_derived_upload_url(): void
    {
        Http::fake([
            self::LOGIN_URL => Http::response(['token' => 'jwt-token'], 200),
            self::DELETE_URL => Http::response(['deleted' => true], 200),
        ]);

        $this->assertTrue(function_exists('deleteFromBlobStorage'), 'deleteFromBlobStorage helper missing.');
        $result = deleteFromBlobStorage('aims-cntr', 'aims/news-and-update/a.jpg');

        $this->assertTrue($result);
        Http::assertSent(fn ($request) => $request->url() === self::DELETE_URL
            && $request['ContainerName'] === 'aims-cntr'
            && $request['FilePath'] === 'aims/news-and-update/a.jpg'
            && $request['UserName'] === self::BLOB_USERNAME);
    }

    public function test_delete_from_blob_storage_returns_false_on_empty_path_without_http_call(): void
    {
        Http::fake();

        $this->assertTrue(function_exists('deleteFromBlobStorage'), 'deleteFromBlobStorage helper missing.');
        $this->assertFalse(deleteFromBlobStorage('aims-cntr', ''));
        $this->assertFalse(deleteFromBlobStorage('aims-cntr', null));
        Http::assertNothingSent();
    }

    public function test_delete_from_blob_storage_returns_false_on_http_failure(): void
    {
        Http::fake([
            self::LOGIN_URL => Http::response(['token' => 'jwt-token'], 200),
            self::DELETE_URL => Http::response(['message' => 'Internal error'], 500),
        ]);

        $this->assertTrue(function_exists('deleteFromBlobStorage'), 'deleteFromBlobStorage helper missing.');
        $this->assertFalse(deleteFromBlobStorage('aims-cntr', 'test/news-and-update/fail.pdf'));
    }

    public function test_destroy_deletes_blob_and_soft_deletes_record(): void
    {
        $news = $this->createNewsRecord('test/news-and-update/destroy.pdf', 'destroy.pdf');

        Http::fake([
            self::LOGIN_URL => Http::response(['token' => 'jwt-token'], 200),
            self::DELETE_URL => Http::response(['deleted' => true], 200),
        ]);

        $controller = new NewsAndUpdateController();
        $response = $controller->destroy($news->id);

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertSoftDeleted('dashboard_news_and_update', ['id' => $news->id]);
        Http::assertSent(fn ($request) => $request->url() === self::DELETE_URL
            && $request['ContainerName'] === 'aims-cntr'
            && $request['FilePath'] === 'test/news-and-update/destroy.pdf'
            && $request['UserName'] === self::BLOB_USERNAME);
    }

    public function test_destroy_still_soft_deletes_record_when_delete_blobs_fails(): void
    {
        $news = $this->createNewsRecord('test/news-and-update/destroy-fail.pdf', 'destroy-fail.pdf');

        Http::fake([
            self::LOGIN_URL => Http::response(['token' => 'jwt-token'], 200),
            self::DELETE_URL => Http::response(['message' => 'boom'], 500),
        ]);

        $controller = new NewsAndUpdateController();
        $response = $controller->destroy($news->id);

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertSoftDeleted('dashboard_news_and_update', ['id' => $news->id]);
        Http::assertSent(fn ($req) => $req->url() === self::DELETE_URL
            && $req['FilePath'] === 'test/news-and-update/destroy-fail.pdf');
    }

    public function test_destroy_skips_delete_blobs_when_record_has_no_url(): void
    {
        $news = $this->createNewsRecord(null, null);
        Http::fake();

        $controller = new NewsAndUpdateController();
        $response = $controller->destroy($news->id);

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertSoftDeleted('dashboard_news_and_update', ['id' => $news->id]);
        Http::assertNothingSent();
    }

    public function test_update_with_remove_attachment_clears_columns_and_deletes_blob(): void
    {
        $news = $this->createNewsRecord('test/news-and-update/remove-me.pdf', 'remove-me.pdf');

        Http::fake([
            self::LOGIN_URL => Http::response(['token' => 'jwt-token'], 200),
            self::DELETE_URL => Http::response(['deleted' => true], 200),
        ]);

        $request = Request::create('/api/dashboard-portal/news-and-update/' . $news->id, 'POST', [
            'title' => 'Berita Baru',
            'visible' => 'true',
            'description' => 'Tanpa lampiran',
            'remove_attachment' => '1',
        ]);

        $controller = new NewsAndUpdateController();
        $response = $controller->update($request, $news->id);

        $this->assertEquals(200, $response->getStatusCode());
        $fresh = $news->fresh();
        $this->assertNull($fresh->attc);
        $this->assertNull($fresh->url);
        $this->assertNull($fresh->blob_url);
        $this->assertNull($fresh->blob_response);
        Http::assertSent(fn ($request) => $request->url() === self::DELETE_URL
            && $request['FilePath'] === 'test/news-and-update/remove-me.pdf'
            && $request['UserName'] === self::BLOB_USERNAME);
    }

    public function test_update_with_remove_attachment_still_clears_db_when_delete_blobs_fails(): void
    {
        $news = $this->createNewsRecord('test/news-and-update/remove-fail.pdf', 'remove-fail.pdf');

        Http::fake([
            self::LOGIN_URL => Http::response(['token' => 'jwt-token'], 200),
            self::DELETE_URL => Http::response(['message' => 'error'], 500),
        ]);

        $request = Request::create('/api/dashboard-portal/news-and-update/' . $news->id, 'POST', [
            'title' => 'Berita Baru',
            'visible' => 'true',
            'remove_attachment' => '1',
        ]);

        $controller = new NewsAndUpdateController();
        $response = $controller->update($request, $news->id);

        $this->assertEquals(200, $response->getStatusCode());
        $fresh = $news->fresh();
        $this->assertNull($fresh->attc);
        $this->assertNull($fresh->url);
        $this->assertNull($fresh->blob_url);
        $this->assertNull($fresh->blob_response);
        Http::assertSent(fn ($req) => $req->url() === self::DELETE_URL
            && $req['FilePath'] === 'test/news-and-update/remove-fail.pdf');
    }

    public function test_update_without_file_or_remove_flag_keeps_attachment_and_skips_delete(): void
    {
        $news = $this->createNewsRecord('test/news-and-update/keep.pdf', 'keep.pdf');
        Http::fake();

        $request = Request::create('/api/dashboard-portal/news-and-update/' . $news->id, 'POST', [
            'title' => 'Judul Diubah',
            'visible' => 'true',
            'description' => 'Lampiran tetap',
        ]);

        $controller = new NewsAndUpdateController();
        $response = $controller->update($request, $news->id);

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertEquals('test/news-and-update/keep.pdf', $news->fresh()->url);
        Http::assertNothingSent();
    }

    public function test_update_replacing_file_deletes_old_blob_after_successful_upload(): void
    {
        $news = $this->createNewsRecord('test/news-and-update/old-replace.pdf', 'old-replace.pdf');

        Http::fake([
            self::LOGIN_URL => Http::response(['token' => 'jwt-token'], 200),
            self::DELETE_URL => Http::response(['deleted' => true], 200),
        ]);

        $controller = new class extends NewsAndUpdateController {
            protected function uploadFileToBlob(string $fileName, string $realPath): ?array
            {
                return [
                    'fileBlobUrl' => 'https://blob.test/aims-cntr/test/news-and-update/new-replace.pdf',
                    'fileBlobPathName' => 'test/news-and-update/new-replace.pdf',
                    'blobResponse' => [['fileName' => 'test/news-and-update/new-replace.pdf']],
                ];
            }
        };

        $request = Request::create(
            '/api/dashboard-portal/news-and-update/' . $news->id,
            'POST',
            ['title' => 'Berita Ganti File', 'visible' => 'true'],
            [],
            ['file' => UploadedFile::fake()->create('new-replace.pdf', 100, 'application/pdf')]
        );

        $response = $controller->update($request, $news->id);

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertEquals('test/news-and-update/new-replace.pdf', $news->fresh()->url);
        Http::assertSent(fn ($req) => $req->url() === self::DELETE_URL
            && $req['ContainerName'] === 'aims-cntr'
            && $req['FilePath'] === 'test/news-and-update/old-replace.pdf'
            && $req['UserName'] === self::BLOB_USERNAME);
    }

    public function test_update_does_not_delete_old_blob_when_new_upload_fails(): void
    {
        $news = $this->createNewsRecord('test/news-and-update/old-safe.pdf', 'old-safe.pdf');
        Http::fake();

        $controller = new class extends NewsAndUpdateController {
            protected function uploadFileToBlob(string $fileName, string $realPath): ?array
            {
                return [
                    'fileBlobUrl' => null,
                    'fileBlobPathName' => null,
                    'blobResponse' => null,
                ];
            }
        };

        $request = Request::create(
            '/api/dashboard-portal/news-and-update/' . $news->id,
            'POST',
            ['title' => 'Berita Gagal Upload', 'visible' => 'true'],
            [],
            ['file' => UploadedFile::fake()->create('broken.pdf', 100, 'application/pdf')]
        );

        $response = $controller->update($request, $news->id);

        $this->assertEquals(500, $response->getStatusCode());
        $this->assertEquals('test/news-and-update/old-safe.pdf', $news->fresh()->url);
        Http::assertNothingSent();
    }
}
