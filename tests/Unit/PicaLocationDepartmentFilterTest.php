<?php

namespace Tests\Unit;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Modules\Pica\App\Exports\PicaActiveDocumentExport;
use Modules\Pica\Entities\PicaDocument;
use Tests\TestCase;

class PicaLocationDepartmentFilterTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('pica_documents');
        Schema::create('pica_documents', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('identity_id')->nullable();
            $table->uuid('department_id')->nullable();
            $table->uuid('location_id')->nullable();
            $table->string('published')->nullable();
            $table->string('status')->nullable();
            $table->date('date')->nullable();
            $table->timestamps();
        });
    }

    public function test_parse_id_list_handles_csv_array_and_empty_values(): void
    {
        $this->assertSame([], PicaDocument::parseIdList(null));
        $this->assertSame([], PicaDocument::parseIdList(' , , '));
        $this->assertSame(['d1', 'd2'], PicaDocument::parseIdList('d1, d2, d1, '));
        $this->assertSame(['d1', 'd2'], PicaDocument::parseIdList(['d1', '', ' d2 ', 'd1']));
    }

    public function test_scope_filters_by_location_and_multiple_departments(): void
    {
        PicaDocument::query()->create(['identity_id' => 'DOC-1', 'department_id' => 'dept-a', 'location_id' => 'loc-1']);
        PicaDocument::query()->create(['identity_id' => 'DOC-2', 'department_id' => 'dept-b', 'location_id' => 'loc-1']);
        PicaDocument::query()->create(['identity_id' => 'DOC-3', 'department_id' => 'dept-c', 'location_id' => 'loc-1']);
        PicaDocument::query()->create(['identity_id' => 'DOC-4', 'department_id' => 'dept-a', 'location_id' => 'loc-2']);

        $ids = PicaDocument::query()
            ->filterByLocationAndDepartments('loc-1', 'dept-a,dept-b')
            ->orderBy('identity_id')
            ->pluck('identity_id')
            ->all();

        $this->assertSame(['DOC-1', 'DOC-2'], $ids);
    }

    public function test_scope_ignores_empty_location_and_empty_departments(): void
    {
        PicaDocument::query()->create(['identity_id' => 'DOC-1', 'department_id' => 'dept-a', 'location_id' => 'loc-1']);
        PicaDocument::query()->create(['identity_id' => 'DOC-2', 'department_id' => 'dept-b', 'location_id' => 'loc-2']);

        $ids = PicaDocument::query()
            ->filterByLocationAndDepartments('', ' , ')
            ->orderBy('identity_id')
            ->pluck('identity_id')
            ->all();

        $this->assertSame(['DOC-1', 'DOC-2'], $ids);
    }

    public function test_export_query_applies_location_id_and_department_ids_filters(): void
    {
        PicaDocument::query()->create(['identity_id' => 'DOC-1', 'published' => 'Publish', 'status' => 'Open', 'department_id' => 'dept-a', 'location_id' => 'loc-1']);
        PicaDocument::query()->create(['identity_id' => 'DOC-2', 'published' => 'Publish', 'status' => 'Open', 'department_id' => 'dept-b', 'location_id' => 'loc-1']);
        PicaDocument::query()->create(['identity_id' => 'DOC-3', 'published' => 'Publish', 'status' => 'Open', 'department_id' => 'dept-c', 'location_id' => 'loc-1']);
        PicaDocument::query()->create(['identity_id' => 'DOC-4', 'published' => 'Publish', 'status' => 'Open', 'department_id' => 'dept-a', 'location_id' => 'loc-2']);

        $export = new PicaActiveDocumentExport([
            'location_id'    => 'loc-1',
            'department_ids' => 'dept-a,dept-b',
        ]);

        $ids = $export->query()->orderBy('identity_id')->pluck('identity_id')->all();
        $this->assertSame(['DOC-1', 'DOC-2'], $ids);
    }

    public function test_export_query_preserves_forced_department_scope_when_department_ids_provided(): void
    {
        PicaDocument::query()->create(['identity_id' => 'DOC-1', 'published' => 'Publish', 'status' => 'Open', 'department_id' => 'dept-a', 'location_id' => 'loc-1']);
        PicaDocument::query()->create(['identity_id' => 'DOC-2', 'published' => 'Publish', 'status' => 'Open', 'department_id' => 'dept-b', 'location_id' => 'loc-1']);

        $export = new PicaActiveDocumentExport([
            'department_id'  => 'dept-a',
            'department_ids' => 'dept-a,dept-b',
        ]);

        $ids = $export->query()->orderBy('identity_id')->pluck('identity_id')->all();
        $this->assertSame(['DOC-1'], $ids);
    }
}
