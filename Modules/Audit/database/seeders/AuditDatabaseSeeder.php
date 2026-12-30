<?php

namespace Modules\Audit\Database\Seeders;

use Illuminate\Database\Seeder;

class AuditDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // CATATAN: AuditMenuSeeder SENGAJA tidak dipanggil di sini (terpisah,
        // ikut pola CSMSDatabaseSeeder agar tidak me-recreate kustomisasi
        // permission backoffice). Jalankan manual:
        // php artisan db:seed --class="Modules\Audit\Database\Seeders\AuditMenuSeeder"
        $this->call([
            AuditMasterSeeder::class,
            AuditMasterCriteriaContentSeeder::class,
            AuditMasterPointCorrectionSeeder::class,
            AuditMasterSortOrderSeeder::class,
            AuditDummySeeder::class,
        ]);
    }
}
