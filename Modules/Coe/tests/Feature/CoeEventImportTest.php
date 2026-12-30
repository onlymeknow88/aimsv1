<?php

namespace Modules\Coe\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Modules\Coe\Entities\Category;
use Modules\Coe\Entities\Event;
use Modules\Coe\Services\CoeEventTemplateService;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class CoeEventImportTest extends TestCase
{
    public function test_user_can_download_coe_event_template()
    {
        $response = $this->get('/api/coe/events/download-template');
        $response->assertStatus(200);
        $response->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }

    public function test_admin_can_import_coe_events_from_excel()
    {
        try {
            \DB::connection('mysql')->getPdo();
            config(['database.default' => 'mysql']);
            \DB::purge();
        } catch (\Throwable $e) {
            $this->markTestSkipped('MySQL not available');
        }

        $admin = User::firstOrCreate(
            ['email' => 'admin_coe_import@aims.test'],
            ['name' => 'Admin COE Import', 'role' => 'super_admin', 'password' => bcrypt('demo-password')]
        );
        $admin->role = 'super_admin';
        $admin->save();

        $category = Category::firstOrCreate(
            ['name' => 'Kategori Uji Import'],
            ['color' => '#3b82f6']
        );

        $templateService = new CoeEventTemplateService();
        $spreadsheet = $templateService->generate();
        $sheet = $spreadsheet->getSheetByName('Template_Agenda_COE');

        // Pastikan baris 5 memakai kategori yang valid
        $testTitle = 'Agenda Uji Otomatis ' . uniqid();
        $sheet->setCellValue('B5', $testTitle);
        $sheet->setCellValue('C5', $category->name);

        $tempPath = tempnam(sys_get_temp_dir(), 'test_import_') . '.xlsx';
        $writer = new Xlsx($spreadsheet);
        $writer->save($tempPath);

        $uploadedFile = new UploadedFile(
            $tempPath,
            'test_events.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );

        $response = $this->actingAs($admin)
            ->postJson('/api/coe/events/import', [
                'file' => $uploadedFile,
                'send_notification' => false,
            ]);

        @unlink($tempPath);

        $response->assertStatus(200);
        $response->assertJsonPath('result.success', true);
        $this->assertGreaterThan(0, $response->json('result.created'));

        $this->assertDatabaseHas('coe_events', [
            'title' => $testTitle,
            'category_id' => $category->id,
        ]);

        Event::where('title', $testTitle)->forceDelete();
        $category->forceDelete();
    }
}
