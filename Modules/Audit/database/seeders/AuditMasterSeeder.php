<?php

namespace Modules\Audit\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AuditMasterSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        foreach (['Ketua Tim Audit', 'Anggota Tim Audit', 'Auditee'] as $name) {
            DB::table('audit_team_roles')->updateOrInsert(['name' => $name], [
                'id' => (string) Str::uuid(), 'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        foreach (['Tinggi', 'Sedang', 'Rendah'] as $name) {
            DB::table('audit_risk_severities')->updateOrInsert(['name' => $name], [
                'id' => (string) Str::uuid(), 'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        foreach (['Wawancara', 'Observasi', 'Tinjauan Dokumen', 'N/A'] as $name) {
            DB::table('audit_methods')->updateOrInsert(['name' => $name], [
                'id' => (string) Str::uuid(), 'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        foreach (['SMKP', 'SMK3', 'ISO45001', 'ISO9001', 'ISO14001'] as $name) {
            DB::table('audit_categories')->updateOrInsert(['name' => $name], [
                'id' => (string) Str::uuid(), 'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }
}
