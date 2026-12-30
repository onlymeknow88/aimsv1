<?php

namespace Modules\Audit\Entities;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AuditPlanDetail extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'audit_plan_details';

    protected $fillable = [
        'audit_plan_id',
        'audit_scope',
        'audit_criteria_reference',
        'purpose',
        'address',
        'site_address',
        'relevant_document',
        'facility',
        'reporting_distribution',
    ];

    public function plan()
    {
        return $this->belongsTo(AuditPlan::class, 'audit_plan_id');
    }
}
