<?php

namespace Modules\Audit\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * FIX-016 UAT (Ref 3-5): urutan resmi tampil.
 *  - 10 indikator Data Kinerja Keselamatan sesuai template SMKP.
 *  - 7 kondisi Dasar Faktor Penyesuaian dinomori 1-7 stabil (urutan
 *    persis Surat Edaran Minerba perlu konfirmasi owner).
 */
class AuditMasterSortOrderSeeder extends Seeder
{
    private const SAFETY = [
        'Jumlah Kecelakaan Tambang Berakibat Cidera Ringan',
        'Jumlah Kecelakaan Tambang Berakibat Cidera Berat',
        'Jumlah Kecelakaan Tambang Berakibat Mati',
        'Frequency Rate Kecelakaan Tambang',
        'Severity Rate Kecelakaan Tambang',
        'Jumlah Kejadian Berbahaya',
        'Absence Severity Rate',
        'Morbidity Frequency Rate',
        'Jumlah Kejadian Akibat Penyakit Tenaga Kerja',
        'Frekuensi Penyakit Akibat Kerja',
    ];

    private const ADJUSTMENT = [
        'Jarak antar objek',
        'lebih dari satu metode',
        'fasilitas pengolahan',
        'kecelakaan perusahaan tahun terakhir',
        'berdasarkan absensi',
        'berbahaya serupa dan berulang',
        'akibat penyakit tenaga kerja',
    ];

    public function run(): void
    {
        foreach (self::SAFETY as $i => $name) {
            DB::table('audit_master_safety_performances')
                ->where('name', 'like', '%' . $name . '%')
                ->update(['sort_order' => $i + 1]);
        }
        // Urutan persis Lampiran I Surat DJMB B-6450/MB.07/DBT.KP/2022.
        foreach (self::ADJUSTMENT as $i => $keyword) {
            DB::table('audit_master_adjustment_factors')
                ->where('name', 'like', '%' . $keyword . '%')
                ->update(['sort_order' => $i + 1]);
        }
        $this->command->info('Audit master sort order set (FIX-016).');
    }
}
