<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Parity form blade newaims yang belum ada kolomnya:
     * - plan: audit_criteria_reference (disabled display)
     * - report: kelayakan (6 select + status), kecukupan (element_1..7 +
     *   evaluation), rencana (company_form_number, tahun risiko/trend Audit,
     *   data_audit_1..5), dokumen kerja (7 nomor).
     */
    public function up(): void
    {
        Schema::table('audit_plan_details', function (Blueprint $table) {
            if (!Schema::hasColumn('audit_plan_details', 'audit_criteria_reference')) {
                $table->text('audit_criteria_reference')->nullable()->after('audit_scope');
            }
        });

        Schema::table('audit_implementation_report_details', function (Blueprint $table) {
            $likert = [
                'organizational_profile', 'risk_profile', 'safety_performance_data',
                'auditi_collaboration', 'time_availability', 'other_resources_availability',
                'fulfillment_of_safety',
            ];
            foreach ($likert as $col) {
                if (!Schema::hasColumn('audit_implementation_report_details', $col)) {
                    $table->string($col)->nullable();
                }
            }
            if (!Schema::hasColumn('audit_implementation_report_details', 'eligibility_status')) {
                $table->string('eligibility_status')->nullable();
            }
            for ($i = 1; $i <= 7; $i++) {
                if (!Schema::hasColumn('audit_implementation_report_details', "element_{$i}")) {
                    $table->string("element_{$i}")->nullable();
                }
            }
            if (!Schema::hasColumn('audit_implementation_report_details', 'evaluation_of_documentation')) {
                $table->string('evaluation_of_documentation')->nullable();
            }
            $years = [
                'company_form_number' => 'string',
                'risk_of_present_year' => 'string', 'risk_of_future_year' => 'string',
                'trend_factor_year' => 'string', 'trend_location_year' => 'string',
                'trend_activity_year' => 'string', 'trend_position_year' => 'string',
                'trend_deviation_year' => 'string', 'trend_factors_causing_year' => 'string',
                'mining_equipment_work_year' => 'string', 'key_leading_indicator_year' => 'string',
                'internal_audit_year' => 'string', 'previous_period_year' => 'string',
                'internal_audit_verification_year' => 'string', 'achievement_assessment_verification_year' => 'string',
                'sampling_plan_number' => 'string', 'audit_conformity_number' => 'string',
                'audit_non_conformity_number' => 'string', 'non_conformity_recapitulation_number' => 'string',
                'follow_up_plan_number' => 'string', 'recommendation_number' => 'string',
                'meeting_recording_number' => 'string',
            ];
            foreach ($years as $col => $type) {
                if (!Schema::hasColumn('audit_implementation_report_details', $col)) {
                    $table->string($col)->nullable();
                }
            }
            for ($i = 1; $i <= 5; $i++) {
                if (!Schema::hasColumn('audit_implementation_report_details', "data_audit_{$i}")) {
                    $table->text("data_audit_{$i}")->nullable();
                }
            }
        });
    }

    public function down(): void
    {
        Schema::table('audit_plan_details', function (Blueprint $table) {
            if (Schema::hasColumn('audit_plan_details', 'audit_criteria_reference')) {
                $table->dropColumn('audit_criteria_reference');
            }
        });
        Schema::table('audit_implementation_report_details', function (Blueprint $table) {
            $drop = [];
            $cols = [
                'organizational_profile', 'risk_profile', 'safety_performance_data',
                'auditi_collaboration', 'time_availability', 'other_resources_availability',
                'fulfillment_of_safety', 'eligibility_status', 'evaluation_of_documentation',
                'company_form_number', 'risk_of_present_year', 'risk_of_future_year',
                'trend_factor_year', 'trend_location_year', 'trend_activity_year',
                'trend_position_year', 'trend_deviation_year', 'trend_factors_causing_year',
                'mining_equipment_work_year', 'key_leading_indicator_year',
                'internal_audit_year', 'previous_period_year',
                'internal_audit_verification_year', 'achievement_assessment_verification_year',
                'sampling_plan_number', 'audit_conformity_number',
                'audit_non_conformity_number', 'non_conformity_recapitulation_number',
                'follow_up_plan_number', 'recommendation_number', 'meeting_recording_number',
                'element_1', 'element_2', 'element_3', 'element_4', 'element_5', 'element_6', 'element_7',
                'data_audit_1', 'data_audit_2', 'data_audit_3', 'data_audit_4', 'data_audit_5',
            ];
            foreach ($cols as $col) {
                if (Schema::hasColumn('audit_implementation_report_details', $col)) {
                    $drop[] = $col;
                }
            }
            if (!empty($drop)) {
                $table->dropColumn($drop);
            }
        });
    }
};
