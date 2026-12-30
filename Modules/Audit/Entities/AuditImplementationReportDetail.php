<?php

namespace Modules\Audit\Entities;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AuditImplementationReportDetail extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'audit_implementation_report_details';

    protected $fillable = [
        'audit_implementation_report_module_id',
        'company_id',
        'permission_type',
        'commodity_type',
        'total_man_power',
        'audit_risk_severity_id',
        'audit_man_days_id',
        'total_auditor',
        'man_days',
        'adjustment',
        'total_man_days',
        'first_step_total_man_days',
        'second_step_total_man_days',
        'head_company_id',
        'appointment_letter_number',
        'letter_date',
        'audited_company_id',
        'initial_contact_date',
        'media',
        'auditi_delegation',
        'auditi_delegation_position',
        'determination_of_eligibility_date',
        'organizational_profile',
        'risk_profile',
        'safety_performance_data',
        'auditi_collaboration',
        'time_availability',
        'other_resources_availability',
        'fulfillment_of_safety',
        'eligibility_status',
        'tahap2_unlocked',
        'certified_reduction',
        'adequacy_company_id',
        'element_1',
        'element_2',
        'element_3',
        'element_4',
        'element_5',
        'element_6',
        'element_7',
        'evaluation_of_documentation',
        'audited_company_id_2',
        'proven_by',
        'company_form_number',
        'risk_of_present_year',
        'risk_of_future_year',
        'trend_factor_year',
        'trend_location_year',
        'trend_activity_year',
        'trend_position_year',
        'trend_deviation_year',
        'trend_factors_causing_year',
        'mining_equipment_work_year',
        'key_leading_indicator_year',
        'internal_audit_year',
        'previous_period_year',
        'internal_audit_verification_year',
        'achievement_assessment_verification_year',
        'data_audit_1',
        'data_audit_2',
        'data_audit_3',
        'data_audit_4',
        'data_audit_5',
        'data_audit_6',
        'data_audit_7',
        'data_audit_8',
        'data_audit_9',
        'data_audit_10',
        'sampling_plan_number',
        'audit_conformity_number',
        'audit_non_conformity_number',
        'non_conformity_recapitulation_number',
        'follow_up_plan_number',
        'recommendation_number',
        'meeting_recording_number',
        'initial_implementation_date',
    ];

    protected $casts = [
        'letter_date' => 'date',
        'initial_contact_date' => 'date',
        'determination_of_eligibility_date' => 'date',
        'initial_implementation_date' => 'date',
        'tahap2_unlocked' => 'boolean',
        'certified_reduction' => 'boolean',
    ];

    public function module()
    {
        return $this->belongsTo(AuditImplementationReportModule::class, 'audit_implementation_report_module_id');
    }

    public function auditManDays()
    {
        return $this->belongsTo(AuditManDays::class, 'audit_man_days_id');
    }

    public function eligibilities()
    {
        return $this->belongsToMany(AuditMasterEligibility::class, 'audit_report_detail_eligibility', 'report_detail_id', 'eligibility_id')
            ->withPivot('value');
    }

    public function safetyPerformances()
    {
        return $this->belongsToMany(AuditMasterSafetyPerformance::class, 'audit_report_detail_safety', 'report_detail_id', 'safety_id')
            ->withPivot('value');
    }

    public function adjustmentFactors()
    {
        return $this->belongsToMany(AuditMasterAdjustmentFactor::class, 'audit_report_detail_adjustment', 'report_detail_id', 'adjustment_id')
            ->withPivot('value');
    }
}
