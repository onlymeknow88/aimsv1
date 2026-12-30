<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Modules\DashboardPortal\Http\Controllers\Api\NewsAndUpdateController;
use Tests\TestCase;

class NewsAndUpdateUploadLimitTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (DB::getDriverName() === 'sqlite' && !Schema::hasTable('dashboard_news_and_update')) {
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
    }

    private function makeNewsRequest(string $method, int $kilobytes): Request
    {
        return Request::create(
            '/api/dashboard-portal/news-and-update',
            $method,
            [
                'title' => 'Kepmenaker No. 351 Tahun 2027',
                'description' => 'Petunjuk Pelaksanaan BK3N Tahun 2027',
                'visible' => 'true',
            ],
            [],
            [
                'file' => UploadedFile::fake()->create('kepmen.pdf', $kilobytes, 'application/pdf'),
            ]
        );
    }

    public function test_store_accepts_pdf_up_to_30mb(): void
    {
        $controller = new NewsAndUpdateController();

        foreach ([11418, 30720] as $sizeKb) {
            try {
                $response = $controller->store($this->makeNewsRequest('POST', $sizeKb));
                $this->assertNotEquals(422, $response->getStatusCode(), "Expected {$sizeKb} KB PDF to pass validation.");
            } catch (ValidationException $e) {
                $this->fail("Expected {$sizeKb} KB PDF to pass validation, got: " . json_encode($e->errors()));
            }
        }
    }

    public function test_store_rejects_pdf_larger_than_30mb(): void
    {
        $controller = new NewsAndUpdateController();

        try {
            $controller->store($this->makeNewsRequest('POST', 30721));
            $this->fail('Expected ValidationException for 30721 KB PDF.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('file', $e->errors());
            $this->assertStringContainsString('30720 kilobytes', $e->errors()['file'][0]);
        }
    }

    public function test_update_accepts_pdf_up_to_30mb(): void
    {
        $id = '11111111-1111-1111-1111-111111111111';
        DB::table('dashboard_news_and_update')->insert([
            'id' => $id,
            'title' => 'Existing News',
            'visible' => 'true',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $controller = new NewsAndUpdateController();

        foreach ([11418, 30720] as $sizeKb) {
            try {
                $response = $controller->update($this->makeNewsRequest('POST', $sizeKb), $id);
                $this->assertNotEquals(422, $response->getStatusCode(), "Expected {$sizeKb} KB PDF to pass validation.");
            } catch (ValidationException $e) {
                $this->fail("Expected {$sizeKb} KB PDF to pass validation, got: " . json_encode($e->errors()));
            }
        }
    }

    public function test_update_rejects_pdf_larger_than_30mb(): void
    {
        $id = '22222222-2222-2222-2222-222222222222';
        DB::table('dashboard_news_and_update')->insert([
            'id' => $id,
            'title' => 'Existing News',
            'visible' => 'true',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $controller = new NewsAndUpdateController();

        try {
            $controller->update($this->makeNewsRequest('POST', 30721), $id);
            $this->fail('Expected ValidationException for 30721 KB PDF.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('file', $e->errors());
            $this->assertStringContainsString('30720 kilobytes', $e->errors()['file'][0]);
        }
    }
}
