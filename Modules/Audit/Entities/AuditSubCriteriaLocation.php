<?php

namespace Modules\Audit\Entities;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AuditSubCriteriaLocation extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'audit_sub_criteria_locations';

    protected $fillable = [
        'audit_sub_criteria_id',
        'audit_location_id',
        'point',
        'status',
        'description',
        'is_critical',
        'is_critical_done',
        'fix_recommendation',
        'non_confirmance_number',
        'problem_description',
        'area_location_department',
        'proof',
        'non_confirmance_description',
        'category',
        'due_date',
        'audit_team_id',
        'auditor_date',
        'auditee',
        'auditee_date',
        'root_cause_investigation',
        'fix_action',
    ];

    protected $casts = [
        'is_critical' => 'boolean',
        'is_critical_done' => 'boolean',
        'due_date' => 'date',
        'auditor_date' => 'date',
        'auditee_date' => 'date',
    ];

    public function subCriteria()
    {
        return $this->belongsTo(AuditSubCriteria::class, 'audit_sub_criteria_id');
    }

    public function location()
    {
        return $this->belongsTo(AuditLocation::class, 'audit_location_id');
    }
}
