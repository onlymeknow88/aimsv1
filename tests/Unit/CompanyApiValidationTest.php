<?php

namespace Tests\Unit;

use App\Http\Controllers\Admin\Api\CompanyController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Tests\TestCase;

class CompanyApiValidationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Create temporary in-memory sqlite schema for companies
        if (!Schema::hasTable('companies')) {
            Schema::create('companies', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('company_name');
                $table->string('document_code')->nullable();
                $table->string('address')->nullable();
                $table->string('email')->nullable();
                $table->string('phone_number')->nullable();
                $table->string('type')->nullable();
                $table->uuid('ccow_id')->nullable();
                $table->uuid('contractor_id')->nullable();
                $table->uuid('subcontractor_id')->nullable();
                $table->uuid('subsubcontractor_id')->nullable();
                $table->uuid('user_id')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }
    }

    public function test_update_returns_422_when_validation_fails(): void
    {
        $company = \App\Models\Company::create([
            'company_name' => 'Original Name',
            'document_code' => 'ORG',
        ]);
        $id = $company->id;

        $controller = new CompanyController();
        // Missing required company_name
        $request = Request::create("/api/admin/companies/{$id}/update", 'POST', []);

        $response = $controller->update($request, $id);

        // Should return 422 Unprocessable Entity, NOT 500 Internal Server Error
        $this->assertEquals(422, $response->getStatusCode());
        $data = $response->getData(true);
        $this->assertEquals(422, $data['meta']['code']);
        $this->assertEquals('error', $data['meta']['status']);
    }

    public function test_update_returns_404_when_company_not_found(): void
    {
        $nonExistentId = '99999999-9999-9999-9999-999999999999';
        $controller = new CompanyController();
        $request = Request::create("/api/admin/companies/{$nonExistentId}/update", 'POST', [
            'company_name' => 'Any Name',
        ]);

        $response = $controller->update($request, $nonExistentId);

        $this->assertEquals(404, $response->getStatusCode());
    }

    public function test_store_returns_422_when_validation_fails(): void
    {
        $controller = new CompanyController();
        // Missing required company_name
        $request = Request::create("/api/admin/companies", 'POST', []);

        $response = $controller->store($request);

        // Should return 422 Unprocessable Entity, NOT 500 Internal Server Error
        $this->assertEquals(422, $response->getStatusCode());
        $data = $response->getData(true);
        $this->assertEquals(422, $data['meta']['code']);
        $this->assertEquals('error', $data['meta']['status']);
    }

    public function test_update_allows_same_company_name_as_soft_deleted_record(): void
    {
        // Create a soft deleted company with name 'Alpha Corp'
        $deletedCompany = \App\Models\Company::create([
            'company_name' => 'Alpha Corp',
            'document_code' => 'ALP',
        ]);
        $deletedCompany->delete(); // soft delete

        // Create an active company with name 'Beta Corp'
        $activeCompany = \App\Models\Company::create([
            'company_name' => 'Beta Corp',
            'document_code' => 'BET',
        ]);
        $activeId = $activeCompany->id;

        $controller = new CompanyController();
        // Update active company to rename to 'Alpha Corp' (which is only held by soft-deleted record)
        $request = Request::create("/api/admin/companies/{$activeId}/update", 'POST', [
            'company_name' => 'Alpha Corp',
            'document_code' => 'BET',
        ]);

        $response = $controller->update($request, $activeId);

        $this->assertEquals(200, $response->getStatusCode(), 'Expected 200 OK because the conflicting record is soft-deleted, but got: ' . $response->getContent());
    }
}
