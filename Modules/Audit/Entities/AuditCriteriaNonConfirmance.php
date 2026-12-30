<?php

namespace Modules\Audit\Entities;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AuditCriteriaNonConfirmance extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'audit_criteria_non_confirmances';

    protected $fillable = [
        'audit_sub_criteria_id',
        'audit_team_id',
        'non_confirmance_number',
        'problem_description',
        'area_location_department',
        'proof',
        'non_confirmance_description',
        'category',
        'due_date',
        'auditor_date',
        'auditee',
        'auditee_date',
        'root_cause_investigation',
        'fix_action',
        'status',
    ];

    protected $casts = ['due_date' => 'date', 'auditor_date' => 'date', 'auditee_date' => 'date'];

    public function subCriteria()
    {
        return $this->belongsTo(AuditSubCriteria::class, 'audit_sub_criteria_id');
    }

    public function team()
    {
        return $this->belongsTo(AuditTeam::class, 'audit_team_id');
    }
}
