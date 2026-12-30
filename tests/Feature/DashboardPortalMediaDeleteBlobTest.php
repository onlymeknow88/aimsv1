<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\DashboardPortal\app\Models\Banner;
use Modules\DashboardPortal\app\Models\Slideshow;
use Modules\DashboardPortal\Http\Controllers\Api\BannerController;
use Modules\DashboardPortal\Http\Controllers\Api\SlideshowController;
use Tests\TestCase;

class DashboardPortalMediaDeleteBlobTest extends TestCase
{
    private const LOGIN_URL = 'https://blob.test/Login';
    private const UPLOAD_URL = 'https://blob.test/api/Attachment/UploadBlobs';
    private const DELETE_URL = 'https://blob.test/api/Attachment/DeleteBlobs';
    private const BLOB_USERNAME = 'blobUser';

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

        if (!Schema::hasTable('dashboard_banner')) {
            Schema::create('dashboard_banner', function (Blueprint $table) {
                $table->id();
                $table->uuid('user_id')->nullable();
                $table->string('visible')->nullable();
                $table->string('name')->nullable();
                $table->string('description')->nullable();
                $table->string('attc')->nullable();
                $table->string('url')->nullable();
                $table->string('blob_url')->nullable();
                $table->longText('blob_response')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (!Schema::hasTable('dashboard_slideshow')) {
            Schema::create('dashboard_slideshow', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('user_id')->nullable();
                $table->string('name')->nullable();
                $table->string('visible')->nullable();
                $table->string('description')->nullable();
                $table->string('attc')->nullable();
                $table->string('url')->nullable();
                $table->string('blob_url')->nullable();
                $table->longText('blob_response')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        DB::table('app_settings')->delete();
        DB::table('dashboard_banner')->delete();
        DB::table('dashboard_slideshow')->delete();

        DB::table('app_settings')->insert([
            ['id' => 'blob_api_login_url', 'name' => 'Login URL', 'val' => self::LOGIN_URL],
            ['id' => 'blob_api_login_username', 'name' => 'Username', 'val' => self::BLOB_USERNAME],
            ['id' => 'blob_api_login_password', 'name' => 'Password', 'val' => 'secret'],
            ['id' => 'blob_api_upload_url', 'name' => 'Upload URL', 'val' => self::UPLOAD_URL],
            ['id' => 'blob_api_delete_url', 'name' => 'Delete URL', 'val' => self::DELETE_URL],
        ]);
    }

    private function createBanner(?string $blobPath = 'test/banner/old.jpg'): Banner
    {
        return Banner::create([
            'name' => 'Banner Lama',
            'visible' => 'true',
            'description' => 'Deskripsi banner',
            'attc' => $blobPath ? 'old.jpg' : null,
            'url' => $blobPath,
            'blob_url' => $blobPath ? 'https://blob.test/aims-cntr/' . $blobPath : null,
        ]);
    }

    private function createSlideshow(?string $blobPath = 'test/slideshow/old.mp4'): Slideshow
    {
        return Slideshow::create([
            'id' => (string) Str::uuid(),
            'name' => 'Slideshow Lama',
            'visible' => 'true',
            'description' => 'Deskripsi slideshow',
            'attc' => $blobPath ? 'old.mp4' : null,
            'url' => $blobPath,
            'blob_url' => $blobPath ? 'https://blob.test/aims-cntr/' . $blobPath : null,
        ]);
    }

    private function fakeBlobDelete(int $status = 200): void
    {
        Http::fake([
            self::LOGIN_URL => Http::response(['token' => 'jwt-token'], 200),
            self::DELETE_URL => Http::response(['deleted' => $status === 200], $status),
        ]);
    }

    // ── Banner ────────────────────────────────────────────────────────────────

    public function test_delete_banner_deletes_blob_and_soft_deletes_record(): void
    {
        $banner = $this->createBanner('test/banner/destroy.jpg');
        $this->fakeBlobDelete(200);

        $response = (new BannerController())->deleteBanner($banner->id);

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertSoftDeleted('dashboard_banner', ['id' => $banner->id]);
        Http::assertSent(fn ($req) => $req->url() === self::DELETE_URL
            && $req->isForm()
            && $req['ContainerName'] === 'aims-cntr'
            && $req['FilePath'] === 'test/banner/destroy.jpg'
            && $req['UserName'] === self::BLOB_USERNAME);
    }

    public function test_delete_banner_still_soft_deletes_when_delete_blobs_fails(): void
    {
        $banner = $this->createBanner('test/banner/fail.jpg');
        $this->fakeBlobDelete(500);

        $response = (new BannerController())->deleteBanner($banner->id);

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertSoftDeleted('dashboard_banner', ['id' => $banner->id]);
        Http::assertSent(fn ($req) => $req->url() === self::DELETE_URL
            && $req['FilePath'] === 'test/banner/fail.jpg');
    }

    public function test_delete_banner_skips_delete_blobs_when_url_is_empty(): void
    {
        $banner = $this->createBanner(null);
        Http::fake();

        $response = (new BannerController())->deleteBanner($banner->id);

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertSoftDeleted('dashboard_banner', ['id' => $banner->id]);
        Http::assertNothingSent();
    }

    public function test_update_banner_replacing_file_deletes_old_blob_after_upload(): void
    {
        $banner = $this->createBanner('test/banner/old-replace.jpg');
        $this->fakeBlobDelete(200);

        $controller = new class extends BannerController {
            protected function uploadFileToBlob(string $fileName, string $realPath): ?array
            {
                return [
                    'fileBlobUrl' => 'https://blob.test/aims-cntr/test/banner/new-replace.jpg',
                    'fileBlobPathName' => 'test/banner/new-replace.jpg',
                    'blobResponse' => [['fileName' => 'test/banner/new-replace.jpg']],
                ];
            }
        };

        $request = Request::create(
            '/api/dashboard-portal/banners/' . $banner->id,
            'POST',
            ['name' => 'Banner Baru', 'visible' => 'true'],
            [],
            ['file' => UploadedFile::fake()->create('new-replace.jpg', 100, 'image/jpeg')]
        );

        $response = $controller->updateBanner($request, $banner->id);

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertEquals('test/banner/new-replace.jpg', $banner->fresh()->url);
        Http::assertSent(fn ($req) => $req->url() === self::DELETE_URL
            && $req->isForm()
            && $req['FilePath'] === 'test/banner/old-replace.jpg'
            && $req['UserName'] === self::BLOB_USERNAME);
    }

    public function test_update_banner_does_not_delete_old_blob_when_upload_fails(): void
    {
        $banner = $this->createBanner('test/banner/old-safe.jpg');
        Http::fake();

        $controller = new class extends BannerController {
            protected function uploadFileToBlob(string $fileName, string $realPath): ?array
            {
                return ['fileBlobUrl' => null, 'fileBlobPathName' => null, 'blobResponse' => null];
            }
        };

        $request = Request::create(
            '/api/dashboard-portal/banners/' . $banner->id,
            'POST',
            ['name' => 'Banner Gagal', 'visible' => 'true'],
            [],
            ['file' => UploadedFile::fake()->create('broken.jpg', 100, 'image/jpeg')]
        );

        $response = $controller->updateBanner($request, $banner->id);

        $this->assertEquals(500, $response->getStatusCode());
        $this->assertEquals('test/banner/old-safe.jpg', $banner->fresh()->url);
        Http::assertNothingSent();
    }

    public function test_update_banner_without_file_keeps_blob_and_skips_delete(): void
    {
        $banner = $this->createBanner('test/banner/keep.jpg');
        Http::fake();

        $request = Request::create('/api/dashboard-portal/banners/' . $banner->id, 'POST', [
            'name' => 'Banner Edit Teks',
            'visible' => 'true',
        ]);

        $response = (new BannerController())->updateBanner($request, $banner->id);

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertEquals('test/banner/keep.jpg', $banner->fresh()->url);
        Http::assertNothingSent();
    }

    // ── Slideshow ─────────────────────────────────────────────────────────────

    public function test_delete_slideshow_deletes_blob_and_soft_deletes_record(): void
    {
        $slide = $this->createSlideshow('test/slideshow/destroy.mp4');
        $this->fakeBlobDelete(200);

        $response = (new SlideshowController())->deleteSlideShow($slide->id);

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertSoftDeleted('dashboard_slideshow', ['id' => $slide->id]);
        Http::assertSent(fn ($req) => $req->url() === self::DELETE_URL
            && $req->isForm()
            && $req['ContainerName'] === 'aims-cntr'
            && $req['FilePath'] === 'test/slideshow/destroy.mp4'
            && $req['UserName'] === self::BLOB_USERNAME);
    }

    public function test_delete_slideshow_still_soft_deletes_when_delete_blobs_fails(): void
    {
        $slide = $this->createSlideshow('test/slideshow/fail.mp4');
        $this->fakeBlobDelete(500);

        $response = (new SlideshowController())->deleteSlideShow($slide->id);

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertSoftDeleted('dashboard_slideshow', ['id' => $slide->id]);
        Http::assertSent(fn ($req) => $req->url() === self::DELETE_URL
            && $req['FilePath'] === 'test/slideshow/fail.mp4');
    }

    public function test_delete_slideshow_skips_delete_blobs_when_url_is_empty(): void
    {
        $slide = $this->createSlideshow(null);
        Http::fake();

        $response = (new SlideshowController())->deleteSlideShow($slide->id);

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertSoftDeleted('dashboard_slideshow', ['id' => $slide->id]);
        Http::assertNothingSent();
    }

    public function test_update_slideshow_replacing_file_deletes_old_blob_after_upload(): void
    {
        $slide = $this->createSlideshow('test/slideshow/old-replace.mp4');
        $this->fakeBlobDelete(200);

        $controller = new class extends SlideshowController {
            protected function uploadFileToBlob(string $fileName, string $realPath): ?array
            {
                return [
                    'fileBlobUrl' => 'https://blob.test/aims-cntr/test/slideshow/new-replace.mp4',
                    'fileBlobPathName' => 'test/slideshow/new-replace.mp4',
                    'blobResponse' => [['fileName' => 'test/slideshow/new-replace.mp4']],
                ];
            }
        };

        $request = Request::create(
            '/api/dashboard-portal/slideshows/' . $slide->id,
            'POST',
            ['name' => 'Slideshow Baru', 'visible' => 'true'],
            [],
            ['file' => UploadedFile::fake()->create('new-replace.mp4', 100, 'video/mp4')]
        );

        $response = $controller->updateSlideShow($request, $slide->id);

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertEquals('test/slideshow/new-replace.mp4', $slide->fresh()->url);
        Http::assertSent(fn ($req) => $req->url() === self::DELETE_URL
            && $req->isForm()
            && $req['FilePath'] === 'test/slideshow/old-replace.mp4'
            && $req['UserName'] === self::BLOB_USERNAME);
    }

    public function test_update_slideshow_does_not_delete_old_blob_when_upload_fails(): void
    {
        $slide = $this->createSlideshow('test/slideshow/old-safe.mp4');
        Http::fake();

        $controller = new class extends SlideshowController {
            protected function uploadFileToBlob(string $fileName, string $realPath): ?array
            {
                return ['fileBlobUrl' => null, 'fileBlobPathName' => null, 'blobResponse' => null];
            }
        };

        $request = Request::create(
            '/api/dashboard-portal/slideshows/' . $slide->id,
            'POST',
            ['name' => 'Slideshow Gagal', 'visible' => 'true'],
            [],
            ['file' => UploadedFile::fake()->create('broken.mp4', 100, 'video/mp4')]
        );

        $response = $controller->updateSlideShow($request, $slide->id);

        $this->assertEquals(500, $response->getStatusCode());
        $this->assertEquals('test/slideshow/old-safe.mp4', $slide->fresh()->url);
        Http::assertNothingSent();
    }

    public function test_update_slideshow_without_file_keeps_blob_and_skips_delete(): void
    {
        $slide = $this->createSlideshow('test/slideshow/keep.mp4');
        Http::fake();

        $request = Request::create('/api/dashboard-portal/slideshows/' . $slide->id, 'POST', [
            'name' => 'Slideshow Edit Teks',
            'visible' => 'true',
        ]);

        $response = (new SlideshowController())->updateSlideShow($request, $slide->id);

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertEquals('test/slideshow/keep.mp4', $slide->fresh()->url);
        Http::assertNothingSent();
    }
}
