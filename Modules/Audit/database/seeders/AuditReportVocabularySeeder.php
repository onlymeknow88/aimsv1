<?php

namespace Modules\Audit\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * FIX-010/016 UAT (Ref 6-9):
 * Migrasi kosakata BA Tahap Awal ke standar acuan:
 *  - Laik -> Tersedia, Tidak Laik -> Tidak Tersedia (Bag C)
 *  - Cukup -> Lengkap, Tidak Cukup -> Tidak Lengkap (Bag D)
 *  - Status: Laik -> Layak, Tidak Laik -> Tidak Layak
 *  - Evaluasi: Cukup -> Dapat Dilanjutkan (negatif sudah sesuai)
 */
class AuditReportVocabularySeeder extends Seeder
{
    public function run(): void
    {
        $map = [
            'organizational_profile' => ['Laik' => 'Tersedia', 'Tidak Laik' => 'Tidak Tersedia'],
            'risk_profile' => ['Laik' => 'Tersedia', 'Tidak Laik' => 'Tidak Tersedia'],
            'safety_performance_data' => ['Laik' => 'Tersedia', 'Tidak Laik' => 'Tidak Tersedia'],
            'auditi_collaboration' => ['Laik' => 'Tersedia', 'Tidak Laik' => 'Tidak Tersedia'],
            'time_availability' => ['Laik' => 'Tersedia', 'Tidak Laik' => 'Tidak Tersedia'],
            'other_resources_availability' => ['Laik' => 'Tersedia', 'Tidak Laik' => 'Tidak Tersedia'],
            'fulfillment_of_safety' => ['Laik' => 'Tersedia', 'Tidak Laik' => 'Tidak Tersedia'],
            'eligibility_status' => ['Laik' => 'Layak', 'Tidak Laik' => 'Tidak Layak'],
            'evaluation_of_documentation' => ['Cukup' => 'Dapat Dilanjutkan'],
        ];
        foreach (['element_1', 'element_2', 'element_3', 'element_4', 'element_5', 'element_6', 'element_7'] as $el) {
            $map[$el] = ['Cukup' => 'Lengkap', 'Tidak Cukup' => 'Tidak Lengkap'];
        }
        foreach ($map as $col => $pairs) {
            foreach ($pairs as $from => $to) {
                DB::table('audit_implementation_report_details')->where($col, $from)->update([$col => $to]);
            }
        }
        $this->command->info('Audit report vocabulary migrated (FIX-010).');
    }
}
