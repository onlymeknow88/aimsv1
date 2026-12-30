<?php

namespace Modules\Audit\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Dummy semua modul Audit: SMKP, SMK3, ISO45001, ISO9001, ISO14001.
 * Idempoten (cek audit_number). Pola CSMSDummySeeder.
 * CATATAN: Menu/role/permission TIDAK di sini (lihat AuditMenuSeeder).
 */
class AuditDummySeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $company = DB::table('companies')->first();
        if (!$company) {
            $this->command->warn('AuditDummySeeder: lewati (tidak ada companies di DB).');
            return;
        }

        $roleId = DB::table('audit_team_roles')->value('id');
        $userId = DB::table('users')->value('id');

        $categories = [
            'SMKP' => ['level' => null, 'with_ncr' => true],
            'SMK3' => ['level' => '2', 'with_ncr' => false],
            'ISO45001' => ['level' => null, 'with_ncr' => false],
            'ISO9001' => ['level' => null, 'with_ncr' => false],
            'ISO14001' => ['level' => null, 'with_ncr' => true],
        ];

        foreach ($categories as $category => $opt) {
            $auditNumber = $category . '-' . ($company->document_code ?? 'XXX') . '-' . date('Y') . '-000001';
            if (DB::table('audits')->where('audit_number', $auditNumber)->exists()) {
                continue;
            }

            $auditId = (string) Str::uuid();
            DB::table('audits')->insert([
                'id' => $auditId,
                'audit_category' => $category,
                'company_id' => $company->id,
                'audit_number' => $auditNumber,
                'audit_type' => 'Audit Internal',
                'title' => 'Audit Dummy ' . $category,
                'smk3_level' => $opt['level'],
                'start_at' => now()->toDateString(),
                'end_at' => now()->addDays(3)->toDateString(),
                'status' => 'Draft',
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $planId = (string) Str::uuid();
            DB::table('audit_plans')->insert([
                'id' => $planId, 'audit_id' => $auditId, 'status' => 'Draft',
                'created_at' => $now, 'updated_at' => $now,
            ]);
            DB::table('audit_plan_details')->insert([
                'id' => (string) Str::uuid(),
                'audit_plan_id' => $planId,
                'purpose' => 'Dummy tujuan audit ' . $category,
                'audit_scope' => 'Dummy ruang lingkup ' . $category,
                'address' => 'Jl. Dummy No. 1',
                'site_address' => 'Site Dummy',
                'created_at' => $now, 'updated_at' => $now,
            ]);

            $activityId = (string) Str::uuid();
            DB::table('audit_implementation_activities')->insert([
                'id' => $activityId, 'audit_id' => $auditId,
                'created_at' => $now, 'updated_at' => $now,
            ]);
            $detailId = (string) Str::uuid();
            DB::table('audit_implementation_activity_details')->insert([
                'id' => $detailId, 'audit_implementation_activity_id' => $activityId,
                'date' => now()->toDateString(),
                'created_at' => $now, 'updated_at' => $now,
            ]);
            DB::table('audit_implementation_activity_detail_schedules')->insert([
                'id' => (string) Str::uuid(),
                'audit_implementation_activity_detail_id' => $detailId,
                'start_time' => '08:00', 'end_time' => '09:00',
                'schedule_activity_type' => 'pembukaan',
                'title' => 'Pembukaan Dummy',
                'created_at' => $now, 'updated_at' => $now,
            ]);

            $moduleId = (string) Str::uuid();
            DB::table('audit_criteria_modules')->insert([
                'id' => $moduleId, 'audit_id' => $auditId,
                'created_at' => $now, 'updated_at' => $now,
            ]);

            // Snapshot dari master bila ada, else 1 kriteria dummy langsung
            $masters = DB::table('audit_master_criteria')->where('audit_category', $category)->get();
            if ($masters->isEmpty()) {
                $criteriaId = (string) Str::uuid();
                DB::table('audit_criteria')->insert([
                    'id' => $criteriaId, 'audit_criteria_module_id' => $moduleId,
                    'title' => 'I. KEBIJAKAN DUMMY', 'element_value' => 10,
                    'created_at' => $now, 'updated_at' => $now,
                ]);
                $subId = (string) Str::uuid();
                DB::table('audit_sub_criteria')->insert([
                    'id' => $subId, 'audit_criteria_id' => $criteriaId, 'parent_id' => null,
                    'title' => '1. Kebijakan dummy', 'has_point' => true,
                    'max_point' => 5, 'target_point' => 4,
                    'created_at' => $now, 'updated_at' => $now,
                ]);
            } else {
                $subId = null;
                foreach ($masters as $mc) {
                    $criteriaId = (string) Str::uuid();
                    DB::table('audit_criteria')->insert([
                        'id' => $criteriaId, 'audit_criteria_module_id' => $moduleId,
                        'title' => $mc->title, 'element_value' => $mc->element_value,
                        'created_at' => $now, 'updated_at' => $now,
                    ]);
                    foreach (DB::table('audit_master_sub_criteria')->where('audit_master_criteria_id', $mc->id)->whereNull('parent_id')->get() as $ms) {
                        if ($category === 'SMK3' && $ms->smk3_level !== null && $opt['level'] !== null && (int) $ms->smk3_level > (int) $opt['level']) {
                            continue;
                        }
                        $newSubId = (string) Str::uuid();
                        DB::table('audit_sub_criteria')->insert([
                            'id' => $newSubId, 'audit_criteria_id' => $criteriaId, 'parent_id' => null,
                            'title' => $ms->title, 'has_point' => (bool) $ms->has_point,
                            'max_point' => $ms->max_point, 'target_point' => $ms->target_point,
                            'created_at' => $now, 'updated_at' => $now,
                        ]);
                        $subId ??= $newSubId;
                    }
                }
            }

            // 1 confirmance + (opsional) 1 NCR contoh pada sub pertama
            if ($subId) {
                DB::table('audit_criteria_confirmances')->insert([
                    'id' => (string) Str::uuid(), 'audit_sub_criteria_id' => $subId,
                    'auditee' => 'Auditee Dummy',
                    'fix_recommendation' => 'Rekomendasi dummy',
                    'created_at' => $now, 'updated_at' => $now,
                ]);
                if ($opt['with_ncr']) {
                    DB::table('audit_criteria_non_confirmances')->insert([
                        'id' => (string) Str::uuid(), 'audit_sub_criteria_id' => $subId,
                        'non_confirmance_number' => sprintf('NCR-%s-%s-001', date('Y'), $category),
                        'problem_description' => 'Masalah dummy',
                        'category' => 'minor',
                        'due_date' => now()->addDays(30)->toDateString(),
                        'auditee' => 'Auditee Dummy',
                        'status' => 'Open',
                        'created_at' => $now, 'updated_at' => $now,
                    ]);
                }
            }

            $reportModuleId = (string) Str::uuid();
            DB::table('audit_implementation_report_modules')->insert([
                'id' => $reportModuleId, 'audit_id' => $auditId,
                'created_at' => $now, 'updated_at' => $now,
            ]);
            DB::table('audit_implementation_report_details')->insert([
                'id' => (string) Str::uuid(),
                'audit_implementation_report_module_id' => $reportModuleId,
                'company_id' => $company->id,
                'permission_type' => 'IUP Dummy',
                'created_at' => $now, 'updated_at' => $now,
            ]);

            if ($roleId) {
                DB::table('audit_teams')->insert([
                    'id' => (string) Str::uuid(),
                    'audit_id' => $auditId,
                    'audit_team_role_id' => $roleId,
                    'name' => 'Auditor Dummy ' . $category,
                    'registration_number' => 'REG-DUMMY-' . $category,
                    'created_at' => $now, 'updated_at' => $now,
                ]);
            }
            if ($userId) {
                DB::table('audit_evaluators')->insert([
                    'id' => (string) Str::uuid(), 'audit_id' => $auditId, 'user_id' => $userId,
                    'created_at' => $now, 'updated_at' => $now,
                ]);
            }

            DB::table('audit_locations')->insert([
                'id' => (string) Str::uuid(), 'audit_id' => $auditId, 'location' => 'Pit Dummy ' . $category,
                'created_at' => $now, 'updated_at' => $now,
            ]);

            DB::table('audit_notice_letters')->insert([
                'id' => (string) Str::uuid(), 'audit_id' => $auditId,
                'original_name' => 'surat-dummy.pdf', 'url' => 'audit/' . $auditId . '/notice_letter/surat-dummy.pdf',
                'size' => '1 KB', 'status' => 'Submitted',
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        if (!DB::table('audit_man_days')->exists()) {
            $mandayId = (string) Str::uuid();
            DB::table('audit_man_days')->insert([
                'id' => $mandayId, 'minimum_people' => 1, 'maximum_people' => 50,
                'created_at' => $now, 'updated_at' => $now,
            ]);
            foreach (DB::table('audit_risk_severities')->get() as $sev) {
                DB::table('audit_man_days_risk_severity')->updateOrInsert(
                    ['audit_man_days_id' => $mandayId, 'audit_risk_severity_id' => $sev->id],
                    ['value' => 5]
                );
            }
        }

        foreach (['SMKP', 'SMK3', 'ISO45001', 'ISO9001', 'ISO14001'] as $cat) {
            $name = 'Glossary Dummy ' . $cat;
            if (!DB::table('audit_glossaries')->where('document_name', $name)->exists()) {
                DB::table('audit_glossaries')->insert([
                    'id' => (string) Str::uuid(),
                    'audit_category' => $cat,
                    'document_name' => $name,
                    'file' => 'audit/glossary/dummy.pdf',
                    'size' => '1 KB',
                    'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }

        $this->command->info('Audit dummy data seeded successfully.');
    }
}
